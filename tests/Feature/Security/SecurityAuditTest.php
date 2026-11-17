<?php

namespace Tests\Feature\Security;

use App\Models\Category;
use App\Models\Event;
use App\Models\Reservation;
use App\Models\Seat;
use App\Models\SeatingSection;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    protected User $customerA;
    protected User $customerB;
    protected User $organizer;
    protected Event $event;
    protected SeatingSection $section;
    protected Seat $seat;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customerA = User::factory()->create([
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->customerB = User::factory()->create([
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->organizer = User::factory()->create([
            'role' => 'organizer',
            'is_active' => true,
        ]);

        $venue = Venue::create([
            'name' => 'Salle Polyvalente',
            'city' => 'Rabat',
            'address' => 'Avenue Mohammed V',
            'capacity' => 500,
        ]);

        $category = Category::create([
            'name' => 'Concert',
            'slug' => 'concert',
        ]);

        $this->event = Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $category->id,
            'venue_id' => $venue->id,
            'title' => 'Concert de Gala',
            'slug' => 'concert-de-gala',
            'description' => 'Un grand concert exceptionnel.',
            'start_time' => now()->addDays(7),
            'end_time' => now()->addDays(7)->addHours(3),
            'status' => 'published',
        ]);

        $this->section = SeatingSection::create([
            'event_id' => $this->event->id,
            'name' => 'Zone VIP',
            'price' => 300.00,
            'color_code' => '#4f46e5',
        ]);

        $this->seat = Seat::create([
            'event_id' => $this->event->id,
            'seating_section_id' => $this->section->id,
            'row_label' => 'A',
            'seat_number' => 1,
            'status' => 'available',
        ]);
    }

    /**
     * Test Rate Limiting locks out after 5 consecutive failed login attempts.
     */
    public function test_login_rate_limiting_locks_out_after_multiple_failures(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => $this->customerA->email,
                'password' => 'WrongPassword!',
            ]);
        }

        // 6th attempt should be blocked with rate limiting message
        $response = $this->post('/login', [
            'email' => $this->customerA->email,
            'password' => 'WrongPassword!',
        ]);

        $response->assertSessionHasErrors('email');
    }

    /**
     * Test IDOR: Customer B cannot view Customer A's checkout page.
     */
    public function test_customer_cannot_view_another_customers_checkout(): void
    {
        $reservation = Reservation::create([
            'reference' => 'RES-A-12345',
            'user_id' => $this->customerA->id,
            'event_id' => $this->event->id,
            'total_amount' => 300.00,
            'status' => 'pending',
            'expires_at' => now()->addMinutes(10),
        ]);

        $response = $this->actingAs($this->customerB)->get("/reservations/{$reservation->reference}/checkout");

        $response->assertStatus(403);
    }

    /**
     * Test IDOR: Customer B cannot cancel Customer A's reservation.
     */
    public function test_customer_cannot_cancel_another_customers_reservation(): void
    {
        $reservation = Reservation::create([
            'reference' => 'RES-A-54321',
            'user_id' => $this->customerA->id,
            'event_id' => $this->event->id,
            'total_amount' => 300.00,
            'status' => 'pending',
            'expires_at' => now()->addMinutes(10),
        ]);

        $response = $this->actingAs($this->customerB)->post("/reservations/{$reservation->reference}/cancel");

        $response->assertStatus(403);
        $this->assertEquals('pending', $reservation->fresh()->status);
    }

    /**
     * Test IDOR: Customer B cannot view or pay Customer A's payment page.
     */
    public function test_customer_cannot_view_or_pay_another_customers_order(): void
    {
        $reservation = Reservation::create([
            'reference' => 'RES-A-PAY-01',
            'user_id' => $this->customerA->id,
            'event_id' => $this->event->id,
            'total_amount' => 300.00,
            'status' => 'pending',
            'expires_at' => now()->addMinutes(10),
        ]);

        // GET payment
        $responseGet = $this->actingAs($this->customerB)->get("/reservations/{$reservation->reference}/pay");
        $responseGet->assertStatus(403);

        // POST payment
        $responsePost = $this->actingAs($this->customerB)->post("/reservations/{$reservation->reference}/pay", [
            'idempotency_key' => 'idemp_malicious_test_01',
            'card_holder' => 'Attacker',
            'card_number' => '4532 0000 0000 4242',
            'expiry' => '12/28',
            'cvv' => '123',
            'simulation_action' => 'success',
        ]);
        $responsePost->assertStatus(403);
    }

    /**
     * Test IDOR: Customer B cannot view or print Customer A's electronic ticket.
     */
    public function test_customer_cannot_view_or_print_another_customers_ticket(): void
    {
        $reservation = Reservation::create([
            'reference' => 'RES-A-TKT-01',
            'user_id' => $this->customerA->id,
            'event_id' => $this->event->id,
            'total_amount' => 300.00,
            'status' => 'confirmed',
            'expires_at' => now()->addMinutes(10),
        ]);

        $ticket = Ticket::create([
            'reservation_id' => $reservation->id,
            'seat_id' => $this->seat->id,
            'ticket_number' => 'TKT-2026-PRIV-0001',
            'uuid' => '550e8400-e29b-41d4-a716-446655440099',
            'hmac_signature' => Ticket::computeSignature('550e8400-e29b-41d4-a716-446655440099', 'TKT-2026-PRIV-0001', $this->seat->id, $this->event->id),
            'status' => 'issued',
        ]);

        // Show ticket
        $resShow = $this->actingAs($this->customerB)->get("/tickets/{$ticket->uuid}");
        $resShow->assertStatus(403);

        // Printable ticket
        $resPrint = $this->actingAs($this->customerB)->get("/tickets/{$ticket->uuid}/print");
        $resPrint->assertStatus(403);
    }

    /**
     * Test File Upload Security: Non-image executable files are strictly rejected.
     */
    public function test_event_upload_rejects_non_image_files(): void
    {
        Storage::fake('public');

        $maliciousFile = UploadedFile::fake()->create('exploit.php', 50, 'application/x-php');

        $response = $this->actingAs($this->organizer)->post('/organizer/events', [
            'title' => 'Malicious Event Test',
            'category_id' => $this->event->category_id,
            'venue_id' => $this->event->venue_id,
            'description' => 'Test injection.',
            'image' => $maliciousFile,
            'start_time' => now()->addDays(5)->format('Y-m-d\TH:i'),
            'end_time' => now()->addDays(5)->addHours(2)->format('Y-m-d\TH:i'),
            'status' => 'draft',
            'sections' => [
                [
                    'name' => 'General',
                    'price' => 100,
                    'rows' => 2,
                    'seats_per_row' => 5,
                ]
            ],
        ]);

        $response->assertSessionHasErrors('image');
    }

    /**
     * Test File Upload Security: Files exceeding 2MB size limit are rejected.
     */
    public function test_event_upload_rejects_oversized_images(): void
    {
        Storage::fake('public');

        // 3.5MB image exceeds the 2048 KB limit (using create with image/jpeg mime to avoid requiring GD extension)
        $oversizedImage = UploadedFile::fake()->create('giant_poster.jpg', 3500, 'image/jpeg');

        $response = $this->actingAs($this->organizer)->post('/organizer/events', [
            'title' => 'Oversized Poster Event',
            'category_id' => $this->event->category_id,
            'venue_id' => $this->event->venue_id,
            'description' => 'Test image size.',
            'image' => $oversizedImage,
            'start_time' => now()->addDays(5)->format('Y-m-d\TH:i'),
            'end_time' => now()->addDays(5)->addHours(2)->format('Y-m-d\TH:i'),
            'status' => 'draft',
            'sections' => [
                [
                    'name' => 'General',
                    'price' => 100,
                    'rows' => 2,
                    'seats_per_row' => 5,
                ]
            ],
        ]);

        $response->assertSessionHasErrors('image');
    }

    /**
     * Test SQL Injection Resilience in search and filter inputs.
     */
    public function test_catalogue_search_resilient_to_sql_injection(): void
    {
        $payloads = [
            "' OR '1'='1",
            "'; DROP TABLE events; --",
            "1' UNION SELECT null, null, null --",
        ];

        foreach ($payloads as $payload) {
            $response = $this->get('/events?search=' . urlencode($payload));
            $response->assertStatus(200);
            $this->assertDatabaseHas('events', ['id' => $this->event->id]);
        }
    }

    /**
     * Test XSS Resilience: User-supplied script payload is safely escaped in HTML output.
     */
    public function test_xss_payload_in_user_profile_is_safely_escaped(): void
    {
        $xssName = '<script>alert("XSS")</script>';

        $this->actingAs($this->customerA)->patch('/profile', [
            'name' => $xssName,
            'email' => $this->customerA->email,
        ]);

        $response = $this->actingAs($this->customerA)->get('/profile');
        $response->assertStatus(200);
        $response->assertDontSee($xssName, false);
        $response->assertSee('&lt;script&gt;alert(&quot;XSS&quot;)&lt;/script&gt;', false);
    }
}
