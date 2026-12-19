<?php

namespace App\Services\Livraison;

use App\Events\DeliveryStatusChanged;
use App\Events\MissionOffered;
use App\Events\PositionUpdated;
use App\Models\Adresse;
use App\Models\Commande;
use App\Models\DisponibiliteLivreur;
use App\Models\HistoriqueLivraison;
use App\Models\Livraison;
use App\Models\Livreur;
use App\Models\ModeleMessage;
use App\Models\Notification;
use App\Models\OffreCourse;
use App\Models\PositionGps;
use App\Models\PreuveLivraison;
use App\Models\Utilisateur;
use App\Services\Commande\OrderService;
use App\Services\Notifications\SmsGateway;
use App\Services\Paiement\PaymentService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Logistique de livraison (RF-LIV-01/04/05, RF-LVR-04/05, RF-CNF-01/03,
 * RF-SUI-02/03/05, RF-SUI-08) : création, attribution, transitions,
 * code de remise, géofence, positions GPS, ETA, notifications simulées.
 */
class DeliveryService
{
    /** Statuts livrés par le livreur via POST /deliveries/{id}/status. */
    private const TRANSITIONS = [
        'cree' => ['en_attente_livreur', 'annulee'],
        'en_attente_livreur' => ['assignee', 'annulee', 'reprogrammee'],
        'assignee' => ['acceptee', 'en_attente_livreur', 'annulee', 'reprogrammee'],
        'acceptee' => ['en_route_retrait', 'annulee', 'reprogrammee'],
        'en_route_retrait' => ['colis_recupere', 'echec_livraison', 'reprogrammee'],
        'colis_recupere' => ['en_cours_livraison', 'echec_livraison', 'reprogrammee'],
        'en_cours_livraison' => ['arrive_destination', 'echec_livraison', 'reprogrammee'],
        'arrive_destination' => ['livree', 'echec_livraison', 'reprogrammee'],
        'livree' => ['cloturee', 'en_litige'],
        'cloturee' => ['en_litige'],
        'echec_livraison' => ['en_attente_livreur', 'retournee', 'annulee'],
        'reprogrammee' => ['en_attente_livreur', 'annulee'],
        'retournee' => [],
        'annulee' => [],
        'en_litige' => ['livree', 'retournee', 'cloturee'],
    ];

    private const GEOfENCE_METRES = 150;

    // ------------------------------------------------------------------
    // Création & cycle de vie
    // ------------------------------------------------------------------

    /** Crée la livraison d'une commande confirmée (RF-LIV-01). */
    public function creerPourCommande(Commande $commande, ?string $creneau = null, string $urgence = 'standard', ?Utilisateur $auteur = null): Livraison
    {
        abort_if($commande->livraison()->exists(), 422, 'Une livraison existe déjà pour cette commande.');

        // Code de remise 4 chiffres, stocké haché (RF-CNF-01).
        $code = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);

        $livraison = Livraison::query()->create([
            'numero_suivi' => $this->numeroSuivi(),
            'code_remise_hache' => Hash::make($code),
            'statut' => 'en_attente_livreur',
            'creneau' => $creneau,
            'urgence' => $urgence,
            'commande_id' => $commande->id,
            'adresse_id' => $commande->adresse_id,
            'destinataire_nom' => $commande->utilisateur?->nom,
            'destinataire_telephone' => $commande->utilisateur?->telephone,
            'creee_par_id' => $auteur?->id,
        ]);

        HistoriqueLivraison::query()->create([
            'livraison_id' => $livraison->id,
            'statut' => 'en_attente_livreur',
            'date_statut' => now(),
            'auteur_id' => $auteur?->id,
        ]);

        // Le code en clair n'est conservé nulle part : il est communiqué au
        // client via notification simulée (canal sms) — RF-SUI-08.
        $this->notifier($commande->utilisateur, 'livraison_creee', [
            'numero' => $livraison->numero_suivi,
            'code' => $code,
        ]);

