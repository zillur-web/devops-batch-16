<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Analytics\DashboardAnalyticsService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardAnalyticsService $analytics
    ) {}

    public function index(): View
    {
        $overview = $this->analytics->adminOverview();

        return view('admin.dashboard', [
            'stats' => $overview['stats'],
            'charts' => $overview['charts'],
            'recentPayments' => $overview['recent_payments'],
            'recentAttempts' => $overview['recent_attempts'],
        ]);
    }
}
