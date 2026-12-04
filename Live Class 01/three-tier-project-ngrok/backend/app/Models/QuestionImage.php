<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class QuestionImage extends Model
{
    protected $fillable = [
        'question_id',
        'path',
        'alt',
        'sort_order',
    ];

    protected $appends = ['url'];

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function getUrlAttribute(): ?string
    {
        return $this->path ? Storage::disk('public')->url($this->path) : null;
    }
}
