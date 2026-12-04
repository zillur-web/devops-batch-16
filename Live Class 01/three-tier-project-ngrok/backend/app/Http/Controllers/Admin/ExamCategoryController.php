<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreExamCategoryRequest;
use App\Http\Requests\Admin\UpdateExamCategoryRequest;
use App\Models\ExamCategory;
use App\Services\Academic\ExamCategoryService;
use App\Support\ApiResponse;
use App\Support\DataTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExamCategoryController extends Controller
{
    public function __construct(
        private readonly ExamCategoryService $service
    ) {}

    public function index(): View
    {
        return view('admin.academic.categories.index');
    }

    public function data(Request $request): JsonResponse
    {
        $query = ExamCategory::query()->withCount(['subjects', 'syllabuses']);

        return DataTable::of(
            $query,
            $request,
            ['exam_categories.name', 'exam_categories.slug', 'exam_categories.status'],
            [
                0 => 'exam_categories.id',
                1 => 'exam_categories.name',
                2 => 'exam_categories.slug',
                3 => 'subjects_count',
                4 => 'exam_categories.sort_order',
                5 => 'exam_categories.status',
            ],
            function (ExamCategory $row) {
                return [
                    'id' => $row->id,
                    'name' => e($row->name),
                    'slug' => e($row->slug),
                    'subjects_count' => $row->subjects_count,
                    'sort_order' => $row->sort_order,
                    'status' => $row->status,
                    'description' => $row->description,
                ];
            }
        );
    }

    public function store(StoreExamCategoryRequest $request): JsonResponse
    {
        $category = $this->service->create($request->validated());

        return ApiResponse::success($category, 'Category created.', 201);
    }

    public function show(ExamCategory $category): JsonResponse
    {
        return ApiResponse::success($category);
    }

    public function update(UpdateExamCategoryRequest $request, ExamCategory $category): JsonResponse
    {
        $category = $this->service->update($category, $request->validated());

        return ApiResponse::success($category, 'Category updated.');
    }

    public function destroy(ExamCategory $category): JsonResponse
    {
        if (! auth()->user()?->can('manage_subjects')) {
            abort(403);
        }

        $this->service->delete($category);

        return ApiResponse::success(null, 'Category deleted.');
    }
}
