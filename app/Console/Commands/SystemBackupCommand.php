<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class SystemBackupCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:backup-database {--destination= : Custom destination path}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Perform an automated database snapshot and backup for production disaster recovery.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info("Début de la sauvegarde de la base de données EventFlow...");

        $connection = config('database.default');
        $database = config("database.connections.{$connection}.database");

        $timestamp = date('Y-m-d_His');
        $backupDir = $this->option('destination') ?: storage_path('app/backups');

        if (!File::exists($backupDir)) {
            File::makeDirectory($backupDir, 0755, true);
        }

        $filename = "eventflow_backup_{$database}_{$timestamp}.json";
        $filepath = $backupDir . DIRECTORY_SEPARATOR . $filename;

        // Fetch all tables
        $tables = [
            'users',
            'categories',
            'venues',
            'events',
            'seating_sections',
            'seats',
            'reservations',
            'reservation_items',
            'payments',
            'tickets',
        ];

        $backupData = [
            'meta' => [
                'created_at' => now()->toIso8601String(),
                'database' => $database,
                'connection' => $connection,
                'version' => '1.0.0',
            ],
            'tables' => [],
        ];

        foreach ($tables as $table) {
            if (DB::getSchemaBuilder()->hasTable($table)) {
                $rows = DB::table($table)->get()->map(fn($row) => (array) $row)->toArray();
                $backupData['tables'][$table] = $rows;
                $this->line("  → Table '{$table}' : " . count($rows) . " enregistrements sauvegardés.");
            }
        }

        File::put($filepath, json_encode($backupData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $size = round(File::size($filepath) / 1024, 2);
        $this->info("Sauvegarde terminée avec succès !");
        $this->info("Fichier : {$filepath} ({$size} Ko)");

        return Command::SUCCESS;
    }
}
