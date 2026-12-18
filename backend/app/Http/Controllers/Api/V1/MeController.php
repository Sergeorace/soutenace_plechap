<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Profil du compte connecté (RF-CPT-07, RF-CPT-02).
 */
class MeController extends Controller
{
    /** PATCH /me — mise à jour du profil. */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'nom' => ['nullable', 'string', 'max:120'],
            'prenom' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190', 'unique:utilisateur,email,'.$user->id],
        ]);

        $user->fill($data);
        $user->save();

        return response()->json(['utilisateur' => $this->payload($user)]);
    }

    /** PATCH /me/notification-prefs — préférences de notification par canal (RF-COM-05). */
    public function notificationPrefs(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'push' => ['nullable', 'boolean'],
            'sms' => ['nullable', 'boolean'],
            'in_app' => ['nullable', 'boolean'],
            'email' => ['nullable', 'boolean'],
        ]);

        $prefs = $user->preferences ?? [];
        $prefs['notifications'] = array_merge($prefs['notifications'] ?? [], array_filter($data, fn ($v) => $v !== null));
        $user->preferences = $prefs;
        $user->save();

        return response()->json(['preferences' => $user->preferences]);
    }

    /** GET /me/roles — rôles disponibles et rôle(s) actif(s) du compte. */
    public function roles(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'roles' => $user->roles()->orderBy('code')->get()->map(fn ($r) => [
                'code' => $r->code, 'libelle' => $r->libelle,
            ]),
            'role_actif' => $request->session()->get('role_actif') ?? $user->roles->first()?->code,
        ]);
    }

    /** @return array<string, mixed> */
    private function payload($user): array
    {
        return [
            'id' => $user->id,
            'telephone' => $user->telephone,
            'nom' => $user->nom,
            'prenom' => $user->prenom,
            'email' => $user->email,
            'statut' => $user->statut,
            'roles' => $user->roles()->pluck('code'),
        ];
    }
}
