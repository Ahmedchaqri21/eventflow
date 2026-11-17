<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use App\Services\AnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __construct(
        protected AnalyticsService $analyticsService
    ) {}

    /**
     * Display the administrator's main governance and analytics dashboard.
     */
    public function index(Request $request): View
    {
        $days = (int) $request->query('days', 30);
        if (!in_array($days, [7, 14, 30, 90], true)) {
            $days = 30;
        }

        $stats = $this->analyticsService->getAdminGlobalStats();
        $salesTimeline = $this->analyticsService->getSalesTimeline($days);
        $topEvents = $this->analyticsService->getTopEvents(5);
        $categoryBreakdown = $this->analyticsService->getCategoryBreakdown();
        $paymentStats = $this->analyticsService->getPaymentStats();

        $recentUsers = User::latest()->take(5)->get();
        $recentOrders = Reservation::with(['user', 'event.venue', 'payment'])
            ->latest()
            ->take(6)
            ->get();

        return view('admin.dashboard', [
            'user' => $request->user(),
            'stats' => $stats,
            'salesTimeline' => $salesTimeline,
            'topEvents' => $topEvents,
            'categoryBreakdown' => $categoryBreakdown,
            'paymentStats' => $paymentStats,
            'recentUsers' => $recentUsers,
            'recentOrders' => $recentOrders,
            'selectedDays' => $days,
            // Keep backwards-compatible variables for existing tests:
            'usersCount' => $stats['users']['total'],
            'organizersCount' => $stats['users']['organizers'],
            'customersCount' => $stats['users']['customers'],
        ]);
    }

    /**
     * AJAX endpoint to fetch sales timeline dynamically.
     */
    public function timeline(Request $request): JsonResponse
    {
        $days = (int) $request->query('days', 30);
        if (!in_array($days, [7, 14, 30, 90], true)) {
            $days = 30;
        }

        $timeline = $this->analyticsService->getSalesTimeline($days);

        return response()->json($timeline);
    }
}
