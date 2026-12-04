<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AttemptQuestion extends Model
{
    protected $fillable = [
        'exam_attempt_id',
        'question_id',
        'sort_order',
        'question_type',
        'question_text',
        'options_json',
        'correct_label',
        'marks',
        'difficulty',
        'explanation',
        'is_bookmarked',
    ];

    protected function casts(): array
    {
        return [
            'options_json' => 'array',
            'marks' => 'decimal:2',
            'is_bookmarked' => 'boolean',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function answer(): HasOne
    {
        return $this->hasOne(StudentAnswer::class);
    }
}
