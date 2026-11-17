<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\Ticket;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerDashboardController extends Controller
{
    public function __construct(
        protected AnalyticsService $analyticsService
    ) {}

    /**
     * Display the customer's orders and tickets dashboard.
     */
    public function orders(Request $request): View
    {
        $user = $request->user();

        $stats = $this->analyticsService->getCustomerStats($user->id);

        $reservations = Reservation::where('user_id', $user->id)
            ->with(['event.venue', 'items.seat.section', 'payment', 'tickets'])
            ->latest()
            ->paginate(10);

        // Quick access to currently valid upcoming tickets
        $activeTickets = Ticket::whereHas('reservation', function ($q) use ($user) {
            $q->where('user_id', $user->id);
        })
        ->where('status', 'issued')
        ->with(['reservation.event.venue', 'seat.section'])
        ->latest()
        ->take(3)
        ->get();

        return view('customer.dashboard', [
            'user' => $user,
            'stats' => $stats,
            'reservations' => $reservations,
            'orders' => $reservations, // for backwards compatibility
            'ticketsCount' => $stats['tickets_total'],
            'activeTickets' => $activeTickets,
        ]);
    }
}
