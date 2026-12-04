<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ExamResultResource;
use App\Models\ExamResult;
use App\Services\Practice\PracticeService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ResultController extends Controller
{
    public function __construct(
        private readonly PracticeService $practice
    ) {}

    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->input('per_page', 15), 1), 50);
        $paginator = $this->practice->listResults($request->user(), $perPage);

        return ApiResponse::success(
            ExamResultResource::collection($paginator->items()),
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

    public function show(Request $request, ExamResult $result): JsonResponse
    {
        $result = $this->practice->getResult($result, $request->user());

        return ApiResponse::success(new ExamResultResource($result));
    }
}
