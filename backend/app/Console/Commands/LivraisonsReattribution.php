<?php

namespace App\Console\Commands;

use App\Models\Livraison;
use App\Services\Livraison\DeliveryService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Réattribution automatique des livraisons en échec (RF-LIV-06) :
 * une livraison `echec_livraison` récente est remise en
 * `en_attente_livreur` et de nouvelles offres sont émises, jusqu'à
 * 3 réattributions. Passé ce délai, la livraison reste en échec pour
 * traitement manuel (retour, litige, annulation).
 */
class LivraisonsReattribution extends Command
{
    protected $signature = 'livraisons:reattribution {--max=3}';

    protected $description = 'Réattribue automatiquement les livraisons en échec';

    public function handle(DeliveryService $service): int
    {
        $max = (int) $this->option('max');
        $traitees = 0;

        Livraison::query()
            ->where('statut', 'echec_livraison')
            ->where('reattributions', '<', $max)
            ->where('maj_le', '>', now()->subHours(48))
            ->orderBy('maj_le')
            ->get()
            ->each(function (Livraison $livraison) use ($service, &$traitees) {
                try {
                    $service->transition($livraison->fresh(), 'en_attente_livreur', null, 'Réattribution automatique');
                    $livraison->increment('reattributions');
                    $service->envoyerOffres($livraison->fresh(), 120);
                    $traitees++;
                } catch (HttpException $e) {
                    Log::warning('Réattribution impossible', ['livraison' => $livraison->id, 'erreur' => $e->getMessage()]);
                }
            });

        $this->info("livraisons:reattribution — {$traitees} livraison(s) réattribuée(s).");

        return self::SUCCESS;
    }
}
