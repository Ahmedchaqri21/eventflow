<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Reservation;
use App\Services\AnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrganizerDashboardController extends Controller
{
    public function __construct(
        protected AnalyticsService $analyticsService
    ) {}

    /**
     * Display the organizer's main operational & analytics dashboard.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $days = (int) $request->query('days', 30);
        if (!in_array($days, [7, 14, 30, 90], true)) {
            $days = 30;
        }

        $stats = $this->analyticsService->getOrganizerStats($user->id);
        $salesTimeline = $this->analyticsService->getSalesTimeline($days, $user->id);
        $eventsPerformance = $this->analyticsService->getOrganizerEventsPerformance($user->id);

        // Fetch paginated reservations for organizer's events only
        $reservationsQuery = Reservation::whereHas('event', function ($q) use ($user) {
            $q->where('organizer_id', $user->id);
        })
        ->with(['user', 'event.venue', 'items.seat.section', 'payment'])
        ->latest();

        if ($request->filled('event_id')) {
            $reservationsQuery->where('event_id', (int) $request->query('event_id'));
        }

        if ($request->filled('status')) {
            $reservationsQuery->where('status', $request->query('status'));
        }

        $reservations = $reservationsQuery->paginate(8)->withQueryString();

        $organizerEvents = Event::where('organizer_id', $user->id)->orderBy('title')->get();

        return view('organizer.dashboard', [
            'user' => $user,
            'stats' => $stats,
            'salesTimeline' => $salesTimeline,
            'eventsPerformance' => $eventsPerformance,
            'reservations' => $reservations,
            'organizerEvents' => $organizerEvents,
            'selectedDays' => $days,
            'selectedEventId' => $request->query('event_id'),
            'selectedStatus' => $request->query('status'),
            // Backward-compatible variables
            'eventsCount' => $stats['events_count'],
            'ticketsSoldCount' => $stats['booked_seats'],
            'totalRevenue' => $stats['total_revenue'],
        ]);
    }

    /**
     * Export organizer reservations data to CSV format.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $user = $request->user();

        $query = Reservation::whereHas('event', function ($q) use ($user) {
            $q->where('organizer_id', $user->id);
        })
        ->with(['user', 'event.venue', 'items.seat.section', 'payment'])
        ->latest();

        if ($request->filled('event_id')) {
            $query->where('event_id', (int) $request->query('event_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $filename = 'eventflow_reservations_' . date('Y-m-d_His') . '.csv';

        return Response::streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM for Microsoft Excel compatibility
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // CSV Header
            fputcsv($handle, [
                'Reference Commande',
                'Date de Reservation',
                'Titre Evenement',
                'Lieu',
                'Nom Client',
                'Email Client',
                'Telephone',
                'Nombre de Places',
                'Details Sieges',
                'Montant Total (MAD)',
                'Statut Reservation',
                'Reference Transaction',
                'Mode de Paiement',
            ], ';');

            $query->chunk(100, function ($reservations) use ($handle) {
                foreach ($reservations as $res) {
                    $seatDetails = $res->items->map(function ($item) {
                        return "Rang {$item->seat->row_label} N°{$item->seat->seat_number} ({$item->seat->section->name})";
                    })->implode(', ');

                    fputcsv($handle, [
                        $res->reference,
                        $res->created_at->format('d/m/Y H:i:s'),
                        $res->event->title ?? 'N/A',
                        $res->event->venue->name ?? 'N/A',
                        $res->user->name ?? 'N/A',
                        $res->user->email ?? 'N/A',
                        $res->user->phone ?? 'N/A',
                        $res->items->count(),
                        $seatDetails,
                        number_format($res->total_amount, 2, '.', ''),
                        strtoupper($res->status),
                        $res->payment->transaction_reference ?? 'N/A',
                        $res->payment->payment_method ?? 'N/A',
                    ], ';');
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
