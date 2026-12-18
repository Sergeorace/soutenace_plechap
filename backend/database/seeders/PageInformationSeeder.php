<?php

namespace Database\Seeders;

use App\Models\PageInformation;
use App\Models\Utilisateur;
use Illuminate\Database\Seeder;

class PageInformationSeeder extends Seeder
{
    public function run(): void
    {
        // utilisateur_id est NOT NULL : on rattache les pages à un compte
        // technique (créé si absent) pour satisfaire la contrainte du MPD.
        $auteur = Utilisateur::query()->first()
            ?? Utilisateur::query()->create(['telephone' => '+22800000000']);

        $pages = [
            [
                'slug' => 'a-propos',
                'titre' => 'À propos de Pléchap',
                'contenu' => "Pléchap est la marketplace togolaise : découvrez les boutiques de Lomé et environs, commandez en quelques minutes et faites-vous livrer partout dans le Grand Lomé.\n\nPaiement mobile money, livraison par des livreurs partenaires et suivi en temps réel.",
            ],
            [
                'slug' => 'conditions-generales',
                'titre' => 'Conditions générales de vente',
                'contenu' => "Les présentes conditions encadrent l'utilisation de Pléchap.\n\n1. Commandes : toute commande est confirmée par le commerçant avant préparation.\n2. Paiement : mobile money (T-Money, Flooz) ou paiement à la livraison selon les options proposées.\n3. Livraison : les délais affichés sont indicatifs ; le suivi est disponible via le numéro de suivi.\n4. Retours et litiges : tout litige peut être ouvert depuis le suivi de commande ou la fiche article.",
            ],
            [
                'slug' => 'confidentialite',
                'titre' => 'Politique de confidentialité',
                'contenu' => "Pléchap collecte les données nécessaires au service : numéro de téléphone, adresses de livraison, historique de commandes.\n\nLes livreurs n'accèdent qu'aux informations strictement nécessaires à la course en cours. Vous pouvez demander la suppression de votre compte depuis les paramètres.",
            ],
            [
                'slug' => 'faq',
                'titre' => 'Questions fréquentes',
                'contenu' => "Comment commander ? Ajoutez des articles au panier puis suivez le tunnel de commande en 4 étapes.\n\nQuels moyens de paiement ? T-Money, Flooz et paiement à la livraison.\n\nComment suivre ma commande ? Saisissez votre numéro de suivi sur la page de suivi, sans compte.",
            ],
            [
                'slug' => 'contact',
                'titre' => 'Nous contacter',
                'contenu' => "Support client : support@plechap.tg\nPartenariats commerçants : partenaires@plechap.tg\n\nPour les urgences liées à une livraison en cours, contactez le livreur via le suivi de commande.",
            ],
        ];

        foreach ($pages as $page) {
            PageInformation::query()->updateOrCreate(
                ['slug' => $page['slug']],
                ['titre' => $page['titre'], 'contenu' => $page['contenu'], 'utilisateur_id' => $auteur->id]
            );
        }
    }
}
