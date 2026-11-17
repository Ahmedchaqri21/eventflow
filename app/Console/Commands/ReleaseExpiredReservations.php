<?php

namespace App\Console\Commands;

use App\Services\ReservationService;
use Illuminate\Console\Command;

class ReleaseExpiredReservations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reservations:release-expired';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Libère automatiquement les sièges dont le verrouillage temporaire de 10 minutes a expiré.';

    /**
     * Execute the console command.
     */
    public function handle(ReservationService $reservationService): int
    {
        $this->info('Analyse des réservations et sièges expirés...');

        $released = $reservationService->releaseExpiredReservations();

        $this->info("Opération terminée : {$released} réservation(s) expirée(s) libérée(s) avec succès.");

        return Command::SUCCESS;
    }
}
