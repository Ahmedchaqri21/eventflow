<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class Ticket extends Model
{
    use HasFactory;

    protected $fillable = [
        'reservation_id',
        'seat_id',
        'ticket_number',
        'uuid',
        'hmac_signature',
        'status',
        'checked_in_at',
        'checked_in_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'checked_in_at' => 'datetime',
        ];
    }

    /**
     * Associated reservation.
     */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    /**
     * Associated seat.
     */
    public function seat(): BelongsTo
    {
        return $this->belongsTo(Seat::class);
    }

    /**
     * Agent / Organizer who checked in the attendee.
     */
    public function checkedInBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by_user_id');
    }

    /**
     * Direct relationship to Event.
     */
    public function event(): HasOneThrough
    {
        return $this->hasOneThrough(
            Event::class,
            Reservation::class,
            'id',         // Foreign key on reservations table...
            'id',         // Foreign key on events table...
            'reservation_id', // Local key on tickets table...
            'event_id'    // Local key on reservations table...
        );
    }

    /**
     * Compute HMAC-SHA256 signature for ticket payload.
     */
    public static function computeSignature(string $uuid, string $ticketNumber, int $seatId, int $eventId): string
    {
        $payload = "{$uuid}|{$ticketNumber}|{$seatId}|{$eventId}";
        $secretKey = config('app.key');

        return hash_hmac('sha256', $payload, $secretKey);
    }

    /**
     * Verify whether a signature matches this ticket's cryptographic hash.
     */
    public function verifySignature(?string $signature = null): bool
    {
        $eventId = $this->reservation?->event_id ?? $this->seat?->event_id;

        if (!$eventId) {
            return false;
        }

        $expected = self::computeSignature(
            $this->uuid,
            $this->ticket_number,
            $this->seat_id,
            (int) $eventId
        );

        if (!hash_equals($this->hmac_signature, $expected)) {
            return false;
        }

        if ($signature !== null) {
            return hash_equals($this->hmac_signature, $signature);
        }

        return true;
    }

    /**
     * Get structured QR payload array.
     */
    public function getQrPayloadAttribute(): array
    {
        return [
            'uuid' => $this->uuid,
            'ticket_no' => $this->ticket_number,
            'seat_id' => $this->seat_id,
            'event_id' => $this->reservation->event_id ?? $this->seat->event_id,
            'sig' => $this->hmac_signature,
        ];
    }

    /**
     * Get JSON representation of QR payload.
     */
    public function getQrJsonAttribute(): string
    {
        return json_encode($this->qr_payload);
    }

    /**
     * Check if ticket is issued and ready to be used.
     */
    public function isIssued(): bool
    {
        return $this->status === 'issued';
    }

    /**
     * Check if ticket is already checked in.
     */
    public function isCheckedIn(): bool
    {
        return $this->status === 'checked_in';
    }

    /**
     * Check if ticket is revoked.
     */
    public function isRevoked(): bool
    {
        return $this->status === 'revoked';
    }

    /**
     * Mark ticket as checked in by an authorized user.
     */
    public function checkIn(int $agentUserId): bool
    {
        if ($this->status !== 'issued') {
            return false;
        }

        $this->update([
            'status' => 'checked_in',
            'checked_in_at' => now(),
            'checked_in_by_user_id' => $agentUserId,
        ]);

        return true;
    }
}
