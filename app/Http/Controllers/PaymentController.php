<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Seat;
use App\Services\Payment\PaymentGatewayInterface;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentGatewayInterface $paymentGateway,
        protected TicketService $ticketService
    ) {}

    /**
     * Display payment checkout page.
     */
    public function show(string $reference): View|RedirectResponse
    {
        $reservation = Reservation::where('reference', $reference)
            ->with(['event.venue', 'items.seat.section', 'payment'])
            ->firstOrFail();

        // Enforce user ownership or admin
        if ($reservation->user_id !== Auth::id() && !Auth::user()->isAdmin()) {
            abort(403, "Vous n'avez pas l'autorisation d'accéder à ce paiement.");
        }

        // If already paid and confirmed, redirect straight to confirmation
        if ($reservation->isConfirmed()) {
            return redirect()->route('reservations.confirmation', $reservation->reference);
        }

        // If expired, reject and redirect to seat selection
        if ($reservation->isExpired()) {
            return redirect()->route('events.seats', $reservation->event->slug)
                ->with('error', 'Le délai de 10 minutes pour régler cette réservation est expiré. Les places ont été libérées.');
        }

        $idempotencyKey = 'idemp_' . Str::random(24);

        return view('reservations.payment', [
            'reservation' => $reservation,
            'event' => $reservation->event,
            'items' => $reservation->items,
            'idempotencyKey' => $idempotencyKey,
            'remainingSeconds' => $reservation->remaining_seconds,
        ]);
    }

    /**
     * Process payment with server-side validation, idempotency and pessimistic locking.
     */
    public function process(Request $request, string $reference): RedirectResponse
    {
        $validated = $request->validate([
            'idempotency_key' => 'required|string|max:64',
            'card_holder' => 'nullable|string|max:100',
            'card_number' => 'nullable|string|max:30',
            'expiry' => 'nullable|string|max:10',
            'cvv' => 'nullable|string|max:4',
            'simulation_action' => 'nullable|string|in:success,fail',
        ]);

        $idempotencyKey = $validated['idempotency_key'];

        // Idempotency check: if this key was already processed successfully, redirect to confirmation immediately
        $existingPayment = Payment::where('idempotency_key', $idempotencyKey)->first();
        if ($existingPayment) {
            if ($existingPayment->isCompleted()) {
                return redirect()->route('reservations.confirmation', $reference)
                    ->with('info', 'Cette transaction a déjà été traitée avec succès.');
            }
        }

        return DB::transaction(function () use ($reference, $validated, $idempotencyKey, $request) {
            // Lock reservation row
            $reservation = Reservation::where('reference', $reference)
                ->lockForUpdate()
                ->firstOrFail();

            // Authorization check
            if ($reservation->user_id !== Auth::id() && !Auth::user()->isAdmin()) {
                abort(403, "Vous n'avez pas l'autorisation d'accéder à ce paiement.");
            }

            // Already confirmed?
            if ($reservation->status === 'confirmed') {
                return redirect()->route('reservations.confirmation', $reservation->reference);
            }

            // Expired?
            if ($reservation->isExpired()) {
                return redirect()->route('events.seats', $reservation->event->slug)
                    ->with('error', 'Le délai de 10 minutes pour régler cette réservation est expiré.');
            }

            // Execute charge via gateway
            $result = $this->paymentGateway->charge($reservation, $validated, $idempotencyKey);

            // Record payment transaction in database
            $payment = Payment::create([
                'reservation_id' => $reservation->id,
                'transaction_reference' => $result->transactionReference,
                'idempotency_key' => $idempotencyKey,
                'amount' => $reservation->total_amount,
                'payment_method' => $request->input('payment_method', 'simulation'),
                'status' => $result->success ? 'completed' : 'failed',
                'raw_response' => $result->rawResponse,
            ]);

            if (!$result->success) {
                return redirect()->route('reservations.pay', $reservation->reference)
                    ->with('error', $result->errorMessage ?? 'Le paiement a échoué. Veuillez vérifier vos coordonnées bancaires.');
            }

            // Confirm reservation
            $reservation->update([
                'status' => 'confirmed',
            ]);

            // Mark seats as permanently booked
            $seatIds = $reservation->items()->pluck('seat_id')->all();
            Seat::whereIn('id', $seatIds)->update([
                'status' => 'booked',
                'locked_until' => null,
                'locked_by_user_id' => null,
            ]);

            // Automatically issue tamper-proof electronic tickets with HMAC-SHA256
            $this->ticketService->issueTicketsForReservation($reservation);

            return redirect()->route('reservations.confirmation', $reservation->reference)
                ->with('success', 'Paiement validé avec succès ! Vos billets électroniques sont prêts.');
        });
    }

    /**
     * Webhook endpoint for asynchronous gateway notifications with cryptographic signature verification.
     */
    public function webhook(Request $request): JsonResponse
    {
        if (!$this->paymentGateway->verifyWebhook($request)) {
            return response()->json([
                'error' => 'Invalid cryptographic signature',
            ], 403);
        }

        $payload = $this->paymentGateway->parseWebhook($request);

        $reference = $payload['reservation_reference'];
        if (!$reference) {
            return response()->json(['error' => 'Missing reservation reference'], 422);
        }

        $reservation = Reservation::where('reference', $reference)->first();
        if (!$reservation) {
            return response()->json(['error' => 'Reservation not found'], 404);
        }

        if ($payload['status'] === 'completed' && $reservation->status !== 'confirmed') {
            DB::transaction(function () use ($reservation, $payload) {
                $reservation->update(['status' => 'confirmed']);

                $seatIds = $reservation->items()->pluck('seat_id')->all();
                Seat::whereIn('id', $seatIds)->update([
                    'status' => 'booked',
                    'locked_until' => null,
                    'locked_by_user_id' => null,
                ]);

                Payment::firstOrCreate(
                    ['transaction_reference' => $payload['transaction_reference']],
                    [
                        'reservation_id' => $reservation->id,
                        'idempotency_key' => 'wh_' . Str::random(24),
                        'amount' => $payload['amount'] > 0 ? $payload['amount'] : $reservation->total_amount,
                        'payment_method' => 'webhook',
                        'status' => 'completed',
                        'raw_response' => $payload,
                    ]
                );

                $this->ticketService->issueTicketsForReservation($reservation);
            });
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Webhook processed successfully',
        ]);
    }

    /**
     * Confirmation order page.
     */
    public function confirmation(string $reference): View|RedirectResponse
    {
        $reservation = Reservation::where('reference', $reference)
            ->with(['event.venue', 'items.seat.section', 'payment', 'tickets'])
            ->firstOrFail();

        // Enforce user ownership or admin
        if ($reservation->user_id !== Auth::id() && !Auth::user()->isAdmin()) {
            abort(403, "Vous n'avez pas l'autorisation d'accéder à cette commande.");
        }

        // If not yet confirmed, redirect to payment
        if (!$reservation->isConfirmed()) {
            return redirect()->route('reservations.pay', $reservation->reference);
        }

        return view('reservations.confirmation', [
            'reservation' => $reservation,
            'event' => $reservation->event,
            'payment' => $reservation->payment,
            'tickets' => $reservation->tickets,
        ]);
    }
}
