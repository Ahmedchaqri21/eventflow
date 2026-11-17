<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class SystemRestoreCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:restore-database {file : Path or filename of the backup file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Restore database from an automated snapshot file.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $filePath = $this->argument('file');

        if (!File::exists($filePath)) {
            // Check in default storage path
            $altPath = storage_path('app/backups/' . $filePath);
            if (File::exists($altPath)) {
                $filePath = $altPath;
            } else {
                $this->error("Fichier de sauvegarde introuvable : {$filePath}");
                return Command::FAILURE;
            }
        }

        $this->warn("Attention : Cette opération va écraser les données actuelles avec le contenu de la sauvegarde.");
        if (!$this->confirm("Voulez-vous vraiment restaurer cette sauvegarde ?")) {
            $this->info("Restauration annulée.");
            return Command::SUCCESS;
        }

        $content = File::get($filePath);
        $data = json_decode($content, true);

        if (!$data || !isset($data['tables'])) {
            $this->error("Format de sauvegarde invalide.");
            return Command::FAILURE;
        }

        $this->info("Début de la restauration à partir de '{$filePath}'...");

        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        try {
            foreach ($data['tables'] as $table => $rows) {
                if (DB::getSchemaBuilder()->hasTable($table)) {
                    DB::table($table)->truncate();
                    if (!empty($rows)) {
                        DB::table($table)->insert($rows);
                    }
                    $this->line("  → Table '{$table}' : " . count($rows) . " enregistrements restaurés.");
                }
            }

            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            $this->info("Restauration de la base de données terminée avec succès !");
            return Command::SUCCESS;
        } catch (\Exception $e) {
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            $this->error("Erreur lors de la restauration : " . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
