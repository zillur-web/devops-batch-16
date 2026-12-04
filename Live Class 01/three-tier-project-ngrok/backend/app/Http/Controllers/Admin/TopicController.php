<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTopicRequest;
use App\Http\Requests\Admin\UpdateTopicRequest;
use App\Models\Chapter;
use App\Models\Topic;
use App\Services\Academic\TopicService;
use App\Support\ApiResponse;
use App\Support\DataTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TopicController extends Controller
{
    public function __construct(
        private readonly TopicService $service
    ) {}

    public function index(): View
    {
        $chapters = Chapter::query()
            ->with(['syllabus:id,name', 'subject:id,name'])
            ->orderBy('name')
            ->get();

        return view('admin.academic.topics.index', compact('chapters'));
    }

    public function data(Request $request): JsonResponse
    {
        $query = Topic::query()
            ->with(['chapter:id,name,syllabus_id', 'chapter.syllabus:id,name', 'chapter.subject:id,name'])
            ->select('topics.*');

        if ($request->filled('chapter_id')) {
            $query->where('chapter_id', $request->integer('chapter_id'));
        }

        return DataTable::of(
            $query,
            $request,
            ['topics.name', 'topics.status'],
            [
                0 => 'topics.id',
                1 => 'topics.name',
                2 => 'topics.chapter_id',
                3 => 'topics.sort_order',
                4 => 'topics.status',
            ],
            function (Topic $row) {
                return [
                    'id' => $row->id,
                    'name' => e($row->name),
                    'chapter' => e($row->chapter?->name),
                    'chapter_id' => $row->chapter_id,
                    'syllabus' => e($row->chapter?->syllabus?->name),
                    'subject' => e($row->chapter?->subject?->name),
                    'sort_order' => $row->sort_order,
                    'status' => $row->status,
                ];
            }
        );
    }

    public function store(StoreTopicRequest $request): JsonResponse
    {
        $topic = $this->service->create($request->validated());

        return ApiResponse::success($topic, 'Topic created.', 201);
    }

    public function show(Topic $topic): JsonResponse
    {
        return ApiResponse::success($topic->load('chapter'));
    }

    public function update(UpdateTopicRequest $request, Topic $topic): JsonResponse
    {
        $topic = $this->service->update($topic, $request->validated());

        return ApiResponse::success($topic, 'Topic updated.');
    }

    public function destroy(Topic $topic): JsonResponse
    {
        if (! auth()->user()?->can('manage_syllabus')) {
            abort(403);
        }

        $this->service->delete($topic);

        return ApiResponse::success(null, 'Topic deleted.');
    }
}
