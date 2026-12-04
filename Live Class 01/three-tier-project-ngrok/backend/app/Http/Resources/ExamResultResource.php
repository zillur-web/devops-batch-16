<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\ExamResult */
class ExamResultResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'exam_attempt_id' => $this->exam_attempt_id,
            'exam_id' => $this->exam_id,
            'exam' => $this->whenLoaded('exam', fn () => [
                'id' => $this->exam->id,
                'name' => $this->exam->name,
                'slug' => $this->exam->slug,
                'total_marks' => isset($this->exam->total_marks) ? (float) $this->exam->total_marks : null,
                'pass_marks' => isset($this->exam->pass_marks) ? (float) $this->exam->pass_marks : null,
            ]),
            'attempt' => $this->whenLoaded('attempt', fn () => [
                'id' => $this->attempt->id,
                'attempt_no' => $this->attempt->attempt_no,
                'status' => $this->attempt->status,
                'submitted_at' => $this->attempt->submitted_at?->toISOString(),
                'submission_reason' => $this->attempt->submission_reason,
            ]),
            'total_questions' => $this->total_questions,
            'correct_answers' => $this->correct_answers,
            'wrong_answers' => $this->wrong_answers,
            'unanswered' => $this->unanswered,
            'positive_marks' => (float) $this->positive_marks,
            'negative_marks' => (float) $this->negative_marks,
            'final_score' => (float) $this->final_score,
            'percentage' => (float) $this->percentage,
            'result_status' => $this->result_status,
            'submission_reason' => $this->submission_reason,
            'finalized_at' => $this->finalized_at?->toISOString(),
            'details' => $this->whenLoaded('details', fn () => $this->details->map(fn ($d) => [
                'id' => $d->id,
                'attempt_question_id' => $d->attempt_question_id,
                'question_id' => $d->relationLoaded('attemptQuestion')
                    ? $d->attemptQuestion?->question_id
                    : null,
                'question_text' => $d->question_text,
                'options' => $d->options_json,
                'selected_label' => $d->selected_label,
                'correct_label' => $d->correct_label,
                'is_correct' => $d->is_correct,
                'is_unanswered' => $d->is_unanswered,
                'marks_awarded' => (float) $d->marks_awarded,
                'explanation' => $d->explanation,
            ])),
        ];
    }
}
