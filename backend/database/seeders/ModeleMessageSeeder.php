<?php

namespace Database\Seeders;

use App\Models\ModeleMessage;
use Illuminate\Database\Seeder;

/** Modèles de notifications simulées (RF-SUI-08) : SMS/push sans fournisseur réel. */
class ModeleMessageSeeder extends Seeder
{
    public function run(): void
    {
        $modeles = [
            ['code' => 'livraison_creee', 'canal' => 'sms', 'titre' => 'Pléchap', 'texte' => 'Votre livraison {numero} est enregistrée. Code de remise : {code}. Ne le partagez à personne.'],
            ['code' => 'livraison_assignee', 'canal' => 'push', 'titre' => 'Pléchap', 'texte' => 'Un livreur a été assigné à votre livraison {numero}.'],
            ['code' => 'livraison_en_route', 'canal' => 'push', 'titre' => 'Pléchap', 'texte' => 'Le livreur est en route pour récupérer votre colis {numero}.'],
            ['code' => 'livraison_en_cours', 'canal' => 'push', 'titre' => 'Pléchap', 'texte' => 'Votre colis {numero} est en cours de livraison.'],
            ['code' => 'livraison_arrivee', 'canal' => 'push', 'titre' => 'Pléchap', 'texte' => 'Le livreur est arrivé à destination pour {numero}.'],
            ['code' => 'livraison_livree', 'canal' => 'push', 'titre' => 'Pléchap', 'texte' => 'Votre livraison {numero} a été remise. Merci !'],
            ['code' => 'livraison_echec', 'canal' => 'push', 'titre' => 'Pléchap', 'texte' => 'La livraison {numero} a échoué. Nous vous recontactons.'],
        ];

        foreach ($modeles as $m) {
            ModeleMessage::query()->updateOrCreate(['code' => $m['code']], $m + ['actif' => true]);
        }
    }
}
