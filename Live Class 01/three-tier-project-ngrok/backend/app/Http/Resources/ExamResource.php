<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Exam */
class ExamResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $includeAdmin = $request->user()?->can('create_exams') ?? false;

        return [
            'id' => $this->id,
            'exam_category_id' => $this->exam_category_id,
            'syllabus_id' => $this->syllabus_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'total_questions' => $this->total_questions,
            'total_marks' => (float) $this->total_marks,
            'pass_marks' => (float) $this->pass_marks,
            'duration_minutes' => $this->duration_minutes,
            'starts_at' => $this->starts_at?->toISOString(),
            'ends_at' => $this->ends_at?->toISOString(),
            'max_attempts' => $this->max_attempts,
            'is_free' => $this->is_free,
            'question_mode' => $this->question_mode,
            'status' => $this->status,
            'is_available' => $this->isAvailableNow(),
            'category' => new ExamCategoryResource($this->whenLoaded('category')),
            'syllabus' => new SyllabusResource($this->whenLoaded('syllabus')),
            'subjects' => SubjectResource::collection($this->whenLoaded('subjects')),
            'chapters' => ChapterResource::collection($this->whenLoaded('chapters')),
            'rules' => $this->whenLoaded('rules', fn () => $this->rules),
            'question_ids' => $this->when(
                $includeAdmin && $this->relationLoaded('fixedQuestions'),
                fn () => $this->fixedQuestions->pluck('id')->values()
            ),
            'fixed_questions' => $this->when(
                $includeAdmin && $this->relationLoaded('fixedQuestions'),
                fn () => $this->fixedQuestions->map(fn ($q) => [
                    'id' => $q->id,
                    'question_text' => $q->question_text,
                    'type' => $q->type,
                    'difficulty' => $q->difficulty,
                    'marks' => (float) ($q->pivot->marks ?? 0),
                    'sort_order' => $q->pivot->sort_order,
                ])
            ),
            'question_rules' => $this->whenLoaded('questionRules', fn () => $this->questionRules),
        ];
    }
}
