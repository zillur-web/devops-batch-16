<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreExamRequest;
use App\Http\Requests\Admin\UpdateExamRequest;
use App\Http\Resources\ExamResource;
use App\Models\Exam;
use App\Models\ExamCategory;
use App\Models\Question;
use App\Models\Subject;
use App\Models\Syllabus;
use App\Services\Exam\ExamService;
use App\Support\ApiResponse;
use App\Support\DataTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExamController extends Controller
{
    public function __construct(
        private readonly ExamService $service
    ) {}

    public function index(): View
    {
        $categories = ExamCategory::query()->orderBy('sort_order')->orderBy('name')->get();
        $syllabuses = Syllabus::query()->orderBy('name')->get(['id', 'name', 'exam_category_id']);
        $subjects = Subject::query()->orderBy('name')->get(['id', 'name', 'code', 'exam_category_id']);
        $questions = Question::query()->active()->latest()->limit(500)->get(['id', 'question_text', 'type', 'difficulty', 'subject_id', 'default_marks']);

        return view('admin.exams.index', compact('categories', 'syllabuses', 'subjects', 'questions'));
    }

    public function data(Request $request): JsonResponse
    {
        $query = Exam::query()
            ->with(['category:id,name', 'rules'])
            ->select('exams.*');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('exam_category_id')) {
            $query->where('exam_category_id', $request->integer('exam_category_id'));
        }

        return DataTable::of(
            $query,
            $request,
            ['exams.name', 'exams.status', 'exams.question_mode'],
            [
                0 => 'exams.id',
                1 => 'exams.name',
                2 => 'exams.question_mode',
                3 => 'exams.total_questions',
                4 => 'exams.duration_minutes',
                5 => 'exams.status',
            ],
            function (Exam $row) {
                return [
                    'id' => $row->id,
                    'name' => e($row->name),
                    'category' => e($row->category?->name ?? '—'),
                    'question_mode' => $row->question_mode,
                    'total_questions' => $row->total_questions,
                    'total_marks' => (float) $row->total_marks,
                    'duration_minutes' => $row->duration_minutes,
                    'is_free' => $row->is_free,
                    'status' => $row->status,
                ];
            }
        );
    }

    public function store(StoreExamRequest $request): JsonResponse
    {
        $exam = $this->service->create($request->validated(), $request->user()->id);

        return ApiResponse::success(new ExamResource($exam), 'Exam created.', 201);
    }

    public function show(Exam $exam): JsonResponse
    {
        $exam->load([
            'category', 'syllabus', 'rules', 'subjects', 'chapters',
            'fixedQuestions', 'questionRules.subject', 'questionRules.chapter', 'questionRules.topic',
        ]);

        return ApiResponse::success(new ExamResource($exam));
    }

    public function update(UpdateExamRequest $request, Exam $exam): JsonResponse
    {
        $exam = $this->service->update($exam, $request->validated());

        return ApiResponse::success(new ExamResource($exam), 'Exam updated.');
    }

    public function destroy(Exam $exam): JsonResponse
    {
        if (! auth()->user()?->can('create_exams')) {
            abort(403);
        }

        $this->service->delete($exam);

        return ApiResponse::success(null, 'Exam deleted.');
    }

    public function validatePool(Exam $exam): JsonResponse
    {
        $this->service->validateQuestionPool($exam);

        return ApiResponse::success([
            'valid' => true,
            'total_questions' => $exam->total_questions,
            'total_marks' => (float) $exam->total_marks,
        ], 'Question pool is valid.');
    }
}
