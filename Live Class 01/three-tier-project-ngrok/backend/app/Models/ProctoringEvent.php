<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ProctoringEvent extends Model
{
    protected $fillable = [
        'exam_attempt_id',
        'proctoring_session_id',
        'event_type',
        'details',
        'is_violation',
        'action_taken',
        'client_occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'details' => 'array',
            'is_violation' => 'boolean',
            'client_occurred_at' => 'datetime',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ProctoringSession::class, 'proctoring_session_id');
    }

    public function violation(): HasOne
    {
        return $this->hasOne(ExamViolation::class);
    }
}
