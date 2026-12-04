<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamResult extends Model
{
    protected $fillable = [
        'exam_attempt_id',
        'exam_id',
        'user_id',
        'total_questions',
        'correct_answers',
        'wrong_answers',
        'unanswered',
        'positive_marks',
        'negative_marks',
        'final_score',
        'percentage',
        'result_status',
        'submission_reason',
        'finalized_at',
    ];

    protected function casts(): array
    {
        return [
            'positive_marks' => 'decimal:2',
            'negative_marks' => 'decimal:2',
            'final_score' => 'decimal:2',
            'percentage' => 'decimal:2',
            'finalized_at' => 'datetime',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(ResultDetail::class);
    }
}
