<?php

namespace App\Services\Academic;

use App\Models\Topic;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;

class TopicService
{
    public function __construct(
        private readonly AuditService $auditService
    ) {}

    public function create(array $data): Topic
    {
        return DB::transaction(function () use ($data) {
            $topic = Topic::query()->create($data);
            $this->auditService->log('topic.created', $topic, null, $topic->toArray());

            return $topic->load('chapter.subject');
        });
    }

    public function update(Topic $topic, array $data): Topic
    {
        return DB::transaction(function () use ($topic, $data) {
            $old = $topic->toArray();
            $topic->update($data);
            $this->auditService->log('topic.updated', $topic, $old, $topic->fresh()->toArray());

            return $topic->fresh()->load('chapter.subject');
        });
    }

    public function delete(Topic $topic): void
    {
        DB::transaction(function () use ($topic) {
            $this->auditService->log('topic.deleted', $topic, $topic->toArray());
            $topic->delete();
        });
    }
}
