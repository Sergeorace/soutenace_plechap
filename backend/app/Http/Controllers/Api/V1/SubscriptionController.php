<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Abonnement;
use App\Models\FactureAbonnement;
use App\Models\OffreAbonnement;
use App\Models\Paiement;
use App\Services\Abonnement\SubscriptionService;
use App\Services\Paiement\PaymentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Abonnements (RF-ABO-01/02/04/05/09/12). */
class SubscriptionController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $service,
        private readonly PaymentService $payments,
    ) {}

    /** Catalogue des offres actives. */
    public function plans(): JsonResponse
    {
        $plans = OffreAbonnement::query()->where('active', true)->orderBy('prix_mensuel')->get()
            ->map(fn ($o) => $this->payloadOffre($o));

        return response()->json(['plans' => $plans]);
    }

    /** Abonnement courant + offre effective de l'utilisateur. */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $abonnement = $this->service->abonnementActif($user);
        $offre = $this->service->offreEffective($user);

        return response()->json([
            'abonnement' => $abonnement ? $this->payloadAbonnement($abonnement) : null,
            'offre' => $offre ? $this->payloadOffre($offre) : null,
            'limite_articles' => $this->service->limiteArticles($user),
        ]);
    }

    /** Souscrit à une offre (payante → paiement simulé à confirmer). */
    public function subscribe(Request $request): JsonResponse
    {
        $data = $request->validate(['offre_id' => ['required', 'uuid']]);
        $abonnement = $this->service->souscrire($request->user(), $data['offre_id']);
        $paiement = $abonnement->facture?->paiement;

        return response()->json([
            'abonnement' => $this->payloadAbonnement($abonnement->fresh('offre')),
            'paiement' => $paiement ? [
                'id' => $paiement->id,
                'reference' => $paiement->reference,
                'montant' => (int) $paiement->montant,
                'statut' => $paiement->statut,
            ] : null,
        ], 201);
    }

    /** Change d'offre : résilie l'abonnement courant et souscrit à la nouvelle (RF-ABO-05). */
    public function change(Request $request): JsonResponse
    {
        $data = $request->validate(['offre_id' => ['required', 'uuid']]);
        $abonnement = $this->service->changer($request->user(), $data['offre_id']);

        return response()->json([
            'abonnement' => $this->payloadAbonnement($abonnement->fresh('offre')),
        ], 201);
    }

    /** Résilie l'abonnement courant. */
    public function cancel(Request $request): JsonResponse
    {
        $abonnement = $this->service->abonnementActif($request->user());
        abort_unless($abonnement, 404, 'Aucun abonnement actif.');
        $this->service->resilier($abonnement);

        return response()->json(['abonnement' => $this->payloadAbonnement($abonnement->fresh())]);
    }

    /** Factures d'abonnement de l'utilisateur (RF-ABO-10). */
    public function invoices(Request $request): JsonResponse
    {
        $factures = FactureAbonnement::query()
            ->whereHas('abonnement', fn ($q) => $q->where('utilisateur_id', $request->user()->id))
            ->with('abonnement.offre')
            ->orderByDesc('emise_le')->limit(50)->get();

        return response()->json([
            'factures' => $factures->map(fn ($f) => [
                'id' => $f->id,
                'numero' => $f->numero,
                'montant' => (int) $f->montant,
                'devise' => $f->devise,
                'statut' => $f->statut,
                'emise_le' => $f->emise_le,
                'payee_le' => $f->payee_le,
                'offre' => $f->abonnement?->offre?->libelle,
            ]),
        ]);
    }

    /** GET /subscription/invoices/{id}.pdf — facture PDF (RF-ABO-10). */
    public function invoicePdf(Request $request, string $id)
    {
        $facture = FactureAbonnement::query()
            ->whereHas('abonnement', fn ($q) => $q->where('utilisateur_id', $request->user()->id))
            ->with(['abonnement.offre', 'abonnement.utilisateur'])
            ->findOrFail($id);

        $pdf = Pdf::loadView('pdf.invoice', [
            'facture' => $facture,
            'abonnement' => $facture->abonnement,
        ]);

        return $pdf->download("facture-{$facture->numero}.pdf");
    }

    /** Tableau de bord admin des abonnements (RF-ABO-12). */
    public function stats(): JsonResponse
    {
        $parStatut = Abonnement::query()->selectRaw('statut, count(*) as n')->groupBy('statut')->pluck('n', 'statut');
        $mrr = Abonnement::query()->where('statut', 'actif')
            ->join('offre_abonnement', 'offre_abonnement.id', '=', 'abonnement.offre_abonnement_id')
            ->sum('offre_abonnement.prix_mensuel');

        return response()->json([
            'par_statut' => $parStatut,
            'mrr' => (int) $mrr,
            'total' => Abonnement::query()->count(),
        ]);
    }

    /** @return array<string, mixed> */
    private function payloadOffre(OffreAbonnement $o): array
    {
        return [
            'id' => $o->id,
            'code' => $o->code,
            'libelle' => $o->libelle,
            'profil' => $o->profil,
            'prix_mensuel' => (int) $o->prix_mensuel,
            'devise' => $o->devise ?? 'XOF',
            'taux_commission' => (float) $o->taux_commission,
            'limite_articles' => $o->limite_articles,
            'essai_jours' => (int) $o->essai_jours,
        ];
    }

    /** @return array<string, mixed> */
    private function payloadAbonnement(Abonnement $a): array
    {
        return [
            'id' => $a->id,
            'statut' => $a->statut,
            'profil' => $a->profil,
            'debut' => $a->debut,
            'echeance' => $a->echeance,
            'essai_jusqu_au' => $a->essai_jusqu_au,
            'offre' => $a->offre ? $this->payloadOffre($a->offre) : null,
        ];
    }
}
