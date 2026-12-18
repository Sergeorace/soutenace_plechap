<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Boutique;
use App\Models\Commande;
use App\Models\EcritureComptable;
use App\Models\Paiement;
use App\Models\Signalement;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Rapports CSV : ventes (commerçant/admin) et finance (admin) — module RAP. */
class ReportController extends Controller
{
    /** Export CSV des commandes soldées (admin : tout ; boutique : les siennes). */
    public function sales(Request $request, string $shop): StreamedResponse
    {
        $boutique = Boutique::findOrFail($shop);
        $user = $request->user();
        abort_unless($boutique->utilisateur_id === $user->id
            || $user->hasRole('administrateur') || $user->hasRole('gestionnaire'), 403);

        $commandes = Commande::query()
            ->where('boutique_id', $boutique->id)
            ->whereIn('statut', ['livree', 'cloturee'])
            ->orderByDesc('cree_le')->get();

        return $this->csv('ventes_'.$boutique->slug.'.csv',
            ['numero', 'date', 'total', 'frais_livraison', 'statut'],
            $commandes->map(fn ($c) => [
                $c->numero, substr((string) $c->cree_le, 0, 10), (int) $c->total,
                (int) $c->frais_livraison, $c->statut,
            ])->all());
    }

    /** Export CSV du journal comptable (admin). */
    public function finance(Request $request): StreamedResponse
    {
        abort_unless($request->user()->hasRole('administrateur') || $request->user()->hasRole('gestionnaire'), 403);

        $ecritures = EcritureComptable::query()->orderByDesc('date_ecr')->limit(10000)->get();

        return $this->csv('finance_'.now()->format('Ymd').'.csv',
            ['date', 'libelle', 'sens', 'montant', 'devise'],
            $ecritures->map(fn ($e) => [
                (string) $e->date_ecr, $e->libelle, $e->sens,
                (int) $e->montant, $e->devise ?? 'XOF',
            ])->all());
    }

    /** Export PDF du journal comptable (admin) — RF-RAP-05. */
    public function financePdf(Request $request)
    {
        abort_unless($request->user()->hasRole('administrateur') || $request->user()->hasRole('gestionnaire'), 403);

        $ecritures = EcritureComptable::query()->orderByDesc('date_ecr')->limit(500)->get();

        return Pdf::loadView('pdf.finance', ['ecritures' => $ecritures])
            ->download('finance-'.now()->format('Ymd').'.pdf');
    }

    /** Déclare un signalement d'abus (RF-SUP-05 / RF-ART-07). */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'cible_type' => ['required', 'string', 'in:article,boutique,livreur,utilisateur,avis,livraison'],
            'cible_id' => ['required', 'uuid'],
            'motif' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $signalement = Signalement::query()->create([
            'cible_type' => $data['cible_type'],
            'cible_id' => $data['cible_id'],
            'motif' => $data['motif'],
            'description' => $data['description'] ?? null,
            'statut' => 'ouvert',
            'utilisateur_id' => $request->user()->id,
        ]);

        return response()->json(['signalement' => ['id' => $signalement->id, 'statut' => $signalement->statut]], 201);
    }

    /** File admin des signalements. */
    public function reportsIndex(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasRole('administrateur') || $request->user()->hasRole('gestionnaire'), 403);

        $signalements = Signalement::query()
            ->when($request->query('statut'), fn ($q, $s) => $q->where('statut', $s))
            ->with('utilisateur:id,nom,telephone')
            ->orderBy('cree_le')->paginate(30);

        return response()->json([
            'signalements' => $signalements->getCollection()->map(fn ($s) => [
                'id' => $s->id,
                'cible_type' => $s->cible_type,
                'cible_id' => $s->cible_id,
                'motif' => $s->motif,
                'description' => $s->description,
                'statut' => $s->statut,
                'resolution' => $s->resolution,
                'auteur' => $s->utilisateur ? ['nom' => $s->utilisateur->nom, 'telephone' => $s->utilisateur->telephone] : null,
                'cree_le' => $s->cree_le,
            ]),
            'meta' => ['total' => $signalements->total()],
        ]);
    }

    /** Traite un signalement : statut + résolution (admin). */
    public function reportsUpdate(Request $request, string $id): JsonResponse
    {
        abort_unless($request->user()->hasRole('administrateur') || $request->user()->hasRole('gestionnaire'), 403);

        $s = Signalement::query()->findOrFail($id);
        $data = $request->validate([
            'statut' => ['required', 'in:ouvert,en_cours,resolu,rejete'],
            'resolution' => ['nullable', 'string', 'max:1000'],
        ]);
        $s->statut = $data['statut'];
        $s->resolution = $data['resolution'] ?? $s->resolution;
        $s->traite_par_id = $request->user()->id;
        $s->save();

        return response()->json(['signalement' => ['id' => $s->id, 'statut' => $s->statut]]);
    }

    /** Synthèse paiements admin (dashboard). */
    public function paymentsStats(): JsonResponse
    {
        abort_unless(request()->user()->hasRole('administrateur') || request()->user()->hasRole('gestionnaire'), 403);

        return response()->json([
            'par_statut' => Paiement::query()->selectRaw('statut, count(*) as n, sum(montant) as total')->groupBy('statut')->get(),
        ]);
    }

    /** @param list<list<string|int>> $rows */
    private function csv(string $filename, array $header, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM UTF-8
            fputcsv($out, $header, ';');
            foreach ($rows as $row) {
                fputcsv($out, $row, ';');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
