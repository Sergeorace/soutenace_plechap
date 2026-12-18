<?php

namespace Database\Seeders;

use App\Models\OffreAbonnement;
use Illuminate\Database\Seeder;

/** Offres d'abonnement paramétrables (RF-ABO-01/02) : gratuit + pro par profil. */
class OffreAbonnementSeeder extends Seeder
{
    public function run(): void
    {
        $offres = [
            ['code' => 'gratuit_commercant', 'libelle' => 'Gratuit Commerçant', 'profil' => 'commercant', 'prix_mensuel' => 0, 'devise' => 'XOF', 'taux_commission' => 5, 'limite_articles' => 20, 'essai_jours' => 30, 'active' => true],
            ['code' => 'pro_commercant', 'libelle' => 'Pro Commerçant', 'profil' => 'commercant', 'prix_mensuel' => 5000, 'devise' => 'XOF', 'taux_commission' => 2, 'limite_articles' => null, 'essai_jours' => 0, 'active' => true],
            ['code' => 'gratuit_livreur', 'libelle' => 'Gratuit Livreur', 'profil' => 'livreur', 'prix_mensuel' => 0, 'devise' => 'XOF', 'taux_commission' => 0, 'limite_articles' => null, 'essai_jours' => 0, 'active' => true],
            ['code' => 'pro_livreur', 'libelle' => 'Pro Livreur', 'profil' => 'livreur', 'prix_mensuel' => 3000, 'devise' => 'XOF', 'taux_commission' => 0, 'limite_articles' => null, 'essai_jours' => 0, 'active' => true],
        ];

        foreach ($offres as $o) {
            OffreAbonnement::query()->updateOrCreate(['code' => $o['code']], $o);
        }
    }
}
