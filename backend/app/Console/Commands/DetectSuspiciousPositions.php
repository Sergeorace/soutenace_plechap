<?php

namespace App\Console\Commands;

use App\Models\JournalAudit;
use App\Models\PositionGps;
use Illuminate\Console\Command;

/** RF-CNF-08 : détecte les positions livreur à vitesse anormale (>150 km/h). */
class DetectSuspiciousPositions extends Command
{
    protected $signature = 'positions:suspectes {--seuil=150 : vitesse max en km/h}';

    protected $description = 'Journalise les positions GPS à vitesse suspecte';

    public function handle(): int
    {
        $seuil = (float) $this->option('seuil');
        $suspectes = PositionGps::query()
            ->where('vitesse', '>', $seuil)
            ->where('releve_le', '>=', now()->subDay())
            ->get();

        foreach ($suspectes as $p) {
            JournalAudit::query()->create([
                'action' => 'position.suspecte',
                'cible' => 'livreur',
                'cible_id' => $p->livreur_id,
                'details' => json_encode(['vitesse' => $p->vitesse, 'releve_le' => $p->releve_le]),
                'date_action' => now(),
                'utilisateur_id' => null,
            ]);
        }

        $this->info($suspectes->count().' position(s) suspecte(s) journalisée(s).');

        return self::SUCCESS;
    }
}
