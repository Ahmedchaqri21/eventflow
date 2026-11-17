<?php

namespace Tests\Feature\Event;

use App\Models\Category;
use App\Models\Event;
use App\Models\User;
use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizerEventCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organizer1 = User::factory()->create(['role' => 'organizer', 'is_active' => true]);
        $this->organizer2 = User::factory()->create(['role' => 'organizer', 'is_active' => true]);
        $this->customer = User::factory()->create(['role' => 'customer', 'is_active' => true]);

        $this->category = Category::create(['name' => 'Concerts', 'slug' => 'concerts']);
        $this->venue = Venue::create(['name' => 'Meydene', 'address' => 'M Avenue', 'city' => 'Marrakech', 'capacity' => 800]);
    }

    public function test_customer_cannot_access_organizer_events_index(): void
    {
        $response = $this->actingAs($this->customer)->get('/organizer/events');

        $response->assertStatus(403);
    }

    public function test_organizer_sees_only_their_own_events(): void
    {
        $event1 = Event::create([
            'organizer_id' => $this->organizer1->id,
            'category_id' => $this->category->id,
            'venue_id' => $this->venue->id,
            'title' => 'Event de Org 1',
            'slug' => 'event-org-1',
            'description' => 'Desc 1',
            'start_time' => Carbon::now()->addDays(2),
            'end_time' => Carbon::now()->addDays(2)->addHours(2),
            'status' => 'published',
        ]);

        $event2 = Event::create([
            'organizer_id' => $this->organizer2->id,
            'category_id' => $this->category->id,
            'venue_id' => $this->venue->id,
            'title' => 'Event de Org 2',
            'slug' => 'event-org-2',
            'description' => 'Desc 2',
            'start_time' => Carbon::now()->addDays(3),
            'end_time' => Carbon::now()->addDays(3)->addHours(2),
            'status' => 'published',
        ]);

        $response = $this->actingAs($this->organizer1)->get('/organizer/events');

        $response->assertStatus(200);
        $response->assertSee('Event de Org 1');
        $response->assertDontSee('Event de Org 2');
    }

    public function test_organizer_can_create_event_with_sections_and_generated_seats(): void
    {
        $payload = [
            'title' => 'Nouveau Festival Electro Marrakech',
            'category_id' => $this->category->id,
            'venue_id' => $this->venue->id,
            'description' => 'Un grand festival en plein air.',
            'start_time' => Carbon::now()->addDays(10)->format('Y-m-d\TH:i'),
            'end_time' => Carbon::now()->addDays(10)->addHours(4)->format('Y-m-d\TH:i'),
            'status' => 'published',
            'sections' => [
                [
                    'name' => 'VIP Fosse Or',
                    'price' => 300,
                    'rows' => 3,
                    'seats_per_row' => 10,
                ],
                [
                    'name' => 'Fosse Standard',
                    'price' => 150,
                    'rows' => 4,
                    'seats_per_row' => 10,
                ],
            ],
        ];

        $response = $this->actingAs($this->organizer1)->post('/organizer/events', $payload);

        $response->assertRedirect(route('organizer.events.index'));
        $this->assertDatabaseHas('events', [
            'title' => 'Nouveau Festival Electro Marrakech',
            'organizer_id' => $this->organizer1->id,
            'status' => 'published',
        ]);

        $createdEvent = Event::where('title', 'Nouveau Festival Electro Marrakech')->first();
        $this->assertNotNull($createdEvent);
        $this->assertCount(2, $createdEvent->sections);

        // 3*10 + 4*10 = 70 seats generated!
        $this->assertEquals(70, $createdEvent->seats()->count());
    }

    public function test_organizer_cannot_update_another_organizers_event(): void
    {
        $event = Event::create([
            'organizer_id' => $this->organizer1->id,
            'category_id' => $this->category->id,
            'venue_id' => $this->venue->id,
            'title' => 'Event Privé Org 1',
            'slug' => 'event-prive-org-1',
            'description' => 'Desc.',
            'start_time' => Carbon::now()->addDays(5),
            'end_time' => Carbon::now()->addDays(5)->addHours(2),
            'status' => 'published',
        ]);

        $response = $this->actingAs($this->organizer2)->put('/organizer/events/' . $event->id, [
            'title' => 'Hacked Title',
            'category_id' => $this->category->id,
            'venue_id' => $this->venue->id,
            'description' => 'Desc hacked',
            'start_time' => Carbon::now()->addDays(5)->format('Y-m-d\TH:i'),
            'end_time' => Carbon::now()->addDays(5)->addHours(2)->format('Y-m-d\TH:i'),
            'status' => 'published',
        ]);

        $response->assertStatus(403);
    }

    public function test_organizer_can_toggle_event_status(): void
    {
        $event = Event::create([
            'organizer_id' => $this->organizer1->id,
            'category_id' => $this->category->id,
            'venue_id' => $this->venue->id,
            'title' => 'Toggle Status Event',
            'slug' => 'toggle-status-event',
            'description' => 'Desc.',
            'start_time' => Carbon::now()->addDays(5),
            'end_time' => Carbon::now()->addDays(5)->addHours(2),
            'status' => 'draft',
        ]);

        $response = $this->actingAs($this->organizer1)->patch('/organizer/events/' . $event->id . '/toggle-status');

        $response->assertSessionHas('success');
        $this->assertEquals('published', $event->fresh()->status);
    }

    public function test_organizer_cannot_delete_another_organizers_event(): void
    {
        $event = Event::create([
            'organizer_id' => $this->organizer1->id,
            'category_id' => $this->category->id,
            'venue_id' => $this->venue->id,
            'title' => 'Event Intouchable',
            'slug' => 'event-intouchable',
            'description' => 'Desc.',
            'start_time' => Carbon::now()->addDays(5),
            'end_time' => Carbon::now()->addDays(5)->addHours(2),
            'status' => 'published',
        ]);

        $response = $this->actingAs($this->organizer2)->delete('/organizer/events/' . $event->id);

        $response->assertStatus(403);
    }

    public function test_organizer_can_delete_their_own_event(): void
    {
        $event = Event::create([
            'organizer_id' => $this->organizer1->id,
            'category_id' => $this->category->id,
            'venue_id' => $this->venue->id,
            'title' => 'Event Supprimable',
            'slug' => 'event-supprimable',
            'description' => 'Desc.',
            'start_time' => Carbon::now()->addDays(5),
            'end_time' => Carbon::now()->addDays(5)->addHours(2),
            'status' => 'draft',
        ]);

        $response = $this->actingAs($this->organizer1)->delete('/organizer/events/' . $event->id);

        $response->assertRedirect(route('organizer.events.index'));
        $this->assertDatabaseMissing('events', ['id' => $event->id]);
    }
}
