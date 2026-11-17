<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Super Admin
        User::updateOrCreate(
            ['email' => 'admin@eventflow.ma'],
            [
                'name' => 'Administrateur Général',
                'password' => Hash::make('Password@2026!'),
                'role' => 'admin',
                'phone' => '+212 600 000 001',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // 2. Organisateur Sportif
        User::updateOrCreate(
            ['email' => 'organizer.sport@eventflow.ma'],
            [
                'name' => 'Royal Sport Events',
                'password' => Hash::make('Password@2026!'),
                'role' => 'organizer',
                'phone' => '+212 600 000 002',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // 3. Organisateur Culturel
        User::updateOrCreate(
            ['email' => 'organizer.culture@eventflow.ma'],
            [
                'name' => 'Atlas Culture & Spectacles',
                'password' => Hash::make('Password@2026!'),
                'role' => 'organizer',
                'phone' => '+212 600 000 003',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // 4. Client Spectateur
        User::updateOrCreate(
            ['email' => 'client@eventflow.ma'],
            [
                'name' => 'Karim Tazi',
                'password' => Hash::make('Password@2026!'),
                'role' => 'customer',
                'phone' => '+212 600 000 004',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // 5. Compte Inactif (Pour tester les blocages de sécurité)
        User::updateOrCreate(
            ['email' => 'inactive@eventflow.ma'],
            [
                'name' => 'Compte Suspendu Test',
                'password' => Hash::make('Password@2026!'),
                'role' => 'customer',
                'phone' => '+212 600 000 005',
                'is_active' => false,
                'email_verified_at' => now(),
            ]
        );
    }
}
