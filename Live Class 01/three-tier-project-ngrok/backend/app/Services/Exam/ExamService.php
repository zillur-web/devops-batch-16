<?php

namespace App\Services\Exam;

use App\Models\Exam;
use App\Models\ExamRule;
use App\Models\Question;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExamService
{
    public function __construct(
        private readonly AuditService $auditService
    ) {}

    public function create(array $data, ?int $userId = null): Exam
    {
        return DB::transaction(function () use ($data, $userId) {
            [$core, $relations] = $this->splitPayload($data);
            $core['created_by'] = $userId;

            $exam = Exam::query()->create($core);
            $this->syncRelations($exam, $relations);
            $this->recalculateTotals($exam);

            if (in_array($exam->status, ['published', 'scheduled'], true)) {
                $this->validateQuestionPool($exam->fresh(['fixedQuestions', 'questionRules', 'subjects']));
            }

            $this->auditService->log('exam.created', $exam, null, $exam->only(['name', 'status', 'question_mode']));

            return $exam->fresh()->load($this->eager());
        });
    }

    public function update(Exam $exam, array $data): Exam
    {
        return DB::transaction(function () use ($exam, $data) {
            $old = $exam->only(['name', 'status', 'question_mode', 'total_questions', 'total_marks']);
            [$core, $relations] = $this->splitPayload($data);

            if (isset($core['name']) && $core['name'] !== $exam->name && empty($core['slug'])) {
                $core['slug'] = Exam::uniqueSlug($core['name'], $exam->id);
            }

            $exam->update($core);
            $this->syncRelations($exam, $relations);
            $this->recalculateTotals($exam);

            $fresh = $exam->fresh(['fixedQuestions', 'questionRules', 'subjects']);
            if (in_array($fresh->status, ['published', 'scheduled'], true)) {
                $this->validateQuestionPool($fresh);
            }

            $this->auditService->log('exam.updated', $exam, $old, $exam->fresh()->only(['name', 'status', 'question_mode', 'total_questions', 'total_marks']));

            return $exam->fresh()->load($this->eager());
        });
    }

    public function delete(Exam $exam): void
    {
        DB::transaction(function () use ($exam) {
            $this->auditService->log('exam.deleted', $exam, $exam->toArray());
            $exam->delete();
        });
    }

    /**
     * Validate that fixed/random configuration can satisfy total_questions.
     */
    public function validateQuestionPool(Exam $exam): void
    {
        if ($exam->question_mode === 'fixed') {
            $count = $exam->fixedQuestions()->count();
            if ($count < 1) {
                throw ValidationException::withMessages([
                    'question_ids' => ['Fixed exams require at least one question.'],
                ]);
            }

            return;
        }

        $rules = $exam->questionRules;
        if ($rules->isEmpty()) {
            throw ValidationException::withMessages([
                'question_rules' => ['Random exams require at least one distribution rule.'],
            ]);
        }

        foreach ($rules as $rule) {
            $available = $this->countAvailableQuestions($exam, $rule->toArray());
            if ($available < $rule->question_count) {
                throw ValidationException::withMessages([
                    'question_rules' => [
                        "Not enough questions for rule (need {$rule->question_count}, found {$available}).",
                    ],
                ]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $rule
     */
    public function countAvailableQuestions(Exam $exam, array $rule): int
    {
        $query = Question::query()->active();

        if (! empty($rule['subject_id'])) {
            $query->where(function ($q) use ($rule) {
                $q->where('subject_id', $rule['subject_id'])
                    ->orWhereHas('syllabusMappings', fn ($m) => $m->where('subject_id', $rule['subject_id']));
            });
        } elseif ($exam->subjects()->exists()) {
            $subjectIds = $exam->subjects()->pluck('subjects.id');
            $query->where(function ($q) use ($subjectIds) {
                $q->whereIn('subject_id', $subjectIds)
                    ->orWhereHas('syllabusMappings', fn ($m) => $m->whereIn('subject_id', $subjectIds));
            });
        }

        if (! empty($rule['chapter_id'])) {
            $query->whereHas('syllabusMappings', fn ($m) => $m->where('chapter_id', $rule['chapter_id']));
        }

        if (! empty($rule['topic_id'])) {
            $query->whereHas('syllabusMappings', fn ($m) => $m->where('topic_id', $rule['topic_id']));
        }

        if (! empty($rule['difficulty'])) {
            $query->where('difficulty', $rule['difficulty']);
        }

        if ($exam->syllabus_id) {
            $query->where(function ($q) use ($exam) {
                $q->whereHas('syllabusMappings', fn ($m) => $m->where('syllabus_id', $exam->syllabus_id))
                    ->orWhereDoesntHave('syllabusMappings');
            });
        }

        return $query->count();
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private function splitPayload(array $data): array
    {
        $relations = [
            'rules' => $data['rules'] ?? null,
            'subject_ids' => $data['subject_ids'] ?? null,
            'chapter_ids' => $data['chapter_ids'] ?? null,
            'question_ids' => $data['question_ids'] ?? null,
            'question_marks' => $data['question_marks'] ?? [],
            'question_rules' => $data['question_rules'] ?? null,
        ];

        unset(
            $data['rules'],
            $data['subject_ids'],
            $data['chapter_ids'],
            $data['question_ids'],
            $data['question_marks'],
            $data['question_rules']
        );

        return [$data, $relations];
    }

    /**
     * @param  array<string, mixed>  $relations
     */
    private function syncRelations(Exam $exam, array $relations): void
    {
        $ruleData = array_merge(
            ExamRule::defaults(),
            is_array($relations['rules']) ? $relations['rules'] : []
        );
        $ruleData['duration_minutes'] = $ruleData['duration_minutes'] ?? $exam->duration_minutes;
        $ruleData['max_attempts'] = $ruleData['max_attempts'] ?? $exam->max_attempts;
        $ruleData['pass_marks'] = $ruleData['pass_marks'] ?? $exam->pass_marks;

        $exam->rules()->updateOrCreate(['exam_id' => $exam->id], $ruleData);

        if (is_array($relations['subject_ids'])) {
            $exam->subjects()->sync($relations['subject_ids']);
        }

        if (is_array($relations['chapter_ids'])) {
            $exam->chapters()->sync($relations['chapter_ids']);
        }

        if ($exam->question_mode === 'fixed' && is_array($relations['question_ids'])) {
            $sync = [];
            foreach (array_values($relations['question_ids']) as $index => $questionId) {
                $marks = $relations['question_marks'][$questionId]
                    ?? $relations['question_marks'][$index]
                    ?? $exam->rules?->marks_per_correct
                    ?? 1;
                $sync[(int) $questionId] = [
                    'marks' => $marks,
                    'sort_order' => $index,
                ];
            }
            $exam->fixedQuestions()->sync($sync);
            $exam->questionRules()->delete();
        }

        if ($exam->question_mode === 'random' && is_array($relations['question_rules'])) {
            $exam->questionRules()->delete();
            foreach ($relations['question_rules'] as $rule) {
                $exam->questionRules()->create([
                    'subject_id' => $rule['subject_id'] ?? null,
                    'chapter_id' => $rule['chapter_id'] ?? null,
                    'topic_id' => $rule['topic_id'] ?? null,
                    'difficulty' => $rule['difficulty'] ?? null,
                    'question_count' => (int) ($rule['question_count'] ?? 0),
                    'marks_per_question' => $rule['marks_per_question'] ?? null,
                ]);
            }
            $exam->fixedQuestions()->sync([]);
        }
    }

    private function recalculateTotals(Exam $exam): void
    {
        $exam->load(['rules', 'fixedQuestions', 'questionRules']);

        if ($exam->question_mode === 'fixed') {
            $totalQuestions = $exam->fixedQuestions->count();
            $totalMarks = $exam->fixedQuestions->sum(function ($q) use ($exam) {
                return (float) ($q->pivot->marks ?? $exam->rules?->marks_per_correct ?? 1);
            });
        } else {
            $totalQuestions = $exam->questionRules->sum('question_count');
            $totalMarks = $exam->questionRules->sum(function ($rule) use ($exam) {
                $per = (float) ($rule->marks_per_question ?? $exam->rules?->marks_per_correct ?? 1);

                return $per * $rule->question_count;
            });
        }

        $passMarks = $exam->pass_marks;
        if ($exam->rules?->pass_marks !== null) {
            $passMarks = $exam->rules->pass_marks;
        }

        $exam->forceFill([
            'total_questions' => $totalQuestions,
            'total_marks' => $totalMarks,
            'pass_marks' => $passMarks,
            'duration_minutes' => $exam->rules?->duration_minutes ?? $exam->duration_minutes,
            'max_attempts' => $exam->rules?->max_attempts ?? $exam->max_attempts,
        ])->save();

        if ($exam->rules) {
            $exam->rules->forceFill([
                'maximum_score' => $totalMarks,
                'pass_marks' => $passMarks,
            ])->save();
        }
    }

    /**
     * @return array<int, string>
     */
    private function eager(): array
    {
        return [
            'category',
            'syllabus',
            'rules',
            'subjects',
            'chapters',
            'fixedQuestions',
            'questionRules.subject',
            'questionRules.chapter',
            'questionRules.topic',
        ];
    }
}
