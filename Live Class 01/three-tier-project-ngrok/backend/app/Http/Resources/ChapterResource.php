<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Chapter */
class ChapterResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'syllabus_id' => $this->syllabus_id,
            'subject_id' => $this->subject_id,
            'name' => $this->name,
            'sort_order' => $this->sort_order,
            'status' => $this->status,
            'subject' => new SubjectResource($this->whenLoaded('subject')),
            'syllabus' => new SyllabusResource($this->whenLoaded('syllabus')),
            'topics' => TopicResource::collection($this->whenLoaded('topics')),
        ];
    }
}
