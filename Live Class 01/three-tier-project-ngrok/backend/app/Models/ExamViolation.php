<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamViolation extends Model
{
    protected $fillable = [
        'exam_attempt_id',
        'proctoring_event_id',
        'violation_type',
        'severity',
        'count_index',
        'action_taken',
        'notes',
    ];

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(ProctoringEvent::class, 'proctoring_event_id');
    }
}
