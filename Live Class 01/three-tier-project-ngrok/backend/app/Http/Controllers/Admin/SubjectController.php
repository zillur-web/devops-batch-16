<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSubjectRequest;
use App\Http\Requests\Admin\UpdateSubjectRequest;
use App\Models\ExamCategory;
use App\Models\Subject;
use App\Services\Academic\SubjectService;
use App\Support\ApiResponse;
use App\Support\DataTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubjectController extends Controller
{
    public function __construct(
        private readonly SubjectService $service
    ) {}

    public function index(): View
    {
        $categories = ExamCategory::query()->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.academic.subjects.index', compact('categories'));
    }

    public function data(Request $request): JsonResponse
    {
        $query = Subject::query()
            ->with('category:id,name')
            ->select('subjects.*');

        if ($request->filled('exam_category_id')) {
            $query->where('exam_category_id', $request->integer('exam_category_id'));
        }

        return DataTable::of(
            $query,
            $request,
            ['subjects.name', 'subjects.code', 'subjects.status'],
            [
                0 => 'subjects.id',
                1 => 'subjects.name',
                2 => 'subjects.code',
                3 => 'subjects.exam_category_id',
                4 => 'subjects.status',
            ],
            function (Subject $row) {
                return [
                    'id' => $row->id,
                    'name' => e($row->name),
                    'code' => e($row->code),
                    'category' => e($row->category?->name),
                    'exam_category_id' => $row->exam_category_id,
                    'description' => $row->description,
                    'status' => $row->status,
                ];
            }
        );
    }

    public function store(StoreSubjectRequest $request): JsonResponse
    {
        $subject = $this->service->create($request->validated());

        return ApiResponse::success($subject, 'Subject created.', 201);
    }

    public function show(Subject $subject): JsonResponse
    {
        return ApiResponse::success($subject->load('category'));
    }

    public function update(UpdateSubjectRequest $request, Subject $subject): JsonResponse
    {
        $subject = $this->service->update($subject, $request->validated());

        return ApiResponse::success($subject, 'Subject updated.');
    }

    public function destroy(Subject $subject): JsonResponse
    {
        if (! auth()->user()?->can('manage_subjects')) {
            abort(403);
        }

        $this->service->delete($subject);

        return ApiResponse::success(null, 'Subject deleted.');
    }

    public function options(Request $request): JsonResponse
    {
        $query = Subject::query()->active()->orderBy('name');

        if ($request->filled('exam_category_id')) {
            $query->where('exam_category_id', $request->integer('exam_category_id'));
        }

        if ($request->filled('syllabus_id')) {
            $query->whereHas('syllabuses', fn ($q) => $q->where('syllabuses.id', $request->integer('syllabus_id')));
        }

        return ApiResponse::success(
            $query->get(['id', 'name', 'code', 'exam_category_id'])
        );
    }
}
