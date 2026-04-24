<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Session;
use App\Services\ReportService;

final class DashboardController extends Controller
{
    private ReportService $reportService;

    public function __construct()
    {
        $this->reportService = new ReportService();
    }

    public function index(Request $request)
    {
        return $this->view('dashboard.index', [
            'summary' => $this->reportService->dashboardSummary(),
            'revenue_trend' => $this->reportService->revenueTrend(6),
            'recent_subscribers' => $this->reportService->recentSubscribers(6),
            'user_name' => (string) Session::get('auth.user_name', 'User'),
            'role' => (string) Session::get('auth.role', ''),
            'success' => Session::pullFlash('success'),
            'error' => Session::pullFlash('error'),
        ]);
    }
}
