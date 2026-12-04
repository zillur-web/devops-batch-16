<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage_questions') ?? false;
    }

    protected function prepareForValidation(): void
    {
        foreach (['options', 'mappings'] as $key) {
            $value = $this->input($key);
            if (is_string($value)) {
                $decoded = json_decode($value, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $this->merge([$key => $decoded]);
                }
            }
        }

        if ($this->input('subject_id') === '' || $this->input('subject_id') === null) {
            $this->merge(['subject_id' => null]);
        }
    }

    public function rules(): array
    {
        return [
            'subject_id' => ['nullable', 'exists:subjects,id'],
            'type' => ['required', Rule::in(['text', 'math', 'image'])],
            'question_text' => ['required', 'string'],
            'explanation' => ['nullable', 'string'],
            'difficulty' => ['required', Rule::in(['easy', 'medium', 'hard'])],
            'default_marks' => ['required', 'numeric', 'min:0.25', 'max:100'],
            'status' => ['required', Rule::in(['active', 'inactive', 'draft'])],
            'options' => ['required', 'array', 'min:2', 'max:4'],
            'options.*.label' => ['nullable', 'string', 'size:1'],
            'options.*.option_text' => ['required', 'string'],
            'options.*.is_correct' => ['nullable'],
            'options.*.sort_order' => ['nullable', 'integer', 'min:0'],
            'mappings' => ['nullable', 'array'],
            'mappings.*.syllabus_id' => ['nullable', 'exists:syllabuses,id'],
            'mappings.*.subject_id' => ['nullable', 'exists:subjects,id'],
            'mappings.*.chapter_id' => ['nullable', 'exists:chapters,id'],
            'mappings.*.topic_id' => ['nullable', 'exists:topics,id'],
            'images' => ['nullable', 'array'],
            'images.*' => ['image', 'max:4096'],
            'delete_image_ids' => ['nullable', 'array'],
            'delete_image_ids.*' => ['integer'],
        ];
    }
}
