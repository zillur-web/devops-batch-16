<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Practice\PracticeService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PracticeController extends Controller
{
    public function __construct(
        private readonly PracticeService $practice
    ) {}

    public function wrongAnswers(Request $request): JsonResponse
    {
        $filter = $request->input('filter', 'wrong');
        $perPage = min(max((int) $request->input('per_page', 20), 1), 50);
        $paginator = $this->practice->wrongAnswerPool($request->user(), (string) $filter, $perPage);

        $items = collect($paginator->items())->map(function ($detail) {
            return [
                'result_detail_id' => $detail->id,
                'exam_result_id' => $detail->exam_result_id,
                'exam_attempt_id' => $detail->result?->exam_attempt_id,
                'exam' => $detail->result?->exam ? [
                    'id' => $detail->result->exam->id,
                    'name' => $detail->result->exam->name,
                    'slug' => $detail->result->exam->slug,
                ] : null,
                'question_id' => $detail->attemptQuestion?->question_id,
                'question_text' => $detail->question_text,
                'options' => collect($detail->options_json)->map(fn ($o) => [
                    'label' => $o['label'] ?? null,
                    'text' => $o['text'] ?? ($o['option_text'] ?? ''),
                ])->values(),
                // Hidden until practice submit — student already saw these on exam result page.
                'was_unanswered' => (bool) $detail->is_unanswered,
                'previous_selected_label' => $detail->selected_label,
                'difficulty' => $detail->attemptQuestion?->difficulty,
                'finalized_at' => $detail->result?->finalized_at?->toISOString(),
            ];
        });

        return ApiResponse::success(
            $items,
            'Success',
            200,
            [
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'last_page' => $paginator->lastPage(),
                ],
            ]
        );
    }

    public function submitAttempt(Request $request): JsonResponse
    {
        $data = $request->validate([
            'result_detail_id' => ['nullable', 'integer', 'exists:result_details,id'],
            'question_id' => ['nullable', 'integer', 'exists:questions,id'],
            'selected_label' => ['required', 'string', 'size:1'],
            'source_type' => ['nullable', Rule::in(['wrong', 'unanswered', 'bookmark'])],
        ]);

        $practice = $this->practice->submitPractice($request->user(), $data);

        return ApiResponse::success([
            'id' => $practice->id,
            'is_correct' => $practice->is_correct,
            'selected_label' => $practice->selected_label,
            'correct_label' => $practice->correct_label,
            'explanation' => $practice->explanation,
            'question_text' => $practice->question_text,
            'options' => $practice->options_json,
            'source_type' => $practice->source_type,
            'practiced_at' => $practice->practiced_at?->toISOString(),
        ], 'Practice attempt recorded.', 201);
    }

    public function history(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->input('per_page', 20), 1), 50);
        $paginator = $this->practice->practiceHistory($request->user(), $perPage);

        $items = collect($paginator->items())->map(fn ($p) => [
            'id' => $p->id,
            'source_type' => $p->source_type,
            'is_correct' => $p->is_correct,
            'selected_label' => $p->selected_label,
            'correct_label' => $p->correct_label,
            'question_text' => $p->question_text,
            'practiced_at' => $p->practiced_at?->toISOString(),
        ]);

        return ApiResponse::success(
            $items,
            'Success',
            200,
            [
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'last_page' => $paginator->lastPage(),
                ],
            ]
        );
    }
}
