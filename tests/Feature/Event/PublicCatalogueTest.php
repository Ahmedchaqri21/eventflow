<?php

namespace Tests\Feature\Event;

use App\Models\Category;
use App\Models\Event;
use App\Models\User;
use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicCatalogueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organizer = User::factory()->create(['role' => 'organizer']);
        $this->catSport = Category::create(['name' => 'Sport', 'slug' => 'sports']);
        $this->catConcert = Category::create(['name' => 'Concert', 'slug' => 'concerts']);
        $this->venueCasa = Venue::create(['name' => 'Stade Mohammed V', 'address' => 'Casa', 'city' => 'Casablanca', 'capacity' => 45000]);
        $this->venueRabat = Venue::create(['name' => 'Théâtre National', 'address' => 'Rabat', 'city' => 'Rabat', 'capacity' => 1500]);
    }

    public function test_catalogue_screen_can_be_rendered(): void
    {
        $response = $this->get('/events');

        $response->assertStatus(200);
        $response->assertSee('Tous les Événements');
    }

    public function test_only_published_events_are_visible(): void
    {
        $publishedEvent = Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->catSport->id,
            'venue_id' => $this->venueCasa->id,
            'title' => 'Derby Casablanca Published',
            'slug' => 'derby-casa-published',
            'description' => 'Match de football palpitant.',
            'start_time' => Carbon::now()->addDays(5),
            'end_time' => Carbon::now()->addDays(5)->addHours(2),
            'status' => 'published',
        ]);

        $draftEvent = Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->catSport->id,
            'venue_id' => $this->venueCasa->id,
            'title' => 'Secret Test Draft Event',
            'slug' => 'secret-test-draft',
            'description' => 'Match secret en préparation.',
            'start_time' => Carbon::now()->addDays(5),
            'end_time' => Carbon::now()->addDays(5)->addHours(2),
            'status' => 'draft',
        ]);

        $response = $this->get('/events');

        $response->assertStatus(200);
        $response->assertSee('Derby Casablanca Published');
        $response->assertDontSee('Secret Test Draft Event');
    }

    public function test_can_search_events_by_title(): void
    {
        Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->catSport->id,
            'venue_id' => $this->venueCasa->id,
            'title' => 'Match Football Raja vs Wydad',
            'slug' => 'raja-vs-wydad',
            'description' => 'Description match.',
            'start_time' => Carbon::now()->addDays(5),
            'end_time' => Carbon::now()->addDays(5)->addHours(2),
            'status' => 'published',
        ]);

        Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->catConcert->id,
            'venue_id' => $this->venueRabat->id,
            'title' => 'Concert Symphonique Andalou',
            'slug' => 'concert-symphonique',
            'description' => 'Description concert.',
            'start_time' => Carbon::now()->addDays(5),
            'end_time' => Carbon::now()->addDays(5)->addHours(2),
            'status' => 'published',
        ]);

        $response = $this->get('/events?search=Football');

        $response->assertStatus(200);
        $response->assertSee('Match Football Raja vs Wydad');
        $response->assertDontSee('Concert Symphonique Andalou');
    }

    public function test_can_filter_events_by_category(): void
    {
        Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->catSport->id,
            'venue_id' => $this->venueCasa->id,
            'title' => 'Football Match 2026',
            'slug' => 'football-2026',
            'description' => 'Match.',
            'start_time' => Carbon::now()->addDays(5),
            'end_time' => Carbon::now()->addDays(5)->addHours(2),
            'status' => 'published',
        ]);

        Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->catConcert->id,
            'venue_id' => $this->venueRabat->id,
            'title' => 'Concert Live Show',
            'slug' => 'concert-live',
            'description' => 'Concert.',
            'start_time' => Carbon::now()->addDays(5),
            'end_time' => Carbon::now()->addDays(5)->addHours(2),
            'status' => 'published',
        ]);

        $response = $this->get('/events?category=concerts');

        $response->assertStatus(200);
        $response->assertSee('Concert Live Show');
        $response->assertDontSee('Football Match 2026');
    }

    public function test_can_view_published_event_detail(): void
    {
        $event = Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->catSport->id,
            'venue_id' => $this->venueCasa->id,
            'title' => 'Détail Match Derby',
            'slug' => 'detail-match-derby',
            'description' => 'Une grande fête du football.',
            'start_time' => Carbon::now()->addDays(5),
            'end_time' => Carbon::now()->addDays(5)->addHours(2),
            'status' => 'published',
        ]);

        $response = $this->get('/events/' . $event->slug);

        $response->assertStatus(200);
        $response->assertSee('Détail Match Derby');
        $response->assertSee('Stade Mohammed V');
    }

    public function test_cannot_view_draft_event_detail_as_guest(): void
    {
        $event = Event::create([
            'organizer_id' => $this->organizer->id,
            'category_id' => $this->catSport->id,
            'venue_id' => $this->venueCasa->id,
            'title' => 'Brouillon Interdit',
            'slug' => 'brouillon-interdit',
            'description' => 'Non publié.',
            'start_time' => Carbon::now()->addDays(5),
            'end_time' => Carbon::now()->addDays(5)->addHours(2),
            'status' => 'draft',
        ]);

        $response = $this->get('/events/' . $event->slug);

        $response->assertStatus(403);
    }
}
