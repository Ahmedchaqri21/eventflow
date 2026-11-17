<?php

namespace Tests\Feature\Reservation;

use App\Models\Category;
use App\Models\Event;
use App\Models\Reservation;
use App\Models\Seat;
use App\Models\SeatingSection;
use App\Models\User;
use App\Models\Venue;
use App\Services\EventService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class ReservationHoldTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organizer = User::factory()->create(['role' => 'organizer', 'is_active' => true]);
        $this->customer1 = User::factory()->create(['role' => 'customer', 'is_active' => true]);
        $this->customer2 = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $this->category = Category::create(['name' => 'Football', 'slug' => 'football']);
        $this->venue = Venue::create(['name' => 'Stade Mohammed V', 'address' => 'Casa', 'city' => 'Casablanca', 'capacity' => 45000]);

        $this->event = Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->category->id,
            'venue_id' => $this->venue->id,
            'title' => 'Classico Football Raja vs Wydad',
            'slug' => 'classico-football',
            'description' => 'Match de football.',
            'start_time' => Carbon::now()->addDays(5),
            'end_time' => Carbon::now()->addDays(5)->addHours(2),
            'status' => 'published',
        ]);

        $this->section = SeatingSection::create([
            'event_id' => $this->event->id,
            'name' => 'Tribune Honneur',
            'price' => 200.00,
            'color_code' => '#e11d48',
        ]);

        // Generate 10 seats (Row A, 1 to 10)
        app(EventService::class)->generateSeatsForSection($this->event->id, $this->section->id, 1, 10, 40);
        $this->seats = Seat::where('event_id', $this->event->id)->get();
    }

    public function test_guest_is_unauthorized_to_hold_seats(): void
    {
        $response = $this->postJson("/events/{$this->event->id}/hold-seats", [
            'seat_ids' => [$this->seats[0]->id],
        ]);

        $response->assertStatus(401);
    }

    public function test_customer_can_successfully_hold_multiple_seats(): void
    {
        $seat1 = $this->seats[0];
        $seat2 = $this->seats[1];

        $response = $this->actingAs($this->customer1)->postJson("/events/{$this->event->id}/hold-seats", [
            'seat_ids' => [$seat1->id, $seat2->id],
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);
        $response->assertJsonStructure([
            'success',
            'message',
            'reference',
            'redirect_url',
        ]);

        // Verify seats in database
        $seat1->refresh();
        $seat2->refresh();

        $this->assertSame('locked', $seat1->status);
        $this->assertSame($this->customer1->id, $seat1->locked_by_user_id);
        $this->assertTrue($seat1->locked_until->isFuture());

        $this->assertSame('locked', $seat2->status);
        $this->assertSame($this->customer1->id, $seat2->locked_by_user_id);

        // Verify Reservation record created
        $this->assertDatabaseHas('reservations', [
            'user_id' => $this->customer1->id,
            'event_id' => $this->event->id,
            'total_amount' => 400.00, // 200 * 2
            'status' => 'pending',
        ]);

        // Verify Reservation items
        $this->assertDatabaseHas('reservation_items', [
            'seat_id' => $seat1->id,
            'unit_price' => 200.00,
        ]);
        $this->assertDatabaseHas('reservation_items', [
            'seat_id' => $seat2->id,
            'unit_price' => 200.00,
        ]);
    }

    public function test_double_booking_prevention_rejects_second_user(): void
    {
        $targetSeat = $this->seats[2];

        // Customer 1 holds the seat
        $res1 = $this->actingAs($this->customer1)->postJson("/events/{$this->event->id}/hold-seats", [
            'seat_ids' => [$targetSeat->id],
        ]);
        $res1->assertStatus(200);

        // Customer 2 tries to hold the EXACT SAME seat simultaneously
        $res2 = $this->actingAs($this->customer2)->postJson("/events/{$this->event->id}/hold-seats", [
            'seat_ids' => [$targetSeat->id],
        ]);

        // Must be rejected with 409 Conflict!
        $res2->assertStatus(409);
        $res2->assertJson([
            'success' => false,
        ]);

        // Seat must still belong exclusively to Customer 1
        $targetSeat->refresh();
        $this->assertSame($this->customer1->id, $targetSeat->locked_by_user_id);
        $this->assertSame('locked', $targetSeat->status);
    }

    public function test_cannot_hold_more_than_six_seats(): void
    {
        $sevenSeats = $this->seats->take(7)->pluck('id')->toArray();

        $response = $this->actingAs($this->customer1)->postJson("/events/{$this->event->id}/hold-seats", [
            'seat_ids' => $sevenSeats,
        ]);

        $response->assertStatus(422);
    }

    public function test_cannot_hold_zero_seats(): void
    {
        $response = $this->actingAs($this->customer1)->postJson("/events/{$this->event->id}/hold-seats", [
            'seat_ids' => [],
        ]);

        $response->assertStatus(422);
    }

    public function test_expired_lock_can_be_taken_by_another_user(): void
    {
        $seat = $this->seats[3];

        // Simulate expired lock by customer 1 (expired 5 minutes ago)
        $seat->update([
            'status' => 'locked',
            'locked_until' => Carbon::now()->subMinutes(5),
            'locked_by_user_id' => $this->customer1->id,
        ]);

        // Customer 2 attempts to lock it
        $response = $this->actingAs($this->customer2)->postJson("/events/{$this->event->id}/hold-seats", [
            'seat_ids' => [$seat->id],
        ]);

        // Must succeed because the lock expired!
        $response->assertStatus(200);

        $seat->refresh();
        $this->assertSame($this->customer2->id, $seat->locked_by_user_id);
        $this->assertTrue($seat->locked_until->isFuture());
    }

    public function test_artisan_command_releases_expired_reservations(): void
    {
        $seat = $this->seats[4];

        // Create an expired reservation
        $reservation = Reservation::create([
            'reference' => 'RES-EXPIRED01',
            'user_id' => $this->customer1->id,
            'event_id' => $this->event->id,
            'total_amount' => 200.00,
            'status' => 'pending',
            'expires_at' => Carbon::now()->subMinutes(2),
        ]);

        $seat->update([
            'status' => 'locked',
            'locked_until' => Carbon::now()->subMinutes(2),
            'locked_by_user_id' => $this->customer1->id,
        ]);

        $reservation->items()->create([
            'seat_id' => $seat->id,
            'unit_price' => 200.00,
        ]);

        // Run artisan release command
        Artisan::call('reservations:release-expired');

        // Check that reservation is now 'expired'
        $reservation->refresh();
        $this->assertSame('expired', $reservation->status);

        // Check that seat is released to 'available'
        $seat->refresh();
        $this->assertSame('available', $seat->status);
        $this->assertNull($seat->locked_until);
        $this->assertNull($seat->locked_by_user_id);
    }

    public function test_customer_can_cancel_reservation_and_release_seats(): void
    {
        $seat = $this->seats[5];

        $reservation = Reservation::create([
            'reference' => 'RES-CANCEL01',
            'user_id' => $this->customer1->id,
            'event_id' => $this->event->id,
            'total_amount' => 200.00,
            'status' => 'pending',
            'expires_at' => Carbon::now()->addMinutes(10),
        ]);

        $seat->update([
            'status' => 'locked',
            'locked_until' => Carbon::now()->addMinutes(10),
            'locked_by_user_id' => $this->customer1->id,
        ]);

        $reservation->items()->create([
            'seat_id' => $seat->id,
            'unit_price' => 200.00,
        ]);

        $response = $this->actingAs($this->customer1)->post("/reservations/{$reservation->reference}/cancel");

        $response->assertRedirect(route('events.seats', $this->event->slug));

        $reservation->refresh();
        $this->assertSame('cancelled', $reservation->status);

        $seat->refresh();
        $this->assertSame('available', $seat->status);
        $this->assertNull($seat->locked_until);
    }

    public function test_customer_cannot_view_or_cancel_another_customers_reservation(): void
    {
        $reservation = Reservation::create([
            'reference' => 'RES-PRIVATE01',
            'user_id' => $this->customer1->id,
            'event_id' => $this->event->id,
            'total_amount' => 200.00,
            'status' => 'pending',
            'expires_at' => Carbon::now()->addMinutes(10),
        ]);

        // Customer 2 tries to access checkout
        $responseCheckout = $this->actingAs($this->customer2)->get("/reservations/{$reservation->reference}/checkout");
        $responseCheckout->assertStatus(403);

        // Customer 2 tries to cancel
        $responseCancel = $this->actingAs($this->customer2)->post("/reservations/{$reservation->reference}/cancel");
        $responseCancel->assertStatus(403);
    }

    public function test_server_side_price_integrity_is_enforced(): void
    {
        // Even if client attempts to pass price: 1.00 MAD, server ignores it and uses DB section price (200.00 MAD)
        $seat = $this->seats[6];

        $response = $this->actingAs($this->customer1)->postJson("/events/{$this->event->id}/hold-seats", [
            'seat_ids' => [$seat->id],
            'price' => 1.00, // Client spoofing attempt
            'total_amount' => 1.00,
        ]);

        $response->assertStatus(200);

        // Database reservation MUST reflect the real price of 200.00 MAD
        $this->assertDatabaseHas('reservations', [
            'user_id' => $this->customer1->id,
            'total_amount' => 200.00,
        ]);
    }
}
