<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage_subjects') ?? false;
    }

    public function rules(): array
    {
        $subject = $this->route('subject');
        $categoryId = $this->input('exam_category_id', $subject?->exam_category_id);

        return [
            'exam_category_id' => ['required', 'exists:exam_categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('subjects', 'code')
                    ->where(fn ($q) => $q->where('exam_category_id', $categoryId))
                    ->ignore($subject?->id),
            ],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }
}
