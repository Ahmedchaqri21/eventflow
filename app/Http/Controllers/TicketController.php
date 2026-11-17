<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function __construct(
        protected TicketService $ticketService
    ) {}

    /**
     * Show e-ticket with live cryptographic QR code.
     */
    public function show(string $uuid): View|RedirectResponse
    {
        $ticket = Ticket::where('uuid', $uuid)
            ->with(['reservation.user', 'reservation.event.venue', 'seat.section'])
            ->firstOrFail();

        $user = Auth::user();

        // Enforce authorization: ticket owner, organizer of the event, or admin
        $isOwner = $user && (int) $ticket->reservation->user_id === (int) $user->id;
        $isOrganizer = $user && (int) $ticket->reservation->event->organizer_id === (int) $user->id;
        $isAdmin = $user && $user->isAdmin();

        if (!$isOwner && !$isOrganizer && !$isAdmin) {
            abort(403, "Vous n'avez pas l'autorisation de consulter ce billet.");
        }

        $qrCodeSvg = $this->ticketService->generateQrCodeSvg($ticket, 220);

        return view('tickets.show', [
            'ticket' => $ticket,
            'event' => $ticket->reservation->event,
            'venue' => $ticket->reservation->event->venue,
            'seat' => $ticket->seat,
            'section' => $ticket->seat->section,
            'qrCodeSvg' => $qrCodeSvg,
        ]);
    }

    /**
     * Printable / PDF-ready ticket layout.
     */
    public function printable(string $uuid): View
    {
        $ticket = Ticket::where('uuid', $uuid)
            ->with(['reservation.user', 'reservation.event.venue', 'seat.section'])
            ->firstOrFail();

        $user = Auth::user();
        $isOwner = $user && (int) $ticket->reservation->user_id === (int) $user->id;
        $isOrganizer = $user && (int) $ticket->reservation->event->organizer_id === (int) $user->id;
        $isAdmin = $user && $user->isAdmin();

        if (!$isOwner && !$isOrganizer && !$isAdmin) {
            abort(403, "Vous n'avez pas l'autorisation d'imprimer ce billet.");
        }

        $qrCodeSvg = $this->ticketService->generateQrCodeSvg($ticket, 180);

        return view('tickets.printable', [
            'ticket' => $ticket,
            'event' => $ticket->reservation->event,
            'venue' => $ticket->reservation->event->venue,
            'seat' => $ticket->seat,
            'section' => $ticket->seat->section,
            'qrCodeSvg' => $qrCodeSvg,
        ]);
    }

    /**
     * Customer Tickets List view.
     */
    public function customerTickets(): View
    {
        $user = Auth::user();

        $tickets = Ticket::whereHas('reservation', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })
        ->with(['reservation.event.venue', 'seat.section'])
        ->latest()
        ->paginate(10);

        return view('customer.tickets', [
            'tickets' => $tickets,
        ]);
    }
}
