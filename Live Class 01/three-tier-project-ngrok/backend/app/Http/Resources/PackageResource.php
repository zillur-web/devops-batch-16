<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Package */
class PackageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'price' => (float) $this->price,
            'discount_amount' => (float) $this->discount_amount,
            'discount_percent' => (float) $this->discount_percent,
            'payable_amount' => $this->payableAmount(),
            'duration_days' => $this->duration_days,
            'access_type' => $this->access_type,
            'max_attempts' => $this->max_attempts,
            'status' => $this->status,
            'sort_order' => $this->sort_order,
            'exams' => $this->whenLoaded('exams', fn () => $this->exams->map(fn ($e) => [
                'id' => $e->id,
                'name' => $e->name,
                'slug' => $e->slug,
                'is_free' => $e->is_free,
                'duration_minutes' => $e->duration_minutes,
                'total_questions' => $e->total_questions,
            ])->values()),
            'syllabuses' => $this->whenLoaded('syllabuses', fn () => $this->syllabuses->map(fn ($s) => [
                'id' => $s->id,
                'name' => $s->name,
            ])->values()),
            'exam_ids' => $this->when(
                $this->relationLoaded('exams'),
                fn () => $this->exams->pluck('id')->values()
            ),
            'syllabus_ids' => $this->when(
                $this->relationLoaded('syllabuses'),
                fn () => $this->syllabuses->pluck('id')->values()
            ),
        ];
    }
}