        return $livraison;
    }

    /** Transition de statut avec garde-fous (utilisée par tous les acteurs). */
    public function transition(Livraison $livraison, string $statut, ?Utilisateur $auteur = null, ?string $commentaire = null, ?array $position = null): Livraison
    {
        return DB::transaction(function () use ($livraison, $statut, $auteur, $commentaire, $position) {
            $livraison = Livraison::query()->whereKey($livraison->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($statut, self::TRANSITIONS[$livraison->statut] ?? [], true),
                422, "Transition {$livraison->statut} → {$statut} non autorisée.");

            $livraison->statut = $statut;
            // Retour en attente de livreur = désassignation : le champ
            // livreur_id doit être vidé pour permettre une nouvelle offre.
            if ($statut === 'en_attente_livreur') {
                $livraison->livreur_id = null;
            }
            $livraison->save();

            $histo = ['livraison_id' => $livraison->id, 'statut' => $statut, 'auteur_id' => $auteur?->id, 'commentaire' => $commentaire];
            $h = HistoriqueLivraison::query()->create($histo + ['date_statut' => now()]);
            if ($position && isset($position['latitude'], $position['longitude'])) {
                DB::statement(
                    'UPDATE historique_livraison SET position = ST_GeogFromText(?) WHERE id = ?',
                    ["SRID=4326;POINT({$position['longitude']} {$position['latitude']})", $h->id]
                );
            }

            // Synchronise la disponibilité du livreur.
            $this->syncDisponibilite($livraison);

            // Synchronise la commande quand la livraison aboutit.
            $this->syncCommande($livraison);

            // Libère le séquestre mobile money une fois la livraison effective.
            if (in_array($livraison->statut, ['livree', 'cloturee'], true) && $livraison->commande) {
                app(PaymentService::class)->libererSequestre($livraison->commande);
            }

            // Notifications client (simulées SMS/push).
            $this->notifierStatut($livraison, $statut);

            event(new DeliveryStatusChanged($livraison, $statut));

            return $livraison;
        });
    }

    // ------------------------------------------------------------------
    // Attribution (RF-LIV-04/05)
    // ------------------------------------------------------------------

    /** Attribution manuelle par le commerçant/admin. */
    public function assigner(Livraison $livraison, Livreur $livreur, ?Utilisateur $auteur = null): Livraison
    {
        abort_unless(in_array($livraison->statut, ['en_attente_livreur', 'assignee', 'echec_livraison'], true),
            422, 'Livraison non attribuable.');
        abort_unless($livreur->statut_validation === 'valide', 422, 'Livreur non validé.');

        // Libère les offres en attente.
        OffreCourse::query()->where('livraison_id', $livraison->id)->where('reponse', 'en_attente')
            ->update(['reponse' => 'annulee']);

        $livraison->livreur_id = $livreur->id;
        $livraison->save();

        return $this->transition($livraison, 'assignee', $auteur, "Attribuée à {$livreur->utilisateur?->telephone}");
    }

    /**
     * Attribution automatique : envoie une offre à tous les livreurs
     * disponibles et validés, valable `dureeSecondes` (défaut 60 s — RF-LIV-05).
     *
     * @return list<OffreCourse>
     */
    public function envoyerOffres(Livraison $livraison, int $dureeSecondes = 60, ?Utilisateur $auteur = null): array
    {
        abort_unless(in_array($livraison->statut, ['en_attente_livreur', 'echec_livraison'], true),
            422, 'Livraison non attribuable.');
        abort_if($livraison->livreur_id !== null, 422, 'Livraison déjà attribuée.');

        $gain = $livraison->commande?->frais_livraison ?? 0;
        $candidats = Livreur::query()
            ->where('statut_validation', 'valide')
            ->whereHas('disponibilite', fn ($q) => $q->where('etat', 'disponible'))
            ->whereDoesntHave('livraisons', fn ($q) => $q->whereIn('statut', [
                'assignee', 'acceptee', 'en_route_retrait', 'colis_recupere', 'en_cours_livraison', 'arrive_destination',
            ]))
            ->get()
            // Plafond de caisse : un livreur au-delà du plafond ne reçoit pas d'offre (RF-PAI-05).
            ->reject(function (Livreur $l) {
                $plafond = $l->caisse?->plafond;

                return $plafond !== null && $this->soldeCaisse($l) >= (int) $plafond;
            })
            ->values();

        // RF-COM-04 : alerte proximité — les livreurs dont la dernière
        // position (moins de 2 h) est la plus proche du retrait sont
        // prioritaires ; sans position récente, ordre inchangé.
        $retrait = $this->coordonnees($livraison->adresse);
        if ($retrait !== null) {
            $candidats = $candidats
                ->sortBy(fn (Livreur $l) => $this->distanceMetres($l, $retrait) ?? PHP_INT_MAX)
                ->values();
        }

        $offres = [];
        foreach ($candidats as $livreur) {
            $offre = OffreCourse::query()->create([
                'livraison_id' => $livraison->id,
                'livreur_id' => $livreur->id,
                'gain' => $gain,
                'expire_le' => now()->addSeconds($dureeSecondes),
            ]);
            event(new MissionOffered($offre));
            $offres[] = $offre;
        }

        return $offres;
    }

    /** Coordonnées (lat, lon) d'une adresse géolocalisée, sinon null. */
    private function coordonnees(?Adresse $adresse): ?array
    {
        if (! $adresse) {
            return null;
        }
        $row = DB::selectOne(
            'SELECT ST_Y(position::geometry) AS lat, ST_X(position::geometry) AS lon FROM adresse WHERE id = ? AND position IS NOT NULL',
            [$adresse->id]
        );

        return $row ? ['lat' => (float) $row->lat, 'lon' => (float) $row->lon] : null;
    }

    /** Distance en mètres entre la dernière position du livreur (< 2 h) et un point, sinon null. */
    private function distanceMetres(Livreur $livreur, array $point): ?float
    {
        $row = DB::selectOne(
            'SELECT ST_Distance(position, ST_GeogFromText(?)) AS d
             FROM position_gps
             WHERE livreur_id = ? AND releve_le > ?
             ORDER BY releve_le DESC LIMIT 1',
            ["SRID=4326;POINT({$point['lon']} {$point['lat']})", $livreur->id, now()->subHours(2)->toDateTimeString()]
        );

        return $row ? (float) $row->d : null;
    }

    /** Le livreur accepte une offre → attribution. */
    public function accepterOffre(OffreCourse $offre, Livreur $livreur): Livraison
    {
        abort_unless($offre->livreur_id === $livreur->id, 403);
        abort_unless($offre->reponse === 'en_attente', 422, 'Offre déjà traitée.');
        abort_if($offre->expire_le->isPast(), 422, 'Offre expirée.');

        return DB::transaction(function () use ($offre, $livreur) {
            $offre->reponse = 'acceptee';
            $offre->save();

            // Les autres offres de la course sont annulées.
            OffreCourse::query()
                ->where('livraison_id', $offre->livraison_id)
                ->where('reponse', 'en_attente')
                ->whereKeyNot($offre->id)
                ->update(['reponse' => 'annulee']);

            $livraison = Livraison::query()->findOrFail($offre->livraison_id);
            $livraison->livreur_id = $livreur->id;
            $livraison->save();

            return $this->transition($livraison, 'assignee', $livreur->utilisateur, 'Offre acceptée');
        });
    }

    /** Le livreur refuse une offre. */
    public function refuserOffre(OffreCourse $offre, Livreur $livreur): OffreCourse
    {
        abort_unless($offre->livreur_id === $livreur->id, 403);
        abort_unless($offre->reponse === 'en_attente', 422, 'Offre déjà traitée.');
        abort_if($offre->expire_le->isPast(), 422, 'Offre expirée.');

        $offre->reponse = 'refusee';
        $offre->save();

        return $offre;
    }

    /** Expire les offres échues et libère la livraison si plus aucune offre. */
    public function expirerOffres(): int
    {
        $expirees = OffreCourse::query()->where('reponse', 'en_attente')->where('expire_le', '<', now())->get();
        foreach ($expirees as $o) {
            $o->reponse = 'expiree';
            $o->save();
        }

        // Livraison sans offre restante → retour en attente livreur.
        foreach ($expirees->pluck('livraison_id')->unique() as $lid) {
            $reste = OffreCourse::query()->where('livraison_id', $lid)->where('reponse', 'en_attente')->exists();
            if (! $reste) {
                $livraison = Livraison::query()->find($lid);
                if ($livraison && in_array($livraison->statut, ['en_attente_livreur'], true)) {
                    // Rien à faire : déjà en attente.
                }
            }
        }

        return $expirees->count();
    }

    // ------------------------------------------------------------------
    // Positions GPS & ETA (RF-LVR-05, RF-SUI-02/03/05)
    // ------------------------------------------------------------------

    /** Enregistre un batch de positions (RF-LVR-05). Retourne le nombre inséré. */
    public function enregistrerPositions(Livreur $livreur, array $points): int
    {
        $inserees = 0;
        foreach ($points as $p) {
            abort_unless(isset($p['latitude'], $p['longitude']), 422, 'latitude/longitude requis.');

            // position est NOT NULL et typée geography : insertion en une
            // seule requête avec ST_GeogFromText (colonnes générées exclues
            // du mass-assignment Eloquent).
            $id = (string) Str::uuid();
            $releve = isset($p['releve_le']) ? Carbon::parse($p['releve_le']) : now();
            DB::insert(
                'INSERT INTO position_gps (id, livreur_id, vitesse, releve_le, position)
                 VALUES (?, ?, ?, ?, ST_GeogFromText(?))',
                [$id, $livreur->id, $p['vitesse'] ?? null, $releve, "SRID=4326;POINT({$p['longitude']} {$p['latitude']})"]
            );

            $pos = new PositionGps;
            $pos->setRawAttributes([
                'id' => $id,
                'livreur_id' => $livreur->id,
                'vitesse' => $p['vitesse'] ?? null,
                'releve_le' => $releve->toDateTimeString(),
                'latitude' => (float) $p['latitude'],
                'longitude' => (float) $p['longitude'],
            ], true);
            $pos->exists = true;

            event(new PositionUpdated($pos));
            $inserees++;
        }

        return $inserees;
    }

    /** Dernière position connue du livreur (coordonnées + âge en secondes). */
    public function dernierePosition(Livreur $livreur): ?array
    {
        $row = DB::selectOne(
            'SELECT ST_Y(position::geometry) AS lat, ST_X(position::geometry) AS lon, vitesse, releve_le,
                    EXTRACT(EPOCH FROM (now() - releve_le))::int AS age_secondes
             FROM position_gps WHERE livreur_id = ? ORDER BY releve_le DESC LIMIT 1',
            [$livreur->id]
        );

        return $row ? [
            'latitude' => (float) $row->lat,
            'longitude' => (float) $row->lon,
            'vitesse' => $row->vitesse !== null ? (float) $row->vitesse : null,
            'releve_le' => $row->releve_le,
            'age_secondes' => (int) $row->age_secondes,
        ] : null;
    }

    /**
     * ETA vers l'adresse de livraison : distance oiseau livreur→destination
     * ÷ vitesse urbaine estimée (25 km/h), plancher 5 min (RF-SUI-03/05).
     */
    public function eta(Livraison $livraison): ?array
    {
        $livreur = $livraison->livreur;
        if (! $livreur) {
            return null;
        }
        $position = $this->dernierePosition($livreur);
        $dest = $livraison->adresse_id
            ? DB::selectOne(
                'SELECT ST_Y(position::geometry) AS lat, ST_X(position::geometry) AS lon FROM adresse WHERE id = ?',
                [$livraison->adresse_id]
            )
            : null;
        if (! $position || ! $dest) {
            return null;
        }

        // Distance en mètres via PostGIS.
        $dist = DB::selectOne(
            'SELECT ST_Distance(
                (SELECT position FROM position_gps WHERE livreur_id = ? ORDER BY releve_le DESC LIMIT 1),
                (SELECT position FROM adresse WHERE id = ?)
            ) AS m',
            [$livreur->id, $livraison->adresse_id]
        );
        $metres = (float) ($dist->m ?? 0);
        $minutes = max(5, (int) round(($metres / 1000) / 25 * 60));

        return [
            'distance_metres' => (int) $metres,
            'eta_minutes' => $minutes,
            'position_age_secondes' => $position['age_secondes'],
            'position_stale' => $position['age_secondes'] > 120,
        ];
    }

    // ------------------------------------------------------------------
    // Livraison effective : code remise + géofence (RF-CNF-01/03)
    // ------------------------------------------------------------------

    /**
     * Marque la livraison comme remise : vérifie le code 4 chiffres et la
     * distance au point de livraison (≤ 150 m — RF-CNF-03).
     */
    public function deliver(Livraison $livraison, Livreur $livreur, ?string $code, ?float $latitude, ?float $longitude, ?Utilisateur $auteur = null): Livraison
    {
        abort_unless($livraison->livreur_id === $livreur->id, 403, 'Livraison non assignée à ce livreur.');
        abort_unless(in_array($livraison->statut, ['en_cours_livraison', 'arrive_destination'], true), 422, 'Statut incompatible.');

        // Code de remise (obligatoire si un hash est stocké).
        if ($livraison->code_remise_hache) {
            abort_unless($code !== null && Hash::check($code, $livraison->code_remise_hache), 422, 'Code de remise incorrect.');
        }

        // Géofence 150 m autour de l'adresse (RF-CNF-03).
        if ($latitude !== null && $longitude !== null && $livraison->adresse_id) {
            $distance = DB::selectOne(
                'SELECT ST_Distance(
                    (SELECT position FROM adresse WHERE id = ?),
                    ST_GeogFromText(?)
                ) AS m',
                [$livraison->adresse_id, "SRID=4326;POINT({$longitude} {$latitude})"]
            );
            abort_if(($distance->m ?? PHP_INT_MAX) > self::GEOfENCE_METRES, 422,
                'Hors zone de livraison (plus de 150 m du point de remise).');
        }

        // Encaissement : le livreur perçoit le total de la commande en espèces
        // ou le règlement est déjà tracé via mobile money (RF-CNF-01/03, RF-LVR-09).
        $commande = $livraison->commande;
        if ($commande) {
            $livraison->montant_encaisse = $commande->total;
            $livraison->devise_encaisse = $commande->devise ?? 'XOF';
            $livraison->mode_encaisse = in_array($commande->mode_paiement, ['especes', 'a_la_livraison', 'mixte'], true)
                ? 'especes' : ($commande->mode_paiement ?? 'especes');
            $livraison->save();
        }

        // Le livreur peut remettre sans repasser par « arrive_destination ».
        if ($livraison->statut === 'en_cours_livraison') {
            $livraison = $this->transition($livraison, 'arrive_destination', $auteur ?? $livreur->utilisateur, 'Arrivée à destination');
        }

        // Preuve (code) tracée.
        PreuveLivraison::query()->create([
            'livraison_id' => $livraison->id,
            'type' => 'code',
            'donnees' => json_encode(['code_ok' => true, 'latitude' => $latitude, 'longitude' => $longitude]),
        ]);
        if ($latitude !== null && $longitude !== null) {
            $preuve = PreuveLivraison::query()->where('livraison_id', $livraison->id)->latest('prise_le')->first();
            if ($preuve) {
                DB::statement(
                    'UPDATE preuve_livraison SET position = ST_GeogFromText(?) WHERE id = ?',
                    ["SRID=4326;POINT({$longitude} {$latitude})", $preuve->id]
                );
            }
        }

        $livraisonLivree = $this->transition($livraison, 'livree', $auteur ?? $livreur->utilisateur, 'Remise effectuee', [
            'latitude' => $latitude, 'longitude' => $longitude,
        ]);

        // Encaissement espèces : trace le paiement côté comptabilité (RF-PAI-04).
        if ($livraisonLivree->mode_encaisse === 'especes' && $livraisonLivree->commande) {
            app(PaymentService::class)->encaisserALaLivraison($livraisonLivree, $livreur);
        }

        return $livraisonLivree;
    }

    /**
     * Reprogrammation (RF-INC-03) : passe par l'état `reprogrammee`, met à
     * jour le créneau puis remet la livraison en attente de livreur.
     */
    public function reprogrammer(Livraison $livraison, ?string $creneau, ?string $commentaire, ?Utilisateur $auteur = null): Livraison
    {
        $this->transition($livraison, 'reprogrammee', $auteur, $commentaire ?? 'Livraison reprogrammée');
        if ($creneau !== null) {
            $livraison->creneau = $creneau;
            $livraison->save();
        }

        return $this->transition($livraison->fresh(), 'en_attente_livreur', $auteur, 'Reprogrammée');
    }

    /**
     * Retour au commerçant (RF-INC-04/05) : depuis échec ou litige, la
     * livraison est retournée et le stock de la commande est restauré.
     */
    public function retourner(Livraison $livraison, ?string $commentaire, ?Utilisateur $auteur = null): Livraison
    {
        $livraison = $this->transition($livraison, 'retournee', $auteur, $commentaire ?? 'Retour au commerçant');

        // Remise en stock des lignes de la commande (une seule fois).
        $commande = $livraison->commande;
        if ($commande) {
            $orderService = app(OrderService::class);
            foreach ($commande->lignes as $ligne) {
                $article = $ligne->article;
                if (! $article) {
                    continue;
                }
                $orderService->remettreStock(
                    $article, $ligne->variante, (int) $ligne->quantite,
                    $auteur, 'Retour livraison '.$livraison->numero_suivi
                );
            }
        }

        return $livraison;
    }

    // ------------------------------------------------------------------
    // Disponibilité & caisse livreur (RF-LIV-07, RF-LVR-09)
    // ------------------------------------------------------------------

    public function setDisponibilite(Livreur $livreur, string $etat): DisponibiliteLivreur
    {
        abort_unless(in_array($etat, ['disponible', 'indisponible', 'pause'], true), 422);

        $dispo = DisponibiliteLivreur::query()->updateOrCreate(
            ['livreur_id' => $livreur->id],
            ['etat' => $etat, 'depuis' => now()]
        );

        // Une mission en cours force « en_mission ».
        $enMission = $livreur->livraisons()
            ->whereIn('statut', ['assignee', 'acceptee', 'en_route_retrait', 'colis_recupere', 'en_cours_livraison', 'arrive_destination'])
            ->exists();
        if ($enMission) {
            $dispo->etat = 'en_mission';
            $dispo->save();
        }

        return $dispo;
    }

    /** Solde espèces encaissé par le livreur (RF-LVR-09). */
    public function soldeCaisse(Livreur $livreur): int
    {
        $livrees = $livreur->livraisons()
            ->where('statut', 'livree')
            ->where('mode_encaisse', 'especes')
            ->sum('montant_encaisse');
        $caisse = $livreur->caisse;
        $reversees = $caisse
            ? $caisse->reversements()->where('statut', 'effectue')->sum('montant')
            : 0;

        return (int) $livrees - (int) $reversees;
    }

    // ------------------------------------------------------------------
    // Internes
    // ------------------------------------------------------------------

    private function syncDisponibilite(Livraison $livraison): void
    {
        $livreur = $livraison->livreur;
        if (! $livreur) {
            return;
        }
        $enMission = $livreur->livraisons()
            ->whereIn('statut', ['assignee', 'acceptee', 'en_route_retrait', 'colis_recupere', 'en_cours_livraison', 'arrive_destination'])
            ->exists();
        $dispo = DisponibiliteLivreur::query()->where('livreur_id', $livreur->id)->latest('depuis')->first();
        if ($dispo) {
            $dispo->etat = $enMission ? 'en_mission' : 'disponible';
            $dispo->depuis = now();
            $dispo->save();
        }
    }

    private function syncCommande(Livraison $livraison): void
    {
        $commande = $livraison->commande;
        if (! $commande) {
            return;
        }
        $map = [
            'livree' => 'livree',
            'cloturee' => 'cloturee',
            'annulee' => 'annulee',
            'retournee' => 'retournee',
            'en_litige' => 'en_litige',
        ];
        if (isset($map[$livraison->statut]) && $commande->statut !== $map[$livraison->statut]) {
            $commande->statut = $map[$livraison->statut];
            $commande->save();
        }
    }

    /** Notification simulée (canal sms/push) via modèle_message (RF-SUI-08). */
    private function notifier(?Utilisateur $user, string $code, array $vars = []): void
    {
        if (! $user) {
            return;
        }
        $modele = ModeleMessage::query()->where('code', $code)->where('actif', true)->first();
        $texte = $modele?->texte ?? ($code.($vars ? ' '.json_encode($vars, JSON_UNESCAPED_UNICODE) : ''));
        foreach ($vars as $k => $v) {
            $texte = str_replace('{'.$k.'}', (string) $v, $texte);
        }
        Notification::query()->create([
            'utilisateur_id' => $user->id,
            'canal' => $modele?->canal ?? 'push',
            'titre' => 'Pléchap',
            'contenu' => $texte,
            'lue' => false,
            'envoyee_le' => now(),
            'modele_message_id' => $modele?->id,
        ]);

        // RF-SUI-08 : copie SMS du suivi de livraison, sauf désactivation explicite.
        $smsPref = $user->preferences['notifications']['sms'] ?? true;
        if ($smsPref !== false && ($modele?->canal === 'sms' || str_starts_with($code, 'livraison_'))) {
            try {
                app(SmsGateway::class)->send($user->telephone, $texte);
            } catch (\Throwable) {
                // La notification in-app reste la source de vérité ; l'échec SMS ne bloque pas.
            }
        }
    }

    private function notifierStatut(Livraison $livraison, string $statut): void
    {
        $codes = [
            'assignee' => 'livraison_assignee',
            'en_route_retrait' => 'livraison_en_route',
            'en_cours_livraison' => 'livraison_en_cours',
            'arrive_destination' => 'livraison_arrivee',
            'livree' => 'livraison_livree',
            'echec_livraison' => 'livraison_echec',
        ];
        if (! isset($codes[$statut])) {
            return;
        }
        $this->notifier($livraison->commande?->utilisateur, $codes[$statut], ['numero' => $livraison->numero_suivi]);
    }

    private function numeroSuivi(): string
    {
        $prefix = 'LV-'.now()->format('ymd');
        $count = Livraison::query()->where('numero_suivi', 'like', $prefix.'-%')->count() + 1;

        return $prefix.'-'.str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }
}
