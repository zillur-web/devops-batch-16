<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamQuestionRule extends Model
{
    protected $fillable = [
        'exam_id',
        'subject_id',
        'chapter_id',
        'topic_id',
        'difficulty',
        'question_count',
        'marks_per_question',
    ];

    protected function casts(): array
    {
        return [
            'marks_per_question' => 'decimal:2',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }
}
