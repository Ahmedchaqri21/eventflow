<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Event;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Seat;
use App\Models\Ticket;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    /**
     * Get overarching platform governance metrics for Admin.
     *
     * @return array<string, mixed>
     */
    public function getAdminGlobalStats(): array
    {
        $usersCount = User::count();
        $organizersCount = User::where('role', 'organizer')->count();
        $customersCount = User::where('role', 'customer')->count();
        $adminsCount = User::where('role', 'admin')->count();
        $activeUsersCount = User::where('is_active', true)->count();

        $eventsCount = Event::count();
        $publishedEventsCount = Event::where('status', 'published')->count();
        $upcomingEventsCount = Event::published()->where('start_time', '>', now())->count();
        $draftEventsCount = Event::where('status', 'draft')->count();

        $reservationsTotal = Reservation::count();
        $reservationsConfirmed = Reservation::where('status', 'confirmed')->count();
        $reservationsPending = Reservation::where('status', 'pending')->count();
        $reservationsCancelled = Reservation::where('status', 'cancelled')->count();
        $reservationsExpired = Reservation::where('status', 'expired')->count();

        // Revenue calculations (only confirmed reservations with completed payments)
        $totalRevenue = (float) Payment::where('status', 'completed')->sum('amount');

        $revenueThisMonth = (float) Payment::where('status', 'completed')
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('amount');

        $revenueToday = (float) Payment::where('status', 'completed')
            ->where('created_at', '>=', now()->startOfDay())
            ->sum('amount');

        $averageOrderValue = $reservationsConfirmed > 0
            ? round($totalRevenue / $reservationsConfirmed, 2)
            : 0.0;

        $cancellationRate = $reservationsTotal > 0
            ? round(($reservationsCancelled / $reservationsTotal) * 100, 1)
            : 0.0;

        $totalTicketsIssued = Ticket::where('status', '!=', 'revoked')->count();
        $totalTicketsCheckedIn = Ticket::where('status', 'checked_in')->count();
        $globalAttendanceRate = $totalTicketsIssued > 0
            ? round(($totalTicketsCheckedIn / $totalTicketsIssued) * 100, 1)
            : 0.0;

        return [
            'users' => [
                'total' => $usersCount,
                'organizers' => $organizersCount,
                'customers' => $customersCount,
                'admins' => $adminsCount,
                'active' => $activeUsersCount,
            ],
            'events' => [
                'total' => $eventsCount,
                'published' => $publishedEventsCount,
                'upcoming' => $upcomingEventsCount,
                'draft' => $draftEventsCount,
            ],
            'reservations' => [
                'total' => $reservationsTotal,
                'confirmed' => $reservationsConfirmed,
                'pending' => $reservationsPending,
                'cancelled' => $reservationsCancelled,
                'expired' => $reservationsExpired,
                'cancellation_rate' => $cancellationRate,
            ],
            'financial' => [
                'total_revenue' => $totalRevenue,
                'revenue_this_month' => $revenueThisMonth,
                'revenue_today' => $revenueToday,
                'average_order_value' => $averageOrderValue,
            ],
            'tickets' => [
                'total_issued' => $totalTicketsIssued,
                'checked_in' => $totalTicketsCheckedIn,
                'attendance_rate' => $globalAttendanceRate,
            ],
        ];
    }

    /**
     * Get platform sales timeline for Chart.js.
     *
     * @param int $days (e.g. 7, 30)
     * @return array{labels: array<string>, revenue: array<float>, orders: array<int>}
     */
    public function getSalesTimeline(int $days = 30, ?int $organizerId = null): array
    {
        $startDate = Carbon::today()->subDays($days - 1);
        $endDate = Carbon::today()->endOfDay();

        $query = Payment::where('payments.status', 'completed')
            ->whereBetween('payments.created_at', [$startDate, $endDate]);

        if ($organizerId !== null) {
            $query->join('reservations', 'reservations.id', '=', 'payments.reservation_id')
                ->join('events', 'events.id', '=', 'reservations.event_id')
                ->where('events.organizer_id', $organizerId);
        }

        $payments = $query->select(
            DB::raw('DATE(payments.created_at) as date'),
            DB::raw('SUM(payments.amount) as daily_revenue'),
            DB::raw('COUNT(payments.id) as daily_orders')
        )
        ->groupBy('date')
        ->orderBy('date', 'asc')
        ->get()
        ->keyBy('date');

        $labels = [];
        $revenue = [];
        $orders = [];

        for ($i = 0; $i < $days; $i++) {
            $currentDay = $startDate->copy()->addDays($i);
            $dateStr = $currentDay->format('Y-m-d');
            $label = $currentDay->format('d/m');

            $labels[] = $label;
            $revenue[] = isset($payments[$dateStr]) ? (float) $payments[$dateStr]->daily_revenue : 0.0;
            $orders[] = isset($payments[$dateStr]) ? (int) $payments[$dateStr]->daily_orders : 0;
        }

        return [
            'labels' => $labels,
            'revenue' => $revenue,
            'orders' => $orders,
        ];
    }

    /**
     * Get top events by revenue and ticket volume.
     */
    public function getTopEvents(int $limit = 5, ?int $organizerId = null): Collection
    {
        $query = Event::with(['venue', 'category', 'organizer'])
            ->withCount(['tickets as tickets_sold_count' => function ($q) {
                $q->where('tickets.status', '!=', 'revoked');
            }])
            ->withSum(['reservations as total_revenue' => function ($q) {
                $q->where('reservations.status', 'confirmed');
            }], 'total_amount');

        if ($organizerId !== null) {
            $query->where('organizer_id', $organizerId);
        }

        return $query->orderByDesc('total_revenue')
            ->take($limit)
            ->get();
    }

    /**
     * Get revenue and tickets sold breakdown by category.
     */
    public function getCategoryBreakdown(): array
    {
        $categories = Category::orderBy('name')->get();

        // Single aggregate query for category revenues
        $revenues = DB::table('categories')
            ->join('events', 'events.category_id', '=', 'categories.id')
            ->join('reservations', 'reservations.event_id', '=', 'events.id')
            ->where('reservations.status', 'confirmed')
            ->select('categories.id', DB::raw('SUM(reservations.total_amount) as total_rev'))
            ->groupBy('categories.id')
            ->pluck('total_rev', 'categories.id');

        // Single aggregate query for category tickets
        $tickets = DB::table('categories')
            ->join('events', 'events.category_id', '=', 'categories.id')
            ->join('reservations', 'reservations.event_id', '=', 'events.id')
            ->join('tickets', 'tickets.reservation_id', '=', 'reservations.id')
            ->where('tickets.status', '!=', 'revoked')
            ->select('categories.id', DB::raw('COUNT(tickets.id) as total_tkt'))
            ->groupBy('categories.id')
            ->pluck('total_tkt', 'categories.id');

        $labels = [];
        $revenue = [];
        $ticketsCount = [];

        foreach ($categories as $cat) {
            $labels[] = $cat->name;
            $revenue[] = (float) ($revenues[$cat->id] ?? 0.0);
            $ticketsCount[] = (int) ($tickets[$cat->id] ?? 0);
        }

        return [
            'labels' => $labels,
            'revenue' => $revenue,
            'tickets' => $ticketsCount,
        ];
    }

    /**
     * Get payment gateway statistics (completed, failed, success rate).
     */
    public function getPaymentStats(): array
    {
        $total = Payment::count();
        $completed = Payment::where('status', 'completed')->count();
        $failed = Payment::where('status', 'failed')->count();
        $pending = Payment::where('status', 'pending')->count();

        $successRate = $total > 0 ? round(($completed / $total) * 100, 1) : 0.0;

        return [
            'total' => $total,
            'completed' => $completed,
            'failed' => $failed,
            'pending' => $pending,
            'success_rate' => $successRate,
        ];
    }

    /**
     * Get comprehensive statistics for an Organizer.
     *
     * @param int $organizerId
     * @return array<string, mixed>
     */
    public function getOrganizerStats(int $organizerId): array
    {
        $events = Event::where('organizer_id', $organizerId)->get();
        $eventIds = $events->pluck('id')->all();

        $eventsCount = $events->count();
        $publishedCount = $events->where('status', 'published')->count();
        $draftCount = $events->where('status', 'draft')->count();

        // Calculate total seat capacity for organizer's events
        $totalSeats = Seat::whereIn('event_id', $eventIds)->count();
        $bookedSeats = Seat::whereIn('event_id', $eventIds)->where('status', 'booked')->count();
        $availableSeats = Seat::whereIn('event_id', $eventIds)->where('status', 'available')->count();

        $fillRate = $totalSeats > 0 ? round(($bookedSeats / $totalSeats) * 100, 1) : 0.0;

        // Total revenue generated by organizer's events
        $totalRevenue = (float) Reservation::whereIn('event_id', $eventIds)
            ->where('status', 'confirmed')
            ->sum('total_amount');

        $revenueThisMonth = (float) Reservation::whereIn('event_id', $eventIds)
            ->where('status', 'confirmed')
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('total_amount');

        // Total reservations
        $reservationsTotal = Reservation::whereIn('event_id', $eventIds)->count();
        $reservationsConfirmed = Reservation::whereIn('event_id', $eventIds)->where('status', 'confirmed')->count();
        $reservationsCancelled = Reservation::whereIn('event_id', $eventIds)->where('status', 'cancelled')->count();

        $cancellationRate = $reservationsTotal > 0
            ? round(($reservationsCancelled / $reservationsTotal) * 100, 1)
            : 0.0;

        // Tickets & check-in attendance
        $ticketsIssued = Ticket::whereHas('reservation', function ($q) use ($eventIds) {
            $q->whereIn('event_id', $eventIds);
        })->where('status', '!=', 'revoked')->count();

        $ticketsCheckedIn = Ticket::whereHas('reservation', function ($q) use ($eventIds) {
            $q->whereIn('event_id', $eventIds);
        })->where('status', 'checked_in')->count();

        $attendanceRate = $ticketsIssued > 0
            ? round(($ticketsCheckedIn / $ticketsIssued) * 100, 1)
            : 0.0;

        return [
            'events_count' => $eventsCount,
            'published_count' => $publishedCount,
            'draft_count' => $draftCount,
            'total_seats' => $totalSeats,
            'booked_seats' => $bookedSeats,
            'available_seats' => $availableSeats,
            'fill_rate' => $fillRate,
            'total_revenue' => $totalRevenue,
            'revenue_this_month' => $revenueThisMonth,
            'reservations_total' => $reservationsTotal,
            'reservations_confirmed' => $reservationsConfirmed,
            'reservations_cancelled' => $reservationsCancelled,
            'cancellation_rate' => $cancellationRate,
            'tickets_issued' => $ticketsIssued,
            'tickets_checked_in' => $ticketsCheckedIn,
            'attendance_rate' => $attendanceRate,
        ];
    }

    /**
     * Get detailed performance per event for a given organizer.
     */
    public function getOrganizerEventsPerformance(int $organizerId): Collection
    {
        return Event::where('organizer_id', $organizerId)
            ->with(['venue', 'category'])
            ->withCount([
                'seats as total_seats_count',
                'seats as booked_seats_count' => function ($q) {
                    $q->where('seats.status', 'booked');
                },
                'tickets as tickets_sold_count' => function ($q) {
                    $q->where('tickets.status', '!=', 'revoked');
                },
                'tickets as tickets_checked_in_count' => function ($q) {
                    $q->where('tickets.status', 'checked_in');
                }
            ])
            ->withSum(['reservations as total_revenue' => function ($q) {
                $q->where('reservations.status', 'confirmed');
            }], 'total_amount')
            ->orderBy('start_time', 'desc')
            ->get()
            ->map(function ($event) {
                $total = $event->total_seats_count ?: 1;
                $event->fill_rate = round(($event->booked_seats_count / $total) * 100, 1);
                $event->attendance_rate = $event->tickets_sold_count > 0
                    ? round(($event->tickets_checked_in_count / $event->tickets_sold_count) * 100, 1)
                    : 0.0;
                return $event;
            });
    }

    /**
     * Customer overview stats.
     */
    public function getCustomerStats(int $userId): array
    {
        $reservationsQuery = Reservation::where('user_id', $userId);

        $totalOrders = (clone $reservationsQuery)->count();
        $confirmedOrders = (clone $reservationsQuery)->where('status', 'confirmed')->count();
        $totalSpent = (float) (clone $reservationsQuery)->where('status', 'confirmed')->sum('total_amount');

        $ticketsQuery = Ticket::whereHas('reservation', function ($q) use ($userId) {
            $q->where('user_id', $userId);
        });

        $ticketsTotal = (clone $ticketsQuery)->count();
        $ticketsValid = (clone $ticketsQuery)->where('status', 'issued')->count();
        $ticketsUsed = (clone $ticketsQuery)->where('status', 'checked_in')->count();

        return [
            'total_orders' => $totalOrders,
            'confirmed_orders' => $confirmedOrders,
            'total_spent' => $totalSpent,
            'tickets_total' => $ticketsTotal,
            'tickets_valid' => $ticketsValid,
            'tickets_used' => $ticketsUsed,
        ];
    }
}
