<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Question */
class QuestionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $includeAnswers = $request->user()?->can('manage_questions') ?? false;

        return [
            'id' => $this->id,
            'subject_id' => $this->subject_id,
            'type' => $this->type,
            'question_text' => $this->question_text,
            'explanation' => $this->when($includeAnswers, $this->explanation),
            'difficulty' => $this->difficulty,
            'default_marks' => (float) $this->default_marks,
            'status' => $this->status,
            'subject' => new SubjectResource($this->whenLoaded('subject')),
            'options' => $this->whenLoaded('options', function () use ($includeAnswers) {
                return $this->options->map(function ($option) use ($includeAnswers) {
                    return [
                        'id' => $option->id,
                        'label' => $option->label,
                        'option_text' => $option->option_text,
                        'sort_order' => $option->sort_order,
                        'is_correct' => $this->when($includeAnswers, $option->is_correct),
                    ];
                });
            }),
            'images' => $this->whenLoaded('images', fn () => $this->images->map(fn ($img) => [
                'id' => $img->id,
                'url' => $img->url,
                'alt' => $img->alt,
                'sort_order' => $img->sort_order,
            ])),
            'mappings' => $this->whenLoaded('syllabusMappings', fn () => $this->syllabusMappings->map(fn ($m) => [
                'id' => $m->id,
                'syllabus_id' => $m->syllabus_id,
                'subject_id' => $m->subject_id,
                'chapter_id' => $m->chapter_id,
                'topic_id' => $m->topic_id,
            ])),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
