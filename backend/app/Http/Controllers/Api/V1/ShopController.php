<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Boutique;
use App\Models\Commande;
use App\Models\EmployeBoutique;
use App\Models\HoraireBoutique;
use App\Models\LigneCommande;
use App\Models\Livreur;
use App\Models\ParametreBoutique;
use App\Models\Role;
use App\Models\Utilisateur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Boutiques côté commerçant (RF-BOU-01/02/07, RF-CPT-05).
 */
class ShopController extends Controller
{
    /** POST /shops — création d'une boutique (statut en_attente, validation admin). */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'nom' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'adresse_retrait' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'horaires' => ['nullable', 'array', 'max:7'],
            'horaires.*.jour' => ['required', 'integer', 'between:0,6'],
            'horaires.*.ouverture' => ['nullable', 'date_format:H:i'],
            'horaires.*.fermeture' => ['nullable', 'date_format:H:i'],
            'horaires.*.ferme' => ['nullable', 'boolean'],
        ]);

        // « Devenir commerçant » : le rôle est accordé à la création de la boutique.
        $role = Role::query()->where('code', 'commercant')->first();
        if ($role && ! $user->hasRole('commercant')) {
            $user->roles()->syncWithoutDetaching([$role->id]);
        }

        $slug = $this->slugUnique(Str::slug($data['nom']));

        $boutique = Boutique::query()->create([
            'nom' => $data['nom'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'adresse_retrait' => $data['adresse_retrait'] ?? null,
            'statut' => 'en_attente',
            'utilisateur_id' => $user->id,
        ]);

        ParametreBoutique::query()->create(['boutique_id' => $boutique->id]);

        if (isset($data['latitude'], $data['longitude'])) {
            DB::statement(
                'UPDATE boutique SET position = ST_GeogFromText(?) WHERE id = ?',
                ["SRID=4326;POINT({$data['longitude']} {$data['latitude']})", $boutique->id]
            );
        }

        $this->syncHoraires($boutique, $data['horaires'] ?? []);

        return response()->json(['boutique' => $this->payload($boutique->fresh('horaires'))], 201);
    }

    /** GET /shops — boutiques de l'utilisateur (propriétaire ou employé). */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $ids = Boutique::query()->where('utilisateur_id', $user->id)->pluck('id');
        $employeIds = EmployeBoutique::query()->where('utilisateur_id', $user->id)->where('actif', true)->pluck('boutique_id');

        $boutiques = Boutique::query()->whereIn('id', $ids->merge($employeIds)->unique())
            ->with('horaires')->orderBy('nom')->get()
            ->map(fn ($b) => $this->payload($b));

        return response()->json(['boutiques' => $boutiques]);
    }

    /** GET /shops/{id} — détail pour le commerçant (ou admin). */
    public function show(Request $request, string $id): JsonResponse
    {
        $boutique = $this->authorizeBoutique($request, $id);

        return response()->json(['boutique' => $this->payload($boutique->load('horaires', 'parametres'))]);
    }

    /** PATCH /shops/{id} — édition par le propriétaire. */
    public function update(Request $request, string $id): JsonResponse
    {
        $boutique = $this->authorizeBoutique($request, $id);
        abort_unless($boutique->utilisateur_id === $request->user()->id, 403, 'Seul le propriétaire peut modifier la boutique.');

        $data = $request->validate([
            'nom' => ['sometimes', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'adresse_retrait' => ['nullable', 'string', 'max:255'],
            'logo_url' => ['nullable', 'string', 'max:512'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'horaires' => ['nullable', 'array', 'max:7'],
            'horaires.*.jour' => ['required', 'integer', 'between:0,6'],
            'horaires.*.ouverture' => ['nullable', 'date_format:H:i'],
            'horaires.*.fermeture' => ['nullable', 'date_format:H:i'],
            'horaires.*.ferme' => ['nullable', 'boolean'],
        ]);

        $fillable = ['nom', 'description', 'adresse_retrait', 'logo_url'];
        $boutique->fill(collect($data)->only($fillable)->all());
        if (isset($data['nom']) && $data['nom'] !== $boutique->getOriginal('nom')) {
            $boutique->slug = $this->slugUnique(Str::slug($data['nom']), $boutique->id);
        }
        $boutique->save();

        if (isset($data['latitude'], $data['longitude'])) {
            DB::statement(
                'UPDATE boutique SET position = ST_GeogFromText(?) WHERE id = ?',
                ["SRID=4326;POINT({$data['longitude']} {$data['latitude']})", $boutique->id]
            );
        }

        if (array_key_exists('horaires', $data)) {
            $this->syncHoraires($boutique, $data['horaires'] ?? []);
        }

        return response()->json(['boutique' => $this->payload($boutique->fresh('horaires', 'parametres'))]);
    }

    /** PATCH /shops/{id}/settings — paramètres boutique : payeur des frais, seuil, moyens de paiement, zone (RF-BOU-04, RF-PAI-03). */
    public function updateSettings(Request $request, string $id): JsonResponse
    {
        $boutique = $this->authorizeBoutique($request, $id);
        abort_unless($boutique->utilisateur_id === $request->user()->id, 403, 'Seul le propriétaire peut modifier les paramètres.');

        $data = $request->validate([
            'payeur_frais' => ['sometimes', 'string', 'in:client,boutique'],
            'seuil_livraison_offerte' => ['sometimes', 'integer', 'min:0'],
            'moyens_paiement' => ['nullable', 'array'],
            'moyens_paiement.*' => ['string', 'max:30'],
            'zone_id' => ['nullable', 'uuid', 'exists:zone,id'],
        ]);

        $parametres = ParametreBoutique::query()->firstOrNew(['boutique_id' => $boutique->id]);
        $parametres->fill(collect($data)->only(['payeur_frais', 'seuil_livraison_offerte', 'moyens_paiement', 'zone_id'])->all());
        $parametres->boutique_id = $boutique->id;
        $parametres->save();

        return response()->json(['parametres' => $this->settingsPayload($parametres)]);
    }

    /** GET /shops/{shop}/employees — liste des employés (RF-CPT-06). */
    public function employees(Request $request, string $shop): JsonResponse
    {
        $boutique = $this->authorizeBoutique($request, $shop);
        abort_unless($boutique->utilisateur_id === $request->user()->id, 403, 'Seul le propriétaire gère les employés.');

        $employes = EmployeBoutique::query()
            ->where('boutique_id', $boutique->id)
            ->with('utilisateur:id,telephone,nom,prenom')
            ->orderBy('cree_le')
            ->get()
            ->map(fn (EmployeBoutique $e) => $this->employeePayload($e));

        return response()->json(['employes' => $employes]);
    }

    /** POST /shops/{shop}/employees — ajout d'un employé par téléphone (RF-CPT-06). */
    public function storeEmployee(Request $request, string $shop): JsonResponse
    {
        $boutique = $this->authorizeBoutique($request, $shop);
        abort_unless($boutique->utilisateur_id === $request->user()->id, 403, 'Seul le propriétaire gère les employés.');

        $data = $request->validate([
            'telephone' => ['required_without:utilisateur_id', 'string', 'max:20'],
            'utilisateur_id' => ['required_without:telephone', 'uuid', 'exists:utilisateur,id'],
            'droits' => ['nullable', 'array'],
            'droits.*' => ['string', 'max:50'],
        ]);

        $utilisateur = isset($data['telephone'])
            ? Utilisateur::query()->where('telephone', $data['telephone'])->firstOrFail()
            : Utilisateur::query()->findOrFail($data['utilisateur_id']);

        abort_if($utilisateur->id === $boutique->utilisateur_id, 422, 'Le propriétaire ne peut pas être employé de sa propre boutique.');

        $employe = EmployeBoutique::query()->updateOrCreate(
            ['utilisateur_id' => $utilisateur->id, 'boutique_id' => $boutique->id],
            ['droits' => $data['droits'] ?? [], 'actif' => true]
        );

        return response()->json(['employe' => $this->employeePayload($employe->load('utilisateur:id,telephone,nom,prenom'))], 201);
    }

    /** PATCH /shops/{shop}/employees/{employee} — droits / activation (RF-CPT-06). */
    public function updateEmployee(Request $request, string $shop, string $employee): JsonResponse
    {
        $boutique = $this->authorizeBoutique($request, $shop);
        abort_unless($boutique->utilisateur_id === $request->user()->id, 403, 'Seul le propriétaire gère les employés.');

        $employe = EmployeBoutique::query()
            ->where('boutique_id', $boutique->id)
            ->findOrFail($employee);

        $data = $request->validate([
            'droits' => ['sometimes', 'array'],
            'droits.*' => ['string', 'max:50'],
            'actif' => ['sometimes', 'boolean'],
        ]);

        $employe->fill(collect($data)->only(['droits', 'actif'])->all());
        $employe->save();

        return response()->json(['employe' => $this->employeePayload($employe->load('utilisateur:id,telephone,nom,prenom'))]);
    }

    /** DELETE /shops/{shop}/employees/{employee} — retrait (désactivation) de l'employé. */
    public function destroyEmployee(Request $request, string $shop, string $employee): JsonResponse
    {
        $boutique = $this->authorizeBoutique($request, $shop);
        abort_unless($boutique->utilisateur_id === $request->user()->id, 403, 'Seul le propriétaire gère les employés.');

        $employe = EmployeBoutique::query()
            ->where('boutique_id', $boutique->id)
            ->findOrFail($employee);
        $employe->update(['actif' => false]);

        return response()->json(['supprime' => true]);
    }

    /** GET /shops/{shop}/couriers — livreurs privés rattachés à la boutique (RF-BOU-09). */
    public function couriers(Request $request, string $shop): JsonResponse
    {
        $boutique = $this->authorizeBoutique($request, $shop);
        abort_unless($boutique->utilisateur_id === $request->user()->id, 403, 'Seul le propriétaire gère les livreurs.');

        $livreurs = Livreur::query()
            ->where('boutique_id', $boutique->id)
            ->with('utilisateur:id,telephone,nom,prenom')
            ->orderBy('cree_le')
            ->get()
            ->map(fn (Livreur $l) => [
                'id' => $l->id,
                'statut_validation' => $l->statut_validation,
                'vehicule' => $l->vehicule,
                'plaque' => $l->plaque,
                'utilisateur' => $l->utilisateur ? [
                    'id' => $l->utilisateur->id,
                    'telephone' => $l->utilisateur->telephone,
                    'nom' => $l->utilisateur->nom,
                    'prenom' => $l->utilisateur->prenom,
                ] : null,
            ]);

        return response()->json(['livreurs' => $livreurs]);
    }

    /** POST /shops/{shop}/couriers — rattache un livreur à la boutique (livreur privé, RF-BOU-09). */
    public function storeCourier(Request $request, string $shop): JsonResponse
    {
        $boutique = $this->authorizeBoutique($request, $shop);
        abort_unless($boutique->utilisateur_id === $request->user()->id, 403, 'Seul le propriétaire gère les livreurs.');

        $data = $request->validate([
            'livreur_id' => ['required', 'uuid', 'exists:livreur,id'],
        ]);

        $livreur = Livreur::query()->findOrFail($data['livreur_id']);
        abort_if($livreur->boutique_id && $livreur->boutique_id !== $boutique->id, 422, 'Ce livreur est déjà rattaché à une autre boutique.');
        $livreur->boutique_id = $boutique->id;
        $livreur->save();

        return response()->json(['livreur' => ['id' => $livreur->id, 'boutique_id' => $livreur->boutique_id]], 201);
    }

    /** DELETE /shops/{shop}/couriers/{livreur} — détache un livreur privé. */
    public function destroyCourier(Request $request, string $shop, string $livreurId): JsonResponse
    {
        $boutique = $this->authorizeBoutique($request, $shop);
        abort_unless($boutique->utilisateur_id === $request->user()->id, 403, 'Seul le propriétaire gère les livreurs.');

        $livreur = Livreur::query()
            ->where('boutique_id', $boutique->id)
            ->findOrFail($livreurId);
        $livreur->boutique_id = null;
        $livreur->save();

        return response()->json(['supprime' => true]);
    }

    /** GET /shops/{id}/dashboard — indicateurs du jour (RF-BOU-03 / RF-RAP-01). */
    public function dashboard(Request $request, string $id): JsonResponse
    {
        $boutique = $this->authorizeBoutique($request, $id);

        $commandes = Commande::query()->where('boutique_id', $boutique->id);
        $aujourdhui = (clone $commandes)->whereDate('cree_le', today());

        return response()->json([
            'boutique' => ['id' => $boutique->id, 'nom' => $boutique->nom, 'slug' => $boutique->slug],
            'commandes_aujourdhui' => (clone $aujourdhui)->count(),
            'ca_aujourdhui' => (int) (clone $aujourdhui)->where('statut', '!=', 'annulee')->sum('total'),
            'commandes_en_cours' => (clone $commandes)->whereIn('statut', ['confirmee', 'en_preparation', 'prete'])->count(),
            'articles_publies' => $boutique->articles()->where('etat', 'publie')->count(),
            'articles_epuises' => $boutique->articles()->where('etat', 'epuise')->count(),
        ]);
    }

    /** GET /shops/{id}/stats — statistiques sur une période (RF-BOU-08). */
    public function stats(Request $request, string $id): JsonResponse
    {
        $boutique = $this->authorizeBoutique($request, $id);
        $jours = min(90, max(1, (int) $request->query('jours', 30)));
        $depuis = now()->subDays($jours);

        $parJour = Commande::query()
            ->where('boutique_id', $boutique->id)
            ->where('cree_le', '>=', $depuis)
            ->where('statut', '!=', 'annulee')
            ->selectRaw('date(cree_le) as jour, count(*) as nb, sum(total) as ca')
            ->groupBy('jour')->orderBy('jour')->get();

        $top = LigneCommande::query()
            ->whereHas('commande', fn ($q) => $q->where('boutique_id', $boutique->id)->where('cree_le', '>=', $depuis))
            ->selectRaw('article_id, sum(quantite) as qte, sum(quantite * prix_unitaire) as ca')
            ->groupBy('article_id')->orderByDesc('ca')->limit(5)->get();

        return response()->json([
            'periode_jours' => $jours,
            'par_jour' => $parJour,
            'top_articles' => $top->map(fn ($l) => [
                'article_id' => $l->article_id, 'quantite' => (int) $l->qte, 'ca' => (int) $l->ca,
            ]),
        ]);
    }

    /** GET /shops/{id}/share — lien public + payload QR (RF-BOU-05). */
    public function share(Request $request, string $id): JsonResponse
    {
        $boutique = $this->authorizeBoutique($request, $id);

        return response()->json([
            'lien' => url('/partage/boutiques/'.$boutique->slug),
            'texte' => $boutique->nom.' — '.url('/partage/boutiques/'.$boutique->slug),
        ]);
    }

    private function employeePayload(EmployeBoutique $e): array
    {
        return [
            'id' => $e->id,
            'actif' => $e->actif,
            'droits' => $e->droits ?? [],
            'utilisateur' => $e->relationLoaded('utilisateur') && $e->utilisateur ? [
                'id' => $e->utilisateur->id,
                'telephone' => $e->utilisateur->telephone,
                'nom' => $e->utilisateur->nom,
                'prenom' => $e->utilisateur->prenom,
            ] : null,
        ];
    }

    /** @return array<string, mixed> */
    private function settingsPayload(ParametreBoutique $p): array
    {
        return [
            'payeur_frais' => $p->payeur_frais,
            'seuil_livraison_offerte' => $p->seuil_livraison_offerte,
            'moyens_paiement' => $p->moyens_paiement ?? [],
            'zone_id' => $p->zone_id,
        ];
    }

    private function authorizeBoutique(Request $request, string $id): Boutique
    {
        $boutique = Boutique::query()->with('horaires')->findOrFail($id);
        $user = $request->user();

        $isOwner = $boutique->utilisateur_id === $user->id;
        $isEmployee = EmployeBoutique::query()
            ->where('boutique_id', $boutique->id)->where('utilisateur_id', $user->id)->where('actif', true)->exists();
        $isAdmin = $user->hasRole('administrateur') || $user->hasRole('gestionnaire');

        abort_unless($isOwner || $isEmployee || $isAdmin, 403, 'Accès refusé à cette boutique.');

        return $boutique;
    }

    /** @param  list<array{jour:int,ouverture?:?string,fermeture?:?string,ferme?:bool}>  $horaires */
    private function syncHoraires(Boutique $boutique, array $horaires): void
    {
        foreach ($horaires as $h) {
            HoraireBoutique::query()->updateOrCreate(
                ['boutique_id' => $boutique->id, 'jour' => $h['jour']],
                [
                    'ouverture' => $h['ouverture'] ?? null,
                    'fermeture' => $h['fermeture'] ?? null,
                    'ferme' => $h['ferme'] ?? false,
                ]
            );
        }
    }

    private function slugUnique(string $base, ?string $exceptId = null): string
    {
        $slug = $base !== '' ? $base : 'boutique';
        $candidate = $slug;
        $i = 2;
        while (Boutique::query()->where('slug', $candidate)->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))->exists()) {
            $candidate = $slug.'-'.$i++;
        }

        return $candidate;
    }

    /** @return array<string, mixed> */
    private function payload(Boutique $b): array
    {
        return [
            'id' => $b->id,
            'nom' => $b->nom,
            'slug' => $b->slug,
            'description' => $b->description,
            'logo_url' => $b->logo_url,
            'adresse_retrait' => $b->adresse_retrait,
            'statut' => $b->statut,
            'horaires' => $b->relationLoaded('horaires')
                ? $b->horaires->map(fn ($h) => [
                    'jour' => $h->jour, 'ouverture' => $h->ouverture,
                    'fermeture' => $h->fermeture, 'ferme' => $h->ferme,
                ])->values()
                : [],
            'parametres' => $b->relationLoaded('parametres') && $b->parametres ? [
                'payeur_frais' => $b->parametres->payeur_frais,
                'seuil_livraison_offerte' => $b->parametres->seuil_livraison_offerte,
                'moyens_paiement' => $b->parametres->moyens_paiement,
            ] : null,
            'cree_le' => $b->cree_le,
        ];
    }
}
