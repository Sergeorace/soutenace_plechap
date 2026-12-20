<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Commande;
use App\Models\Litige;
use App\Services\Commande\OrderService;
use App\Services\Livraison\DeliveryService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Commandes client : tunnel de commande, historique, annulation
 * (RF-CMD-02/03/05/07/10).
 */
class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    /** POST /orders — crée une commande par boutique à partir du panier. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'adresse_id' => ['nullable', 'uuid', 'exists:adresse,id'],
            'adresse' => ['nullable', 'array'],
            'adresse.quartier' => ['nullable', 'string', 'max:120'],
            'adresse.ville' => ['nullable', 'string', 'max:120'],
            'adresse.repere' => ['nullable', 'string', 'max:255'],
            'adresse.precisions' => ['nullable', 'string', 'max:1000'],
            'adresse.code_lieu' => ['nullable', 'string', 'max:60'],
            'adresse.libelle' => ['nullable', 'string', 'max:60'],
            'adresse.zone_id' => ['nullable', 'uuid', 'exists:zone,id'],
            'adresse.latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'adresse.longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'mode_paiement' => ['required', 'string', Rule::in(['a_la_livraison', 'especes', 'mobile_money', 'mixte'])],
            'creneau' => ['nullable', 'string', 'max:60'],
            'urgence' => ['nullable', 'string', Rule::in(['standard', 'urgent'])],
            'cle_idempotence' => ['nullable', 'string', 'max:80'],
        ]);

        $guestToken = $request->header('X-Guest-Token');
        $user = $request->user('sanctum');
        $panier = $this->orders->resolvePanier($user, is_string($guestToken) ? $guestToken : null);

        $commandes = $this->orders->creerCommandes($panier, $user, $data);

        return response()->json([
            'commandes' => array_map(fn ($c) => $this->payload($c, detail: true), $commandes),
        ], 201);
    }

    /** GET /orders — commandes du compte. */
    public function index(Request $request): JsonResponse
    {
        $commandes = Commande::query()
            ->where('utilisateur_id', $request->user()->id)
            ->with(['boutique:id,nom,slug', 'lignes.article:id,titre'])
            ->orderByDesc('cree_le')
            ->paginate(20);

        return response()->json([
            'commandes' => $commandes->getCollection()->map(fn ($c) => $this->payload($c)),
            'meta' => ['current_page' => $commandes->currentPage(), 'last_page' => $commandes->lastPage(), 'total' => $commandes->total()],
        ]);
    }

    /** GET /orders/{id} — détail avec lignes et historique. */
    public function show(Request $request, string $id): JsonResponse
    {
        $commande = $this->findOwned($request, $id)
            ->load(['lignes.article.photos', 'lignes.variante', 'boutique', 'adresse.zone', 'historique']);

        return response()->json(['commande' => $this->payload($commande)]);
    }

    /** POST /orders/{id}/cancel — annulation client avant expédition. */
    public function cancel(Request $request, string $id): JsonResponse
    {
        $commande = $this->findOwned($request, $id);
        abort_unless(
            in_array($commande->statut, ['panier', 'en_attente_paiement', 'en_attente_confirmation', 'confirmee', 'en_preparation'], true),
            422,
            'Cette commande ne peut plus être annulée.'
        );

        $data = $request->validate(['motif' => ['nullable', 'string', 'max:500']]);

        $commande = $this->orders->annuler($commande, $request->user(), $data['motif'] ?? null);

        return response()->json(['commande' => $this->payload($commande)]);
    }

    /** GET /orders/{id}/receipt.pdf — reçu PDF de la commande (RF-CMD-10). */
    public function receipt(Request $request, string $id)
    {
        $commande = $this->findOwned($request, $id)
            ->load(['lignes.article', 'lignes.variante', 'boutique', 'adresse.zone', 'utilisateur']);

        $pdf = Pdf::loadView('pdf.receipt', [
            'commande' => $commande,
            'montantTotal' => (int) $commande->total + (int) $commande->frais_livraison,
        ]);

        return $pdf->download("recu-{$commande->numero}.pdf");
    }

    /** POST /orders/{id}/return-request — retour/échange client (RF-INC-05). */
    public function returnRequest(Request $request, string $id): JsonResponse
    {
        $commande = $this->findOwned($request, $id);
        abort_unless(
            in_array($commande->statut, ['livree', 'cloturee'], true),
            422,
            'Seule une commande livrée peut faire l\'objet d\'un retour.'
        );

        $data = $request->validate([
            'motif' => ['required', 'string', Rule::in(['retour', 'echange', 'defaut', 'autre'])],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $livraison = $commande->livraison;

        $litige = Litige::query()->create([
            'motif' => $data['motif'],
            'description' => $data['description'] ?? null,
            'statut' => 'ouvert',
            'commande_id' => $commande->id,
            'livraison_id' => $livraison?->id,
            'utilisateur_id' => $request->user()->id,
        ]);

        // La livraison passe en litige : plus de clôture automatique (RF-INC-05).
        if ($livraison && in_array($livraison->statut, ['livree', 'cloturee'], true)) {
            app(DeliveryService::class)->transition(
                $livraison, 'en_litige', $request->user(), 'Demande de '.$data['motif'].' client'
            );
        }

        return response()->json(['litige' => [
            'id' => $litige->id,
            'motif' => $litige->motif,
            'statut' => $litige->statut,
            'livraison_statut' => $livraison?->fresh()->statut,
        ]], 201);
    }

    private function findOwned(Request $request, string $id): Commande
    {
        $commande = Commande::query()->findOrFail($id);
        $user = $request->user();

        // Accès : propriétaire du compte, boutique vendeuse, ou admin.
        $ok = $commande->utilisateur_id === $user->id
            || $commande->boutique?->utilisateur_id === $user->id
            || $user->hasRole('administrateur') || $user->hasRole('gestionnaire');
        abort_unless($ok, 403, 'Accès refusé à cette commande.');

        return $commande;
    }

    /** @return array<string, mixed> */
    /** RF-CNF-07 : fiabilité du client pour le commerçant (0-100). */
    private function scoreClient(?string $utilisateurId): ?int
    {
        if (! $utilisateurId) {
            return null;
        }
        $stats = Commande::query()->where('utilisateur_id', $utilisateurId)
            ->selectRaw("count(*) as total,
                count(*) filter (where statut = 'annulee') as annulees")
            ->first();
        $total = (int) $stats->total;
        if ($total === 0) {
            return 100;
        }
        $tauxAnnulation = ((int) $stats->annulees) / $total;

        return max(0, min(100, (int) round(100 - $tauxAnnulation * 100)));
    }

    public function payload(Commande $c, bool $detail = false): array
    {
        $payload = [
            'id' => $c->id,
            'numero' => $c->numero,
            'statut' => $c->statut,
            'mode_paiement' => $c->mode_paiement,
            'total' => $c->total,
            'frais_livraison' => $c->frais_livraison,
            'montant_acompte' => $c->montant_acompte,
            'devise' => $c->devise,
            'boutique' => $c->boutique ? ['id' => $c->boutique->id, 'nom' => $c->boutique->nom, 'slug' => $c->boutique->slug] : null,
            'nb_lignes' => $c->relationLoaded('lignes') ? $c->lignes->count() : $c->lignes()->count(),
            // RF-CNF-07 : score client (100 − pénalités annulations/litiges).
            'score_client' => $this->scoreClient($c->utilisateur_id),
            'cree_le' => $c->cree_le,
        ];

        if ($detail) {
            $payload['lignes'] = $c->lignes->map(fn ($l) => [
                'id' => $l->id,
                'quantite' => $l->quantite,
                'prix_unitaire' => $l->prix_unitaire,
                'total' => $l->prix_unitaire * $l->quantite,
                'article' => $l->article ? ['id' => $l->article->id, 'titre' => $l->article->titre, 'photo_url' => $l->article->photos->first()?->url] : null,
                'variante' => $l->variante ? ['id' => $l->variante->id, 'libelle' => $l->variante->libelle] : null,
            ])->values();
            $payload['adresse'] = $c->adresse ? [
                'id' => $c->adresse->id,
                'quartier' => $c->adresse->quartier,
                'ville' => $c->adresse->ville,
                'repere' => $c->adresse->repere,
                'precisions' => $c->adresse->precisions,
                'zone' => $c->adresse->zone?->nom,
            ] : null;
            $payload['historique'] = $c->historique->map(fn ($h) => [
                'statut' => $h->statut,
                'date_statut' => $h->date_statut,
                'commentaire' => $h->commentaire,
            ])->values();
        }

        return $payload;
    }
}
