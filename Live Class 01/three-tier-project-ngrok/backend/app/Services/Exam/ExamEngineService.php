<?php

namespace App\Services\Exam;

use App\Models\AttemptQuestion;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamResult;
use App\Models\Question;
use App\Models\StudentAnswer;
use App\Models\User;
use App\Models\ProctoringSession;
use App\Services\AuditService;
use App\Services\Payment\PackageAccessService;
use App\Services\Practice\PracticeService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class ExamEngineService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly ExamService $examService,
        private readonly PracticeService $practiceService,
        private readonly PackageAccessService $packageAccess
    ) {}

    public function start(Exam $exam, User $user): ExamAttempt
    {
        return DB::transaction(function () use ($exam, $user) {
            $exam = Exam::query()->with(['rules', 'fixedQuestions.options', 'questionRules', 'subjects'])->lockForUpdate()->findOrFail($exam->id);

            $this->assertCanStart($exam, $user);

            $attemptNo = ExamAttempt::query()
                ->where('exam_id', $exam->id)
                ->where('user_id', $user->id)
                ->max('attempt_no') + 1;

            $duration = (int) ($exam->rules?->duration_minutes ?? $exam->duration_minutes);
            $startedAt = now();
            $grace = (int) ($exam->rules?->submission_grace_seconds ?? 0);

            $attempt = ExamAttempt::query()->create([
                'exam_id' => $exam->id,
                'user_id' => $user->id,
                'attempt_no' => $attemptNo,
                'started_at' => $startedAt,
                'expires_at' => $startedAt->copy()->addMinutes($duration)->addSeconds($grace),
                'status' => 'active',
                'meta' => [
                    'question_mode' => $exam->question_mode,
                    'duration_minutes' => $duration,
                    'server_time' => $startedAt->toISOString(),
                ],
            ]);

            $questions = $this->buildQuestionSet($exam);
            $this->createSnapshots($attempt, $exam, $questions);

            ProctoringSession::query()->create([
                'exam_attempt_id' => $attempt->id,
                'camera_status' => $exam->rules?->require_camera ? 'pending' : 'not_required',
                'microphone_status' => $exam->rules?->require_microphone ? 'pending' : 'not_required',
                'fullscreen_active' => false,
                'preflight_passed' => false,
                'started_at' => $startedAt,
            ]);

            $this->auditService->log('exam_attempt.started', $attempt, null, [
                'exam_id' => $exam->id,
                'attempt_no' => $attemptNo,
            ]);

            return $attempt->fresh()->load(['questions', 'answers', 'exam.rules', 'proctoringSession']);
        });
    }

    public function getActiveAttemptForUser(ExamAttempt $attempt, User $user): ExamAttempt
    {
        $this->assertOwnership($attempt, $user);

        if ($attempt->isExpiredByServerTime()) {
            return $this->submit($attempt, $user, 'auto_expiry');
        }

        return $attempt->load(['questions', 'answers', 'exam.rules', 'proctoringSession', 'violations']);
    }

    /**
     * @param  array{attempt_question_id: int, selected_label?: string|null, clear?: bool, bookmark?: bool|null}  $payload
     */
    public function saveAnswer(ExamAttempt $attempt, User $user, array $payload): StudentAnswer|AttemptQuestion
    {
        return DB::transaction(function () use ($attempt, $user, $payload) {
            $attempt = ExamAttempt::query()->lockForUpdate()->findOrFail($attempt->id);
            $this->assertOwnership($attempt, $user);
            $this->assertAttemptWritable($attempt);

            /** @var AttemptQuestion $snapshot */
            $snapshot = AttemptQuestion::query()
                ->where('exam_attempt_id', $attempt->id)
                ->where('id', $payload['attempt_question_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (array_key_exists('bookmark', $payload) && $payload['bookmark'] !== null) {
                $bookmarked = (bool) $payload['bookmark'];
                $snapshot->update(['is_bookmarked' => $bookmarked]);
                $this->practiceService->syncAttemptBookmark(
                    $user,
                    $snapshot->question_id ? (int) $snapshot->question_id : null,
                    (int) $attempt->id,
                    $bookmarked
                );
            }

            $hasAnswerIntent = array_key_exists('selected_label', $payload) || ! empty($payload['clear']);
            if (! $hasAnswerIntent) {
                return $snapshot->fresh()->load('answer');
            }

            $clear = ! empty($payload['clear']) || (array_key_exists('selected_label', $payload) && $payload['selected_label'] === null);

            if ($clear) {
                StudentAnswer::query()
                    ->where('attempt_question_id', $snapshot->id)
                    ->delete();

                return $snapshot->fresh()->load('answer');
            }

            $label = strtoupper((string) ($payload['selected_label'] ?? ''));
            $validLabels = collect($snapshot->options_json)->pluck('label')->map(fn ($l) => strtoupper((string) $l))->all();

            if (! in_array($label, $validLabels, true)) {
                throw ValidationException::withMessages([
                    'selected_label' => ['Selected option does not belong to this question.'],
                ]);
            }

            $answer = StudentAnswer::query()->updateOrCreate(
                ['attempt_question_id' => $snapshot->id],
                [
                    'exam_attempt_id' => $attempt->id,
                    'selected_label' => $label,
                    'answered_at' => now(),
                    'is_correct' => null,
                ]
            );

            return $answer->fresh();
        });
    }

    public function submit(ExamAttempt $attempt, User $user, string $reason = 'manual'): ExamAttempt
    {
        return DB::transaction(function () use ($attempt, $user, $reason) {
            $attempt = ExamAttempt::query()->with(['questions', 'answers', 'exam.rules', 'result'])->lockForUpdate()->findOrFail($attempt->id);
            $this->assertOwnership($attempt, $user);

            if ($attempt->result) {
                return $attempt->load(['questions', 'answers', 'result.details', 'exam']);
            }

            if (! $attempt->isActive()) {
                throw ValidationException::withMessages([
                    'attempt' => ['This attempt is already finalized.'],
                ]);
            }

            $exam = $attempt->exam;
            $rules = $exam->rules;

            $correct = 0;
            $wrong = 0;
            $unanswered = 0;
            $positive = 0.0;
            $negative = 0.0;
            $details = [];

            $marksPerCorrect = (float) ($rules?->marks_per_correct ?? 1);
            $negativeEnabled = (bool) ($rules?->negative_marking ?? false);
            $negativePerWrong = (float) ($rules?->negative_marks ?? 0);
            $unansweredMarks = (float) ($rules?->unanswered_marks ?? 0);

            foreach ($attempt->questions as $snapshot) {
                $answer = $attempt->answers->firstWhere('attempt_question_id', $snapshot->id);
                $selected = $answer?->selected_label;
                $isUnanswered = $selected === null || $selected === '';
                $isCorrect = ! $isUnanswered && strtoupper($selected) === strtoupper($snapshot->correct_label);

                $marksAwarded = 0.0;
                if ($isUnanswered) {
                    $unanswered++;
                    $marksAwarded = $unansweredMarks;
                } elseif ($isCorrect) {
                    $correct++;
                    $marksAwarded = (float) $snapshot->marks ?: $marksPerCorrect;
                    $positive += $marksAwarded;
                } else {
                    $wrong++;
                    if ($negativeEnabled) {
                        $marksAwarded = -1 * $negativePerWrong;
                        $negative += $negativePerWrong;
                    }
                }

                if ($answer) {
                    $answer->update(['is_correct' => $isUnanswered ? null : $isCorrect]);
                }

                $details[] = [
                    'attempt_question_id' => $snapshot->id,
                    'selected_label' => $selected,
                    'correct_label' => $snapshot->correct_label,
                    'is_correct' => $isCorrect,
                    'is_unanswered' => $isUnanswered,
                    'marks_awarded' => $marksAwarded,
                    'question_text' => $snapshot->question_text,
                    'options_json' => $snapshot->options_json,
                    'explanation' => $snapshot->explanation,
                ];
            }

            $finalScore = $positive - $negative + ($unanswered * $unansweredMarks);
            if ($rules?->maximum_score !== null) {
                $finalScore = min($finalScore, (float) $rules->maximum_score);
            }
            $finalScore = max(0, $finalScore);

            $totalMarks = max(0.0001, (float) $exam->total_marks);
            $percentage = round(($finalScore / $totalMarks) * 100, 2);
            $passMarks = (float) ($rules?->pass_marks ?? $exam->pass_marks);
            $status = $finalScore >= $passMarks ? 'pass' : 'fail';

            $attempt->update([
                'status' => $reason === 'auto_expiry' ? 'expired' : 'submitted',
                'submitted_at' => now(),
                'submission_reason' => $reason,
            ]);

            $result = ExamResult::query()->create([
                'exam_attempt_id' => $attempt->id,
                'exam_id' => $exam->id,
                'user_id' => $user->id,
                'total_questions' => $attempt->questions->count(),
                'correct_answers' => $correct,
                'wrong_answers' => $wrong,
                'unanswered' => $unanswered,
                'positive_marks' => $positive,
                'negative_marks' => $negative,
                'final_score' => $finalScore,
                'percentage' => $percentage,
                'result_status' => $status,
                'submission_reason' => $reason,
                'finalized_at' => now(),
            ]);

            foreach ($details as $detail) {
                $result->details()->create($detail);
            }

            $this->auditService->log('exam_attempt.submitted', $attempt, null, [
                'reason' => $reason,
                'final_score' => $finalScore,
                'result_status' => $status,
            ]);

            Cache::forget('leaderboard:top:15');
            Cache::forget('leaderboard:top:10');

            return $attempt->fresh()->load(['questions', 'answers', 'result.details', 'exam']);
        });
    }

    public function getResult(ExamAttempt $attempt, User $user): ExamResult
    {
        $this->assertOwnership($attempt, $user);

        if ($attempt->isExpiredByServerTime() && $attempt->isActive()) {
            $attempt = $this->submit($attempt, $user, 'auto_expiry');
        }

        $result = $attempt->result()->with('details')->first();
        if (! $result) {
            throw ValidationException::withMessages([
                'result' => ['Result is not available until the attempt is submitted.'],
            ]);
        }

        return $result;
    }

    private function assertCanStart(Exam $exam, User $user): void
    {
        if (! $user->isActive()) {
            throw new AccessDeniedHttpException('Account is not active.');
        }

        if (! in_array($exam->status, ['published', 'scheduled'], true) || ! $exam->isAvailableNow()) {
            throw ValidationException::withMessages([
                'exam' => ['This exam is not available right now.'],
            ]);
        }

        $this->packageAccess->expireStalePurchases($user);

        if (! $this->packageAccess->userCanAccessExam($user, $exam)) {
            throw ValidationException::withMessages([
                'exam' => ['This paid exam requires an active package purchase.'],
            ]);
        }

        $active = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->first();

        if ($active) {
            if ($active->isExpiredByServerTime()) {
                $this->submit($active, $user, 'auto_expiry');
            } else {
                throw ValidationException::withMessages([
                    'exam' => ['You already have an active attempt for this exam.'],
                    'attempt_id' => [$active->id],
                ]);
            }
        }

        $maxAttempts = (int) ($exam->rules?->max_attempts ?? $exam->max_attempts);
        $used = ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->where('user_id', $user->id)
            ->whereIn('status', ['submitted', 'expired'])
            ->count();

        if ($used >= $maxAttempts) {
            throw ValidationException::withMessages([
                'exam' => ['Maximum attempts reached for this exam.'],
            ]);
        }

        if ($exam->rules && $exam->rules->reattempt_allowed === false && $used > 0) {
            throw ValidationException::withMessages([
                'exam' => ['Reattempts are not allowed for this exam.'],
            ]);
        }

        $this->examService->validateQuestionPool($exam);
    }

    private function assertOwnership(ExamAttempt $attempt, User $user): void
    {
        if ((int) $attempt->user_id !== (int) $user->id) {
            throw new AccessDeniedHttpException('This attempt does not belong to you.');
        }
    }

    private function assertAttemptWritable(ExamAttempt $attempt): void
    {
        if ($attempt->isExpiredByServerTime()) {
            throw ValidationException::withMessages([
                'attempt' => ['Exam time has expired.'],
            ]);
        }

        if (! $attempt->isActive()) {
            throw ValidationException::withMessages([
                'attempt' => ['This attempt is not active.'],
            ]);
        }
    }

    /**
     * @return Collection<int, Question>
     */
    private function buildQuestionSet(Exam $exam): Collection
    {
        if ($exam->question_mode === 'fixed') {
            $questions = $exam->fixedQuestions->values();
            if ($exam->rules?->shuffle_questions) {
                $questions = $questions->shuffle()->values();
            }

            return $questions;
        }

        $selected = collect();
        foreach ($exam->questionRules as $rule) {
            $query = Question::query()->active()->with('options');

            if ($rule->subject_id) {
                $subjectId = $rule->subject_id;
                $query->where(function ($q) use ($subjectId) {
                    $q->where('subject_id', $subjectId)
                        ->orWhereHas('syllabusMappings', fn ($m) => $m->where('subject_id', $subjectId));
                });
            }

            if ($rule->chapter_id) {
                $query->whereHas('syllabusMappings', fn ($m) => $m->where('chapter_id', $rule->chapter_id));
            }

            if ($rule->topic_id) {
                $query->whereHas('syllabusMappings', fn ($m) => $m->where('topic_id', $rule->topic_id));
            }

            if ($rule->difficulty) {
                $query->where('difficulty', $rule->difficulty);
            }

            if ($selected->isNotEmpty()) {
                $query->whereNotIn('id', $selected->pluck('id'));
            }

            $pool = $query->inRandomOrder()->limit($rule->question_count)->get();
            if ($pool->count() < $rule->question_count) {
                throw ValidationException::withMessages([
                    'exam' => ['Unable to build a complete random question set for this exam.'],
                ]);
            }

            foreach ($pool as $question) {
                $question->setAttribute('rule_marks', $rule->marks_per_question);
            }

            $selected = $selected->concat($pool);
        }

        return $selected->values();
    }

    /**
     * @param  Collection<int, Question>  $questions
     */
    private function createSnapshots(ExamAttempt $attempt, Exam $exam, Collection $questions): void
    {
        foreach ($questions->values() as $index => $question) {
            $options = $question->options->map(fn ($opt) => [
                'label' => strtoupper($opt->label),
                'text' => $opt->option_text,
            ])->values();

            if ($exam->rules?->shuffle_options) {
                $options = $options->shuffle()->values();
            }

            $correct = $question->options->firstWhere('is_correct', true);
            if (! $correct) {
                throw ValidationException::withMessages([
                    'exam' => ["Question #{$question->id} has no correct option."],
                ]);
            }

            $marks = $question->pivot->marks
                ?? $question->getAttribute('rule_marks')
                ?? $exam->rules?->marks_per_correct
                ?? $question->default_marks
                ?? 1;

            AttemptQuestion::query()->create([
                'exam_attempt_id' => $attempt->id,
                'question_id' => $question->id,
                'sort_order' => $index + 1,
                'question_type' => $question->type,
                'question_text' => $question->question_text,
                'options_json' => $options->all(),
                'correct_label' => strtoupper($correct->label),
                'marks' => $marks,
                'difficulty' => $question->difficulty,
                'explanation' => $question->explanation,
                'is_bookmarked' => false,
            ]);
        }
    }
}
