<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ExamAttemptResource;
use App\Models\ExamAttempt;
use App\Services\Exam\ProctoringService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProctoringController extends Controller
{
    public function __construct(
        private readonly ProctoringService $proctoring
    ) {}

    public function updateSession(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $data = $request->validate([
            'camera_status' => ['nullable', Rule::in([
                'pending', 'granted', 'denied', 'unavailable', 'interrupted', 'not_required',
            ])],
            'microphone_status' => ['nullable', Rule::in([
                'pending', 'granted', 'denied', 'unavailable', 'interrupted', 'not_required',
            ])],
            'fullscreen_active' => ['nullable', 'boolean'],
            'preflight_passed' => ['nullable', 'boolean'],
            'meta' => ['nullable', 'array'],
        ]);

        $session = $this->proctoring->updateSession($attempt, $request->user(), $data);

        return ApiResponse::success([
            'session' => [
                'camera_status' => $session->camera_status,
                'microphone_status' => $session->microphone_status,
                'fullscreen_active' => $session->fullscreen_active,
                'preflight_passed' => $session->preflight_passed,
                'started_at' => $session->started_at?->toISOString(),
            ],
            'proctoring' => $this->proctoring->summaryForAttempt($attempt->fresh()->load(['exam.rules', 'proctoringSession'])),
        ], 'Proctoring session updated.');
    }

    public function recordViolation(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $data = $request->validate([
            'event_type' => ['required', 'string', 'max:64'],
            'details' => ['nullable', 'array'],
            'duration_seconds' => ['nullable', 'integer', 'min:0', 'max:3600'],
            'client_occurred_at' => ['nullable', 'date'],
        ]);

        $result = $this->proctoring->recordEvent($attempt, $request->user(), $data);
        $fresh = $result['attempt'];

        return ApiResponse::success([
            'event_id' => $result['event']?->id,
            'event_type' => $data['event_type'],
            'is_violation' => (bool) ($result['event']?->is_violation),
            'action_taken' => $result['action_taken'],
            'violation_count' => $result['violation_count'],
            'warning_message' => $result['warning_message'],
            'auto_submitted' => $result['auto_submitted'],
            'server_now' => now()->toISOString(),
            'remaining_seconds' => $fresh->remainingSeconds(),
            'attempt_status' => $fresh->status,
            'proctoring' => $this->proctoring->summaryForAttempt($fresh->loadMissing(['exam.rules', 'proctoringSession'])),
            'attempt' => $result['auto_submitted']
                ? (new ExamAttemptResource($fresh->loadMissing(['questions', 'answers', 'exam.rules', 'result'])))
                    ->additional(['include_answers' => true])
                : null,
        ], $result['auto_submitted'] ? 'Exam auto-submitted due to violations.' : 'Proctoring event recorded.');
    }
}
