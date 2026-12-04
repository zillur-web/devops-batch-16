<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ExamResource;
use App\Models\Exam;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExamController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Exam::query()
            ->with(['category', 'subjects'])
            ->whereIn('status', ['published', 'scheduled'])
            ->orderByDesc('starts_at')
            ->orderBy('name');

        if ($request->filled('category_id')) {
            $query->where('exam_category_id', $request->integer('category_id'));
        }

        if ($request->boolean('available_only')) {
            $now = now();
            $query->where('status', 'published')
                ->where(function ($q) use ($now) {
                    $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
                })
                ->where(function ($q) use ($now) {
                    $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
                });
        }

        if ($request->filled('is_free')) {
            $query->where('is_free', $request->boolean('is_free'));
        }

        $perPage = min(max((int) $request->input('per_page', 15), 1), 50);
        $paginator = $query->paginate($perPage);

        return ApiResponse::success(
            ExamResource::collection($paginator->items()),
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

    public function show(Exam $exam): JsonResponse
    {
        abort_unless(in_array($exam->status, ['published', 'scheduled'], true), 404);

        $exam->load(['category', 'syllabus', 'subjects', 'chapters', 'rules']);

        // Never expose question bank / correct answers on public exam detail.
        return ApiResponse::success(new ExamResource($exam));
    }
}
