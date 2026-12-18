<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Boutique;
use App\Models\Commande;
use App\Models\Livreur;
use App\Models\OperationPortefeuille;
use App\Models\Paiement;
use App\Models\Portefeuille;
use App\Services\Paiement\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Paiements mobile money simulés, webhooks, reversements (RF-PAI-01/04/06/07/10).
 */
class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $service) {}

    /** Initie un paiement mobile money pour une commande (RF-PAI-01). */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'commande_id' => ['required', 'uuid'],
            'operateur' => ['nullable', 'string', 'max:30'],
            'cle_idempotence' => ['nullable', 'string', 'max:80'],
        ]);
        $commande = Commande::query()->findOrFail($data['commande_id']);
        abort_unless($commande->utilisateur_id === $request->user()->id
            || $request->user()->hasRole('administrateur'), 403);

        $paiement = $this->service->initierPourCommande(
            $commande, $data['operateur'] ?? 'tmoney', $request->user(), $data['cle_idempotence'] ?? null
        );

        return response()->json(['paiement' => $this->payload($paiement)], 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $paiement = Paiement::query()->with('commande:id,numero,total,utilisateur_id')->findOrFail($id);
        $user = $request->user();
        abort_unless(
            $paiement->initie_par_id === $user->id
            || $paiement->commande?->utilisateur_id === $user->id
            || $user->hasRole('administrateur') || $user->hasRole('gestionnaire'),
            403
        );

        return response()->json(['paiement' => $this->payload($paiement)]);
    }

    /**
     * Webhook opérateur de paiement (RF-PAI-01/10) : public, signature HMAC
     * `X-Signature` = HMAC_SHA256(reference|payload, secret), idempotent.
     */
    public function webhook(Request $request, string $provider): JsonResponse
    {
        $data = $request->validate([
            'reference' => ['required', 'string', 'max:40'],
            'statut' => ['required', 'in:success,failure'],
            'payload' => ['nullable', 'array'],
        ]);
        $signature = (string) $request->header('X-Signature', '');

        $paiement = $data['statut'] === 'success'
            ? $this->service->confirmerWebhook($data['reference'], $signature, $data['payload'] ?? [])
            : $this->service->rejeterWebhook($data['reference'], $signature);

        return response()->json(['paiement' => $this->payload($paiement)]);
    }

    /**
     * Simulateur de paiement (dev) : confirme directement un paiement en
     * attente — équivalent fonctionnel du webhook opérateur.
     */
    public function simulate(Request $request, string $id): JsonResponse
    {
        $paiement = Paiement::query()->with('commande:id,numero,total,utilisateur_id')->findOrFail($id);
        $user = $request->user();
        abort_unless($paiement->initie_par_id === $user->id
            || $paiement->commande?->utilisateur_id === $user->id
            || $user->hasRole('administrateur'), 403);

        $signature = hash_hmac('sha256', $paiement->reference.'|'.json_encode([]),
            config('services.mobile_money.webhook_secret', 'plechap-sim-secret'));
        $paiement = $this->service->confirmerWebhook($paiement->reference, $signature, []);

        return response()->json(['paiement' => $this->payload($paiement)]);
    }

    /** Reversement du solde boutique (RF-PAI-07). */
    public function payout(Request $request, string $shop): JsonResponse
    {
        $boutique = Boutique::query()->findOrFail($shop);
        $user = $request->user();
        abort_unless($boutique->utilisateur_id === $user->id
            || $boutique->employes()->where('utilisateur_id', $user->id)->where('actif', true)->exists()
            || $user->hasRole('administrateur') || $user->hasRole('gestionnaire'), 403);

        $data = $request->validate(['montant' => ['required', 'integer', 'min:1']]);
        $op = $this->service->reversementBoutique($boutique, (int) $data['montant']);

        return response()->json(['operation' => [
            'id' => $op->id, 'type' => $op->type, 'montant' => (int) $op->montant,
            'solde' => (int) $boutique->portefeuille?->fresh()->solde,
        ]], 201);
    }

    /** Remboursement d'un paiement confirmé (admin — RF-PAI-08). */
    public function refund(Request $request, string $id): JsonResponse
    {
        $paiement = Paiement::query()->findOrFail($id);
        $data = $request->validate([
            'montant' => ['required', 'integer', 'min:1'],
            'motif' => ['required', 'string', 'max:300'],
        ]);

        $remboursement = $this->service->rembourser(
            $paiement, (int) $data['montant'], $data['motif'], $request->user()
        );

        return response()->json(['remboursement' => [
            'id' => $remboursement->id,
            'montant' => (int) $remboursement->montant,
            'statut' => $remboursement->statut,
            'paiement_statut' => $paiement->fresh()->statut,
        ]], 201);
    }

    /** Portefeuilles de l'utilisateur : client, boutiques, livreur (RF-PAI-07). */
    public function wallets(Request $request): JsonResponse
    {
        $user = $request->user();
        $boutiqueIds = Boutique::query()
            ->where('utilisateur_id', $user->id)
            ->orWhereHas('employes', fn ($e) => $e->where('utilisateur_id', $user->id)->where('actif', true))
            ->pluck('id');
        $livreurIds = Livreur::query()->where('utilisateur_id', $user->id)->pluck('id');

        $portefeuilles = Portefeuille::query()
            ->where(function ($q) use ($user, $boutiqueIds, $livreurIds) {
                $q->where('utilisateur_id', $user->id)
                    ->orWhereIn('boutique_id', $boutiqueIds)
                    ->orWhereIn('livreur_id', $livreurIds);
            })
            ->with('operations:portefeuille_id,type,montant,libelle,date_op')
            ->get();

        return response()->json([
            'portefeuilles' => $portefeuilles->map(fn ($p) => [
                'id' => $p->id,
                'type' => $p->type,
                'solde' => (int) $p->solde,
                'devise' => $p->devise ?? 'XOF',
                'operations' => $p->operations->sortByDesc('date_op')->take(20)->values()
                    ->map(fn ($o) => [
                        'type' => $o->type, 'montant' => (int) $o->montant,
                        'libelle' => $o->libelle, 'date_op' => $o->date_op,
                    ]),
            ]),
        ]);
    }

    /** GET /wallets/statement.csv — relevé CSV des opérations (RF-PAI-09). */
    public function statementCsv(Request $request)
    {
        $user = $request->user();
        $boutiqueIds = Boutique::query()
            ->where('utilisateur_id', $user->id)
            ->orWhereHas('employes', fn ($e) => $e->where('utilisateur_id', $user->id)->where('actif', true))
            ->pluck('id');
        $livreurIds = Livreur::query()->where('utilisateur_id', $user->id)->pluck('id');

        $portefeuilleIds = Portefeuille::query()
            ->where(function ($q) use ($user, $boutiqueIds, $livreurIds) {
                $q->where('utilisateur_id', $user->id)
                    ->orWhereIn('boutique_id', $boutiqueIds)
                    ->orWhereIn('livreur_id', $livreurIds);
            })
            ->pluck('id');

        $operations = OperationPortefeuille::query()
            ->whereIn('portefeuille_id', $portefeuilleIds)
            ->with('portefeuille:id,type')
            ->orderBy('date_op')
            ->get();

        return response()->streamDownload(function () use ($operations) {
            $out = fopen('php://output', 'w');
            fprintf($out, "sep=,\n");
            fputcsv($out, ['date', 'portefeuille', 'type', 'montant', 'devise', 'libelle'], ';');
            foreach ($operations as $o) {
                fputcsv($out, [
                    $o->date_op,
                    $o->portefeuille?->type ?? '',
                    $o->type,
                    $o->montant,
                    $o->devise ?? 'XOF',
                    $o->libelle,
                ], ';');
            }
            fclose($out);
        }, 'releve-portefeuille.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array<string, mixed> */
    private function payload(Paiement $p): array
    {
        return [
            'id' => $p->id,
            'reference' => $p->reference,
            'montant' => (int) $p->montant,
            'devise' => $p->devise ?? 'XOF',
            'type' => $p->type,
            'operateur' => $p->operateur,
            'statut' => $p->statut,
            'commande_id' => $p->commande_id,
            'commande_numero' => $p->commande?->numero,
            'confirme_le' => $p->confirme_le,
            'cree_le' => $p->cree_le,
        ];
    }
}
