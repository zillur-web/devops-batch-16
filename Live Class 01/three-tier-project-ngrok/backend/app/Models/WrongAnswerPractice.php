<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WrongAnswerPractice extends Model
{
    protected $fillable = [
        'user_id',
        'question_id',
        'source_exam_result_id',
        'source_result_detail_id',
        'source_exam_attempt_id',
        'source_type',
        'question_text',
        'options_json',
        'correct_label',
        'explanation',
        'selected_label',
        'is_correct',
        'practiced_at',
    ];

    protected function casts(): array
    {
        return [
            'options_json' => 'array',
            'is_correct' => 'boolean',
            'practiced_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function sourceResult(): BelongsTo
    {
        return $this->belongsTo(ExamResult::class, 'source_exam_result_id');
    }

    public function sourceDetail(): BelongsTo
    {
        return $this->belongsTo(ResultDetail::class, 'source_result_detail_id');
    }
}
