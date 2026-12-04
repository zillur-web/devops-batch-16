<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ExamAttemptResource;
use App\Http\Resources\ExamResultResource;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Services\Exam\ExamEngineService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExamAttemptController extends Controller
{
    public function __construct(
        private readonly ExamEngineService $engine
    ) {}

    public function start(Request $request, Exam $exam): JsonResponse
    {
        $attempt = $this->engine->start($exam, $request->user());

        return ApiResponse::success(
            (new ExamAttemptResource($attempt))->additional(['include_answers' => false]),
            'Exam started.',
            201
        );
    }

    public function show(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $attempt = $this->engine->getActiveAttemptForUser($attempt, $request->user());
        $includeAnswers = ! $attempt->isActive() && $attempt->result !== null;

        return ApiResponse::success(
            (new ExamAttemptResource($attempt->loadMissing('result')))->additional([
                'include_answers' => $includeAnswers,
            ])
        );
    }

    public function saveAnswer(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $data = $request->validate([
            'attempt_question_id' => ['required', 'integer'],
            'selected_label' => ['nullable', 'string', 'size:1'],
            'clear' => ['nullable', 'boolean'],
            'bookmark' => ['nullable', 'boolean'],
        ]);

        $saved = $this->engine->saveAnswer($attempt, $request->user(), $data);
        $freshAttempt = $attempt->fresh();

        $isSnapshot = $saved instanceof \App\Models\AttemptQuestion;
        $selected = $isSnapshot
            ? $saved->answer?->selected_label
            : $saved->selected_label;
        $answeredAt = $isSnapshot
            ? $saved->answer?->answered_at
            : $saved->answered_at;
        $bookmarked = $isSnapshot
            ? $saved->is_bookmarked
            : \App\Models\AttemptQuestion::query()->where('id', $data['attempt_question_id'])->value('is_bookmarked');

        return ApiResponse::success([
            'attempt_question_id' => $data['attempt_question_id'],
            'selected_label' => $selected,
            'is_bookmarked' => (bool) $bookmarked,
            'answered_at' => $answeredAt?->toISOString(),
            'server_now' => now()->toISOString(),
            'remaining_seconds' => $freshAttempt->remainingSeconds(),
        ], 'Answer saved.');
    }

    public function submit(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $reason = $request->input('reason', 'manual');
        if (! in_array($reason, ['manual', 'auto_expiry', 'auto_violation'], true)) {
            $reason = 'manual';
        }

        $attempt = $this->engine->submit($attempt, $request->user(), $reason);

        return ApiResponse::success([
            'attempt' => (new ExamAttemptResource($attempt))->additional(['include_answers' => true]),
            'result' => new ExamResultResource($attempt->result->load('details')),
        ], 'Exam submitted.');
    }

    public function result(Request $request, ExamAttempt $attempt): JsonResponse
    {
        $result = $this->engine->getResult($attempt, $request->user());

        return ApiResponse::success(new ExamResultResource($result));
    }
}
