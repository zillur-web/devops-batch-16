<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Syllabus */
class SyllabusResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'exam_category_id' => $this->exam_category_id,
            'name' => $this->name,
            'academic_year' => $this->academic_year,
            'description' => $this->description,
            'status' => $this->status,
            'category' => new ExamCategoryResource($this->whenLoaded('category')),
            'subjects' => SubjectResource::collection($this->whenLoaded('subjects')),
            'chapters' => ChapterResource::collection($this->whenLoaded('chapters')),
        ];
    }
}
