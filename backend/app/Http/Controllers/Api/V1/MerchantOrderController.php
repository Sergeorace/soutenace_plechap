<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Boutique;
use App\Models\Commande;
use App\Models\HistoriqueCommande;
use App\Models\LigneCommande;
use App\Models\Utilisateur;
use App\Services\Commande\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Espace commerçant : file de commandes, cycle de vie (confirmer, préparer,
 * expédier), commandes manuelles hors plateforme, partage WhatsApp
 * (RF-CMD-05/06/08/09/11).
 */
class MerchantOrderController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    /** GET /shops/{shop}/orders — file des commandes de la boutique. */
    public function index(Request $request, string $shopId): JsonResponse
    {
        $boutique = $this->findOwnedShop($request, $shopId);

        $statut = $request->query('statut');
        $commandes = $boutique->commandes()
            ->when($statut, fn ($q) => $q->where('statut', $statut))
            ->with(['lignes.article:id,titre', 'lignes.variante:id,libelle', 'utilisateur:id,telephone,nom'])
            ->orderByDesc('cree_le')
            ->paginate(30);

        return response()->json([
            'commandes' => $commandes->getCollection()->map(fn ($c) => $this->payload($c)),
            'meta' => ['current_page' => $commandes->currentPage(), 'last_page' => $commandes->lastPage(), 'total' => $commandes->total()],
        ]);
    }

    /** GET /shops/{shop}/orders/{id} — détail avec historique. */
    public function show(Request $request, string $shopId, string $id): JsonResponse
    {
        $boutique = $this->findOwnedShop($request, $shopId);
        $commande = $boutique->commandes()->findOrFail($id)
            ->load(['lignes.article.photos', 'lignes.variante', 'utilisateur:id,telephone,nom', 'adresse', 'historique']);

        $payload = app(OrderController::class)->payload($commande, detail: true);
        $payload['client'] = $commande->utilisateur ? [
            'nom' => $commande->utilisateur->nom,
            'telephone' => $commande->utilisateur->telephone,
        ] : null;

        return response()->json(['commande' => $payload]);
    }

    /** POST /shops/{shop}/orders/{id}/status — transition de cycle de vie. */
    public function updateStatus(Request $request, string $shopId, string $id): JsonResponse
    {
        $boutique = $this->findOwnedShop($request, $shopId);
        $commande = $boutique->commandes()->findOrFail($id);

        $data = $request->validate([
            'statut' => ['required', 'string', Rule::in([
                'confirmee', 'en_preparation', 'prete', 'en_livraison', 'livree', 'cloturee', 'annulee',
            ])],
            'commentaire' => ['nullable', 'string', 'max:500'],
        ]);

        $this->transition($commande, $data['statut'], $request->user(), $data['commentaire'] ?? null);

        return response()->json(['commande' => app(OrderController::class)->payload($commande->fresh())]);
    }

    /** POST /shops/{shop}/orders/{id}/confirm — raccourci confirmation + stock. */
    public function confirm(Request $request, string $shopId, string $id): JsonResponse
    {
        $boutique = $this->findOwnedShop($request, $shopId);
        $commande = $boutique->commandes()->findOrFail($id);

        $commande = $this->orders->confirmer($commande, $request->user());

        return response()->json(['commande' => app(OrderController::class)->payload($commande->fresh())]);
    }

    /** POST /shops/{shop}/orders/{id}/reject — refus avec motif (RF-CMD-06). */
    public function reject(Request $request, string $shopId, string $id): JsonResponse
    {
        $boutique = $this->findOwnedShop($request, $shopId);
        $commande = $boutique->commandes()->findOrFail($id);

        $data = $request->validate(['motif' => ['required', 'string', 'max:500']]);
        abort_unless(in_array($commande->statut, ['en_attente_confirmation', 'en_attente_paiement', 'confirmee'], true), 422, 'Commande non annulable.');

        $this->transition($commande, 'annulee', $request->user(), $data['motif']);

        return response()->json(['commande' => app(OrderController::class)->payload($commande->fresh())]);
    }

    /**
     * POST /shops/{shop}/manual-orders — commande manuelle (client au comptoir,
     * appel, WhatsApp) créée directement par le commerçant (RF-CMD-08).
     */
    public function storeManual(Request $request, string $shopId): JsonResponse
    {
        $boutique = $this->findOwnedShop($request, $shopId);

        $data = $request->validate([
            'lignes' => ['required', 'array', 'min:1'],
            'lignes.*.article_id' => ['required', 'uuid', 'exists:article,id'],
            'lignes.*.variante_article_id' => ['nullable', 'uuid', 'exists:variante_article,id'],
            'lignes.*.quantite' => ['required', 'integer', 'min:1', 'max:999'],
            'client_nom' => ['nullable', 'string', 'max:120'],
            'client_telephone' => ['nullable', 'string', 'max:20'],
            'mode_paiement' => ['nullable', 'string', Rule::in(['a_la_livraison', 'especes', 'mobile_money', 'mixte'])],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $commande = DB::transaction(function () use ($boutique, $data, $request) {
            $sousTotal = 0;
            $lignesData = [];

            foreach ($data['lignes'] as $l) {
                $article = Article::query()->where('boutique_id', $boutique->id)->findOrFail($l['article_id']);
                abort_unless($article->etat === 'publie', 422, "L'article « {$article->titre} » n'est pas publié.");

                $variante = ! empty($l['variante_article_id'])
                    ? $article->variantes()->findOrFail($l['variante_article_id'])
                    : null;
                $prix = $variante?->prix ?? $article->prix;

                if ($article->suivi_stock) {
                    $stock = $variante ? $variante->stock : $article->stock;
                    abort_if($stock !== null && $stock < $l['quantite'], 422, "Stock insuffisant pour « {$article->titre} ».");
                    if ($variante) {
                        $variante->stock = max(0, ($variante->stock ?? 0) - $l['quantite']);
                        $variante->save();
                    } else {
                        $article->stock = max(0, ($article->stock ?? 0) - $l['quantite']);
                        if ($article->stock === 0) {
                            $article->etat = 'epuise';
                        }
                        $article->save();
                    }
                }

                $sousTotal += $prix * $l['quantite'];
                $lignesData[] = [
                    'article_id' => $article->id,
                    'variante_article_id' => $variante?->id,
                    'quantite' => $l['quantite'],
                    'prix_unitaire' => $prix,
                    'devise' => 'XOF',
                ];
            }

            $commande = Commande::query()->create([
                'numero' => $this->numero(),
                'total' => $sousTotal,
                'devise' => 'XOF',
                'frais_livraison' => 0,
                'devise_frais' => 'XOF',
                'montant_acompte' => 0,
                'mode_paiement' => $data['mode_paiement'] ?? 'a_la_livraison',
                'statut' => 'confirmee',
                'boutique_id' => $boutique->id,
            ]);

            // Client invité identifié par nom/téléphone dans les remarques.
            $remarque = trim(implode(' · ', array_filter([
                'COMMANDE MANUELLE',
                $data['client_nom'] ?? null,
                $data['client_telephone'] ?? null,
                $data['note'] ?? null,
            ])));

            foreach ($lignesData as $ld) {
                LigneCommande::query()->create($ld + ['commande_id' => $commande->id]);
            }

            HistoriqueCommande::query()->create([
                'commande_id' => $commande->id,
                'statut' => 'confirmee',
                'auteur_id' => $request->user()->id,
                'commentaire' => $remarque,
            ]);

            return $commande;
        });

        return response()->json(['commande' => app(OrderController::class)->payload($commande->fresh(['lignes.article', 'lignes.variante']))], 201);
    }

    /** GET /orders/{id}/whatsapp — lien de partage WhatsApp (RF-CMD-09). */
    public function whatsapp(Request $request, string $id): JsonResponse
    {
        $commande = Commande::query()->findOrFail($id);
        $boutique = $commande->boutique;

        // Accès : client propriétaire, commerçant de la boutique, admin,
        // ou invité détenant le jeton du panier d'origine (RF-CMD-09).
        $user = $request->user('sanctum');
        $guestToken = $request->header('X-Guest-Token');
        $invitesOk = is_string($guestToken)
            && $commande->panier_id
            && $commande->panier?->jeton_invite === $guestToken;

        $ok = $invitesOk
            || ($user && (
                ($commande->utilisateur_id && $commande->utilisateur_id === $user->id)
                || ($boutique && ($boutique->utilisateur_id === $user->id || $user->hasRole('commercant')))
                || $user->hasRole('administrateur')
            ));
        abort_unless($ok, 403, 'Accès refusé.');

        $numero = $commande->numero;
        $boutiqueNom = $boutique?->nom ?? 'boutique';
        $total = number_format($commande->total, 0, ',', ' ').' FCFA';
        $texte = "Commande {$numero} — {$boutiqueNom}\nTotal : {$total}\nMode : {$commande->mode_paiement}";

        return response()->json([
            'message' => $texte,
            'lien' => 'https://wa.me/?text='.rawurlencode($texte),
        ]);
    }

    private function transition(Commande $commande, string $statut, Utilisateur $auteur, ?string $commentaire): void
    {
        DB::transaction(function () use ($commande, $statut, $auteur, $commentaire) {
            $commande = Commande::query()->whereKey($commande->id)->lockForUpdate()->firstOrFail();
            $stockDecrementeAvant = $commande->stockDecremente();
            $statutAvant = $commande->statut;

            // Transitions autorisées (statuts du CHECK MPD).
            $autres = [
                'en_attente_confirmation' => ['confirmee', 'annulee'],
                'en_attente_paiement' => ['confirmee', 'annulee'],
                'confirmee' => ['en_preparation', 'annulee'],
                'en_preparation' => ['prete', 'annulee'],
                'prete' => ['en_livraison', 'en_preparation'],
                'en_livraison' => ['livree', 'prete'],
                'livree' => ['cloturee', 'en_litige'],
                'en_litige' => ['livree', 'retournee', 'cloturee'],
                'echec_livraison' => ['en_litige', 'annulee'],
                'annulee' => [],
                'cloturee' => [],
                'retournee' => [],
            ];
            abort_unless(in_array($statut, $autres[$statutAvant] ?? [], true), 422, "Transition {$statutAvant} → {$statut} non autorisée.");

            // La confirmation décrémente le stock une seule fois.
            if ($statut === 'confirmee' && in_array($statutAvant, ['en_attente_confirmation', 'en_attente_paiement'], true)) {
                $this->orders->confirmer($commande, $auteur);
                HistoriqueCommande::query()->create([
                    'commande_id' => $commande->id,
                    'statut' => $statut,
                    'auteur_id' => $auteur->id,
                    'commentaire' => $commentaire,
                ]);

                return;
            }

            $commande->statut = $statut;
            $commande->save();

            // Annulation après décrément : remise en stock.
            if ($statut === 'annulee' && $stockDecrementeAvant) {
                foreach ($commande->lignes as $ligne) {
                    $this->orders->remettreStock($ligne->article, $ligne->variante, $ligne->quantite);
                }
            }

            HistoriqueCommande::query()->create([
                'commande_id' => $commande->id,
                'statut' => $statut,
                'auteur_id' => $auteur->id,
                'commentaire' => $commentaire,
            ]);
        });
    }

    private function findOwnedShop(Request $request, string $shopId): Boutique
    {
        $boutique = Boutique::query()->findOrFail($shopId);
        $user = $request->user();

        $proprietaire = $boutique->utilisateur_id === $user->id;
        $employe = $boutique->employes()
            ->where('utilisateur_id', $user->id)
            ->where('actif', true)
            ->exists();
        $admin = $user->hasRole('administrateur') || $user->hasRole('gestionnaire');

        abort_unless($proprietaire || $employe || $admin, 403, 'Accès refusé à cette boutique.');

        return $boutique;
    }

    /** @return array<string, mixed> */
    private function payload(Commande $c): array
    {
        return app(OrderController::class)->payload($c->load(['boutique', 'utilisateur:id,nom,telephone']));
    }

    private function numero(): string
    {
        $prefix = 'CMD-'.now()->format('Ymd');
        $count = Commande::query()->where('numero', 'like', $prefix.'-%')->count() + 1;

        return $prefix.'-'.str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }
}
