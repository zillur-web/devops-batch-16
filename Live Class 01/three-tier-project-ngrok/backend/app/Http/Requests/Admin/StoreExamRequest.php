<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create_exams') ?? false;
    }

    protected function prepareForValidation(): void
    {
        foreach (['rules', 'subject_ids', 'chapter_ids', 'question_ids', 'question_marks', 'question_rules'] as $key) {
            $value = $this->input($key);
            if (is_string($value)) {
                $decoded = json_decode($value, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $this->merge([$key => $decoded]);
                }
            }
        }

        if ($this->has('is_free')) {
            $this->merge(['is_free' => filter_var($this->input('is_free'), FILTER_VALIDATE_BOOLEAN)]);
        }
    }

    public function rules(): array
    {
        return array_merge($this->examRules(), $this->relationRules());
    }

    protected function examRules(): array
    {
        return [
            'exam_category_id' => ['nullable', 'exists:exam_categories,id'],
            'syllabus_id' => ['nullable', 'exists:syllabuses,id'],
            'name' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:220', 'unique:exams,slug'],
            'description' => ['nullable', 'string'],
            'pass_marks' => ['nullable', 'numeric', 'min:0'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'max_attempts' => ['required', 'integer', 'min:1', 'max:50'],
            'is_free' => ['required', 'boolean'],
            'question_mode' => ['required', Rule::in(['fixed', 'random'])],
            'status' => ['required', Rule::in(['draft', 'scheduled', 'published', 'closed', 'archived'])],
        ];
    }

    protected function relationRules(): array
    {
        return [
            'subject_ids' => ['nullable', 'array'],
            'subject_ids.*' => ['integer', 'exists:subjects,id'],
            'chapter_ids' => ['nullable', 'array'],
            'chapter_ids.*' => ['integer', 'exists:chapters,id'],
            'question_ids' => ['nullable', 'array'],
            'question_ids.*' => ['integer', 'exists:questions,id'],
            'question_marks' => ['nullable', 'array'],
            'question_rules' => ['nullable', 'array'],
            'question_rules.*.subject_id' => ['nullable', 'exists:subjects,id'],
            'question_rules.*.chapter_id' => ['nullable', 'exists:chapters,id'],
            'question_rules.*.topic_id' => ['nullable', 'exists:topics,id'],
            'question_rules.*.difficulty' => ['nullable', Rule::in(['easy', 'medium', 'hard'])],
            'question_rules.*.question_count' => ['required_with:question_rules', 'integer', 'min:1'],
            'question_rules.*.marks_per_question' => ['nullable', 'numeric', 'min:0.25'],
            'rules' => ['nullable', 'array'],
            'rules.negative_marking' => ['nullable', 'boolean'],
            'rules.negative_marks' => ['nullable', 'numeric', 'min:0'],
            'rules.marks_per_correct' => ['nullable', 'numeric', 'min:0.25'],
            'rules.unanswered_marks' => ['nullable', 'numeric'],
            'rules.pass_marks' => ['nullable', 'numeric', 'min:0'],
            'rules.shuffle_questions' => ['nullable', 'boolean'],
            'rules.shuffle_options' => ['nullable', 'boolean'],
            'rules.allow_previous_navigation' => ['nullable', 'boolean'],
            'rules.allow_question_review' => ['nullable', 'boolean'],
            'rules.allow_answer_modification' => ['nullable', 'boolean'],
            'rules.allow_bookmarking' => ['nullable', 'boolean'],
            'rules.auto_save_answers' => ['nullable', 'boolean'],
            'rules.duration_minutes' => ['nullable', 'integer', 'min:1'],
            'rules.server_controlled_countdown' => ['nullable', 'boolean'],
            'rules.auto_submit_on_expiry' => ['nullable', 'boolean'],
            'rules.submission_grace_seconds' => ['nullable', 'integer', 'min:0', 'max:120'],
            'rules.max_attempts' => ['nullable', 'integer', 'min:1'],
            'rules.reattempt_allowed' => ['nullable', 'boolean'],
            'rules.restrict_before_start' => ['nullable', 'boolean'],
            'rules.restrict_after_end' => ['nullable', 'boolean'],
            'rules.allow_manual_submit' => ['nullable', 'boolean'],
            'rules.allow_auto_submit' => ['nullable', 'boolean'],
            'rules.auto_submit_on_violation' => ['nullable', 'boolean'],
            'rules.violation_policy' => ['nullable', Rule::in([
                'log_only', 'warning', 'warning_after_first', 'auto_submit_immediately', 'auto_submit_after_max',
            ])],
            'rules.max_violations' => ['nullable', 'integer', 'min:1', 'max:50'],
            'rules.focus_loss_grace_seconds' => ['nullable', 'integer', 'min:0', 'max:60'],
            'rules.require_camera' => ['nullable', 'boolean'],
            'rules.require_microphone' => ['nullable', 'boolean'],
            'rules.require_fullscreen' => ['nullable', 'boolean'],
        ];
    }
}
