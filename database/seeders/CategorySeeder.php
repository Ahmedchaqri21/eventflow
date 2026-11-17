<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Sport & Compétitions',
                'slug' => 'sports',
                'icon' => 'fa-futbol',
                'description' => 'Matchs de football, tournois de tennis, basketball et grands événements sportifs nationaux et internationaux.',
            ],
            [
                'name' => 'Concerts & Musique Live',
                'slug' => 'concerts',
                'icon' => 'fa-music',
                'description' => 'Concerts d\'artistes de renom, musique symphonique, pop, jazz, rock et musiques traditionnelles.',
            ],
            [
                'name' => 'Festivals Internationaux',
                'slug' => 'festivals',
                'icon' => 'fa-champagne-glasses',
                'description' => 'Grands rassemblements artistiques, festivals de musique du monde, cinéma et arts de la rue.',
            ],
            [
                'name' => 'Théâtre & Spectacles',
                'slug' => 'theatre',
                'icon' => 'fa-masks-theater',
                'description' => 'Pièces de théâtre classiques, contemporaines, stand-up et one-man-shows.',
            ],
            [
                'name' => 'Conférences & Salons',
                'slug' => 'conferences',
                'icon' => 'fa-microphone',
                'description' => 'Sommets technologiques, forums économiques et conférences de leaders d\'opinion.',
            ],
        ];

        foreach ($categories as $cat) {
            Category::updateOrCreate(['slug' => $cat['slug']], $cat);
        }
    }
}
