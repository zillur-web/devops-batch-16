<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\ExamAttempt */
class ExamAttemptResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $includeAnswers = (bool) ($this->additional['include_answers'] ?? false);
        $questions = $this->whenLoaded('questions', function () use ($includeAnswers) {
            return $this->questions->map(function ($q) use ($includeAnswers) {
                if ($this->relationLoaded('answers')) {
                    $q->setRelation(
                        'answer',
                        $this->answers->firstWhere('attempt_question_id', $q->id)
                    );
                }

                return (new AttemptQuestionResource($q))->additional([
                    'include_answers' => $includeAnswers,
                ]);
            })->values();
        });

        return [
            'id' => $this->id,
            'exam_id' => $this->exam_id,
            'attempt_no' => $this->attempt_no,
            'status' => $this->status,
            'started_at' => $this->started_at?->toISOString(),
            'expires_at' => $this->expires_at?->toISOString(),
            'submitted_at' => $this->submitted_at?->toISOString(),
            'submission_reason' => $this->submission_reason,
            'server_now' => now()->toISOString(),
            'remaining_seconds' => $this->remainingSeconds(),
            'exam' => new ExamResource($this->whenLoaded('exam')),
            'questions' => $questions,
            'rules' => $this->when(
                $this->relationLoaded('exam') && $this->exam?->relationLoaded('rules'),
                fn () => $this->exam->rules
            ),
            'proctoring' => $this->when(
                $this->relationLoaded('exam') && $this->exam?->relationLoaded('rules'),
                function () {
                    $session = $this->relationLoaded('proctoringSession') ? $this->proctoringSession : null;

                    return [
                        'session' => $session ? [
                            'camera_status' => $session->camera_status,
                            'microphone_status' => $session->microphone_status,
                            'fullscreen_active' => $session->fullscreen_active,
                            'preflight_passed' => $session->preflight_passed,
                            'started_at' => $session->started_at?->toISOString(),
                        ] : null,
                        'violation_count' => $this->relationLoaded('violations')
                            ? $this->violations->count()
                            : $this->violations()->count(),
                        'max_violations' => (int) ($this->exam->rules?->max_violations ?? 3),
                        'focus_loss_grace_seconds' => (int) ($this->exam->rules?->focus_loss_grace_seconds ?? 3),
                        'require_camera' => (bool) $this->exam->rules?->require_camera,
                        'require_microphone' => (bool) $this->exam->rules?->require_microphone,
                        'require_fullscreen' => (bool) $this->exam->rules?->require_fullscreen,
                        'violation_policy' => $this->exam->rules?->violation_policy ?? 'warning',
                    ];
                }
            ),
        ];
    }
}
