<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class UpdateExamRequest extends StoreExamRequest
{
    public function rules(): array
    {
        $exam = $this->route('exam');
        $rules = parent::rules();
        $rules['slug'] = ['nullable', 'string', 'max:220', Rule::unique('exams', 'slug')->ignore($exam?->id)];

        return $rules;
    }
}
