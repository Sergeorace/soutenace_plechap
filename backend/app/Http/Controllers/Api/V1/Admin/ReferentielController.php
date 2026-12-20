<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppConfig;
use App\Models\Banniere;
use App\Models\Categorie;
use App\Models\JournalAudit;
use App\Models\Livreur;
use App\Models\OffreAbonnement;
use App\Models\PointRelais;
use App\Models\TarifLivraison;
use App\Models\Zone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Référentiels d'administration (RF-ADM-02/03/04/08/09) :
 * zones, tarifs de livraison, offres d'abonnement, bannières,
 * points relais, catégories, étiquettes, configuration, livreurs.
 */
class ReferentielController extends Controller
{
    // ---------- Zones (RF-ADM-03) ----------

    public function zonesIndex(): JsonResponse
    {
        return response()->json(['zones' => Zone::query()->orderBy('nom')->get()]);
    }

    public function zoneStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nom' => ['required', 'string', 'max:120'],
            'code_lieu' => ['nullable', 'string', 'max:60'],
        ]);

        return response()->json(['zone' => Zone::query()->create($data)], 201);
    }

    public function zoneUpdate(Request $request, string $id): JsonResponse
    {
        $zone = Zone::query()->findOrFail($id);
        $zone->fill($request->validate([
            'nom' => ['sometimes', 'string', 'max:120'],
            'code_lieu' => ['nullable', 'string', 'max:60'],
        ]));
        $zone->save();

        return response()->json(['zone' => $zone]);
    }

    public function zoneDestroy(string $id): JsonResponse
    {
        Zone::query()->findOrFail($id)->delete();

        return response()->json(['supprime' => true]);
    }

    // ---------- Tarifs de livraison (RF-ADM-03) ----------

    public function tarifsIndex(): JsonResponse
    {
        return response()->json([
            'tarifs' => TarifLivraison::query()
                ->with(['zoneDepart:id,nom', 'zoneArrivee:id,nom'])
                ->orderBy('cree_le')->get(),
        ]);
    }

    public function tarifStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'montant' => ['required', 'numeric', 'min:0'],
            'devise' => ['nullable', 'string', 'size:3'],
            'urgence' => ['nullable', 'string', Rule::in(['standard', 'urgent'])],
            'zone_depart_id' => ['required', 'uuid', 'exists:zone,id'],
            'zone_arrivee_id' => ['required', 'uuid', 'exists:zone,id'],
            'boutique_id' => ['nullable', 'uuid', 'exists:boutique,id'],
            'actif' => ['nullable', 'boolean'],
        ]);
        $data['urgence'] = $data['urgence'] ?? 'standard';
        $data['actif'] = $data['actif'] ?? true;

        return response()->json(['tarif' => TarifLivraison::query()->create($data)], 201);
    }

    public function tarifUpdate(Request $request, string $id): JsonResponse
    {
        $tarif = TarifLivraison::query()->findOrFail($id);
        $tarif->fill($request->validate([
            'montant' => ['sometimes', 'numeric', 'min:0'],
            'devise' => ['nullable', 'string', 'size:3'],
            'urgence' => ['nullable', 'string', Rule::in(['standard', 'urgent'])],
            'zone_depart_id' => ['sometimes', 'uuid', 'exists:zone,id'],
            'zone_arrivee_id' => ['sometimes', 'uuid', 'exists:zone,id'],
            'boutique_id' => ['nullable', 'uuid', 'exists:boutique,id'],
            'actif' => ['nullable', 'boolean'],
        ]));
        $tarif->save();

        return response()->json(['tarif' => $tarif]);
    }

    public function tarifDestroy(string $id): JsonResponse
    {
        TarifLivraison::query()->findOrFail($id)->delete();

        return response()->json(['supprime' => true]);
    }

    // ---------- Offres d'abonnement (RF-ADM-03) ----------

    public function offresIndex(): JsonResponse
    {
        return response()->json(['offres' => OffreAbonnement::query()->orderBy('profil')->orderBy('prix_mensuel')->get()]);
    }

    public function offreStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:60', 'unique:offre_abonnement,code'],
            'libelle' => ['required', 'string', 'max:120'],
            'profil' => ['required', 'string', Rule::in(['client', 'commercant', 'livreur'])],
            'prix_mensuel' => ['required', 'numeric', 'min:0'],
            'devise' => ['nullable', 'string', 'size:3'],
            'taux_commission' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'limite_articles' => ['nullable', 'integer', 'min:0'],
            'essai_jours' => ['nullable', 'integer', 'min:0'],
            'active' => ['nullable', 'boolean'],
        ]);

        return response()->json(['offre' => OffreAbonnement::query()->create($data)], 201);
    }

    public function offreUpdate(Request $request, string $id): JsonResponse
    {
        $offre = OffreAbonnement::query()->findOrFail($id);
        $offre->fill($request->validate([
            'libelle' => ['sometimes', 'string', 'max:120'],
            'prix_mensuel' => ['sometimes', 'numeric', 'min:0'],
            'devise' => ['nullable', 'string', 'size:3'],
            'taux_commission' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'limite_articles' => ['nullable', 'integer', 'min:0'],
            'essai_jours' => ['nullable', 'integer', 'min:0'],
            'active' => ['nullable', 'boolean'],
        ]));
        $offre->save();

        return response()->json(['offre' => $offre]);
    }

    // ---------- Bannières vitrine (RF-ADM-04) ----------

    public function banniereIndex(): JsonResponse
    {
        return response()->json(['bannieres' => Banniere::query()->orderByDesc('cree_le')->get()]);
    }

    public function banniereStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'image_url' => ['required', 'string', 'max:500'],
            'lien' => ['nullable', 'string', 'max:500'],
            'position' => ['nullable', 'integer', 'min:0'],
            'active' => ['nullable', 'boolean'],
        ]);
        $data['utilisateur_id'] = $request->user()->id;

        return response()->json(['banniere' => Banniere::query()->create($data)], 201);
    }

    public function banniereUpdate(Request $request, string $id): JsonResponse
    {
        $banniere = Banniere::query()->findOrFail($id);
        $banniere->fill($request->validate([
            'image_url' => ['sometimes', 'string', 'max:500'],
            'lien' => ['nullable', 'string', 'max:500'],
            'position' => ['nullable', 'integer', 'min:0'],
            'active' => ['nullable', 'boolean'],
        ]));
        $banniere->save();

        return response()->json(['banniere' => $banniere]);
    }

    public function banniereDestroy(string $id): JsonResponse
    {
        Banniere::query()->findOrFail($id)->delete();

        return response()->json(['supprime' => true]);
    }

    // ---------- Points relais (RF-INC-08 / RF-ADM-08) ----------

    public function pointsIndex(): JsonResponse
    {
        return response()->json(['points_relais' => PointRelais::query()->orderBy('nom')->get()]);
    }

    public function pointStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nom' => ['required', 'string', 'max:160'],
            'capacite' => ['nullable', 'integer', 'min:0'],
            'horaires' => ['nullable', 'string', 'max:200'],
            'boutique_id' => ['nullable', 'uuid', 'exists:boutique,id'],
        ]);

        return response()->json(['point_relais' => PointRelais::query()->create($data)], 201);
    }

    public function pointUpdate(Request $request, string $id): JsonResponse
    {
        $point = PointRelais::query()->findOrFail($id);
        $point->fill($request->validate([
            'nom' => ['sometimes', 'string', 'max:160'],
            'capacite' => ['nullable', 'integer', 'min:0'],
            'horaires' => ['nullable', 'string', 'max:200'],
            'boutique_id' => ['nullable', 'uuid', 'exists:boutique,id'],
        ]));
        $point->save();

        return response()->json(['point_relais' => $point]);
    }

    public function pointDestroy(string $id): JsonResponse
    {
        PointRelais::query()->findOrFail($id)->delete();

        return response()->json(['supprime' => true]);
    }

    // ---------- Catégories & étiquettes (RF-ADM-02 / RF-ART-06) ----------

    public function categoriesIndex(): JsonResponse
    {
        return response()->json([
            'categories' => Categorie::query()->whereNull('supprime_le')->orderBy('nom')->get(),
        ]);
    }

    // ---------- Configuration applicative (RF-ADM-09) ----------

    /** GET /admin/config — paramétrage clé/valeur. */
    public function configIndex(): JsonResponse
    {
        return response()->json([
            'config' => AppConfig::query()->orderBy('cle')->get()
                ->map(fn ($c) => ['cle' => $c->cle, 'valeur' => $c->valeur, 'description' => $c->description]),
        ]);
    }

    /** PATCH /admin/config — upsert d'une clé de configuration. */
    public function configUpdate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'cle' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9_.]+$/'],
            'valeur' => ['nullable', 'string', 'max:4000'],
            'description' => ['nullable', 'string', 'max:300'],
        ]);

        $config = AppConfig::query()->updateOrCreate(
            ['cle' => $data['cle']],
            ['valeur' => $data['valeur'] ?? null, 'description' => $data['description'] ?? null]
        );

        JournalAudit::query()->create([
            'action' => 'config.update',
            'cible' => 'app_config',
            'cible_id' => null,
            'details' => json_encode(['cle' => $data['cle']]),
            'date_action' => now(),
            'utilisateur_id' => $request->user()->id,
        ]);

        return response()->json(['config' => $config]);
    }

    // ---------- Validation des livreurs (RF-ADM-01) ----------

    /** GET /admin/couriers — dossiers livreurs à traiter. */
    public function couriersIndex(): JsonResponse
    {
        return response()->json([
            'livreurs' => Livreur::query()
                ->with('utilisateur:id,telephone,nom,prenom,statut')
                ->orderByDesc('cree_le')->get()
                ->map(fn ($l) => [
                    'id' => $l->id,
                    'telephone' => $l->utilisateur?->telephone,
                    'nom' => trim(($l->utilisateur?->prenom ?? '').' '.($l->utilisateur?->nom ?? '')),
                    'vehicule' => $l->vehicule,
                    'plaque' => $l->plaque,
                    'statut_validation' => $l->statut_validation,
                    'visible_vitrine' => (bool) $l->visible_vitrine,
                    'cree_le' => $l->cree_le,
                ]),
        ]);
    }

    /** PATCH /admin/couriers/{id} — valide / rejette un dossier livreur. */
    public function courierUpdate(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'statut_validation' => ['required', 'string', Rule::in(['en_attente', 'valide', 'rejete', 'suspendu'])],
        ]);

        $livreur = Livreur::query()->findOrFail($id);
        $livreur->statut_validation = $data['statut_validation'];
        $livreur->save();

        JournalAudit::query()->create([
            'action' => 'courier.validation',
            'cible' => 'livreur',
            'cible_id' => $livreur->id,
            'details' => json_encode(['statut' => $data['statut_validation']]),
            'date_action' => now(),
            'utilisateur_id' => $request->user()->id,
        ]);

        return response()->json(['livreur' => $livreur->fresh(['utilisateur:id,telephone,nom,prenom'])]);
    }
}
