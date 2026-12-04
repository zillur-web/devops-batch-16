<?php

namespace App\Services\Practice;

use App\Models\Bookmark;
use App\Models\ExamResult;
use App\Models\Question;
use App\Models\ResultDetail;
use App\Models\User;
use App\Models\WrongAnswerPractice;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class PracticeService
{
    public function listResults(User $user, int $perPage = 15): LengthAwarePaginator
    {
        return ExamResult::query()
            ->with(['exam:id,name,slug,total_marks,pass_marks', 'attempt:id,attempt_no,submitted_at,submission_reason,status'])
            ->where('user_id', $user->id)
            ->latest('finalized_at')
            ->paginate($perPage);
    }

    public function getResult(ExamResult $result, User $user): ExamResult
    {
        $this->assertResultOwner($result, $user);

        return $result->load([
            'exam:id,name,slug,total_marks,pass_marks,duration_minutes',
            'attempt:id,attempt_no,started_at,submitted_at,submission_reason,status',
            'details.attemptQuestion:id,question_id,sort_order,difficulty,is_bookmarked',
        ]);
    }

    /**
     * Pool of wrong / unanswered items for practice (from immutable result snapshots).
     *
     * @return LengthAwarePaginator<int, ResultDetail>
     */
    public function wrongAnswerPool(User $user, string $filter = 'wrong', int $perPage = 20): LengthAwarePaginator
    {
        $query = ResultDetail::query()
            ->select('result_details.*')
            ->join('exam_results', 'exam_results.id', '=', 'result_details.exam_result_id')
            ->where('exam_results.user_id', $user->id)
            ->with([
                'result:id,exam_id,exam_attempt_id,user_id,finalized_at',
                'result.exam:id,name,slug',
                'attemptQuestion:id,question_id,sort_order,difficulty',
            ])
            ->orderByDesc('result_details.id');

        if ($filter === 'wrong') {
            $query->where('result_details.is_correct', false)
                ->where('result_details.is_unanswered', false);
        } elseif ($filter === 'unanswered') {
            $query->where('result_details.is_unanswered', true);
        } elseif ($filter === 'all') {
            $query->where(function ($q) {
                $q->where('result_details.is_correct', false)
                    ->orWhere('result_details.is_unanswered', true);
            });
        } else {
            throw ValidationException::withMessages([
                'filter' => ['Filter must be wrong, unanswered, or all.'],
            ]);
        }

        return $query->paginate($perPage);
    }

    /**
     * @param  array{result_detail_id?: int, question_id?: int, selected_label: string, source_type?: string}  $payload
     */
    public function submitPractice(User $user, array $payload): WrongAnswerPractice
    {
        return DB::transaction(function () use ($user, $payload) {
            $label = strtoupper((string) $payload['selected_label']);
            $sourceType = $payload['source_type'] ?? 'wrong';

            if (! empty($payload['result_detail_id'])) {
                /** @var ResultDetail $detail */
                $detail = ResultDetail::query()
                    ->with(['result', 'attemptQuestion'])
                    ->findOrFail($payload['result_detail_id']);

                if ((int) $detail->result->user_id !== (int) $user->id) {
                    throw new AccessDeniedHttpException('This practice item does not belong to you.');
                }

                $valid = collect($detail->options_json)->pluck('label')->map(fn ($l) => strtoupper((string) $l))->all();
                if (! in_array($label, $valid, true)) {
                    throw ValidationException::withMessages([
                        'selected_label' => ['Selected option is invalid for this question.'],
                    ]);
                }

                $isCorrect = $label === strtoupper($detail->correct_label);
                if ($detail->is_unanswered) {
                    $sourceType = 'unanswered';
                } elseif (! $detail->is_correct) {
                    $sourceType = 'wrong';
                }

                return WrongAnswerPractice::query()->create([
                    'user_id' => $user->id,
                    'question_id' => $detail->attemptQuestion?->question_id,
                    'source_exam_result_id' => $detail->exam_result_id,
                    'source_result_detail_id' => $detail->id,
                    'source_exam_attempt_id' => $detail->result->exam_attempt_id,
                    'source_type' => $sourceType,
                    'question_text' => $detail->question_text,
                    'options_json' => $detail->options_json,
                    'correct_label' => strtoupper($detail->correct_label),
                    'explanation' => $detail->explanation,
                    'selected_label' => $label,
                    'is_correct' => $isCorrect,
                    'practiced_at' => now(),
                ]);
            }

            if (empty($payload['question_id'])) {
                throw ValidationException::withMessages([
                    'result_detail_id' => ['Provide result_detail_id or question_id.'],
                ]);
            }

            /** @var Question $question */
            $question = Question::query()->with('options')->findOrFail($payload['question_id']);
            $bookmark = Bookmark::query()
                ->where('user_id', $user->id)
                ->where('question_id', $question->id)
                ->first();

            if (! $bookmark) {
                throw ValidationException::withMessages([
                    'question_id' => ['You can only practice bookmarked questions without a result detail.'],
                ]);
            }

            $options = $question->options->map(fn ($o) => [
                'label' => strtoupper($o->label),
                'text' => $o->option_text,
            ])->values()->all();
            $correct = $question->options->firstWhere('is_correct', true);
            if (! $correct) {
                throw ValidationException::withMessages([
                    'question_id' => ['Question has no correct option.'],
                ]);
            }

            $valid = collect($options)->pluck('label')->all();
            if (! in_array($label, $valid, true)) {
                throw ValidationException::withMessages([
                    'selected_label' => ['Selected option is invalid for this question.'],
                ]);
            }

            return WrongAnswerPractice::query()->create([
                'user_id' => $user->id,
                'question_id' => $question->id,
                'source_exam_result_id' => null,
                'source_result_detail_id' => null,
                'source_exam_attempt_id' => $bookmark->source_exam_attempt_id,
                'source_type' => 'bookmark',
                'question_text' => $question->question_text,
                'options_json' => $options,
                'correct_label' => strtoupper($correct->label),
                'explanation' => $question->explanation,
                'selected_label' => $label,
                'is_correct' => $label === strtoupper($correct->label),
                'practiced_at' => now(),
            ]);
        });
    }

    public function practiceHistory(User $user, int $perPage = 20): LengthAwarePaginator
    {
        return WrongAnswerPractice::query()
            ->where('user_id', $user->id)
            ->latest('practiced_at')
            ->paginate($perPage);
    }

    public function listBookmarks(User $user, int $perPage = 20): LengthAwarePaginator
    {
        return Bookmark::query()
            ->with(['question.options', 'question.subject:id,name'])
            ->where('user_id', $user->id)
            ->latest('id')
            ->paginate($perPage);
    }

    public function addBookmark(User $user, int $questionId, ?int $attemptId = null, ?string $note = null): Bookmark
    {
        Question::query()->findOrFail($questionId);

        return Bookmark::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'question_id' => $questionId,
            ],
            [
                'source_exam_attempt_id' => $attemptId,
                'note' => $note,
            ]
        );
    }

    public function removeBookmark(User $user, Bookmark $bookmark): void
    {
        if ((int) $bookmark->user_id !== (int) $user->id) {
            throw new AccessDeniedHttpException('This bookmark does not belong to you.');
        }

        $bookmark->delete();
    }

    public function syncAttemptBookmark(User $user, ?int $questionId, int $attemptId, bool $bookmarked): void
    {
        if (! $questionId) {
            return;
        }

        if ($bookmarked) {
            $this->addBookmark($user, $questionId, $attemptId);
        } else {
            Bookmark::query()
                ->where('user_id', $user->id)
                ->where('question_id', $questionId)
                ->delete();
        }
    }

    private function assertResultOwner(ExamResult $result, User $user): void
    {
        if ((int) $result->user_id !== (int) $user->id) {
            throw new AccessDeniedHttpException('This result does not belong to you.');
        }
    }
}
