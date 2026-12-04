<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSyllabusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage_syllabus') ?? false;
    }

    public function rules(): array
    {
        return [
            'exam_category_id' => ['required', 'exists:exam_categories,id'],
            'name' => ['required', 'string', 'max:200'],
            'academic_year' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'subject_ids' => ['required', 'array', 'min:1'],
            'subject_ids.*' => [
                'integer',
                Rule::exists('subjects', 'id')->where(fn ($q) => $q->where('exam_category_id', $this->input('exam_category_id'))),
            ],
        ];
    }
}
