<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreQuestionRequest;
use App\Http\Requests\Admin\UpdateQuestionRequest;
use App\Http\Resources\QuestionResource;
use App\Models\ExamCategory;
use App\Models\Question;
use App\Models\Subject;
use App\Models\Syllabus;
use App\Services\Question\QuestionService;
use App\Support\ApiResponse;
use App\Support\DataTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuestionController extends Controller
{
    public function __construct(
        private readonly QuestionService $service
    ) {}

    public function index(): View
    {
        $subjects = Subject::query()->with('category:id,name')->orderBy('name')->get();
        $syllabuses = Syllabus::query()->orderBy('name')->get(['id', 'name', 'exam_category_id']);
        $categories = ExamCategory::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);

        return view('admin.questions.index', compact('subjects', 'syllabuses', 'categories'));
    }

    public function data(Request $request): JsonResponse
    {
        $query = Question::query()
            ->with(['subject:id,name,code', 'options'])
            ->select('questions.*');

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->integer('subject_id'));
        }
        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }
        if ($request->filled('difficulty')) {
            $query->where('difficulty', $request->string('difficulty'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('syllabus_id')) {
            $query->whereHas('syllabusMappings', fn ($q) => $q->where('syllabus_id', $request->integer('syllabus_id')));
        }

        return DataTable::of(
            $query,
            $request,
            ['questions.question_text', 'questions.type', 'questions.difficulty', 'questions.status'],
            [
                0 => 'questions.id',
                1 => 'questions.question_text',
                2 => 'questions.type',
                3 => 'questions.difficulty',
                4 => 'questions.default_marks',
                5 => 'questions.status',
            ],
            function (Question $row) {
                $correct = $row->options->firstWhere('is_correct', true);

                return [
                    'id' => $row->id,
                    'question_text' => e(\Illuminate\Support\Str::limit($row->question_text, 80)),
                    'type' => $row->type,
                    'difficulty' => $row->difficulty,
                    'default_marks' => (float) $row->default_marks,
                    'subject' => e($row->subject?->name ?? '—'),
                    'correct' => $correct?->label,
                    'status' => $row->status,
                ];
            }
        );
    }

    public function store(StoreQuestionRequest $request): JsonResponse
    {
        $data = $request->validated();
        if ($request->hasFile('images')) {
            $data['images'] = $request->file('images');
        }

        $question = $this->service->create($data, $request->user()->id);

        return ApiResponse::success(new QuestionResource($question), 'Question created.', 201);
    }

    public function show(Question $question): JsonResponse
    {
        $question->load(['options', 'images', 'syllabusMappings', 'subject']);

        return ApiResponse::success(new QuestionResource($question));
    }

    public function update(UpdateQuestionRequest $request, Question $question): JsonResponse
    {
        $data = $request->validated();

        $images = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $images[] = $file;
            }
        }
        foreach ($request->input('delete_image_ids', []) as $imageId) {
            $images[] = ['id' => (int) $imageId, 'delete' => true];
        }
        if ($images !== []) {
            $data['images'] = $images;
        }

        $question = $this->service->update($question, $data);

        return ApiResponse::success(new QuestionResource($question), 'Question updated.');
    }

    public function destroy(Question $question): JsonResponse
    {
        if (! auth()->user()?->can('manage_questions')) {
            abort(403);
        }

        $this->service->delete($question);

        return ApiResponse::success(null, 'Question deleted.');
    }
}
