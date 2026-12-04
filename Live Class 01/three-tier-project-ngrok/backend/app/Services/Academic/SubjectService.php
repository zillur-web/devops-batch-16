<?php

namespace App\Services\Academic;

use App\Models\Subject;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;

class SubjectService
{
    public function __construct(
        private readonly AuditService $auditService
    ) {}

    public function create(array $data): Subject
    {
        return DB::transaction(function () use ($data) {
            $subject = Subject::query()->create($data);
            $this->auditService->log('subject.created', $subject, null, $subject->toArray());

            return $subject->load('category');
        });
    }

    public function update(Subject $subject, array $data): Subject
    {
        return DB::transaction(function () use ($subject, $data) {
            $old = $subject->toArray();
            $subject->update($data);
            $this->auditService->log('subject.updated', $subject, $old, $subject->fresh()->toArray());

            return $subject->fresh()->load('category');
        });
    }

    public function delete(Subject $subject): void
    {
        DB::transaction(function () use ($subject) {
            $this->auditService->log('subject.deleted', $subject, $subject->toArray());
            $subject->delete();
        });
    }
}
