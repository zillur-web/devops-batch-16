<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResultDetail extends Model
{
    protected $fillable = [
        'exam_result_id',
        'attempt_question_id',
        'selected_label',
        'correct_label',
        'is_correct',
        'is_unanswered',
        'marks_awarded',
        'question_text',
        'options_json',
        'explanation',
    ];

    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
            'is_unanswered' => 'boolean',
            'marks_awarded' => 'decimal:2',
            'options_json' => 'array',
        ];
    }

    public function result(): BelongsTo
    {
        return $this->belongsTo(ExamResult::class, 'exam_result_id');
    }

    public function attemptQuestion(): BelongsTo
    {
        return $this->belongsTo(AttemptQuestion::class, 'attempt_question_id');
    }
}
