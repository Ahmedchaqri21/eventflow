<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ScannerController extends Controller
{
    public function __construct(
        protected TicketService $ticketService
    ) {}

    /**
     * Display Check-in Scanner dashboard for organizers.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();

        // Get events owned by organizer (or all if admin)
        $eventsQuery = Event::query()->with('venue');
        if (!$user->isAdmin()) {
            $eventsQuery->where('organizer_id', $user->id);
        }

        $events = $eventsQuery->orderBy('start_time', 'desc')->get();

        $selectedEventId = $request->query('event_id', $events->first()?->id);
        $selectedEvent = $selectedEventId ? $events->firstWhere('id', (int) $selectedEventId) : null;

        // Statistics for selected event
        $stats = [
            'total_issued' => 0,
            'checked_in' => 0,
            'remaining' => 0,
            'attendance_rate' => 0,
        ];

        $recentCheckIns = collect();

        if ($selectedEvent) {
            $ticketsQuery = Ticket::whereHas('reservation', function ($q) use ($selectedEvent) {
                $q->where('event_id', $selectedEvent->id);
            });

            $total = (clone $ticketsQuery)->count();
            $checkedIn = (clone $ticketsQuery)->where('status', 'checked_in')->count();

            $stats['total_issued'] = $total;
            $stats['checked_in'] = $checkedIn;
            $stats['remaining'] = max(0, $total - $checkedIn);
            $stats['attendance_rate'] = $total > 0 ? round(($checkedIn / $total) * 100, 1) : 0;

            $recentCheckIns = (clone $ticketsQuery)
                ->where('status', 'checked_in')
                ->with(['reservation.user', 'seat.section', 'checkedInBy'])
                ->orderBy('checked_in_at', 'desc')
                ->take(10)
                ->get();
        }

        return view('organizer.scanner', [
            'events' => $events,
            'selectedEvent' => $selectedEvent,
            'stats' => $stats,
            'recentCheckIns' => $recentCheckIns,
        ]);
    }

    /**
     * Process scanned QR payload via AJAX.
     */
    public function verify(Request $request): JsonResponse
    {
        $request->validate([
            'payload' => 'required|string|max:1000',
            'event_id' => 'nullable|integer',
        ]);

        $payload = $request->input('payload');
        $eventId = $request->input('event_id') ? (int) $request->input('event_id') : null;

        $result = $this->ticketService->checkInTicket(
            $payload,
            Auth::user(),
            $eventId
        );

        $status = $result['success'] ? 200 : match ($result['code']) {
            'NOT_FOUND' => 404,
            'UNAUTHORIZED_ORGANIZER' => 403,
            'INVALID_SIGNATURE', 'WRONG_EVENT', 'ALREADY_USED', 'REVOKED' => 422,
            default => 400,
        };

        $ticketData = null;
        if (isset($result['ticket']) && $result['ticket']) {
            $t = $result['ticket'];
            $ticketData = [
                'ticket_number' => $t->ticket_number,
                'uuid' => $t->uuid,
                'status' => $t->status,
                'attendee_name' => $t->reservation->user->name ?? 'Client',
                'attendee_email' => $t->reservation->user->email ?? '',
                'event_title' => $t->reservation->event->title ?? '',
                'section_name' => $t->seat->section->name ?? '',
                'seat_label' => "Rang {$t->seat->row_label}, Place {$t->seat->seat_number}",
                'checked_in_at' => $t->checked_in_at ? $t->checked_in_at->format('d/m/Y H:i:s') : null,
                'checked_in_by' => $t->checkedInBy->name ?? 'Agent',
            ];
        }

        return response()->json([
            'success' => $result['success'],
            'code' => $result['code'],
            'message' => $result['message'],
            'ticket' => $ticketData,
        ], $status);
    }
}
