<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Abonnement;
use App\Models\Article;
use App\Models\Boutique;
use App\Models\Commande;
use App\Models\JournalAudit;
use App\Models\ListeNoire;
use App\Models\Litige;
use App\Models\Livraison;
use App\Models\ModeleMessage;
use App\Models\TicketSupport;
use App\Models\Utilisateur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Supervision admin : journal d'audit et annuaire utilisateurs (RF-ADM-01/07). */
class AdminOpsController extends Controller
{
    /** Journal d'audit paginé, plus récent d'abord. */
    public function audit(Request $request): JsonResponse
    {
        $entries = JournalAudit::query()
            ->with('utilisateur:id,nom,prenom,telephone')
            ->when($request->query('cible'), fn ($q, $c) => $q->where('cible', $c))
            ->orderByDesc('date_action')
            ->paginate(50);

        return response()->json([
            'entrees' => $entries->getCollection()->map(fn ($e) => [
                'id' => $e->id,
                'action' => $e->action,
                'cible' => $e->cible,
                'cible_id' => $e->cible_id,
                'details' => $e->details,
                'utilisateur' => $e->utilisateur ? $e->utilisateur->telephone : null,
                'date_action' => $e->date_action,
            ]),
            'meta' => ['total' => $entries->total()],
        ]);
    }

