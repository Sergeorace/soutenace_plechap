<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\JournalAudit;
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
}
