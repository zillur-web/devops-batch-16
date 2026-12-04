<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage_subjects') ?? false;
    }

    public function rules(): array
    {
        return [
            'exam_category_id' => ['required', 'exists:exam_categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('subjects', 'code')->where(fn ($q) => $q->where('exam_category_id', $this->input('exam_category_id'))),
            ],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }
}
