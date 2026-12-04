<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamRule extends Model
{
    protected $fillable = [
        'exam_id',
        'negative_marking',
        'negative_marks',
        'marks_per_correct',
        'unanswered_marks',
        'pass_marks',
        'maximum_score',
        'shuffle_questions',
        'shuffle_options',
        'allow_previous_navigation',
        'allow_question_review',
        'allow_answer_modification',
        'allow_bookmarking',
        'auto_save_answers',
        'duration_minutes',
        'server_controlled_countdown',
        'auto_submit_on_expiry',
        'submission_grace_seconds',
        'max_attempts',
        'reattempt_allowed',
        'restrict_before_start',
        'restrict_after_end',
        'allow_manual_submit',
        'allow_auto_submit',
        'auto_submit_on_violation',
        'violation_policy',
        'max_violations',
        'focus_loss_grace_seconds',
        'require_camera',
        'require_microphone',
        'require_fullscreen',
    ];

    protected function casts(): array
    {
        return [
            'negative_marking' => 'boolean',
            'negative_marks' => 'decimal:2',
            'marks_per_correct' => 'decimal:2',
            'unanswered_marks' => 'decimal:2',
            'pass_marks' => 'decimal:2',
            'maximum_score' => 'decimal:2',
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
            'allow_previous_navigation' => 'boolean',
            'allow_question_review' => 'boolean',
            'allow_answer_modification' => 'boolean',
            'allow_bookmarking' => 'boolean',
            'auto_save_answers' => 'boolean',
            'server_controlled_countdown' => 'boolean',
            'auto_submit_on_expiry' => 'boolean',
            'reattempt_allowed' => 'boolean',
            'restrict_before_start' => 'boolean',
            'restrict_after_end' => 'boolean',
            'allow_manual_submit' => 'boolean',
            'allow_auto_submit' => 'boolean',
            'auto_submit_on_violation' => 'boolean',
            'require_camera' => 'boolean',
            'require_microphone' => 'boolean',
            'require_fullscreen' => 'boolean',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public static function defaults(): array
    {
        return [
            'negative_marking' => false,
            'negative_marks' => 0,
            'marks_per_correct' => 1,
            'unanswered_marks' => 0,
            'shuffle_questions' => true,
            'shuffle_options' => true,
            'allow_previous_navigation' => true,
            'allow_question_review' => true,
            'allow_answer_modification' => true,
            'allow_bookmarking' => true,
            'auto_save_answers' => true,
            'server_controlled_countdown' => true,
            'auto_submit_on_expiry' => true,
            'submission_grace_seconds' => 5,
            'reattempt_allowed' => true,
            'restrict_before_start' => true,
            'restrict_after_end' => true,
            'allow_manual_submit' => true,
            'allow_auto_submit' => true,
            'auto_submit_on_violation' => false,
            'violation_policy' => 'warning',
            'max_violations' => 3,
            'focus_loss_grace_seconds' => 3,
            'require_camera' => false,
            'require_microphone' => false,
            'require_fullscreen' => false,
        ];
    }
}
