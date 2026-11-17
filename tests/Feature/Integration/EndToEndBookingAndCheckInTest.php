<?php

namespace Tests\Feature\Integration;

use App\Models\Category;
use App\Models\Event;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Seat;
use App\Models\SeatingSection;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EndToEndBookingAndCheckInTest extends TestCase
{
    use RefreshDatabase;

    public function test_complete_booking_to_checkin_lifecycle(): void
    {
        // 1. Setup Organizer, Venue, and Published Event
        $organizer = User::factory()->create([
            'role' => 'organizer',
            'is_active' => true,
        ]);

        $otherOrganizer = User::factory()->create([
            'role' => 'organizer',
            'is_active' => true,
        ]);

        $venue = Venue::create([
            'name' => 'Grand Théâtre National',
            'city' => 'Casablanca',
            'address' => 'Boulevard Hassan II',
            'capacity' => 1200,
        ]);

        $category = Category::create([
            'name' => 'Spectacle & Musique',
            'slug' => 'spectacle-musique',
        ]);

        $event = Event::create([
            'organizer_id' => $organizer->id,
            'category_id' => $category->id,
            'venue_id' => $venue->id,
            'title' => 'Symphonie Royale 2026',
            'slug' => 'symphonie-royale-2026',
            'description' => 'Concert orchestral d\'envergure internationale.',
            'start_time' => now()->addDays(14),
            'end_time' => now()->addDays(14)->addHours(3),
            'status' => 'published',
        ]);

        $section = SeatingSection::create([
            'event_id' => $event->id,
            'name' => 'Parterre Prestige',
            'price' => 450.00,
            'color_code' => '#6366f1',
        ]);

        $seat1 = Seat::create([
            'event_id' => $event->id,
            'seating_section_id' => $section->id,
            'row_label' => 'A',
            'seat_number' => 10,
            'status' => 'available',
        ]);

        $seat2 = Seat::create([
            'event_id' => $event->id,
            'seating_section_id' => $section->id,
            'row_label' => 'A',
            'seat_number' => 11,
            'status' => 'available',
        ]);

        // 2. Step 1: Customer registers and authenticates
        $customerData = [
            'name' => 'Karim Idrissi',
            'email' => 'karim.idrissi@example.ma',
            'phone' => '+212611223344',
            'password' => 'SecurePass@2026!',
            'password_confirmation' => 'SecurePass@2026!',
            'role' => 'customer',
            'terms' => '1',
        ];

        $regResponse = $this->post('/register', $customerData);
        $regResponse->assertRedirect('/');

        $customer = User::where('email', 'karim.idrissi@example.ma')->first();
        $this->assertNotNull($customer);
        $this->assertEquals('customer', $customer->role);

        // 3. Step 2: Customer views event and holds 2 seats
        $seatsStatusRes = $this->actingAs($customer)->getJson("/events/{$event->id}/seats-status");
        $seatsStatusRes->assertStatus(200);

        $holdResponse = $this->actingAs($customer)->postJson("/events/{$event->id}/hold-seats", [
            'seat_ids' => [$seat1->id, $seat2->id],
        ]);

        $holdResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $reference = $holdResponse->json('reference');
        $this->assertNotEmpty($reference);

        // Verify seats are locked
        $this->assertEquals('locked', $seat1->fresh()->status);
        $this->assertEquals('locked', $seat2->fresh()->status);
        $this->assertEquals($customer->id, $seat1->fresh()->locked_by_user_id);

        // Verify reservation
        $reservation = Reservation::where('reference', $reference)->first();
        $this->assertNotNull($reservation);
        $this->assertEquals(900.00, (float) $reservation->total_amount);
        $this->assertEquals('pending', $reservation->status);

        // 4. Step 3: Customer proceeds to checkout recap
        $checkoutResponse = $this->actingAs($customer)->get("/reservations/{$reference}/checkout");
        $checkoutResponse->assertStatus(200);
        $checkoutResponse->assertSee('900.00');

        // 5. Step 4: Customer views payment screen and pays
        $payScreenResponse = $this->actingAs($customer)->get("/reservations/{$reference}/pay");
        $payScreenResponse->assertStatus(200);

        $idempotencyKey = 'idemp_e2e_' . uniqid();
        $payResponse = $this->actingAs($customer)->post("/reservations/{$reference}/pay", [
            'idempotency_key' => $idempotencyKey,
            'card_holder' => 'Karim Idrissi',
            'card_number' => '4532 0000 0000 4242',
            'expiry' => '12/28',
            'cvv' => '888',
            'simulation_action' => 'success',
        ]);

        $payResponse->assertRedirect(route('reservations.confirmation', $reference));

        // 6. Verify Database State after Payment
        $reservation->refresh();
        $this->assertEquals('confirmed', $reservation->status);

        // Seats permanently booked
        $this->assertEquals('booked', $seat1->fresh()->status);
        $this->assertEquals('booked', $seat2->fresh()->status);
        $this->assertNull($seat1->fresh()->locked_until);

        // Payment record created
        $payment = Payment::where('reservation_id', $reservation->id)->first();
        $this->assertNotNull($payment);
        $this->assertEquals('completed', $payment->status);
        $this->assertEquals(900.00, (float) $payment->amount);

        // Tickets issued
        $tickets = Ticket::where('reservation_id', $reservation->id)->get();
        $this->assertCount(2, $tickets);

        $ticket1 = $tickets->firstWhere('seat_id', $seat1->id);
        $this->assertNotNull($ticket1);
        $this->assertEquals('issued', $ticket1->status);
        $this->assertTrue($ticket1->verifySignature());

        // 7. Step 5: Check-in at venue entrance by Organizer
        $scannerIndexRes = $this->actingAs($organizer)->get('/organizer/scanner');
        $scannerIndexRes->assertStatus(200);

        // 8. Successful Scan of Ticket 1
        $scanPayload = $ticket1->qr_json;
        $scanResponse1 = $this->actingAs($organizer)->postJson('/organizer/scanner/verify', [
            'payload' => $scanPayload,
            'event_id' => $event->id,
        ]);

        $scanResponse1->assertStatus(200)
            ->assertJson([
                'success' => true,
                'code' => 'VALID',
            ]);

        $ticket1->refresh();
        $this->assertEquals('checked_in', $ticket1->status);
        $this->assertNotNull($ticket1->checked_in_at);
        $this->assertEquals($organizer->id, $ticket1->checked_in_by_user_id);

        // 9. Anti-Replay: Scanning the same ticket again fails
        $scanResponse2 = $this->actingAs($organizer)->postJson('/organizer/scanner/verify', [
            'payload' => $scanPayload,
            'event_id' => $event->id,
        ]);

        $scanResponse2->assertStatus(422)
            ->assertJson([
                'success' => false,
                'code' => 'ALREADY_USED',
            ]);

        // 10. Tampered QR code rejected
        $tamperedPayload = json_encode([
            'uuid' => $ticket1->uuid,
            'num' => $ticket1->ticket_number,
            'sig' => 'falsified_counterfeit_signature_hash_000',
        ]);

        $scanTampered = $this->actingAs($organizer)->postJson('/organizer/scanner/verify', [
            'payload' => $tamperedPayload,
            'event_id' => $event->id,
        ]);

        $scanTampered->assertStatus(422)
            ->assertJson([
                'success' => false,
                'code' => 'INVALID_SIGNATURE',
            ]);

        // 11. Unauthorized Organizer cannot scan this event's ticket
        $ticket2 = $tickets->firstWhere('seat_id', $seat2->id);
        $scanOtherOrg = $this->actingAs($otherOrganizer)->postJson('/organizer/scanner/verify', [
            'payload' => $ticket2->qr_json,
            'event_id' => $event->id,
        ]);

        $scanOtherOrg->assertStatus(403)
            ->assertJson([
                'success' => false,
                'code' => 'UNAUTHORIZED_ORGANIZER',
            ]);

        // 12. Customer can view tickets in dashboard
        $customerTicketsRes = $this->actingAs($customer)->get('/customer/tickets');
        $customerTicketsRes->assertStatus(200);
        $customerTicketsRes->assertSee($ticket1->ticket_number);
        $customerTicketsRes->assertSee($ticket2->ticket_number);
    }
}
