<?php

namespace App\Http\Controllers;

use App\Exceptions\InvalidSeatSelectionException;
use App\Exceptions\SeatsUnavailableException;
use App\Http\Requests\Reservation\HoldSeatsRequest;
use App\Models\Event;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReservationController extends Controller
{
    /**
     * Display interactive seating plan for an event.
     */
    public function showSeatingPlan(Event $event): View
    {
        if ($event->status !== 'published') {
            $this->authorize('view', $event);
        }

        $event->load(['sections', 'venue']);

        return view('events.seating-plan', [
            'event' => $event,
            'sections' => $event->sections,
        ]);
    }

    /**
     * Atomically lock selected seats for 10 minutes.
     */
    public function hold(HoldSeatsRequest $request, Event $event, ReservationService $reservationService): JsonResponse
    {
        try {
            $reservation = $reservationService->holdSeats(
                $event->id,
                $request->validated('seat_ids'),
                Auth::id()
            );

            return response()->json([
                'success' => true,
                'message' => 'Vos places ont été bloquées avec succès pendant 10 minutes.',
                'reference' => $reservation->reference,
                'redirect_url' => route('reservations.checkout', $reservation->reference),
            ]);
        } catch (SeatsUnavailableException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'unavailable_seat_ids' => $e->getUnavailableSeatIds(),
            ], 409);
        } catch (InvalidSeatSelectionException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Une erreur inattendue est survenue lors de la réservation. Veuillez réessayer.',
            ], 500);
        }
    }

    /**
     * Show order checkout / recap page with 10-minute live countdown timer.
     */
    public function checkout(string $reference): View|RedirectResponse
    {
        $reservation = Reservation::where('reference', $reference)
            ->with(['event.venue', 'items.seat.section'])
            ->firstOrFail();

        // Enforce customer ownership or admin
        if ($reservation->user_id !== Auth::id() && !Auth::user()->isAdmin()) {
            abort(403, "Vous n'avez pas accès à cette commande.");
        }

        // Check if expired
        if ($reservation->isExpired()) {
            return redirect()->route('events.seats', $reservation->event->slug)
                ->with('error', 'Votre délai de 10 minutes pour finaliser la réservation est écoulé. Vos places ont été libérées.');
        }

        return view('reservations.checkout', [
            'reservation' => $reservation,
            'event' => $reservation->event,
            'items' => $reservation->items,
            'remainingSeconds' => $reservation->remaining_seconds,
        ]);
    }

    /**
     * Explicitly cancel a reservation and release seats immediately.
     */
    public function cancel(string $reference, ReservationService $reservationService): RedirectResponse
    {
        $reservation = Reservation::where('reference', $reference)->firstOrFail();

        $eventSlug = $reservation->event->slug;

        $reservationService->cancelReservation($reservation, Auth::id());

        return redirect()->route('events.seats', $eventSlug)
            ->with('info', 'Votre réservation a été annulée. Vos places ont été remises en vente.');
    }
}
