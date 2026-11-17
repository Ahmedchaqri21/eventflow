<?php

namespace Tests\Feature\Dashboard;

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
use App\Services\AnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardAndAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $organizerA;
    protected User $organizerB;
    protected User $customer;
    protected Event $eventA;
    protected Event $eventB;
    protected Category $category;
    protected Venue $venue;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->organizerA = User::factory()->create([
            'role' => 'organizer',
            'name' => 'Organisateur Atlas',
            'is_active' => true,
        ]);

        $this->organizerB = User::factory()->create([
            'role' => 'organizer',
            'name' => 'Organisateur Sahara',
            'is_active' => true,
        ]);

        $this->customer = User::factory()->create([
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->category = Category::create(['name' => 'Festival', 'slug' => 'festival']);
        $this->venue = Venue::create([
            'name' => 'Palais des Congrès',
            'city' => 'Marrakech',
            'address' => 'Boulevard Mohammed VI',
            'capacity' => 1000,
        ]);

        // Event for Organizer A
        $this->eventA = Event::create([
            'organizer_id' => $this->organizerA->id,
            'category_id' => $this->category->id,
            'venue_id' => $this->venue->id,
            'title' => 'Marrakech Laugh Festival',
            'slug' => 'marrakech-laugh-festival',
            'description' => 'Festival d\'humour.',
            'start_time' => now()->addDays(20),
            'end_time' => now()->addDays(20)->addHours(3),
            'status' => 'published',
        ]);

        $sectionA = SeatingSection::create([
            'event_id' => $this->eventA->id,
            'name' => 'Zone Gold',
            'color_code' => '#f59e0b',
            'price' => 400.00,
            'capacity' => 50,
        ]);

        $seatA = Seat::create([
            'event_id' => $this->eventA->id,
            'seating_section_id' => $sectionA->id,
            'row_label' => 'A',
            'seat_number' => 1,
            'coord_x' => 50,
            'coord_y' => 50,
            'status' => 'booked',
        ]);

        // Confirmed order for Organizer A
        $resA = Reservation::create([
            'reference' => 'RES-A-1111',
            'user_id' => $this->customer->id,
            'event_id' => $this->eventA->id,
            'total_amount' => 400.00,
            'status' => 'confirmed',
            'expires_at' => now()->addMinutes(10),
        ]);

        ReservationItem::create([
            'reservation_id' => $resA->id,
            'seat_id' => $seatA->id,
            'unit_price' => 400.00,
        ]);

        Payment::create([
            'reservation_id' => $resA->id,
            'transaction_reference' => 'tx_sim_A_1111',
            'idempotency_key' => 'idemp_A_1111',
            'amount' => 400.00,
            'payment_method' => 'simulation',
            'status' => 'completed',
        ]);

        Ticket::create([
            'reservation_id' => $resA->id,
            'seat_id' => $seatA->id,
            'ticket_number' => 'TKT-A-1111',
            'uuid' => (string) Str::uuid(),
            'hmac_signature' => Ticket::computeSignature(Str::uuid(), 'TKT-A-1111', $seatA->id, $this->eventA->id),
            'status' => 'issued',
        ]);

        // Event for Organizer B
        $this->eventB = Event::create([
            'organizer_id' => $this->organizerB->id,
            'category_id' => $this->category->id,
            'venue_id' => $this->venue->id,
            'title' => 'Sahara Music Nights',
            'slug' => 'sahara-music-nights',
            'description' => 'Concert de musique nomade.',
            'start_time' => now()->addDays(25),
            'end_time' => now()->addDays(25)->addHours(4),
            'status' => 'published',
        ]);

        $sectionB = SeatingSection::create([
            'event_id' => $this->eventB->id,
            'name' => 'Tribune VIP',
            'color_code' => '#10b981',
            'price' => 750.00,
            'capacity' => 20,
        ]);

        $seatB = Seat::create([
            'event_id' => $this->eventB->id,
            'seating_section_id' => $sectionB->id,
            'row_label' => 'B',
            'seat_number' => 2,
            'coord_x' => 80,
            'coord_y' => 80,
            'status' => 'booked',
        ]);

        // Confirmed order for Organizer B
        $resB = Reservation::create([
            'reference' => 'RES-B-2222',
            'user_id' => $this->customer->id,
            'event_id' => $this->eventB->id,
            'total_amount' => 750.00,
            'status' => 'confirmed',
            'expires_at' => now()->addMinutes(10),
        ]);

        ReservationItem::create([
            'reservation_id' => $resB->id,
            'seat_id' => $seatB->id,
            'unit_price' => 750.00,
        ]);

        Payment::create([
            'reservation_id' => $resB->id,
            'transaction_reference' => 'tx_sim_B_2222',
            'idempotency_key' => 'idemp_B_2222',
            'amount' => 750.00,
            'payment_method' => 'simulation',
            'status' => 'completed',
        ]);

        Ticket::create([
            'reservation_id' => $resB->id,
            'seat_id' => $seatB->id,
            'ticket_number' => 'TKT-B-2222',
            'uuid' => (string) Str::uuid(),
            'hmac_signature' => Ticket::computeSignature(Str::uuid(), 'TKT-B-2222', $seatB->id, $this->eventB->id),
            'status' => 'issued',
        ]);
    }

    public function test_admin_can_access_dashboard_with_all_metrics(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee("Console d'Administration", false);
        $response->assertSee('Chiffre d\'Affaires Global', false);
        $response->assertSee('1,150.00'); // 400 + 750 MAD
        $response->assertSee('Marrakech Laugh Festival');
        $response->assertSee('Sahara Music Nights');
    }

    public function test_admin_can_fetch_dynamic_timeline_analytics(): void
    {
        $response = $this->actingAs($this->admin)
            ->getJson(route('admin.analytics.timeline', ['days' => 7]));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'labels',
            'revenue',
            'orders',
        ]);

        $data = $response->json();
        $this->assertCount(7, $data['labels']);
    }

    public function test_customer_and_organizer_cannot_access_admin_dashboard(): void
    {
        $this->actingAs($this->customer)
            ->get(route('admin.dashboard'))
            ->assertStatus(403);

        $this->actingAs($this->organizerA)
            ->get(route('admin.dashboard'))
            ->assertStatus(403);
    }

    public function test_organizer_dashboard_displays_own_metrics(): void
    {
        $response = $this->actingAs($this->organizerA)
            ->get(route('organizer.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Organisateur Atlas');
        $response->assertSee('400.00'); // Revenue of Organizer A
        $response->assertSee('Marrakech Laugh Festival');
    }

    public function test_strict_isolation_between_organizers(): void
    {
        // Organizer A must NOT see Organizer B's revenue or event title
        $responseA = $this->actingAs($this->organizerA)
            ->get(route('organizer.dashboard'));

        $responseA->assertStatus(200);
        $responseA->assertSee('400.00');
        $responseA->assertSee('Marrakech Laugh Festival');
        $responseA->assertDontSee('750.00');
        $responseA->assertDontSee('Sahara Music Nights');
        $responseA->assertDontSee('RES-B-2222');

        // Organizer B must NOT see Organizer A's revenue or event title
        $responseB = $this->actingAs($this->organizerB)
            ->get(route('organizer.dashboard'));

        $responseB->assertStatus(200);
        $responseB->assertSee('750.00');
        $responseB->assertSee('Sahara Music Nights');
        $responseB->assertDontSee('400.00');
        $responseB->assertDontSee('Marrakech Laugh Festival');
        $responseB->assertDontSee('RES-A-1111');
    }

    public function test_organizer_can_export_reservations_to_csv(): void
    {
        $response = $this->actingAs($this->organizerA)
            ->get(route('organizer.export.reservations'));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();

        // Must include header and Organizer A's order
        $this->assertStringContainsString('Reference Commande', $content);
        $this->assertStringContainsString('RES-A-1111', $content);
        $this->assertStringContainsString('Marrakech Laugh Festival', $content);
        $this->assertStringContainsString('400.00', $content);

        // Must NOT include Organizer B's order (Data isolation in export!)
        $this->assertStringNotContainsString('RES-B-2222', $content);
        $this->assertStringNotContainsString('Sahara Music Nights', $content);
    }

    public function test_customer_cannot_export_organizer_reservations(): void
    {
        $this->actingAs($this->customer)
            ->get(route('organizer.export.reservations'))
            ->assertStatus(403);
    }

    public function test_customer_can_view_dashboard_with_orders_and_active_tickets(): void
    {
        $response = $this->actingAs($this->customer)
            ->get(route('customer.orders'));

        $response->assertStatus(200);
        $response->assertSee('Bonjour, ' . $this->customer->name);
        $response->assertSee('1,150.00'); // Total spent: 400 + 750
        $response->assertSee('RES-A-1111');
        $response->assertSee('RES-B-2222');
        $response->assertSee('TKT-A-1111');
    }

    public function test_analytics_service_server_side_computations(): void
    {
        $service = app(AnalyticsService::class);

        // Global stats
        $adminStats = $service->getAdminGlobalStats();
        $this->assertEquals(1150.00, $adminStats['financial']['total_revenue']);
        $this->assertEquals(2, $adminStats['reservations']['confirmed']);
        $this->assertEquals(2, $adminStats['events']['total']);
        $this->assertEquals(2, $adminStats['tickets']['total_issued']);

        // Organizer A stats
        $orgAStats = $service->getOrganizerStats($this->organizerA->id);
        $this->assertEquals(400.00, $orgAStats['total_revenue']);
        $this->assertEquals(1, $orgAStats['events_count']);
        $this->assertEquals(1, $orgAStats['booked_seats']);
        $this->assertEquals(1, $orgAStats['reservations_confirmed']);

        // Organizer B stats
        $orgBStats = $service->getOrganizerStats($this->organizerB->id);
        $this->assertEquals(750.00, $orgBStats['total_revenue']);
        $this->assertEquals(1, $orgBStats['events_count']);
        $this->assertEquals(1, $orgBStats['booked_seats']);
        $this->assertEquals(1, $orgBStats['reservations_confirmed']);
    }
}
