<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ChapterResource;
use App\Http\Resources\ExamCategoryResource;
use App\Http\Resources\SubjectResource;
use App\Http\Resources\SyllabusResource;
use App\Http\Resources\TopicResource;
use App\Models\Chapter;
use App\Models\ExamCategory;
use App\Models\Subject;
use App\Models\Syllabus;
use App\Models\Topic;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AcademicController extends Controller
{
    public function categories(Request $request): JsonResponse
    {
        $query = ExamCategory::query()->active()->orderBy('sort_order')->orderBy('name');

        if ($request->boolean('with_counts')) {
            $query->withCount(['subjects', 'syllabuses']);
        }

        return ApiResponse::success(ExamCategoryResource::collection($query->get()));
    }

    public function subjects(Request $request): JsonResponse
    {
        $query = Subject::query()
            ->active()
            ->with('category')
            ->orderBy('name');

        if ($request->filled('category_id')) {
            $query->where('exam_category_id', $request->integer('category_id'));
        }

        if ($request->filled('syllabus_id')) {
            $query->whereHas('syllabuses', fn ($q) => $q->where('syllabuses.id', $request->integer('syllabus_id')));
        }

        return ApiResponse::success(SubjectResource::collection($query->get()));
    }

    public function syllabuses(Request $request): JsonResponse
    {
        $query = Syllabus::query()
            ->active()
            ->with(['category', 'subjects'])
            ->orderBy('name');

        if ($request->filled('category_id')) {
            $query->where('exam_category_id', $request->integer('category_id'));
        }

        if ($request->boolean('with_chapters')) {
            $query->with(['chapters' => fn ($q) => $q->active()->with(['topics' => fn ($t) => $t->active(), 'subject'])]);
        }

        return ApiResponse::success(SyllabusResource::collection($query->get()));
    }

    public function showSyllabus(Syllabus $syllabus): JsonResponse
    {
        abort_unless($syllabus->status === 'active', 404);

        $syllabus->load([
            'category',
            'subjects',
            'chapters' => fn ($q) => $q->active()->orderBy('sort_order')->with([
                'subject',
                'topics' => fn ($t) => $t->active()->orderBy('sort_order'),
            ]),
        ]);

        return ApiResponse::success(new SyllabusResource($syllabus));
    }

    public function chapters(Request $request): JsonResponse
    {
        $query = Chapter::query()
            ->active()
            ->with(['subject', 'syllabus'])
            ->orderBy('sort_order')
            ->orderBy('name');

        if ($request->filled('syllabus_id')) {
            $query->where('syllabus_id', $request->integer('syllabus_id'));
        }

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->integer('subject_id'));
        }

        if ($request->boolean('with_topics')) {
            $query->with(['topics' => fn ($q) => $q->active()]);
        }

        return ApiResponse::success(ChapterResource::collection($query->get()));
    }

    public function topics(Request $request): JsonResponse
    {
        $query = Topic::query()
            ->active()
            ->with('chapter')
            ->orderBy('sort_order')
            ->orderBy('name');

        if ($request->filled('chapter_id')) {
            $query->where('chapter_id', $request->integer('chapter_id'));
        }

        return ApiResponse::success(TopicResource::collection($query->get()));
    }
}
