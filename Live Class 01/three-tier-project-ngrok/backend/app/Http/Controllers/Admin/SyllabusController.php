<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSyllabusRequest;
use App\Http\Requests\Admin\UpdateSyllabusRequest;
use App\Models\ExamCategory;
use App\Models\Syllabus;
use App\Services\Academic\SyllabusService;
use App\Support\ApiResponse;
use App\Support\DataTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SyllabusController extends Controller
{
    public function __construct(
        private readonly SyllabusService $service
    ) {}

    public function index(): View
    {
        $categories = ExamCategory::query()->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.academic.syllabuses.index', compact('categories'));
    }

    public function data(Request $request): JsonResponse
    {
        $query = Syllabus::query()
            ->with(['category:id,name', 'subjects:id,name'])
            ->withCount('chapters')
            ->select('syllabuses.*');

        if ($request->filled('exam_category_id')) {
            $query->where('exam_category_id', $request->integer('exam_category_id'));
        }

        return DataTable::of(
            $query,
            $request,
            ['syllabuses.name', 'syllabuses.academic_year', 'syllabuses.status'],
            [
                0 => 'syllabuses.id',
                1 => 'syllabuses.name',
                2 => 'syllabuses.academic_year',
                3 => 'syllabuses.exam_category_id',
                4 => 'chapters_count',
                5 => 'syllabuses.status',
            ],
            function (Syllabus $row) {
                return [
                    'id' => $row->id,
                    'name' => e($row->name),
                    'academic_year' => e($row->academic_year),
                    'category' => e($row->category?->name),
                    'exam_category_id' => $row->exam_category_id,
                    'subjects' => $row->subjects->pluck('name')->implode(', '),
                    'subject_ids' => $row->subjects->pluck('id')->values(),
                    'description' => $row->description,
                    'chapters_count' => $row->chapters_count,
                    'status' => $row->status,
                ];
            }
        );
    }

    public function store(StoreSyllabusRequest $request): JsonResponse
    {
        $syllabus = $this->service->create($request->validated());

        return ApiResponse::success($syllabus, 'Syllabus created.', 201);
    }

    public function show(Syllabus $syllabus): JsonResponse
    {
        return ApiResponse::success($syllabus->load(['category', 'subjects']));
    }

    public function update(UpdateSyllabusRequest $request, Syllabus $syllabus): JsonResponse
    {
        $syllabus = $this->service->update($syllabus, $request->validated());

        return ApiResponse::success($syllabus, 'Syllabus updated.');
    }

    public function destroy(Syllabus $syllabus): JsonResponse
    {
        if (! auth()->user()?->can('manage_syllabus')) {
            abort(403);
        }

        $this->service->delete($syllabus);

        return ApiResponse::success(null, 'Syllabus deleted.');
    }

    public function options(Request $request): JsonResponse
    {
        $query = Syllabus::query()->active()->orderBy('name');

        if ($request->filled('exam_category_id')) {
            $query->where('exam_category_id', $request->integer('exam_category_id'));
        }

        return ApiResponse::success($query->get(['id', 'name', 'academic_year', 'exam_category_id']));
    }
}
