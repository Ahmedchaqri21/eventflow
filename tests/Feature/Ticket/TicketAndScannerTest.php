<?php

namespace Tests\Feature\Ticket;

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
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TicketAndScannerTest extends TestCase
{
    use RefreshDatabase;

    protected User $organizer;
    protected User $otherOrganizer;
    protected User $customer;
    protected User $otherCustomer;
    protected Event $event;
    protected Event $otherEvent;
    protected SeatingSection $section;
    protected Seat $seat;
    protected Reservation $reservation;
    protected Ticket $ticket;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organizer = User::factory()->create([
            'role' => 'organizer',
            'is_active' => true,
        ]);

        $this->otherOrganizer = User::factory()->create([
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

        $category = Category::create(['name' => 'Théâtre', 'slug' => 'theatre']);
        $venue = Venue::create([
            'name' => 'Grand Théâtre de Casablanca',
            'city' => 'Casablanca',
            'address' => 'Place Mohammed V',
            'capacity' => 1200,
        ]);

        $this->event = Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $category->id,
            'venue_id' => $venue->id,
            'title' => 'Pièce de Théâtre Royale',
            'slug' => 'theatre-royale',
            'description' => 'Spectacle théâtral.',
            'start_time' => now()->addDays(5),
            'end_time' => now()->addDays(5)->addHours(2),
            'status' => 'published',
        ]);

        $this->otherEvent = Event::create([
            'organizer_id' => $this->otherOrganizer->id,
            'category_id' => $category->id,
            'venue_id' => $venue->id,
            'title' => 'Autre Festival',
            'slug' => 'autre-festival',
            'description' => 'Festival concurrent.',
            'start_time' => now()->addDays(7),
            'end_time' => now()->addDays(7)->addHours(3),
            'status' => 'published',
        ]);

        $this->section = SeatingSection::create([
            'event_id' => $this->event->id,
            'name' => 'Balcon VIP',
            'color_code' => '#10b981',
            'price' => 250.00,
            'capacity' => 40,
        ]);

        $this->seat = Seat::create([
            'event_id' => $this->event->id,
            'seating_section_id' => $this->section->id,
            'row_label' => 'B',
            'seat_number' => 7,
            'coord_x' => 100,
            'coord_y' => 80,
            'status' => 'booked',
        ]);

        $this->reservation = Reservation::create([
            'reference' => 'RES-TEST-' . strtoupper(Str::random(6)),
            'user_id' => $this->customer->id,
            'event_id' => $this->event->id,
            'total_amount' => 250.00,
            'status' => 'confirmed',
            'expires_at' => now()->addMinutes(10),
        ]);

        ReservationItem::create([
            'reservation_id' => $this->reservation->id,
            'seat_id' => $this->seat->id,
            'unit_price' => 250.00,
        ]);

        Payment::create([
            'reservation_id' => $this->reservation->id,
            'transaction_reference' => 'tx_sim_123456',
            'idempotency_key' => 'idemp_setup_123',
            'amount' => 250.00,
            'payment_method' => 'simulation',
            'status' => 'completed',
        ]);

        $ticketService = app(TicketService::class);
        $tickets = $ticketService->issueTicketsForReservation($this->reservation);
        $this->ticket = $tickets->first();
    }

    public function test_ticket_has_valid_hmac_signature_and_attributes(): void
    {
        $this->assertNotNull($this->ticket);
        $this->assertEquals('issued', $this->ticket->status);
        $this->assertNotNull($this->ticket->uuid);
        $this->assertNotNull($this->ticket->ticket_number);

        // Verification of HMAC signature
        $this->assertTrue($this->ticket->verifySignature());

        // Tampered signature must fail
        $this->assertFalse($this->ticket->verifySignature('completely_falsified_signature'));
    }

    public function test_ticket_rendered_with_qr_code_svg(): void
    {
        $ticketService = app(TicketService::class);
        $svg = $ticketService->generateQrCodeSvg($this->ticket, 200);

        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('</svg>', $svg);
    }

    public function test_customer_can_view_own_ticket(): void
    {
        $response = $this->actingAs($this->customer)
            ->get(route('tickets.show', $this->ticket->uuid));

        $response->assertStatus(200);
        $response->assertSee($this->ticket->ticket_number);
        $response->assertSee('Pièce de Théâtre Royale');
        $response->assertSee('Balcon VIP');
        $response->assertSee('Rang B');
        $response->assertSee('Place N° 7');
    }

    public function test_customer_cannot_view_another_customers_ticket(): void
    {
        $response = $this->actingAs($this->otherCustomer)
            ->get(route('tickets.show', $this->ticket->uuid));

        $response->assertStatus(403);
    }

    public function test_customer_can_view_printable_ticket(): void
    {
        $response = $this->actingAs($this->customer)
            ->get(route('tickets.printable', $this->ticket->uuid));

        $response->assertStatus(200);
        $response->assertSee('Billet Électronique Officiel');
        $response->assertSee($this->ticket->ticket_number);
    }

    public function test_customer_cannot_access_scanner(): void
    {
        $response = $this->actingAs($this->customer)
            ->get(route('organizer.scanner'));

        $response->assertStatus(403);
    }

    public function test_organizer_can_access_scanner_for_their_event(): void
    {
        $response = $this->actingAs($this->organizer)
            ->get(route('organizer.scanner', ['event_id' => $this->event->id]));

        $response->assertStatus(200);
        $response->assertSee("Validation des Billets à l'Entrée", false);
        $response->assertSee('Pièce de Théâtre Royale');
    }

    public function test_first_scan_validates_ticket_and_records_check_in(): void
    {
        $qrJson = $this->ticket->qr_json;

        $response = $this->actingAs($this->organizer)
            ->postJson(route('organizer.scanner.verify'), [
                'payload' => $qrJson,
                'event_id' => $this->event->id,
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'code' => 'VALID',
        ]);

        $this->ticket->refresh();
        $this->assertEquals('checked_in', $this->ticket->status);
        $this->assertNotNull($this->ticket->checked_in_at);
        $this->assertEquals($this->organizer->id, $this->ticket->checked_in_by_user_id);
    }

    public function test_second_scan_rejects_already_used_ticket(): void
    {
        // First check-in
        $this->ticket->checkIn($this->organizer->id);

        // Attempt second check-in
        $response = $this->actingAs($this->organizer)
            ->postJson(route('organizer.scanner.verify'), [
                'payload' => $this->ticket->qr_json,
                'event_id' => $this->event->id,
            ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'code' => 'ALREADY_USED',
        ]);
    }

    public function test_scanner_rejects_falsified_hmac_signature(): void
    {
        // Fake payload with invalid signature
        $tamperedPayload = json_encode([
            'uuid' => $this->ticket->uuid,
            'ticket_no' => $this->ticket->ticket_number,
            'seat_id' => $this->ticket->seat_id,
            'event_id' => $this->event->id,
            'sig' => 'fake_counterfeit_signature_12345',
        ]);

        $response = $this->actingAs($this->organizer)
            ->postJson(route('organizer.scanner.verify'), [
                'payload' => $tamperedPayload,
                'event_id' => $this->event->id,
            ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'code' => 'INVALID_SIGNATURE',
        ]);

        $this->assertEquals('issued', $this->ticket->fresh()->status);
    }

    public function test_organizer_cannot_scan_ticket_for_another_organizers_event(): void
    {
        // otherOrganizer tries to scan ticket belonging to $this->organizer
        $response = $this->actingAs($this->otherOrganizer)
            ->postJson(route('organizer.scanner.verify'), [
                'payload' => $this->ticket->qr_json,
                'event_id' => $this->event->id,
            ]);

        $response->assertStatus(403);
        $response->assertJson([
            'success' => false,
            'code' => 'UNAUTHORIZED_ORGANIZER',
        ]);

        $this->assertEquals('issued', $this->ticket->fresh()->status);
    }

    public function test_scanner_rejects_non_existent_ticket(): void
    {
        $response = $this->actingAs($this->organizer)
            ->postJson(route('organizer.scanner.verify'), [
                'payload' => 'non-existent-uuid-9999',
                'event_id' => $this->event->id,
            ]);

        $response->assertStatus(404);
        $response->assertJson([
            'success' => false,
            'code' => 'NOT_FOUND',
        ]);
    }
}
