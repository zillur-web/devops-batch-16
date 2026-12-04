<?php

namespace App\Services\Question;

use App\Models\Question;
use App\Models\Subject;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\IOFactory;

class QuestionImportService
{
    public function __construct(
        private readonly QuestionService $questionService
    ) {}

    /**
     * Expected columns (header aliases supported).
     *
     * @return array{rows: array<int, array<string, mixed>>, headers: array<int, string>}
     */
    public function parse(UploadedFile $file): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();
        $raw = $sheet->toArray(null, true, true, false);

        if ($raw === []) {
            return ['headers' => [], 'rows' => []];
        }

        $headers = array_map(fn ($h) => $this->normalizeHeader((string) $h), array_shift($raw));
        $rows = [];

        foreach ($raw as $index => $line) {
            if ($this->rowIsEmpty($line)) {
                continue;
            }

            $assoc = [];
            foreach ($headers as $col => $header) {
                if ($header === '') {
                    continue;
                }
                $assoc[$header] = $line[$col] ?? null;
            }
            $assoc['_row'] = $index + 2; // spreadsheet row number (header = 1)
            $rows[] = $assoc;
        }

        return ['headers' => array_values(array_filter($headers)), 'rows' => $rows];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<string, string>  $mapping  canonical => source header
     * @return array{valid: array<int, array>, errors: array<int, array>, duplicates: array<int, array>}
     */
    public function preview(array $rows, array $mapping = []): array
    {
        $valid = [];
        $errors = [];
        $duplicates = [];
        $seenHashes = [];

        foreach ($rows as $row) {
            $normalized = $this->mapRow($row, $mapping);
            $rowNumber = (int) ($row['_row'] ?? 0);

            $validator = Validator::make($normalized, [
                'question_text' => ['required', 'string'],
                'type' => ['nullable', Rule::in(['text', 'math', 'image'])],
                'difficulty' => ['nullable', Rule::in(['easy', 'medium', 'hard'])],
                'default_marks' => ['nullable', 'numeric', 'min:0.25', 'max:100'],
                'subject_code' => ['nullable', 'string'],
                'option_a' => ['required', 'string'],
                'option_b' => ['required', 'string'],
                'option_c' => ['nullable', 'string'],
                'option_d' => ['nullable', 'string'],
                'correct_answer' => ['required', Rule::in(['A', 'B', 'C', 'D', 'a', 'b', 'c', 'd'])],
                'explanation' => ['nullable', 'string'],
                'status' => ['nullable', Rule::in(['active', 'inactive', 'draft'])],
            ]);

            if ($validator->fails()) {
                $errors[] = [
                    'row' => $rowNumber,
                    'messages' => $validator->errors()->all(),
                    'data' => $normalized,
                ];

                continue;
            }

            $payload = $this->toQuestionPayload($normalized);
            $hash = Question::makeContentHash(
                $payload['question_text'],
                collect($payload['options'])->pluck('option_text')->all()
            );

            $existingId = Question::query()->where('content_hash', $hash)->value('id');
            if ($existingId || isset($seenHashes[$hash])) {
                $duplicates[] = [
                    'row' => $rowNumber,
                    'existing_question_id' => $existingId,
                    'message' => $existingId
                        ? "Duplicate of existing question #{$existingId}"
                        : 'Duplicate of another row in this file',
                    'data' => $normalized,
                ];

                continue;
            }

            $seenHashes[$hash] = true;
            $valid[] = [
                'row' => $rowNumber,
                'hash' => $hash,
                'payload' => $payload,
                'data' => $normalized,
            ];
        }

        return compact('valid', 'errors', 'duplicates');
    }

    /**
     * @param  array<int, array{payload: array}>  $validRows
     * @return array{imported: int, failed: array<int, array>}
     */
    public function import(array $validRows, ?int $userId = null): array
    {
        $imported = 0;
        $failed = [];

        DB::transaction(function () use ($validRows, $userId, &$imported, &$failed) {
            foreach ($validRows as $row) {
                try {
                    $this->questionService->create($row['payload'], $userId);
                    $imported++;
                } catch (\Throwable $e) {
                    $failed[] = [
                        'row' => $row['row'] ?? null,
                        'message' => $e->getMessage(),
                    ];
                }
            }
        });

        return compact('imported', 'failed');
    }

    /**
     * @return array<string, string>
     */
    public function suggestedMapping(array $headers): array
    {
        $canonical = [
            'question_text', 'type', 'difficulty', 'default_marks', 'subject_code',
            'option_a', 'option_b', 'option_c', 'option_d', 'correct_answer',
            'explanation', 'status',
        ];

        $map = [];
        foreach ($canonical as $field) {
            foreach ($headers as $header) {
                if ($this->normalizeHeader($header) === $field) {
                    $map[$field] = $header;
                    break;
                }
            }
        }

        return $map;
    }

    private function normalizeHeader(string $header): string
    {
        $header = strtolower(trim($header));
        $header = str_replace([' ', '-'], '_', $header);

        return match ($header) {
            'question', 'question_text', 'q', 'stem' => 'question_text',
            'option_a', 'a', 'opt_a' => 'option_a',
            'option_b', 'b', 'opt_b' => 'option_b',
            'option_c', 'c', 'opt_c' => 'option_c',
            'option_d', 'd', 'opt_d' => 'option_d',
            'correct', 'answer', 'correct_option', 'correct_answer' => 'correct_answer',
            'marks', 'mark', 'default_marks' => 'default_marks',
            'subject', 'subject_code', 'code' => 'subject_code',
            'explain', 'explanation' => 'explanation',
            default => $header,
        };
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, string>  $mapping
     * @return array<string, mixed>
     */
    private function mapRow(array $row, array $mapping): array
    {
        if ($mapping === []) {
            return $row;
        }

        $out = ['_row' => $row['_row'] ?? null];
        foreach ($mapping as $canonical => $sourceHeader) {
            $normalizedSource = $this->normalizeHeader((string) $sourceHeader);
            $out[$canonical] = $row[$normalizedSource] ?? $row[$sourceHeader] ?? null;
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function toQuestionPayload(array $row): array
    {
        $correct = strtoupper((string) $row['correct_answer']);
        $options = [];
        foreach (['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d'] as $label => $key) {
            $text = trim((string) ($row[$key] ?? ''));
            if ($text === '') {
                continue;
            }
            $options[] = [
                'label' => $label,
                'option_text' => $text,
                'is_correct' => $label === $correct,
                'sort_order' => ord($label) - 65,
            ];
        }

        $subjectId = null;
        if (! empty($row['subject_code'])) {
            $subjectId = Subject::query()
                ->where('code', $row['subject_code'])
                ->value('id');
        }

        return [
            'subject_id' => $subjectId,
            'type' => $row['type'] ?: 'text',
            'question_text' => trim((string) $row['question_text']),
            'explanation' => $row['explanation'] ?? null,
            'difficulty' => $row['difficulty'] ?: 'medium',
            'default_marks' => $row['default_marks'] ?: 1,
            'status' => $row['status'] ?: 'active',
            'options' => $options,
            'mappings' => $subjectId ? [['subject_id' => $subjectId]] : [],
        ];
    }

    private function rowIsEmpty(array $line): bool
    {
        return collect($line)->filter(fn ($v) => trim((string) $v) !== '')->isEmpty();
    }
}
