<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Analytics\DashboardAnalyticsService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentPortalController extends Controller
{
    public function __construct(
        private readonly DashboardAnalyticsService $analytics
    ) {}

    public function dashboard(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->analytics->studentOverview($request->user())
        );
    }

    public function leaderboard(): JsonResponse
    {
        return ApiResponse::success([
            'entries' => $this->analytics->leaderboard(15),
        ]);
    }
}
