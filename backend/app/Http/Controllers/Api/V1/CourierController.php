<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Abonnement;
use App\Models\Adresse;
use App\Models\Livraison;
use App\Models\Livreur;
use App\Models\OffreCourse;
use App\Services\Livraison\DeliveryService;
use App\Services\Paiement\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Application livreur (RF-LVR-01 à 09) : profil, disponibilités, offres de
 * course, positions GPS, transitions de mission, preuve de livraison, caisse.
 */
class CourierController extends Controller
{
    /** Motifs d'incident normalisés (RF-INC-01). */
    public const INCIDENT_MOTIFS = [
        'client_indisponible',
        'adresse_incorrecte',
        'colis_endommage',
        'refus_colis',
        'retardataire',
        'objet_introuvable',
        'autre',
    ];

    public function __construct(private readonly DeliveryService $service) {}

    /** Profil livreur de l'utilisateur connecté + disponibilité + caisse. */
    public function profile(Request $request): JsonResponse
    {
        $livreur = $this->livreur($request);
        if (! $livreur) {
            return response()->json(['livreur' => null, 'inscrit' => false]);
        }

        return response()->json(['livreur' => $this->payloadLivreur($livreur), 'inscrit' => true]);
    }

    /** Inscription / mise à jour du profil livreur (statut en_attente). */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'vehicule' => ['required', 'string', 'max:50'],
            'plaque' => ['nullable', 'string', 'max:20'],
        ]);

        $livreur = Livreur::query()->updateOrCreate(
            ['utilisateur_id' => $request->user()->id],
            [
                'vehicule' => $data['vehicule'],
                'plaque' => $data['plaque'] ?? null,
                'statut_validation' => 'en_attente',
            ]
        );

        return response()->json(['livreur' => $this->payloadLivreur($livreur->fresh())], 201);
    }

    /** Disponibilité : disponible / indisponible / pause (RF-LVR-02). */
    public function availability(Request $request): JsonResponse
    {
        $livreur = $this->livreur($request, required: true);
        $data = $request->validate(['etat' => ['required', 'in:disponible,indisponible,pause']]);

        $dispo = $this->service->setDisponibilite($livreur, $data['etat']);

        return response()->json(['disponibilite' => ['etat' => $dispo->etat, 'depuis' => $dispo->depuis]]);
    }

    /** Missions actives + offres en attente (accueil livreur — RF-LVR-03). */
    public function missions(Request $request): JsonResponse
    {
        $livreur = $this->livreur($request, required: true);
        abort_unless($livreur->statut_validation === 'valide', 403, 'Compte livreur non validé.');

        $missions = $livreur->livraisons()
            ->whereIn('statut', ['assignee', 'acceptee', 'en_route_retrait', 'colis_recupere', 'en_cours_livraison', 'arrive_destination'])
            ->with(['commande:id,numero,total', 'adresse', 'offres'])
            ->orderBy('cree_le')
            ->get()
            ->map(fn ($l) => $this->payloadMission($l));

        $offres = OffreCourse::query()
            ->where('livreur_id', $livreur->id)
            ->where('reponse', 'en_attente')
            ->where('expire_le', '>', now())
            ->with(['livraison.commande:id,numero,total,frais_livraison,boutique_id', 'livraison.commande.boutique:id,nom,adresse_retrait', 'livraison.adresse'])
            ->orderBy('expire_le')
            ->get()
            ->map(fn ($o) => $this->payloadOffre($o));

        return response()->json([
            'missions' => $missions,
            'offres' => $offres,
            'disponibilite' => $livreur->disponibilite?->etat ?? 'indisponible',
            'solde_caisse' => $this->service->soldeCaisse($livreur),
            'plafond_caisse' => $livreur->caisse?->plafond,
        ]);
    }

    /** Détail d'une mission assignée. */
    public function mission(Request $request, string $livraison): JsonResponse
    {
        $livreur = $this->livreur($request, required: true);
        $liv = $this->findMission($livreur, $livraison);

        return response()->json(['livraison' => $this->payloadMission($liv, detail: true)]);
    }

    /** Accepte une offre de course → attribution (RF-LIV-05). */
    public function acceptOffer(Request $request, string $offre): JsonResponse
    {
        $livreur = $this->livreur($request, required: true);
        abort_unless($livreur->statut_validation === 'valide', 403, 'Compte livreur non validé.');
        $this->guardAbonnement($livreur);

        $o = OffreCourse::query()->findOrFail($offre);
        $liv = $this->service->accepterOffre($o, $livreur);

        return response()->json(['livraison' => $this->payloadMission($liv->fresh(), detail: true)]);
    }

    /** Refuse une offre de course. */
    public function declineOffer(Request $request, string $offre): JsonResponse
    {
        $livreur = $this->livreur($request, required: true);

        $o = OffreCourse::query()->findOrFail($offre);
        $this->service->refuserOffre($o, $livreur);

        return response()->json(['offre' => ['id' => $o->id, 'reponse' => 'refusee']]);
    }

    /**
     * Positions GPS du livreur (RF-LVR-05) — batch horodaté.
     * Chaque point : {latitude, longitude, vitesse?, releve_le?}.
     */
    public function positions(Request $request): JsonResponse
    {
        $livreur = $this->livreur($request, required: true);
        $data = $request->validate([
            'positions' => ['required', 'array', 'min:1', 'max:200'],
            'positions.*.latitude' => ['required', 'numeric', 'between:-90,90'],
            'positions.*.longitude' => ['required', 'numeric', 'between:-180,180'],
            'positions.*.vitesse' => ['nullable', 'numeric', 'min:0'],
            'positions.*.releve_le' => ['nullable', 'date'],
        ]);

        $count = $this->service->enregistrerPositions($livreur, $data['positions']);

        return response()->json(['enregistrees' => $count], 201);
    }

    /** Transitions de mission côté livreur (RF-LVR-06). */
    public function transition(Request $request, string $livraison): JsonResponse
    {
        $livreur = $this->livreur($request, required: true);
        $this->guardAbonnement($livreur);
        $liv = $this->findMission($livreur, $livraison);
        $data = $request->validate([
            'statut' => ['required', 'string', 'max:30'],
            'commentaire' => ['nullable', 'string', 'max:500'],
            'position' => ['nullable', 'array'],
            'position.latitude' => ['required_with:position', 'numeric', 'between:-90,90'],
            'position.longitude' => ['required_with:position', 'numeric', 'between:-180,180'],
            'photo_url' => ['nullable', 'string', 'max:500'],
        ]);

        $liv = $this->service->transition(
            $liv, $data['statut'], $livreur->utilisateur, $data['commentaire'] ?? null, $data['position'] ?? null
        );

        // RF-CNF-02 : photo de preuve au retrait du colis.
        if ($data['statut'] === 'colis_recupere' && ! empty($data['photo_url'])) {
            $liv->preuves()->create([
                'type' => 'photo_retrait',
                'photo_url' => $data['photo_url'],
                'donnees' => json_encode(['position' => $data['position'] ?? null]),
            ]);
        }

        return response()->json(['livraison' => $this->payloadMission($liv->fresh(), detail: true)]);
    }

    /** Preuve de livraison : code remise + géofence 150 m (RF-CNF-01/03). */
    public function deliver(Request $request, string $livraison): JsonResponse
    {
        $livreur = $this->livreur($request, required: true);
        $liv = $this->findMission($livreur, $livraison);
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:10'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'photo_url' => ['nullable', 'string', 'max:500'],
        ]);

        $liv = $this->service->deliver(
            $liv, $livreur, $data['code'] ?? null,
            isset($data['latitude']) ? (float) $data['latitude'] : null,
            isset($data['longitude']) ? (float) $data['longitude'] : null
        );

        if (! empty($data['photo_url'])) {
            $liv->preuves()->create([
                'type' => 'photo',
                'photo_url' => $data['photo_url'],
                'donnees' => json_encode(['latitude' => $data['latitude'] ?? null, 'longitude' => $data['longitude'] ?? null]),
            ]);
        }

        return response()->json(['livraison' => $this->payloadMission($liv->fresh(), detail: true)]);
    }

    /** Déclarer un incident sur une mission (RF-LVR-07). */
    public function incident(Request $request, string $livraison): JsonResponse
    {
        $livreur = $this->livreur($request, required: true);
        $liv = $this->findMission($livreur, $livraison);
        $data = $request->validate([
            'motif' => ['required', 'string', Rule::in(self::INCIDENT_MOTIFS)],
            'description' => ['nullable', 'string', 'max:1000'],
            'photo_url' => ['nullable', 'string', 'max:500'],
            'bloquant' => ['nullable', 'boolean'],
        ]);

        $incident = $liv->incidents()->create([
            'motif' => $data['motif'],
            'description' => $data['description'] ?? null,
            'photo_url' => $data['photo_url'] ?? null,
            'declare_par_id' => $request->user()->id,
        ]);

        // Incident bloquant : la course passe en échec (RF-INC-02) si la
        // transition est autorisée depuis le statut courant.
        if ($request->boolean('bloquant')) {
            try {
                $this->service->transition($liv->fresh(), 'echec_livraison', $request->user(),
                    "Incident : {$data['motif']}");
            } catch (HttpException) {
                // Statut non compatible : l'incident reste tracé sans transition.
            }
        }

        return response()->json(['incident' => [
            'id' => $incident->id,
            'motif' => $incident->motif,
            'statut_livraison' => $liv->fresh()->statut,
        ]], 201);
    }

    /** Solde de caisse du livreur (RF-LVR-09). */
    public function cash(Request $request): JsonResponse
    {
        $livreur = $this->livreur($request, required: true);
        $caisse = $livreur->caisse;

        return response()->json([
            'solde_especes' => $this->service->soldeCaisse($livreur),
            'plafond' => $caisse?->plafond,
            'devise' => $caisse?->devise ?? 'XOF',
        ]);
    }

    /** Tableau de bord livreur : volumes, gains, taux de réussite (RF-RAP-02). */
    public function stats(Request $request): JsonResponse
    {
        $livreur = $this->livreur($request, required: true);

        $parStatut = Livraison::query()->where('livreur_id', $livreur->id)
            ->selectRaw('statut, count(*) as n')->groupBy('statut')->pluck('n', 'statut');
        $terminees = (int) ($parStatut['livree'] ?? 0) + (int) ($parStatut['cloturee'] ?? 0);
        $total = (int) $parStatut->sum();
        $gains = (int) Livraison::query()->where('livreur_id', $livreur->id)
            ->whereIn('statut', ['livree', 'cloturee'])->sum('montant_encaisse');

        return response()->json([
            'total_livraisons' => $total,
            'livrees' => $terminees,
            'en_cours' => (int) $parStatut->only(['assignee', 'acceptee', 'en_route_retrait', 'colis_recupere', 'en_cours_livraison', 'arrive_destination'])->sum(),
            'echecs' => (int) ($parStatut['echec_livraison'] ?? 0),
            'taux_reussite' => $total > 0 ? round($terminees / $total * 100, 1) : null,
            'gains_encaisse' => $gains,
            'solde_caisse' => $this->service->soldeCaisse($livreur),
            'note_moyenne' => $livreur->note_moyenne,
        ]);
    }

    /** Reversement des espèces encaissées vers la plateforme (RF-PAI-06). */
    public function cashReverse(Request $request): JsonResponse
    {
        $livreur = $this->livreur($request, required: true);
        $data = $request->validate([
            'montant' => ['required', 'integer', 'min:1'],
            'reference_tx' => ['nullable', 'string', 'max:60'],
        ]);

        $reversement = app(PaymentService::class)->reversementLivreur(
            $livreur, (int) $data['montant'], $data['reference_tx'] ?? null
        );

        return response()->json([
            'reversement' => [
                'id' => $reversement->id,
                'montant' => (int) $reversement->montant,
                'statut' => $reversement->statut,
                'solde_caisse' => $this->service->soldeCaisse($livreur),
            ],
        ], 201);
    }

    // ------------------------------------------------------------------

    /** Livreur rattaché à l'utilisateur, ou null si non inscrit. */
    /** RF-ABO-07 : un livreur dont l'abonnement est impayé ne prend plus de missions. */
    private function guardAbonnement(Livreur $livreur): void
    {
        $impaye = Abonnement::query()
            ->where('livreur_id', $livreur->id)
            ->whereIn('statut', ['impaye', 'expire'])
            ->exists();
        abort_if($impaye, 403, 'abonnement_impaye');
    }

    private function livreur(Request $request, bool $required = false): ?Livreur
    {
        $livreur = Livreur::query()->where('utilisateur_id', $request->user()->id)->first();
        abort_if($required && ! $livreur, 404, 'Profil livreur introuvable.');

        return $livreur;
    }

    private function findMission(Livreur $livreur, string $id): Livraison
    {
        return Livraison::query()
            ->where('livreur_id', $livreur->id)
            ->with(['commande:id,numero,total,frais_livraison,mode_paiement,devise,boutique_id', 'commande.utilisateur:id,nom,telephone', 'commande.boutique:id,nom,adresse_retrait', 'adresse', 'offres'])
            ->findOrFail($id);
    }

    /** @return array<string, mixed> */
    private function payloadLivreur(Livreur $l): array
    {
        return [
            'id' => $l->id,
            'vehicule' => $l->vehicule,
            'plaque' => $l->plaque,
            'note_moyenne' => $l->note_moyenne,
            'statut_validation' => $l->statut_validation,
            'visible_vitrine' => $l->visible_vitrine,
            'disponibilite' => $l->disponibilite?->etat ?? 'indisponible',
            'fiabilite' => $l->fiabilite(),
        ];
    }

    /** @return array<string, mixed> */
    private function payloadOffre(OffreCourse $o): array
    {
        $liv = $o->livraison;

        return [
            'id' => $o->id,
            'livraison_id' => $o->livraison_id,
            'numero_suivi' => $liv?->numero_suivi,
            'gain' => (int) $o->gain,
            'devise' => $o->devise ?? 'XOF',
            'expire_le' => $o->expire_le,
            'commande_numero' => $liv?->commande?->numero,
            'retrait' => $liv?->commande?->boutique ? [
                'nom' => $liv->commande->boutique->nom,
                'adresse' => $liv->commande->boutique->adresse_retrait,
            ] : null,
            'destination' => $this->adresseLabel(null, $liv?->adresse),
        ];
    }

    /** @return array<string, mixed> */
    private function payloadMission(Livraison $l, bool $detail = false): array
    {
        $commande = $l->commande;
        $p = [
            'id' => $l->id,
            'numero_suivi' => $l->numero_suivi,
            'statut' => $l->statut,
            'urgence' => $l->urgence,
            'creneau' => $l->creneau,
            'commande_numero' => $commande?->numero,
            'total_commande' => $commande ? (int) $commande->total : null,
            'montant_encaisse' => $l->montant_encaisse !== null ? (int) $l->montant_encaisse : null,
            'mode_encaisse' => $l->mode_encaisse,
            'destinataire' => [
                'nom' => $commande?->utilisateur?->nom,
                'telephone' => $commande?->utilisateur?->telephone ?? $l->destinataire_telephone,
            ],
            'adresse' => $l->adresse ? [
                'quartier' => $l->adresse->quartier,
                'ville' => $l->adresse->ville,
                'repere' => $l->adresse->repere,
                'precisions' => $l->adresse->precisions,
            ] : null,
            'retrait' => $commande?->boutique ? [
                'nom' => $commande->boutique->nom,
                'adresse' => $commande->boutique->adresse_retrait,
            ] : null,
            'cree_le' => $l->cree_le,
        ];

        if ($detail) {
            $p['historique'] = $l->historique->map(fn ($h) => [
                'statut' => $h->statut,
                'date' => $h->date_statut ?? $h->cree_le,
                'commentaire' => $h->commentaire,
            ])->values();
        }

        return $p;
    }

    /** Libellé court d'une adresse de livraison (quartier, ville, repère). */
    private function adresseLabel(?string $fallback, ?Adresse $adresse): ?string
    {
        if (! $adresse) {
            return $fallback;
        }

        return trim(implode(', ', array_filter([
            $adresse->quartier,
            $adresse->ville,
            $adresse->repere ? "repère : {$adresse->repere}" : null,
        ])));
    }
}
