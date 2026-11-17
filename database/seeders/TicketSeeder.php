<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\Seat;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TicketSeeder extends Seeder
{
    /**
     * Seed sample confirmed reservation, payment, and electronic tickets.
     */
    public function run(): void
    {
        $customer = User::where('email', 'client@eventflow.ma')->first();
        if (!$customer) {
            return;
        }

        $event = Event::published()->first();
        if (!$event) {
            return;
        }

        // Check if customer already has a reservation
        if (Reservation::where('user_id', $customer->id)->exists()) {
            return;
        }

        $seats = Seat::where('event_id', $event->id)
            ->where('status', 'available')
            ->take(2)
            ->get();

        if ($seats->count() < 2) {
            return;
        }

        $totalAmount = 0.0;
        foreach ($seats as $s) {
            $totalAmount += (float) $s->section->price;
        }

        $reservation = Reservation::create([
            'reference' => 'RES-2026-SEEDED-' . strtoupper(Str::random(4)),
            'user_id' => $customer->id,
            'event_id' => $event->id,
            'total_amount' => $totalAmount,
            'status' => 'confirmed',
            'expires_at' => now()->addMinutes(10),
        ]);

        foreach ($seats as $s) {
            ReservationItem::create([
                'reservation_id' => $reservation->id,
                'seat_id' => $s->id,
                'unit_price' => $s->section->price,
            ]);

            $s->update([
                'status' => 'booked',
            ]);
        }

        Payment::create([
            'reservation_id' => $reservation->id,
            'transaction_reference' => 'tx_sim_seeded_' . Str::random(12),
            'idempotency_key' => 'idemp_seeded_' . Str::random(16),
            'amount' => $totalAmount,
            'payment_method' => 'simulation',
            'status' => 'completed',
            'raw_response' => [
                'gateway' => 'simulation',
                'action' => 'success',
                'note' => 'Seeded test payment for demonstration',
            ],
        ]);

        $ticketService = app(TicketService::class);
        $ticketService->issueTicketsForReservation($reservation);
    }
}
