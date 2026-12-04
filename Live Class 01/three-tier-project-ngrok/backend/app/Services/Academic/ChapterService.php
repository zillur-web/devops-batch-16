<?php

namespace App\Services\Academic;

use App\Models\Chapter;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChapterService
{
    public function __construct(
        private readonly AuditService $auditService
    ) {}

    public function create(array $data): Chapter
    {
        return DB::transaction(function () use ($data) {
            $this->assertSubjectBelongsToSyllabus((int) $data['syllabus_id'], (int) $data['subject_id']);

            $chapter = Chapter::query()->create($data);
            $this->auditService->log('chapter.created', $chapter, null, $chapter->toArray());

            return $chapter->load(['syllabus', 'subject']);
        });
    }

    public function update(Chapter $chapter, array $data): Chapter
    {
        return DB::transaction(function () use ($chapter, $data) {
            $syllabusId = (int) ($data['syllabus_id'] ?? $chapter->syllabus_id);
            $subjectId = (int) ($data['subject_id'] ?? $chapter->subject_id);
            $this->assertSubjectBelongsToSyllabus($syllabusId, $subjectId);

            $old = $chapter->toArray();
            $chapter->update($data);
            $this->auditService->log('chapter.updated', $chapter, $old, $chapter->fresh()->toArray());

            return $chapter->fresh()->load(['syllabus', 'subject']);
        });
    }

    public function delete(Chapter $chapter): void
    {
        DB::transaction(function () use ($chapter) {
            $this->auditService->log('chapter.deleted', $chapter, $chapter->toArray());
            $chapter->delete();
        });
    }

    private function assertSubjectBelongsToSyllabus(int $syllabusId, int $subjectId): void
    {
        $exists = DB::table('syllabus_subject')
            ->where('syllabus_id', $syllabusId)
            ->where('subject_id', $subjectId)
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages([
                'subject_id' => ['Selected subject is not attached to this syllabus.'],
            ]);
        }
    }
}