    /** Annuaire des utilisateurs (recherche par téléphone/nom). */
    public function users(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $users = Utilisateur::query()
            ->with('roles:id,code')
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('telephone', 'like', "%{$q}%")
                    ->orWhere('nom', 'ilike', "%{$q}%")
                    ->orWhere('prenom', 'ilike', "%{$q}%");
            }))
            ->orderByDesc('cree_le')
            ->paginate(30);

        return response()->json([
            'utilisateurs' => $users->getCollection()->map(fn ($u) => [
                'id' => $u->id,
                'telephone' => $u->telephone,
                'nom' => $u->nom,
                'prenom' => $u->prenom,
                'statut' => $u->statut,
                'roles' => $u->roles->pluck('code'),
                'cree_le' => $u->cree_le,
            ]),
            'meta' => ['total' => $users->total()],
        ]);
    }

    /** Liste noire : sanctions utilisateurs (RF-ADM-05). */
    public function blacklistIndex(Request $request): JsonResponse
    {
        $entries = ListeNoire::query()->with('utilisateur:id,nom,telephone')
            ->when($request->query('actif'), fn ($q, $a) => $q->where('actif', $a === 'true' || $a === '1'))
            ->orderByDesc('date_ajout')->paginate(30);

        return response()->json([
            'entrees' => $entries->getCollection()->map(fn ($e) => [
                'id' => $e->id,
                'utilisateur' => $e->utilisateur ? ['id' => $e->utilisateur->id, 'nom' => $e->utilisateur->nom, 'telephone' => $e->utilisateur->telephone] : null,
                'motif' => $e->motif,
                'recours' => $e->recours,
                'actif' => (bool) $e->actif,
                'date_ajout' => $e->date_ajout,
            ]),
            'meta' => ['total' => $entries->total()],
        ]);
    }

    /** Ajoute ou réactive une entrée en liste noire (un utilisateur = une entrée). */
    public function blacklistStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'utilisateur_id' => ['required', 'uuid', 'exists:utilisateur,id'],
            'motif' => ['required', 'string', 'max:120'],
            'recours' => ['nullable', 'string', 'max:500'],
        ]);

        $entree = ListeNoire::query()->updateOrCreate(
            ['utilisateur_id' => $data['utilisateur_id']],
            [
                'motif' => $data['motif'],
                'recours' => $data['recours'] ?? null,
                'actif' => true,
                'ajoute_par_id' => $request->user()->id,
            ]
        );

        return response()->json(['entree' => ['id' => $entree->id, 'actif' => (bool) $entree->actif]], 201);
    }

    /** Lève une sanction (actif = false). */
    public function blacklistDestroy(Request $request, string $id): JsonResponse
    {
        $entree = ListeNoire::query()->findOrFail($id);
        $entree->actif = false;
        $entree->save();

        return response()->json(['message' => 'Sanction levée.']);
    }

    /** Tableau de bord admin : volumes et encours (RF-RAP-03). */
    public function dashboard(): JsonResponse
    {
        abort_unless(request()->user()->hasRole('administrateur') || request()->user()->hasRole('gestionnaire'), 403);

        return response()->json([
            'utilisateurs' => Utilisateur::query()->count(),
            'boutiques' => Boutique::query()->count(),
            'boutiques_actives' => Boutique::query()->where('statut', 'active')->count(),
            'articles' => Article::query()->count(),
            'commandes' => Commande::query()->count(),
            'commandes_en_cours' => Commande::query()->whereIn('statut', ['confirmee', 'en_preparation', 'prete', 'en_livraison'])->count(),
            'livraisons_actives' => Livraison::query()->whereIn('statut', ['assignee', 'acceptee', 'en_route_retrait', 'colis_recupere', 'en_cours_livraison', 'arrive_destination'])->count(),
            'litiges_ouverts' => Litige::query()->whereNotIn('statut', ['resolu', 'rejete', 'clos'])->count(),
            'tickets_ouverts' => TicketSupport::query()->whereIn('statut', ['ouvert', 'en_cours'])->count(),
            'abonnements_actifs' => Abonnement::query()->where('statut', 'actif')->count(),
            // Commandes des 7 derniers jours pour le graphique (maquette admin).
            'commandes_par_jour' => Commande::query()
                ->where('cree_le', '>=', now()->subDays(6)->startOfDay())
                ->selectRaw('date(cree_le) as jour, count(*) as total')
                ->groupBy('jour')
                ->orderBy('jour')
                ->pluck('total', 'jour'),
        ]);
    }

    /** Modèles de messages (RF-ADM-06). */
    public function templatesIndex(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasRole('administrateur') || $request->user()->hasRole('gestionnaire'), 403);

        $modeles = ModeleMessage::query()->orderBy('code')->get();

        return response()->json([
            'modeles' => $modeles->map(fn ($m) => [
                'id' => $m->id, 'code' => $m->code, 'canal' => $m->canal,
                'titre' => $m->titre, 'texte' => $m->texte, 'actif' => (bool) $m->actif,
            ]),
        ]);
    }

    public function templateStore(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasRole('administrateur') || $request->user()->hasRole('gestionnaire'), 403);

        $data = $this->validateTemplate($request);
        $modele = ModeleMessage::query()->create($data + ['actif' => $data['actif'] ?? true]);

        return response()->json(['modele' => ['id' => $modele->id]], 201);
    }

    public function templateUpdate(Request $request, string $id): JsonResponse
    {
        abort_unless($request->user()->hasRole('administrateur') || $request->user()->hasRole('gestionnaire'), 403);

        $modele = ModeleMessage::query()->findOrFail($id);
        $modele->fill($this->validateTemplate($request, partial: true));
        $modele->save();

        return response()->json(['modele' => ['id' => $modele->id]]);
    }

    public function templateDestroy(Request $request, string $id): JsonResponse
    {
        abort_unless($request->user()->hasRole('administrateur') || $request->user()->hasRole('gestionnaire'), 403);

        $modele = ModeleMessage::query()->findOrFail($id);
        $modele->delete();

        return response()->json(['message' => 'Modèle supprimé.']);
    }

    /** @return array<string, mixed> */
    private function validateTemplate(Request $request, bool $partial = false): array
    {
        $req = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'code' => [$req, 'string', 'max:60', 'unique:modele_message,code'.($partial ? ','.$request->route('id') : '')],
            'canal' => [$req, 'string', 'in:push,sms,whatsapp,email,in_app'],
            'titre' => ['nullable', 'string', 'max:120'],
            'texte' => [$req, 'string', 'max:2000'],
            'actif' => ['nullable', 'boolean'],
        ]);
    }
}
