<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProctoringSession extends Model
{
    protected $fillable = [
        'exam_attempt_id',
        'camera_status',
        'microphone_status',
        'fullscreen_active',
        'preflight_passed',
        'started_at',
        'ended_at',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'fullscreen_active' => 'boolean',
            'preflight_passed' => 'boolean',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(ProctoringEvent::class);
    }
}
