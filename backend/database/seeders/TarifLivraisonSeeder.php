<?php

namespace Database\Seeders;

use App\Models\Boutique;
use App\Models\TarifLivraison;
use App\Models\Zone;
use Illuminate\Database\Seeder;

/**
 * Grille tarifaire de livraison (RF-CMD-04) : tarifs globaux par couple
 * de zones + override par boutique quand pertinent.
 */
class TarifLivraisonSeeder extends Seeder
{
    public function run(): void
    {
        $zones = Zone::query()->orderBy('code_lieu')->get();
        if ($zones->count() < 2) {
            return;
        }

        foreach ($zones as $depart) {
            foreach ($zones as $arrivee) {
                $memeZone = $depart->id === $arrivee->id;

                foreach (['standard', 'urgent'] as $urgence) {
                    $montant = match (true) {
                        $memeZone && $urgence === 'standard' => 1000,
                        $memeZone => 2000,
                        $urgence === 'urgent' => 4000,
                        default => 2500,
                    };

                    TarifLivraison::query()->updateOrCreate(
                        [
                            'zone_depart_id' => $depart->id,
                            'zone_arrivee_id' => $arrivee->id,
                            'boutique_id' => null,
                            'urgence' => $urgence,
                        ],
                        ['montant' => $montant, 'actif' => true]
                    );
                }
            }
        }

        // Override démo : la boutique « Nana Togo Mode » (centre) offre un tarif
        // réduit vers toutes les zones (exemple de grille par boutique, RF-BOU-04).
        $demo = Boutique::query()->where('slug', 'nana-togo-mode')->first();
        $centre = $zones->firstWhere('code_lieu', 'centre');
        if ($demo && $centre) {
            $demo->parametres()->updateOrCreate(
                ['boutique_id' => $demo->id],
                ['zone_id' => $centre->id]
            );

            foreach ($zones as $arrivee) {
                TarifLivraison::query()->updateOrCreate(
                    [
                        'zone_depart_id' => $centre->id,
                        'zone_arrivee_id' => $arrivee->id,
                        'boutique_id' => $demo->id,
                        'urgence' => 'standard',
                    ],
                    ['montant' => 1500, 'actif' => true]
                );
            }
        }
    }
}
