<?php

namespace App\Services;

use App\Exceptions\InvalidSeatSelectionException;
use App\Exceptions\SeatsUnavailableException;
use App\Models\Event;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\Seat;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReservationService
{
    /**
     * Get real-time status of all seats for an event with opportunistic lock cleanup.
     */
    public function getSeatsStatusForEvent(Event $event, ?int $currentUserId = null): array
    {
        // 1. Opportunistic release of expired locks
        $this->opportunisticCleanupForEvent($event->id);

        // 2. Fetch sections and seats
        $sections = $event->sections()
            ->with(['seats' => function ($query) {
                $query->orderBy('row_label')->orderBy('seat_number');
            }])
            ->get();

        $sectionsData = [];
        $now = Carbon::now();

        foreach ($sections as $section) {
            $seatsData = [];
            foreach ($section->seats as $seat) {
                $isMine = ($currentUserId && $seat->locked_by_user_id === $currentUserId && $seat->status === 'locked');
                $isLocked = ($seat->status === 'locked' && $seat->locked_until && $seat->locked_until->isFuture());

                $status = 'available';
                if ($seat->status === 'booked' || $seat->status === 'blocked') {
                    $status = $seat->status;
                } elseif ($isLocked) {
                    $status = $isMine ? 'selected_by_me' : 'locked';
                }

                $seatsData[] = [
                    'id' => $seat->id,
                    'row' => $seat->row_label,
                    'number' => $seat->seat_number,
                    'x' => $seat->coord_x,
                    'y' => $seat->coord_y,
                    'status' => $status,
                    'price' => (float) $section->price,
                    'is_mine' => $isMine,
                    'expires_in' => ($isMine && $seat->locked_until) ? max(0, $now->diffInSeconds($seat->locked_until, false)) : 0,
                ];
            }

            $sectionsData[] = [
                'id' => $section->id,
                'name' => $section->name,
                'price' => (float) $section->price,
                'color' => $section->color_code,
                'seats' => $seatsData,
            ];
        }

        return [
            'event_id' => $event->id,
            'title' => $event->title,
            'sections' => $sectionsData,
        ];
    }

    /**
     * Atomically lock selected seats for 10 minutes under a pessimistic transaction.
     *
     * @param int $eventId
     * @param array<int> $seatIds
     * @param int $userId
     * @return Reservation
     * @throws InvalidSeatSelectionException
     * @throws SeatsUnavailableException
     */
    public function holdSeats(int $eventId, array $seatIds, int $userId): Reservation
    {
        // Rule: 1 to 6 seats max
        $count = count($seatIds);
        if ($count < 1 || $count > 6) {
            throw new InvalidSeatSelectionException("Vous devez sélectionner entre 1 et 6 places maximum par commande.");
        }

        // Rule: Deterministic sorting to eradicate SQL deadlocks in InnoDB
        sort($seatIds, SORT_NUMERIC);

        return DB::transaction(function () use ($eventId, $seatIds, $userId) {
            $now = Carbon::now();
            $expiresAt = $now->copy()->addMinutes(10);

            // 1. Opportunistic release of expired seats in this event
            $this->opportunisticCleanupForEvent($eventId);

            // 2. Pessimistic Row Lock (SELECT ... FOR UPDATE)
            $seats = Seat::where('event_id', $eventId)
                ->whereIn('id', $seatIds)
                ->lockForUpdate() // <--- CRITICAL: Pessimistic Row Lock
                ->with('section')
                ->get();

            if ($seats->count() !== count($seatIds)) {
                throw new SeatsUnavailableException("Certaines places sélectionnées n'existent pas.");
            }

            // 3. Verify availability of every single seat
            $unavailableSeats = [];
            foreach ($seats as $seat) {
                // A seat is available if it's 'available', OR if it was already locked by the same user
                $isHeldByOther = ($seat->status === 'locked' && $seat->locked_by_user_id !== $userId && $seat->locked_until > $now);

                if ($seat->status === 'booked' || $seat->status === 'blocked' || $isHeldByOther) {
                    $unavailableSeats[] = "Rang {$seat->row_label} - N°{$seat->seat_number}";
                }
            }

            if (!empty($unavailableSeats)) {
                throw new SeatsUnavailableException(
                    "Les places suivantes ne sont plus disponibles : " . implode(', ', $unavailableSeats) . ". Veuillez en choisir d'autres.",
                    $seatIds
                );
            }

            // 4. Calculate total amount strictly from database section prices (Zero client trust)
            $totalAmount = 0.0;
            foreach ($seats as $seat) {
                $totalAmount += (float) $seat->section->price;
            }

            // 5. Create pending Reservation
            $reference = 'RES-' . strtoupper(Str::random(10));

            $reservation = Reservation::create([
                'reference' => $reference,
                'user_id' => $userId,
                'event_id' => $eventId,
                'total_amount' => $totalAmount,
                'status' => 'pending',
                'expires_at' => $expiresAt,
            ]);

            // 6. Lock seats and record reservation items
            foreach ($seats as $seat) {
                $seat->update([
                    'status' => 'locked',
                    'locked_until' => $expiresAt,
                    'locked_by_user_id' => $userId,
                ]);

                ReservationItem::create([
                    'reservation_id' => $reservation->id,
                    'seat_id' => $seat->id,
                    'unit_price' => $seat->section->price,
                ]);
            }

            return $reservation;
        }, 5); // 5 retries in case of transient contention
    }

    /**
     * Cancel a pending reservation and release its seats immediately.
     */
    public function cancelReservation(Reservation $reservation, int $userId): void
    {
        if ($reservation->user_id !== $userId && !auth()->user()?->isAdmin()) {
            abort(403, "Vous n'êtes pas autorisé à annuler cette réservation.");
        }

        DB::transaction(function () use ($reservation) {
            if ($reservation->status === 'pending') {
                $seatIds = $reservation->items()->pluck('seat_id')->toArray();

                Seat::whereIn('id', $seatIds)->update([
                    'status' => 'available',
                    'locked_until' => null,
                    'locked_by_user_id' => null,
                ]);

                $reservation->update(['status' => 'cancelled']);
            }
        });
    }

    /**
     * Release all expired reservations and orphan locked seats.
     */
    public function releaseExpiredReservations(): int
    {
        $now = Carbon::now();
        $releasedCount = 0;

        // 1. Expire pending reservations
        $expiredReservations = Reservation::where('status', 'pending')
            ->where('expires_at', '<', $now)
            ->with('items')
            ->get();

        foreach ($expiredReservations as $res) {
            DB::transaction(function () use ($res) {
                $seatIds = $res->items->pluck('seat_id')->toArray();

                Seat::whereIn('id', $seatIds)
                    ->where('status', 'locked')
                    ->update([
                        'status' => 'available',
                        'locked_until' => null,
                        'locked_by_user_id' => null,
                    ]);

                $res->update(['status' => 'expired']);
            });

            $releasedCount++;
        }

        // 2. Release any orphan locked seats whose timer expired
        Seat::where('status', 'locked')
            ->where('locked_until', '<', $now)
            ->update([
                'status' => 'available',
                'locked_until' => null,
                'locked_by_user_id' => null,
            ]);

        return $releasedCount;
    }

    /**
     * Opportunistic fast cleanup for a specific event.
     */
    private function opportunisticCleanupForEvent(int $eventId): void
    {
        $now = Carbon::now();

        // Expire reservations for this event
        $expired = Reservation::where('event_id', $eventId)
            ->where('status', 'pending')
            ->where('expires_at', '<', $now)
            ->get();

        foreach ($expired as $res) {
            $seatIds = $res->items()->pluck('seat_id')->toArray();
            Seat::whereIn('id', $seatIds)->update([
                'status' => 'available',
                'locked_until' => null,
                'locked_by_user_id' => null,
            ]);
            $res->update(['status' => 'expired']);
        }

        // Release orphan locked seats
        Seat::where('event_id', $eventId)
            ->where('status', 'locked')
            ->where('locked_until', '<', $now)
            ->update([
                'status' => 'available',
                'locked_until' => null,
                'locked_by_user_id' => null,
            ]);
    }
}
