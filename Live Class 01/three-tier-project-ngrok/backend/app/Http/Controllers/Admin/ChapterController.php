<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreChapterRequest;
use App\Http\Requests\Admin\UpdateChapterRequest;
use App\Models\Chapter;
use App\Models\ExamCategory;
use App\Models\Syllabus;
use App\Services\Academic\ChapterService;
use App\Support\ApiResponse;
use App\Support\DataTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChapterController extends Controller
{
    public function __construct(
        private readonly ChapterService $service
    ) {}

    public function index(): View
    {
        $categories = ExamCategory::query()->orderBy('sort_order')->orderBy('name')->get();
        $syllabuses = Syllabus::query()->with('category')->orderBy('name')->get();

        return view('admin.academic.chapters.index', compact('categories', 'syllabuses'));
    }

    public function data(Request $request): JsonResponse
    {
        $query = Chapter::query()
            ->with(['syllabus:id,name', 'subject:id,name,code'])
            ->withCount('topics')
            ->select('chapters.*');

        if ($request->filled('syllabus_id')) {
            $query->where('syllabus_id', $request->integer('syllabus_id'));
        }

        return DataTable::of(
            $query,
            $request,
            ['chapters.name', 'chapters.status'],
            [
                0 => 'chapters.id',
                1 => 'chapters.name',
                2 => 'chapters.syllabus_id',
                3 => 'chapters.subject_id',
                4 => 'chapters.sort_order',
                5 => 'topics_count',
                6 => 'chapters.status',
            ],
            function (Chapter $row) {
                return [
                    'id' => $row->id,
                    'name' => e($row->name),
                    'syllabus' => e($row->syllabus?->name),
                    'syllabus_id' => $row->syllabus_id,
                    'subject' => e($row->subject?->name),
                    'subject_id' => $row->subject_id,
                    'sort_order' => $row->sort_order,
                    'topics_count' => $row->topics_count,
                    'status' => $row->status,
                ];
            }
        );
    }

    public function store(StoreChapterRequest $request): JsonResponse
    {
        $chapter = $this->service->create($request->validated());

        return ApiResponse::success($chapter, 'Chapter created.', 201);
    }

    public function show(Chapter $chapter): JsonResponse
    {
        return ApiResponse::success($chapter->load(['syllabus', 'subject', 'topics']));
    }

    public function update(UpdateChapterRequest $request, Chapter $chapter): JsonResponse
    {
        $chapter = $this->service->update($chapter, $request->validated());

        return ApiResponse::success($chapter, 'Chapter updated.');
    }

    public function destroy(Chapter $chapter): JsonResponse
    {
        if (! auth()->user()?->can('manage_syllabus')) {
            abort(403);
        }

        $this->service->delete($chapter);

        return ApiResponse::success(null, 'Chapter deleted.');
    }

    public function options(Request $request): JsonResponse
    {
        $query = Chapter::query()->active()->orderBy('sort_order')->orderBy('name');

        if ($request->filled('syllabus_id')) {
            $query->where('syllabus_id', $request->integer('syllabus_id'));
        }

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->integer('subject_id'));
        }

        return ApiResponse::success($query->get(['id', 'name', 'syllabus_id', 'subject_id']));
    }
}
