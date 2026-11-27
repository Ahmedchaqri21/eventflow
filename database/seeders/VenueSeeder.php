<?php

namespace Database\Seeders;

use App\Models\Venue;
use Illuminate\Database\Seeder;

class VenueSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $venues = [
            [
                'name' => 'Complexe Sportif Mohammed V',
                'address' => 'Rue Ahmed Lazrak, Maârif',
                'city' => 'Casablanca',
                'capacity' => 45000,
            ],
            [
                'name' => 'Complexe Sportif Prince Moulay Abdellah',
                'address' => 'Avenue Allal El Fassi',
                'city' => 'Rabat',
                'capacity' => 53000,
            ],
            [
                'name' => 'Théâtre National Mohammed V',
                'address' => 'Avenue Al Mansour Addahbi',
                'city' => 'Rabat',
                'capacity' => 1500,
            ],
            [
                'name' => 'Meydene Cultural Space',
                'address' => 'M Avenue, Hivernage',
                'city' => 'Marrakech',
                'capacity' => 850,
            ],
            [
                'name' => 'Stade Ibn Batouta',
                'address' => 'Boukhalef',
                'city' => 'Tanger',
                'capacity' => 65000,
            ],
        ];

        foreach ($venues as $v) {
            Venue::updateOrCreate(['name' => $v['name']], $v);
        }
    }
}
