<?php

namespace App\Services\Payment;

use App\Models\Package;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PackageService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?int $createdBy = null): Package
    {
        return DB::transaction(function () use ($data, $createdBy) {
            $package = Package::query()->create([
                'name' => $data['name'],
                'slug' => $data['slug'] ?? Package::uniqueSlug($data['name']),
                'description' => $data['description'] ?? null,
                'price' => $data['price'],
                'discount_amount' => $data['discount_amount'] ?? 0,
                'discount_percent' => $data['discount_percent'] ?? 0,
                'duration_days' => $data['duration_days'] ?? null,
                'access_type' => $data['access_type'] ?? 'exam_bundle',
                'max_attempts' => $data['max_attempts'] ?? null,
                'status' => $data['status'] ?? 'draft',
                'sort_order' => $data['sort_order'] ?? 0,
                'created_by' => $createdBy,
            ]);

            $package->exams()->sync($data['exam_ids'] ?? []);
            $package->syllabuses()->sync($data['syllabus_ids'] ?? []);

            return $package->fresh()->load(['exams', 'syllabuses']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Package $package, array $data): Package
    {
        return DB::transaction(function () use ($package, $data) {
            if (isset($data['name']) && blank($data['slug'] ?? null) && $data['name'] !== $package->name) {
                $data['slug'] = Package::uniqueSlug($data['name'], $package->id);
            }

            $package->update(collect($data)->only([
                'name', 'slug', 'description', 'price', 'discount_amount', 'discount_percent',
                'duration_days', 'access_type', 'max_attempts', 'status', 'sort_order',
            ])->all());

            if (array_key_exists('exam_ids', $data)) {
                $package->exams()->sync($data['exam_ids'] ?? []);
            }
            if (array_key_exists('syllabus_ids', $data)) {
                $package->syllabuses()->sync($data['syllabus_ids'] ?? []);
            }

            return $package->fresh()->load(['exams', 'syllabuses']);
        });
    }
}
