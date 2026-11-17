<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Seat;
use App\Models\SeatingSection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EventService
{
    /**
     * Create an event with seating sections and physical seats generation.
     */
    public function createEvent(array $data, ?UploadedFile $image, int $organizerId): Event
    {
        return DB::transaction(function () use ($data, $image, $organizerId) {
            $imagePath = null;
            if ($image) {
                $extension = $image->guessExtension() ?? 'jpg';
                $filename = Str::uuid() . '.' . $extension;
                $imagePath = $image->storeAs('events', $filename, 'public');
            }

            $event = Event::create([
                'organizer_id' => $organizerId,
                'category_id' => $data['category_id'],
                'venue_id' => $data['venue_id'],
                'title' => $data['title'],
                'description' => $data['description'],
                'image_path' => $imagePath,
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'doors_open_at' => $data['doors_open_at'] ?? null,
                'status' => $data['status'] ?? 'draft',
            ]);

            // Create sections and generate seats
            if (!empty($data['sections']) && is_array($data['sections'])) {
                $sectionYOffset = 50;

                foreach ($data['sections'] as $sIndex => $secData) {
                    $color = $secData['color_code'] ?? $this->getDefaultColorForIndex($sIndex);

                    $section = SeatingSection::create([
                        'event_id' => $event->id,
                        'name' => $secData['name'],
                        'price' => $secData['price'],
                        'color_code' => $color,
                    ]);

                    $rows = min((int) ($secData['rows'] ?? 5), 20);
                    $seatsPerRow = min((int) ($secData['seats_per_row'] ?? 10), 30);

                    $this->generateSeatsForSection($event->id, $section->id, $rows, $seatsPerRow, $sectionYOffset);

                    $sectionYOffset += ($rows * 40) + 60;
                }
            }

            return $event;
        });
    }

    /**
     * Update an existing event.
     */
    public function updateEvent(Event $event, array $data, ?UploadedFile $image): Event
    {
        return DB::transaction(function () use ($event, $data, $image) {
            if ($image) {
                // Delete previous image if exists
                if ($event->image_path && Storage::disk('public')->exists($event->image_path)) {
                    Storage::disk('public')->delete($event->image_path);
                }

                $extension = $image->guessExtension() ?? 'jpg';
                $filename = Str::uuid() . '.' . $extension;
                $data['image_path'] = $image->storeAs('events', $filename, 'public');
            }

            if (isset($data['title']) && $data['title'] !== $event->title) {
                $data['slug'] = Str::slug($data['title']) . '-' . Str::lower(Str::random(6));
            }

            $event->update($data);

            return $event;
        });
    }

    /**
     * Delete an event safely.
     */
    public function deleteEvent(Event $event): bool
    {
        // Check if there are booked seats
        $hasBookings = $event->seats()->where('status', 'booked')->exists();
        if ($hasBookings) {
            throw new \RuntimeException("Impossible de supprimer un événement ayant déjà des places réservées.");
        }

        if ($event->image_path && Storage::disk('public')->exists($event->image_path)) {
            Storage::disk('public')->delete($event->image_path);
        }

        return $event->delete();
    }

    /**
     * Generate individual Seat records on a coordinate grid for a section.
     */
    public function generateSeatsForSection(int $eventId, int $sectionId, int $rows, int $seatsPerRow, int $startY = 50): void
    {
        $alphabet = range('A', 'Z');
        $seatSpacingX = 40;
        $seatSpacingY = 35;
        $startX = 60;

        for ($r = 0; $r < $rows; $r++) {
            $rowLabel = $alphabet[$r % count($alphabet)];
            if ($r >= count($alphabet)) {
                $rowLabel .= ($r + 1);
            }

            for ($s = 1; $s <= $seatsPerRow; $s++) {
                Seat::create([
                    'event_id' => $eventId,
                    'seating_section_id' => $sectionId,
                    'row_label' => $rowLabel,
                    'seat_number' => $s,
                    'coord_x' => $startX + (($s - 1) * $seatSpacingX),
                    'coord_y' => $startY + ($r * $seatSpacingY),
                    'status' => 'available',
                    'locked_until' => null,
                    'locked_by_user_id' => null,
                ]);
            }
        }
    }

    /**
     * Default palette for visual section differentiation.
     */
    private function getDefaultColorForIndex(int $index): string
    {
        $palette = ['#4f46e5', '#8b5cf6', '#ec4899', '#06b6d4', '#10b981', '#f59e0b'];
        return $palette[$index % count($palette)];
    }
}
