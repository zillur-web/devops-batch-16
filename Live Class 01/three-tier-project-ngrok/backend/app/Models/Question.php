<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Question extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'subject_id',
        'created_by',
        'type',
        'question_text',
        'explanation',
        'difficulty',
        'default_marks',
        'content_hash',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'default_marks' => 'decimal:2',
        ];
    }

    public static function makeContentHash(string $questionText, array $optionTexts = []): string
    {
        $normalized = Str::lower(preg_replace('/\s+/', ' ', trim($questionText)) ?? '');
        $options = collect($optionTexts)
            ->map(fn ($text) => Str::lower(preg_replace('/\s+/', ' ', trim((string) $text)) ?? ''))
            ->sort()
            ->values()
            ->implode('|');

        return hash('sha256', $normalized.'||'.$options);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('sort_order');
    }

    public function images(): HasMany
    {
        return $this->hasMany(QuestionImage::class)->orderBy('sort_order');
    }

    public function syllabusMappings(): HasMany
    {
        return $this->hasMany(QuestionSyllabus::class);
    }

    public function correctOption(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->where('is_correct', true);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }
}
