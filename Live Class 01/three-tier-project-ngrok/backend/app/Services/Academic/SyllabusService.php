<?php

namespace App\Services\Academic;

use App\Models\Syllabus;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;

class SyllabusService
{
    public function __construct(
        private readonly AuditService $auditService
    ) {}

    public function create(array $data): Syllabus
    {
        return DB::transaction(function () use ($data) {
            $subjectIds = $data['subject_ids'] ?? [];
            unset($data['subject_ids']);

            $syllabus = Syllabus::query()->create($data);
            $this->syncSubjects($syllabus, $subjectIds);
            $this->auditService->log('syllabus.created', $syllabus, null, $syllabus->toArray());

            return $syllabus->load(['category', 'subjects']);
        });
    }

    public function update(Syllabus $syllabus, array $data): Syllabus
    {
        return DB::transaction(function () use ($syllabus, $data) {
            $old = $syllabus->load('subjects')->toArray();
            $subjectIds = $data['subject_ids'] ?? null;
            unset($data['subject_ids']);

            $syllabus->update($data);

            if (is_array($subjectIds)) {
                $this->syncSubjects($syllabus, $subjectIds);
            }

            $this->auditService->log('syllabus.updated', $syllabus, $old, $syllabus->fresh()->load('subjects')->toArray());

            return $syllabus->fresh()->load(['category', 'subjects']);
        });
    }

    public function delete(Syllabus $syllabus): void
    {
        DB::transaction(function () use ($syllabus) {
            $this->auditService->log('syllabus.deleted', $syllabus, $syllabus->toArray());
            $syllabus->delete();
        });
    }

    /**
     * @param  array<int, int|string>  $subjectIds
     */
    private function syncSubjects(Syllabus $syllabus, array $subjectIds): void
    {
        $sync = [];
        foreach (array_values($subjectIds) as $index => $subjectId) {
            $sync[(int) $subjectId] = ['sort_order' => $index];
        }
        $syllabus->subjects()->sync($sync);
    }
}
