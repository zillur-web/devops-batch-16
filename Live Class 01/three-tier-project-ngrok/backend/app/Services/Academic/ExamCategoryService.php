<?php

namespace App\Services\Academic;

use App\Models\ExamCategory;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;

class ExamCategoryService
{
    public function __construct(
        private readonly AuditService $auditService
    ) {}

    public function create(array $data): ExamCategory
    {
        return DB::transaction(function () use ($data) {
            $category = ExamCategory::query()->create($data);
            $this->auditService->log('exam_category.created', $category, null, $category->toArray());

            return $category;
        });
    }

    public function update(ExamCategory $category, array $data): ExamCategory
    {
        return DB::transaction(function () use ($category, $data) {
            $old = $category->toArray();
            $category->update($data);
            $this->auditService->log('exam_category.updated', $category, $old, $category->fresh()->toArray());

            return $category->fresh();
        });
    }

    public function delete(ExamCategory $category): void
    {
        DB::transaction(function () use ($category) {
            $this->auditService->log('exam_category.deleted', $category, $category->toArray());
            $category->delete();
        });
    }
}
