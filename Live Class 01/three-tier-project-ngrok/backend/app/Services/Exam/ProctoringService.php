<?php

namespace App\Services\Exam;

use App\Models\ExamAttempt;
use App\Models\ExamViolation;
use App\Models\ProctoringEvent;
use App\Models\ProctoringSession;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class ProctoringService
{
    /** @var list<string> */
    public const COUNTABLE_EVENTS = [
        'tab_switch',
        'visibility_hidden',
        'focus_loss',
        'fullscreen_exit',
        'camera_denied',
        'camera_interrupted',
        'microphone_denied',
        'microphone_interrupted',
        'preflight_failed',
    ];

    public function __construct(
        private readonly ExamEngineService $examEngine,
        private readonly AuditService $auditService
    ) {}

    public function ensureSession(ExamAttempt $attempt): ProctoringSession
    {
        $rules = $attempt->exam?->rules;

        return ProctoringSession::query()->firstOrCreate(
            ['exam_attempt_id' => $attempt->id],
            [
                'camera_status' => $rules?->require_camera ? 'pending' : 'not_required',
                'microphone_status' => $rules?->require_microphone ? 'pending' : 'not_required',
                'fullscreen_active' => false,
                'preflight_passed' => false,
                'started_at' => now(),
            ]
        );
    }

    /**
     * @param  array{
     *   camera_status?: string,
     *   microphone_status?: string,
     *   fullscreen_active?: bool,
     *   preflight_passed?: bool,
     *   meta?: array<string, mixed>
     * }  $payload
     */
    public function updateSession(ExamAttempt $attempt, User $user, array $payload): ProctoringSession
    {
        $this->assertOwnership($attempt, $user);
        $session = $this->ensureSession($attempt->loadMissing('exam.rules'));

        $allowedMedia = ['pending', 'granted', 'denied', 'unavailable', 'interrupted', 'not_required'];

        $updates = [];
        if (isset($payload['camera_status'])) {
            if (! in_array($payload['camera_status'], $allowedMedia, true)) {
                throw ValidationException::withMessages(['camera_status' => ['Invalid camera status.']]);
            }
            $updates['camera_status'] = $payload['camera_status'];
        }
        if (isset($payload['microphone_status'])) {
            if (! in_array($payload['microphone_status'], $allowedMedia, true)) {
                throw ValidationException::withMessages(['microphone_status' => ['Invalid microphone status.']]);
            }
            $updates['microphone_status'] = $payload['microphone_status'];
        }
        if (array_key_exists('fullscreen_active', $payload)) {
            $updates['fullscreen_active'] = (bool) $payload['fullscreen_active'];
        }
        if (array_key_exists('preflight_passed', $payload)) {
            $updates['preflight_passed'] = (bool) $payload['preflight_passed'];
        }
        if (isset($payload['meta']) && is_array($payload['meta'])) {
            $updates['meta'] = array_merge($session->meta ?? [], $payload['meta']);
        }

        if ($updates !== []) {
            $session->update($updates);
        }

        return $session->fresh();
    }

    /**
     * @param  array{
     *   event_type: string,
     *   details?: array<string, mixed>|null,
     *   client_occurred_at?: string|null,
     *   duration_seconds?: int|null
     * }  $payload
     * @return array{
     *   event: ProctoringEvent,
     *   violation: ExamViolation|null,
     *   violation_count: int,
     *   action_taken: string,
     *   warning_message: string|null,
     *   auto_submitted: bool,
     *   attempt: ExamAttempt
     * }
     */
    public function recordEvent(ExamAttempt $attempt, User $user, array $payload): array
    {
        return DB::transaction(function () use ($attempt, $user, $payload) {
            $attempt = ExamAttempt::query()
                ->with(['exam.rules', 'proctoringSession', 'result'])
                ->lockForUpdate()
                ->findOrFail($attempt->id);

            $this->assertOwnership($attempt, $user);

            if ($attempt->isExpiredByServerTime() && $attempt->isActive()) {
                $attempt = $this->examEngine->submit($attempt, $user, 'auto_expiry');

                return $this->emptyResult($attempt, 'none');
            }

            if (! $attempt->isActive()) {
                throw ValidationException::withMessages([
                    'attempt' => ['This attempt is not active.'],
                ]);
            }

            $session = $this->ensureSession($attempt);
            $eventType = (string) $payload['event_type'];
            $details = $payload['details'] ?? [];
            if (isset($payload['duration_seconds'])) {
                $details['duration_seconds'] = (int) $payload['duration_seconds'];
            }

            $rules = $attempt->exam->rules;
            $countsAsCandidate = $this->isCountableEvent($eventType, $rules, $details);

            $event = ProctoringEvent::query()->create([
                'exam_attempt_id' => $attempt->id,
                'proctoring_session_id' => $session->id,
                'event_type' => $eventType,
                'details' => $details ?: null,
                'is_violation' => false,
                'action_taken' => 'logged',
                'client_occurred_at' => ! empty($payload['client_occurred_at'])
                    ? $payload['client_occurred_at']
                    : null,
            ]);

            $this->syncSessionFromEvent($session, $eventType, $details);

            if (! $countsAsCandidate) {
                return [
                    'event' => $event,
                    'violation' => null,
                    'violation_count' => $attempt->violations()->count(),
                    'action_taken' => 'logged',
                    'warning_message' => null,
                    'auto_submitted' => false,
                    'attempt' => $attempt->fresh()->load(['exam.rules', 'proctoringSession']),
                ];
            }

            $policy = $rules?->violation_policy ?? 'warning';
            $maxViolations = (int) ($rules?->max_violations ?? 3);
            $currentCount = $attempt->violations()->count();
            $nextCount = $currentCount + 1;

            $action = $this->resolveAction($policy, $nextCount, $maxViolations, (bool) ($rules?->auto_submit_on_violation));
            $warningMessage = null;
            $violation = null;
            $autoSubmitted = false;

            if ($action === 'logged') {
                $event->update(['is_violation' => true, 'action_taken' => 'logged']);
            } elseif (in_array($action, ['warned', 'counted', 'auto_submitted'], true)) {
                $severity = $action === 'auto_submitted' ? 'critical' : 'warning';
                $violation = ExamViolation::query()->create([
                    'exam_attempt_id' => $attempt->id,
                    'proctoring_event_id' => $event->id,
                    'violation_type' => $eventType,
                    'severity' => $severity,
                    'count_index' => $nextCount,
                    'action_taken' => $action,
                    'notes' => $this->warningText($eventType, $nextCount, $maxViolations, $action),
                ]);

                $event->update([
                    'is_violation' => true,
                    'action_taken' => $action,
                ]);

                if ($action === 'warned' || $action === 'counted') {
                    $warningMessage = $violation->notes;
                }

                if ($action === 'auto_submitted') {
                    $attempt = $this->examEngine->submit($attempt, $user, 'auto_violation');
                    $session->update(['ended_at' => now()]);
                    $autoSubmitted = true;
                    $warningMessage = 'Exam auto-submitted due to proctoring violations.';
                }

                $this->auditService->log('exam_attempt.violation', $attempt, null, [
                    'event_type' => $eventType,
                    'action_taken' => $action,
                    'count_index' => $nextCount,
                ]);
            }

            return [
                'event' => $event->fresh(),
                'violation' => $violation,
                'violation_count' => $attempt->violations()->count(),
                'action_taken' => $action,
                'warning_message' => $warningMessage,
                'auto_submitted' => $autoSubmitted,
                'attempt' => $attempt->fresh()->load(['exam.rules', 'proctoringSession', 'result']),
            ];
        });
    }

    public function summaryForAttempt(ExamAttempt $attempt): array
    {
        $session = $attempt->proctoringSession
            ?? ProctoringSession::query()->where('exam_attempt_id', $attempt->id)->first();

        return [
            'session' => $session ? [
                'camera_status' => $session->camera_status,
                'microphone_status' => $session->microphone_status,
                'fullscreen_active' => $session->fullscreen_active,
                'preflight_passed' => $session->preflight_passed,
                'started_at' => $session->started_at?->toISOString(),
            ] : null,
            'violation_count' => $attempt->violations()->count(),
            'max_violations' => (int) ($attempt->exam?->rules?->max_violations ?? 3),
            'focus_loss_grace_seconds' => (int) ($attempt->exam?->rules?->focus_loss_grace_seconds ?? 3),
            'require_camera' => (bool) ($attempt->exam?->rules?->require_camera),
            'require_microphone' => (bool) ($attempt->exam?->rules?->require_microphone),
            'require_fullscreen' => (bool) ($attempt->exam?->rules?->require_fullscreen),
            'violation_policy' => $attempt->exam?->rules?->violation_policy ?? 'warning',
        ];
    }

    private function isCountableEvent(string $eventType, $rules, array $details): bool
    {
        if (! in_array($eventType, self::COUNTABLE_EVENTS, true)) {
            return false;
        }

        if ($eventType === 'focus_loss') {
            $grace = (int) ($rules?->focus_loss_grace_seconds ?? 3);
            $duration = (int) ($details['duration_seconds'] ?? $grace + 1);
            if ($duration < $grace) {
                return false;
            }
        }

        if ($eventType === 'fullscreen_exit' && ! ($rules?->require_fullscreen)) {
            return false;
        }

        if (in_array($eventType, ['camera_denied', 'camera_interrupted'], true) && ! ($rules?->require_camera)) {
            return false;
        }

        if (in_array($eventType, ['microphone_denied', 'microphone_interrupted'], true) && ! ($rules?->require_microphone)) {
            return false;
        }

        return true;
    }

    private function resolveAction(string $policy, int $nextCount, int $maxViolations, bool $autoSubmitFlag): string
    {
        return match ($policy) {
            'log_only' => 'logged',
            'auto_submit_immediately' => 'auto_submitted',
            'auto_submit_after_max' => $nextCount >= $maxViolations ? 'auto_submitted' : 'counted',
            'warning_after_first' => $nextCount === 1
                ? 'warned'
                : ($nextCount >= $maxViolations ? 'auto_submitted' : 'counted'),
            default => // warning
                ($autoSubmitFlag && $nextCount >= $maxViolations)
                    ? 'auto_submitted'
                    : 'warned',
        };
    }

    private function warningText(string $eventType, int $count, int $max, string $action): string
    {
        $label = str_replace('_', ' ', $eventType);

        if ($action === 'auto_submitted') {
            return "Exam submitted after {$label} (violation #{$count}).";
        }

        return "Proctoring warning: {$label} detected (violation {$count}/{$max}). Stay in the exam window.";
    }

    private function syncSessionFromEvent(ProctoringSession $session, string $eventType, array $details): void
    {
        $updates = [];

        if ($eventType === 'camera_granted') {
            $updates['camera_status'] = 'granted';
        } elseif ($eventType === 'camera_denied') {
            $updates['camera_status'] = 'denied';
        } elseif ($eventType === 'camera_interrupted') {
            $updates['camera_status'] = 'interrupted';
        } elseif ($eventType === 'microphone_granted') {
            $updates['microphone_status'] = 'granted';
        } elseif ($eventType === 'microphone_denied') {
            $updates['microphone_status'] = 'denied';
        } elseif ($eventType === 'microphone_interrupted') {
            $updates['microphone_status'] = 'interrupted';
        } elseif ($eventType === 'fullscreen_enter') {
            $updates['fullscreen_active'] = true;
        } elseif ($eventType === 'fullscreen_exit') {
            $updates['fullscreen_active'] = false;
        }

        if (isset($details['camera_status'])) {
            $updates['camera_status'] = $details['camera_status'];
        }
        if (isset($details['microphone_status'])) {
            $updates['microphone_status'] = $details['microphone_status'];
        }

        if ($updates !== []) {
            $session->update($updates);
        }
    }

    private function assertOwnership(ExamAttempt $attempt, User $user): void
    {
        if ((int) $attempt->user_id !== (int) $user->id) {
            throw new AccessDeniedHttpException('This attempt does not belong to you.');
        }
    }

    /**
     * @return array{
     *   event: null,
     *   violation: null,
     *   violation_count: int,
     *   action_taken: string,
     *   warning_message: string|null,
     *   auto_submitted: bool,
     *   attempt: ExamAttempt
     * }
     */
    private function emptyResult(ExamAttempt $attempt, string $action): array
    {
        return [
            'event' => null,
            'violation' => null,
            'violation_count' => $attempt->violations()->count(),
            'action_taken' => $action,
            'warning_message' => null,
            'auto_submitted' => $attempt->submission_reason === 'auto_expiry',
            'attempt' => $attempt,
        ];
    }
}
