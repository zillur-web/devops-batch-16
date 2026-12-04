<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Package extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price',
        'discount_amount',
        'discount_percent',
        'duration_days',
        'access_type',
        'max_attempts',
        'status',
        'sort_order',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'discount_percent' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Package $package) {
            if (blank($package->slug)) {
                $package->slug = static::uniqueSlug($package->name);
            }
        });
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'package';
        $slug = $base;
        $i = 1;

        while (
            static::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId, fn (Builder $q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function payableAmount(): float
    {
        $price = (float) $this->price;
        $afterAmount = max(0, $price - (float) $this->discount_amount);
        $percent = (float) $this->discount_percent;
        if ($percent > 0) {
            $afterAmount = $afterAmount * (1 - ($percent / 100));
        }

        return round(max(0, $afterAmount), 2);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function exams(): BelongsToMany
    {
        return $this->belongsToMany(Exam::class, 'package_exams')->withTimestamps();
    }

    public function syllabuses(): BelongsToMany
    {
        return $this->belongsToMany(Syllabus::class, 'package_syllabuses')->withTimestamps();
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(PackagePurchase::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }
}
