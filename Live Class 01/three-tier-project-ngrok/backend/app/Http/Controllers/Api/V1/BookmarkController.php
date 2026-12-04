<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Bookmark;
use App\Services\Practice\PracticeService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookmarkController extends Controller
{
    public function __construct(
        private readonly PracticeService $practice
    ) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->input('per_page', 20), 1), 50);
        $paginator = $this->practice->listBookmarks($request->user(), $perPage);

        $items = collect($paginator->items())->map(function (Bookmark $bookmark) {
            $question = $bookmark->question;

            return [
                'id' => $bookmark->id,
                'question_id' => $bookmark->question_id,
                'note' => $bookmark->note,
                'created_at' => $bookmark->created_at?->toISOString(),
                'question' => $question ? [
                    'id' => $question->id,
                    'question_text' => $question->question_text,
                    'type' => $question->type,
                    'difficulty' => $question->difficulty,
                    'explanation' => $question->explanation,
                    'subject' => $question->subject ? [
                        'id' => $question->subject->id,
                        'name' => $question->subject->name,
                    ] : null,
                    'options' => $question->relationLoaded('options')
                        ? $question->options->map(fn ($o) => [
                            'label' => strtoupper($o->label),
                            'text' => $o->option_text,
                        ])->values()
                        : [],
                ] : null,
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

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'question_id' => ['required', 'integer', 'exists:questions,id'],
            'source_exam_attempt_id' => ['nullable', 'integer', 'exists:exam_attempts,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $bookmark = $this->practice->addBookmark(
            $request->user(),
            (int) $data['question_id'],
            $data['source_exam_attempt_id'] ?? null,
            $data['note'] ?? null
        );

        return ApiResponse::success([
            'id' => $bookmark->id,
            'question_id' => $bookmark->question_id,
        ], 'Bookmarked.', 201);
    }

    public function destroy(Request $request, Bookmark $bookmark): JsonResponse
    {
        $this->practice->removeBookmark($request->user(), $bookmark);

        return ApiResponse::success(null, 'Bookmark removed.');
    }
}
