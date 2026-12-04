<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\AttemptQuestion */
class AttemptQuestionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $includeAnswers = (bool) ($this->additional['include_answers'] ?? false);

        return [
            'id' => $this->id,
            'sort_order' => $this->sort_order,
            'question_type' => $this->question_type,
            'question_text' => $this->question_text,
            'difficulty' => $this->difficulty,
            'marks' => (float) $this->marks,
            'is_bookmarked' => $this->is_bookmarked,
            'options' => collect($this->options_json)->map(fn ($opt) => [
                'label' => $opt['label'],
                'text' => $opt['text'],
            ])->values(),
            'correct_label' => $this->when($includeAnswers, $this->correct_label),
            'explanation' => $this->when($includeAnswers, $this->explanation),
            'selected_label' => $this->when(
                $this->relationLoaded('answer'),
                fn () => $this->answer?->selected_label
            ),
        ];
    }
}
