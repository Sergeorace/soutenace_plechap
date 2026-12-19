<?php

namespace App\Console\Commands;

use App\Models\Abonnement;
use App\Models\Notification;
use Illuminate\Console\Command;

/**
 * Entretien quotidien des abonnements (RF-ABO-03/04) :
 *  - essai expiré sans paiement → impaye ;
 *  - rappels d'échéance J-5 puis J-1 (prochain_rappel_le).
 */
class SubscriptionsDaily extends Command
{
    protected $signature = 'subscriptions:daily';

    protected $description = 'Expire les essais impayés et envoie les rappels d\'échéance';

    public function handle(): int
    {
        $impayes = 0;
        $rappels = 0;

        // Essais arrivés à échéance sans facture soldée → impaye (RF-ABO-03).
        Abonnement::query()
            ->where('statut', 'actif')
            ->whereNotNull('essai_jusqu_au')
            ->where('essai_jusqu_au', '<', now())
            ->whereHas('facture', fn ($q) => $q->where('statut', '!=', 'payee'))
            ->each(function (Abonnement $a) use (&$impayes) {
                $a->statut = 'impaye';
                $a->save();
                $this->notifier($a, 'abonnement_impaye', 'Abonnement impayé',
                    "Votre essai est terminé et la facture n\'a pas été réglée. Régularisez pour conserver votre offre.");
                $impayes++;
            });

        // RF-ABO-06 : grâce de 7 jours puis downgrade vers l'offre gratuite.
        //  - actif arrivé à échéance → notification de grâce (reste actif) ;
        //  - impaye/actif dont l'échéance date de plus de 7 jours → expire
        //    (offreEffective retombe alors sur l'offre gratuite du profil).
        $downgrades = 0;
        Abonnement::query()
            ->whereIn('statut', ['actif', 'impaye'])
            ->whereNotNull('echeance')
            ->where('echeance', '<', now()->subDays(7))
            ->each(function (Abonnement $a) use (&$downgrades) {
                $a->statut = 'expire';
                $a->save();
                $this->notifier($a, 'abonnement_expire', 'Abonnement expiré',
                    'Votre période de grâce est terminée. Vous êtes repassé à l\'offre gratuite.');
                $downgrades++;
            });

        // Rappels J-5 / J-1 avant échéance (RF-ABO-04).
        Abonnement::query()
            ->where('statut', 'actif')
            ->whereNotNull('prochain_rappel_le')
            ->where('prochain_rappel_le', '<=', now())
            ->where('echeance', '>', now())
            ->each(function (Abonnement $a) use (&$rappels) {
                $jours = (int) now()->diffInDays($a->echeance, false);
                $this->notifier($a, 'abonnement_rappel', 'Échéance abonnement',
                    "Votre abonnement arrive à échéance dans {$jours} jour(s). Pensez à le renouveler.");
                // Prochain rappel : J-1, puis plus rien.
                $a->prochain_rappel_le = $jours > 1
                    ? $a->echeance->copy()->subDay()
                    : null;
                $a->save();
                $rappels++;
            });

        $this->info("subscriptions:daily — {$impayes} impayé(s), {$rappels} rappel(s), {$downgrades} downgrade(s).");

        return self::SUCCESS;
    }

    private function notifier(Abonnement $a, string $code, string $titre, string $contenu): void
    {
        if (! $a->utilisateur_id) {
            return;
        }
        Notification::query()->create([
            'utilisateur_id' => $a->utilisateur_id,
            'canal' => 'push',
            'titre' => $titre,
            'contenu' => $contenu,
            'lue' => false,
            'envoyee_le' => now(),
        ]);
    }
}
