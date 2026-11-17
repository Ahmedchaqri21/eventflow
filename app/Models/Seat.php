<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Seat extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'seating_section_id',
        'row_label',
        'seat_number',
        'coord_x',
        'coord_y',
        'status',
        'locked_until',
        'locked_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'seat_number' => 'integer',
            'coord_x' => 'integer',
            'coord_y' => 'integer',
            'locked_until' => 'datetime',
        ];
    }

    /**
     * Parent event.
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Section this seat belongs to.
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(SeatingSection::class, 'seating_section_id');
    }

    /**
     * User who has temporarily locked the seat.
     */
    public function lockedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by_user_id');
    }

    /**
     * Tickets associated with this seat.
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    /**
     * Check if the seat is available right now.
     */
    public function isAvailable(): bool
    {
        if ($this->status === 'available') {
            return true;
        }

        if ($this->status === 'locked' && $this->locked_until && $this->locked_until->isPast()) {
            return true;
        }

        return false;
    }

    /**
     * Check if seat is currently locked by a valid countdown.
     */
    public function isLocked(): bool
    {
        return $this->status === 'locked' && $this->locked_until && $this->locked_until->isFuture();
    }

    /**
     * Check if seat is permanently booked.
     */
    public function isBooked(): bool
    {
        return $this->status === 'booked';
    }
}
