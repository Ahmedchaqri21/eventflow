<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'organizer_id',
        'category_id',
        'venue_id',
        'title',
        'slug',
        'description',
        'image_path',
        'start_time',
        'end_time',
        'doors_open_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'doors_open_at' => 'datetime',
        ];
    }

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($event) {
            if (empty($event->slug)) {
                $baseSlug = Str::slug($event->title);
                $event->slug = $baseSlug . '-' . Str::lower(Str::random(6));
            }
        });
    }

    /**
     * Organizer of the event.
     */
    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    /**
     * Category of the event.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Venue hosting the event.
     */
    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    /**
     * Seating sections.
     */
    public function sections(): HasMany
    {
        return $this->hasMany(SeatingSection::class);
    }

    /**
     * Individual seats.
     */
    public function seats(): HasMany
    {
        return $this->hasMany(Seat::class);
    }

    /**
     * Reservations placed for this event.
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /**
     * Electronic tickets issued for this event.
     */
    public function tickets(): HasManyThrough
    {
        return $this->hasManyThrough(Ticket::class, Reservation::class);
    }

    /**
     * Scope for published events.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    /**
     * Scope for upcoming events.
     */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('start_time', '>=', now());
    }

    /**
     * Accessor for full image URL.
     */
    public function getImageUrlAttribute(): string
    {
        if ($this->image_path && Storage::disk('public')->exists($this->image_path)) {
            return Storage::url($this->image_path);
        }

        // Professional gradient placeholder based on category
        return 'https://images.unsplash.com/photo-1501281668745-f7f57925c3b4?auto=format&fit=crop&w=1200&q=80';
    }

    /**
     * Get lowest ticket price.
     */
    public function getStartingPriceAttribute(): float
    {
        return (float) ($this->sections()->min('price') ?? 0.00);
    }

    /**
     * Total capacity from sections.
     */
    public function getTotalSeatsCountAttribute(): int
    {
        return $this->seats()->count();
    }

    /**
     * Available seats count.
     */
    public function getAvailableSeatsCountAttribute(): int
    {
        return $this->seats()
            ->where(function ($q) {
                $q->where('status', 'available')
                  ->orWhere(function ($sub) {
                      $sub->where('status', 'locked')
                          ->where('locked_until', '<', now());
                  });
            })
            ->count();
    }

    /**
     * Calculate occupancy rate in percentage.
     */
    public function getOccupancyRateAttribute(): float
    {
        $total = $this->total_seats_count;
        if ($total === 0) {
            return 0.0;
        }

        $booked = $this->seats()->where('status', 'booked')->count();
        return round(($booked / $total) * 100, 1);
    }
}
