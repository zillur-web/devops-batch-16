<?php

namespace App\Services\Question;

use App\Models\Question;
use App\Models\QuestionImage;
use App\Services\AuditService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class QuestionService
{
    public function __construct(
        private readonly AuditService $auditService
    ) {}

    public function create(array $data, ?int $userId = null): Question
    {
        return DB::transaction(function () use ($data, $userId) {
            $options = $this->normalizeOptions($data['options'] ?? []);
            $mappings = $data['mappings'] ?? [];
            $images = $data['images'] ?? [];
            unset($data['options'], $data['mappings'], $data['images']);

            $data['created_by'] = $userId;
            $data['content_hash'] = Question::makeContentHash(
                $data['question_text'],
                collect($options)->pluck('option_text')->all()
            );

            $this->assertNoDuplicate($data['content_hash']);

            $question = Question::query()->create($data);
            $this->syncOptions($question, $options);
            $this->syncMappings($question, $mappings);
            $this->syncImages($question, $images);

            $this->auditService->log('question.created', $question, null, [
                'id' => $question->id,
                'type' => $question->type,
            ]);

            return $question->fresh()->load(['options', 'images', 'syllabusMappings', 'subject']);
        });
    }

    public function update(Question $question, array $data): Question
    {
        return DB::transaction(function () use ($question, $data) {
            $old = $question->load(['options', 'syllabusMappings'])->toArray();
            $options = isset($data['options']) ? $this->normalizeOptions($data['options']) : null;
            $mappings = $data['mappings'] ?? null;
            $images = $data['images'] ?? null;
            unset($data['options'], $data['mappings'], $data['images']);

            if ($options !== null) {
                $data['content_hash'] = Question::makeContentHash(
                    $data['question_text'] ?? $question->question_text,
                    collect($options)->pluck('option_text')->all()
                );
                $this->assertNoDuplicate($data['content_hash'], $question->id);
            } elseif (isset($data['question_text'])) {
                $data['content_hash'] = Question::makeContentHash(
                    $data['question_text'],
                    $question->options()->pluck('option_text')->all()
                );
                $this->assertNoDuplicate($data['content_hash'], $question->id);
            }

            $question->update($data);

            if ($options !== null) {
                $this->syncOptions($question, $options);
            }
            if (is_array($mappings)) {
                $this->syncMappings($question, $mappings);
            }
            if (is_array($images)) {
                $this->syncImages($question, $images);
            }

            $this->auditService->log('question.updated', $question, $old, [
                'id' => $question->id,
                'type' => $question->type,
            ]);

            return $question->fresh()->load(['options', 'images', 'syllabusMappings', 'subject']);
        });
    }

    public function delete(Question $question): void
    {
        DB::transaction(function () use ($question) {
            foreach ($question->images as $image) {
                Storage::disk('public')->delete($image->path);
            }
            $this->auditService->log('question.deleted', $question, $question->toArray());
            $question->delete();
        });
    }

    /**
     * @param  array<int, array{label?: string, option_text: string, is_correct?: bool|int|string, sort_order?: int}>  $options
     * @return array<int, array{label: string, option_text: string, is_correct: bool, sort_order: int}>
     */
    public function normalizeOptions(array $options): array
    {
        $labels = ['A', 'B', 'C', 'D'];
        $normalized = [];
        $correctCount = 0;

        foreach (array_values($options) as $index => $option) {
            if ($index >= 4) {
                break;
            }

            $isCorrect = filter_var($option['is_correct'] ?? false, FILTER_VALIDATE_BOOLEAN);
            if ($isCorrect) {
                $correctCount++;
            }

            $normalized[] = [
                'label' => strtoupper((string) ($option['label'] ?? $labels[$index])),
                'option_text' => trim((string) ($option['option_text'] ?? '')),
                'is_correct' => $isCorrect,
                'sort_order' => (int) ($option['sort_order'] ?? $index),
            ];
        }

        if (count($normalized) < 2) {
            throw ValidationException::withMessages([
                'options' => ['At least two options are required.'],
            ]);
        }

        foreach ($normalized as $option) {
            if ($option['option_text'] === '') {
                throw ValidationException::withMessages([
                    'options' => ['All provided options must have text.'],
                ]);
            }
        }

        if ($correctCount !== 1) {
            throw ValidationException::withMessages([
                'options' => ['Exactly one correct option is required.'],
            ]);
        }

        return $normalized;
    }

    /**
     * @param  array<int, array{label: string, option_text: string, is_correct: bool, sort_order: int}>  $options
     */
    private function syncOptions(Question $question, array $options): void
    {
        $question->options()->delete();
        foreach ($options as $option) {
            $question->options()->create($option);
        }
    }

    /**
     * @param  array<int, array{syllabus_id?: int|null, subject_id?: int|null, chapter_id?: int|null, topic_id?: int|null}>  $mappings
     */
    private function syncMappings(Question $question, array $mappings): void
    {
        $question->syllabusMappings()->delete();

        $unique = [];
        foreach ($mappings as $mapping) {
            $row = [
                'syllabus_id' => $mapping['syllabus_id'] ?? null,
                'subject_id' => $mapping['subject_id'] ?? null,
                'chapter_id' => $mapping['chapter_id'] ?? null,
                'topic_id' => $mapping['topic_id'] ?? null,
            ];

            if (! array_filter($row)) {
                continue;
            }

            $key = implode(':', array_map(fn ($v) => $v ?? 'null', $row));
            if (isset($unique[$key])) {
                continue;
            }
            $unique[$key] = true;

            $question->syllabusMappings()->create($row);
        }
    }

    /**
     * @param  array<int, UploadedFile|array{path?: string, alt?: string|null, sort_order?: int, delete?: bool}>  $images
     */
    private function syncImages(Question $question, array $images): void
    {
        foreach ($images as $index => $image) {
            if ($image instanceof UploadedFile) {
                $path = $image->store('questions/'.$question->id, 'public');
                $question->images()->create([
                    'path' => $path,
                    'alt' => null,
                    'sort_order' => $index,
                ]);

                continue;
            }

            if (is_array($image) && ! empty($image['delete']) && ! empty($image['id'])) {
                $existing = QuestionImage::query()
                    ->where('question_id', $question->id)
                    ->where('id', $image['id'])
                    ->first();
                if ($existing) {
                    Storage::disk('public')->delete($existing->path);
                    $existing->delete();
                }
            }
        }
    }

    private function assertNoDuplicate(string $hash, ?int $ignoreId = null): void
    {
        $exists = Question::query()
            ->where('content_hash', $hash)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'question_text' => ['A similar question already exists in the question bank.'],
            ]);
        }
    }
}
