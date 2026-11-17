<?php

namespace Tests\Feature\Payment;

use App\Models\Category;
use App\Models\Event;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\Seat;
use App\Models\SeatingSection;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentProcessingTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;
    protected User $otherCustomer;
    protected User $organizer;
    protected Event $event;
    protected SeatingSection $section;
    protected array $seats = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->organizer = User::factory()->create([
            'role' => 'organizer',
            'is_active' => true,
        ]);

        $this->customer = User::factory()->create([
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->otherCustomer = User::factory()->create([
            'role' => 'customer',
            'is_active' => true,
        ]);

        $category = Category::create(['name' => 'Concert', 'slug' => 'concert']);
        $venue = Venue::create([
            'name' => 'Théâtre Mohammed V',
            'city' => 'Rabat',
            'address' => 'Avenue Allal Ben Abdellah',
            'capacity' => 500,
        ]);

        $this->event = Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $category->id,
            'venue_id' => $venue->id,
            'title' => 'Concert Symphonique',
            'slug' => 'concert-symphonique',
            'description' => 'Un grand concert classique.',
            'start_time' => now()->addDays(10),
            'end_time' => now()->addDays(10)->addHours(2),
            'status' => 'published',
        ]);

        $this->section = SeatingSection::create([
            'event_id' => $this->event->id,
            'name' => 'Carré Or',
            'color_code' => '#6366f1',
            'price' => 300.00,
            'capacity' => 50,
        ]);

        for ($i = 1; $i <= 3; $i++) {
            $this->seats[] = Seat::create([
                'event_id' => $this->event->id,
                'seating_section_id' => $this->section->id,
                'row_label' => 'A',
                'seat_number' => $i,
                'coord_x' => $i * 30,
                'coord_y' => 50,
                'status' => 'locked',
                'locked_until' => now()->addMinutes(10),
                'locked_by_user_id' => $this->customer->id,
            ]);
        }
    }

    protected function createPendingReservation(): Reservation
    {
        $reservation = Reservation::create([
            'reference' => 'RES-' . strtoupper(Str::random(10)),
            'user_id' => $this->customer->id,
            'event_id' => $this->event->id,
            'total_amount' => 600.00,
            'status' => 'pending',
            'expires_at' => now()->addMinutes(10),
        ]);

        ReservationItem::create([
            'reservation_id' => $reservation->id,
            'seat_id' => $this->seats[0]->id,
            'unit_price' => 300.00,
        ]);

        ReservationItem::create([
            'reservation_id' => $reservation->id,
            'seat_id' => $this->seats[1]->id,
            'unit_price' => 300.00,
        ]);

        return $reservation;
    }

    public function test_customer_can_view_payment_screen(): void
    {
        $reservation = $this->createPendingReservation();

        $response = $this->actingAs($this->customer)
            ->get(route('reservations.pay', $reservation->reference));

        $response->assertStatus(200);
        $response->assertSee('Règlement de la Commande');
        $response->assertSee('600.00');
    }

    public function test_other_customer_cannot_view_or_pay_reservation(): void
    {
        $reservation = $this->createPendingReservation();

        $response = $this->actingAs($this->otherCustomer)
            ->get(route('reservations.pay', $reservation->reference));

        $response->assertStatus(403);
    }

    public function test_successful_payment_confirms_reservation_books_seats_and_issues_tickets(): void
    {
        $reservation = $this->createPendingReservation();
        $idempotencyKey = 'key_' . Str::random(20);

        $response = $this->actingAs($this->customer)
            ->post(route('reservations.process-payment', $reservation->reference), [
                'idempotency_key' => $idempotencyKey,
                'card_holder' => 'Ahmed Amine',
                'card_number' => '4532111122224242',
                'expiry' => '12/28',
                'cvv' => '123',
                'simulation_action' => 'success',
            ]);

        $response->assertRedirect(route('reservations.confirmation', $reservation->reference));
        $response->assertSessionHas('success');

        // Check reservation is confirmed
        $reservation->refresh();
        $this->assertEquals('confirmed', $reservation->status);

        // Check seats are booked
        $seat1 = Seat::find($this->seats[0]->id);
        $seat2 = Seat::find($this->seats[1]->id);
        $this->assertEquals('booked', $seat1->status);
        $this->assertEquals('booked', $seat2->status);
        $this->assertNull($seat1->locked_until);
        $this->assertNull($seat1->locked_by_user_id);

        // Check payment record
        $payment = Payment::where('reservation_id', $reservation->id)->first();
        $this->assertNotNull($payment);
        $this->assertEquals('completed', $payment->status);
        $this->assertEquals($idempotencyKey, $payment->idempotency_key);
        $this->assertEquals(600.00, $payment->amount);

        // Check electronic tickets issued
        $tickets = Ticket::where('reservation_id', $reservation->id)->get();
        $this->assertCount(2, $tickets);
        foreach ($tickets as $ticket) {
            $this->assertEquals('issued', $ticket->status);
            $this->assertNotNull($ticket->uuid);
            $this->assertNotNull($ticket->hmac_signature);
            $this->assertTrue($ticket->verifySignature());
        }
    }

    public function test_failed_payment_keeps_reservation_pending_and_generates_no_tickets(): void
    {
        $reservation = $this->createPendingReservation();
        $idempotencyKey = 'key_fail_' . Str::random(20);

        $response = $this->actingAs($this->customer)
            ->post(route('reservations.process-payment', $reservation->reference), [
                'idempotency_key' => $idempotencyKey,
                'card_holder' => 'Ahmed Amine',
                'card_number' => '4532000000000000', // Ends in 0000 -> triggers simulated decline
                'expiry' => '12/28',
                'cvv' => '123',
                'simulation_action' => 'fail',
            ]);

        $response->assertRedirect(route('reservations.pay', $reservation->reference));
        $response->assertSessionHas('error');

        // Reservation remains pending
        $reservation->refresh();
        $this->assertEquals('pending', $reservation->status);

        // Seats remain locked (not booked)
        $seat1 = Seat::find($this->seats[0]->id);
        $this->assertEquals('locked', $seat1->status);

        // Payment record recorded as failed
        $payment = Payment::where('reservation_id', $reservation->id)->first();
        $this->assertNotNull($payment);
        $this->assertEquals('failed', $payment->status);

        // Zero tickets issued
        $ticketsCount = Ticket::where('reservation_id', $reservation->id)->count();
        $this->assertEquals(0, $ticketsCount);
    }

    public function test_idempotency_prevents_duplicate_charge_and_duplicate_tickets(): void
    {
        $reservation = $this->createPendingReservation();
        $idempotencyKey = 'idemp_duplicate_test_' . Str::random(10);

        // First charge
        $response1 = $this->actingAs($this->customer)
            ->post(route('reservations.process-payment', $reservation->reference), [
                'idempotency_key' => $idempotencyKey,
                'card_holder' => 'Ahmed Amine',
                'card_number' => '4532111122224242',
                'expiry' => '12/28',
                'cvv' => '123',
                'simulation_action' => 'success',
            ]);

        $response1->assertRedirect(route('reservations.confirmation', $reservation->reference));

        $initialPaymentsCount = Payment::count();
        $initialTicketsCount = Ticket::count();

        // Second charge with identical idempotency_key (e.g. accidental double submit)
        $response2 = $this->actingAs($this->customer)
            ->post(route('reservations.process-payment', $reservation->reference), [
                'idempotency_key' => $idempotencyKey,
                'card_holder' => 'Ahmed Amine',
                'card_number' => '4532111122224242',
                'expiry' => '12/28',
                'cvv' => '123',
                'simulation_action' => 'success',
            ]);

        $response2->assertRedirect(route('reservations.confirmation', $reservation->reference));

        // Counts must remain identical - no duplicate payment, no duplicate tickets
        $this->assertEquals($initialPaymentsCount, Payment::count());
        $this->assertEquals($initialTicketsCount, Ticket::count());
    }

    public function test_payment_for_expired_reservation_is_rejected(): void
    {
        $reservation = $this->createPendingReservation();
        $reservation->update(['expires_at' => now()->subMinute()]);

        $response = $this->actingAs($this->customer)
            ->post(route('reservations.process-payment', $reservation->reference), [
                'idempotency_key' => 'idemp_' . Str::random(10),
                'card_holder' => 'Ahmed Amine',
                'card_number' => '4532111122224242',
                'expiry' => '12/28',
                'cvv' => '123',
                'simulation_action' => 'success',
            ]);

        $response->assertRedirect(route('events.seats', $this->event->slug));
        $this->assertEquals(0, Ticket::count());
    }

    public function test_webhook_with_valid_signature_confirms_reservation_and_issues_tickets(): void
    {
        $reservation = $this->createPendingReservation();

        $payload = [
            'reservation_reference' => $reservation->reference,
            'transaction_reference' => 'tx_webhook_test_' . Str::random(10),
            'status' => 'completed',
            'amount' => 600.00,
        ];

        $jsonPayload = json_encode($payload);
        $signature = hash_hmac('sha256', $jsonPayload, config('app.key'));

        $response = $this->withHeaders([
            'X-EventFlow-Signature' => $signature,
            'Content-Type' => 'application/json',
        ])->postJson(route('webhooks.payment'), $payload);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'success']);

        $reservation->refresh();
        $this->assertEquals('confirmed', $reservation->status);
        $this->assertCount(2, Ticket::where('reservation_id', $reservation->id)->get());
    }

    public function test_webhook_with_invalid_signature_is_rejected(): void
    {
        $reservation = $this->createPendingReservation();

        $payload = [
            'reservation_reference' => $reservation->reference,
            'transaction_reference' => 'tx_webhook_fake',
            'status' => 'completed',
            'amount' => 600.00,
        ];

        $response = $this->withHeaders([
            'X-EventFlow-Signature' => 'tampered_invalid_signature_12345',
            'Content-Type' => 'application/json',
        ])->postJson(route('webhooks.payment'), $payload);

        $response->assertStatus(403);
        $this->assertEquals('pending', $reservation->fresh()->status);
        $this->assertEquals(0, Ticket::count());
    }
}
