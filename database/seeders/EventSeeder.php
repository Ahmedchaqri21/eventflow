<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Event;
use App\Models\User;
use App\Models\Venue;
use App\Services\EventService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class EventSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $sportOrg = User::where('email', 'organizer.sport@eventflow.ma')->first();
        $cultureOrg = User::where('email', 'organizer.culture@eventflow.ma')->first();

        $catSport = Category::where('slug', 'sports')->first();
        $catConcert = Category::where('slug', 'concerts')->first();
        $catFestival = Category::where('slug', 'festivals')->first();
        $catTheatre = Category::where('slug', 'theatre')->first();

        $venueCasa = Venue::where('name', 'Complexe Sportif Mohammed V')->first() ?? Venue::where('city', 'Casablanca')->first();
        $venueMoulayAbdellah = Venue::where('name', 'Complexe Sportif Prince Moulay Abdellah')->first();
        $venueRabat = Venue::where('name', 'Théâtre National Mohammed V')->first() ?? Venue::where('city', 'Rabat')->first();
        $venueKech = Venue::where('city', 'Marrakech')->first();

        $eventService = app(EventService::class);

        // 1. Derby Casablanca
        if ($sportOrg && $catSport && $venueCasa && !Event::where('slug', 'derby-casablanca-raja-vs-wydad')->exists()) {
            $event1 = Event::create([
                'organizer_id' => $sportOrg->id,
                'category_id' => $catSport->id,
                'venue_id' => $venueCasa->id,
                'title' => 'Classico Football : Raja CA vs Wydad AC',
                'slug' => 'derby-casablanca-raja-vs-wydad',
                'description' => "Le grand derby de Casablanca réunit les deux géants du football marocain au Complexe Sportif Mohammed V. Une ambiance électrique attendue avec tifos légendaires, chants ininterrompus et spectacle de haut niveau sur la pelouse.\n\nConsignes de sécurité : Ouverture des portes 3 heures avant le coup d'envoi. Pièce d'identité et billet nominatif obligatoires.",
                'image_path' => null,
                'start_time' => Carbon::now()->addDays(14)->setTime(20, 0),
                'end_time' => Carbon::now()->addDays(14)->setTime(22, 30),
                'doors_open_at' => Carbon::now()->addDays(14)->setTime(17, 0),
                'status' => 'published',
            ]);

            // Create sections with seats
            $s1 = $event1->sections()->create([
                'name' => 'Tribune Honneur VIP',
                'price' => 450.00,
                'color_code' => '#e11d48',
            ]);
            $eventService->generateSeatsForSection($event1->id, $s1->id, 3, 10, 40); // 30 seats

            $s2 = $event1->sections()->create([
                'name' => 'Tribune Latérale Couverte',
                'price' => 180.00,
                'color_code' => '#4f46e5',
            ]);
            $eventService->generateSeatsForSection($event1->id, $s2->id, 4, 12, 180); // 48 seats

            $s3 = $event1->sections()->create([
                'name' => 'Virage Sud (Magana)',
                'price' => 70.00,
                'color_code' => '#10b981',
            ]);
            $eventService->generateSeatsForSection($event1->id, $s3->id, 4, 15, 360); // 60 seats
        }

        // 1b. Derby Rabat au Complexe Sportif Prince Moulay Abdellah
        if ($sportOrg && $catSport && $venueMoulayAbdellah && !Event::where('slug', 'choc-rabat-asfar-vs-fus')->exists()) {
            $eventMoulay = Event::create([
                'organizer_id' => $sportOrg->id,
                'category_id' => $catSport->id,
                'venue_id' => $venueMoulayAbdellah->id,
                'title' => 'Choc de la Capitale : AS FAR vs Fath Union Sport',
                'slug' => 'choc-rabat-asfar-vs-fus',
                'description' => "Le grand choc de Rabat au Complexe Sportif Prince Moulay Abdellah. Une rencontre au sommet entre les Militaires et le Fath dans l'une des plus belles enceintes sportives du Royaume.\n\nContrôle d'accès par QR Code unique. Portes ouvertes 2h30 avant le match.",
                'image_path' => null,
                'start_time' => Carbon::now()->addDays(18)->setTime(20, 0),
                'end_time' => Carbon::now()->addDays(18)->setTime(22, 30),
                'doors_open_at' => Carbon::now()->addDays(18)->setTime(17, 30),
                'status' => 'published',
            ]);

            $s1 = $eventMoulay->sections()->create([
                'name' => 'Tribune Royale VIP',
                'price' => 500.00,
                'color_code' => '#e11d48',
            ]);
            $eventService->generateSeatsForSection($eventMoulay->id, $s1->id, 3, 10, 40);

            $s2 = $eventMoulay->sections()->create([
                'name' => 'Tribune Est Couverte',
                'price' => 200.00,
                'color_code' => '#4f46e5',
            ]);
            $eventService->generateSeatsForSection($eventMoulay->id, $s2->id, 4, 12, 180);

            $s3 = $eventMoulay->sections()->create([
                'name' => 'Virage Nord Askary',
                'price' => 70.00,
                'color_code' => '#10b981',
            ]);
            $eventService->generateSeatsForSection($eventMoulay->id, $s3->id, 4, 15, 360);
        }

        // 2. Concert Symphonique Andalou
        if ($cultureOrg && $catConcert && $venueRabat && !Event::where('slug', 'concert-symphonique-andalou-rabat')->exists()) {
            $event2 = Event::create([
                'organizer_id' => $cultureOrg->id,
                'category_id' => $catConcert->id,
                'venue_id' => $venueRabat->id,
                'title' => 'Concert Symphonique Andalou & Flamenco',
                'slug' => 'concert-symphonique-andalou-rabat',
                'description' => "Une fusion magistrale entre les trésors du patrimoine arabo-andalou et la fougue du flamenco espagnol au Théâtre National Mohammed V de Rabat.\n\nAccompagné par un orchestre de 40 musiciens et maîtres chanteurs.",
                'image_path' => null,
                'start_time' => Carbon::now()->addDays(20)->setTime(20, 30),
                'end_time' => Carbon::now()->addDays(20)->setTime(23, 0),
                'doors_open_at' => Carbon::now()->addDays(20)->setTime(19, 30),
                'status' => 'published',
            ]);

            $s1 = $event2->sections()->create([
                'name' => 'Orchestre / Parterre Prestige',
                'price' => 350.00,
                'color_code' => '#d97706',
            ]);
            $eventService->generateSeatsForSection($event2->id, $s1->id, 4, 10, 40); // 40 seats

            $s2 = $event2->sections()->create([
                'name' => 'Premier Balcon',
                'price' => 180.00,
                'color_code' => '#6366f1',
            ]);
            $eventService->generateSeatsForSection($event2->id, $s2->id, 3, 12, 220); // 36 seats
        }

        // 3. Festival Marrakech
        if ($cultureOrg && $catFestival && $venueKech && !Event::where('slug', 'festival-jazz-gnaoua-marrakech')->exists()) {
            $event3 = Event::create([
                'organizer_id' => $cultureOrg->id,
                'category_id' => $catFestival->id,
                'venue_id' => $venueKech->id,
                'title' => 'Festival Jazz, Gnaoua & World Groove',
                'slug' => 'festival-jazz-gnaoua-marrakech',
                'description' => "Au coeur de Marrakech, vivez trois heures de transe musicale associant les maîtres gnaoua d'Essaouira et les plus grands jazzmen new-yorkais.",
                'image_path' => null,
                'start_time' => Carbon::now()->addDays(30)->setTime(21, 0),
                'end_time' => Carbon::now()->addDays(30)->setTime(23, 59),
                'doors_open_at' => Carbon::now()->addDays(30)->setTime(20, 0),
                'status' => 'published',
            ]);

            $s1 = $event3->sections()->create([
                'name' => 'Zone Carré Or',
                'price' => 280.00,
                'color_code' => '#8b5cf6',
            ]);
            $eventService->generateSeatsForSection($event3->id, $s1->id, 3, 10, 40); // 30 seats
        }

        // 4. Événement Brouillon (Non visible sur le catalogue public)
        if ($sportOrg && $catSport && $venueCasa && !Event::where('slug', 'tournoi-international-tennis-casa')->exists()) {
            Event::create([
                'organizer_id' => $sportOrg->id,
                'category_id' => $catSport->id,
                'venue_id' => $venueCasa->id,
                'title' => 'Open International de Tennis de Casablanca (Brouillon)',
                'slug' => 'tournoi-international-tennis-casa',
                'description' => "Tournoi professionnel ATP Challenger sur terre battue. En cours de finalisation des tableaux.",
                'image_path' => null,
                'start_time' => Carbon::now()->addDays(45)->setTime(10, 0),
                'end_time' => Carbon::now()->addDays(50)->setTime(19, 0),
                'status' => 'draft',
            ]);
        }
    }
}
