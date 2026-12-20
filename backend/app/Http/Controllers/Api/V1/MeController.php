<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Appareil;
use App\Models\CodeOtp;
use App\Models\Consentement;
use App\Models\ListeNoire;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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
            'role_actif' => $user->preferences['role_actif'] ?? $user->roles->first()?->code,
        ]);
    }

    /** POST /me/active-role — bascule du rôle actif (RF-CPT-02). */
    public function activeRole(Request $request): JsonResponse
    {
        $data = $request->validate([
            'role' => ['required', 'string', 'max:40'],
        ]);

        $user = $request->user();
        abort_unless($user->hasRole($data['role']), 422, 'Rôle non attribué à ce compte.');

        $prefs = $user->preferences ?? [];
        $prefs['role_actif'] = $data['role'];
        $user->preferences = $prefs;
        $user->save();

        return response()->json(['role_actif' => $data['role']]);
    }

    /** GET /me/consents — consentements donnés et historique (RF-CPT-08). */
    public function consents(Request $request): JsonResponse
    {
        $consents = Consentement::query()
            ->where('utilisateur_id', $request->user()->id)
            ->orderByDesc('date_accord')
            ->get()
            ->map(fn ($c) => [
                'type' => $c->type,
                'accorde' => (bool) $c->accorde,
                'date_accord' => $c->date_accord,
            ])
            ->values();

        return response()->json(['consents' => $consents]);
    }

    /** POST /me/consents — accorder ou retirer un consentement (RF-CPT-08). */
    public function storeConsent(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'string', Rule::in(['geolocalisation', 'pieces_identite', 'photos', 'affichage_public_livreur'])],
            'accorde' => ['required', 'boolean'],
        ]);

        $user = $request->user();
        $consent = Consentement::query()
            ->where('utilisateur_id', $user->id)
            ->where('type', $data['type'])
            ->latest('cree_le')
            ->first();

        if ($consent) {
            $consent->accorde = $data['accorde'];
            $consent->date_accord = now();
            $consent->save();
        } else {
            $consent = Consentement::query()->create([
                'utilisateur_id' => $user->id,
                'type' => $data['type'],
                'accorde' => $data['accorde'],
                'date_accord' => now(),
            ]);
        }

        // Le consentement « affichage public » pilote le drapeau livreur.
        if ($data['type'] === 'affichage_public_livreur' && $user->livreur) {
            $user->livreur->visible_vitrine = $data['accorde'];
            $user->livreur->save();
        }

        return response()->json([
            'consent' => [
                'type' => $consent->type,
                'accorde' => (bool) $consent->accorde,
                'date_accord' => $consent->date_accord,
            ],
        ], 201);
    }

    /** GET /me/devices — appareils connectés (RF-CPT-07). */
    public function devices(Request $request): JsonResponse
    {
        $appareils = Appareil::query()
            ->where('utilisateur_id', $request->user()->id)
            ->orderByDesc('cree_le')
            ->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'plateforme' => $a->plateforme,
                'nom_appareil' => $a->nom_appareil,
                'vu_le' => $a->vu_le,
                'cree_le' => $a->cree_le,
            ])
            ->values();

        return response()->json(['appareils' => $appareils]);
    }

    /** DELETE /me/devices/{id} — déconnexion à distance d'un appareil (RF-CPT-07). */
    public function destroyDevice(Request $request, string $id): JsonResponse
    {
        $appareil = Appareil::query()
            ->where('utilisateur_id', $request->user()->id)
            ->findOrFail($id);
        $appareil->sessions()->delete();
        $appareil->delete();

        return response()->json(['supprime' => true]);
    }

    /** DELETE /me — suppression du compte, données anonymisées (RF-CPT-07). */
    public function destroyMe(Request $request): JsonResponse
    {
        $user = $request->user();
        $id = $user->id;

        // Révoque les jetons et appareils ; anonymise les données personnelles.
        // Les écritures comptables et historiques restent rattachées à un
        // identifiant anonymisé, conformément à la politique de conservation.
        $user->tokens()->delete();
        $user->appareils()->each(fn (Appareil $a) => $a->sessions()->delete());
        $user->appareils()->delete();

        $user->forceFill([
            'telephone' => 'del-'.substr(str_replace('-', '', $id), 0, 16),
            'nom' => null,
            'prenom' => null,
            'email' => null,
            'statut' => 'desactive',
            'preferences' => null,
            'pin_hache' => null,
            'supprime_le' => now(),
        ])->save();

        return response()->json(['supprime' => true]);
    }

    /** POST /me/phone/change — changement de téléphone validé par OTP (RF-CPT-11). */
    public function changePhone(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'telephone' => ['required', 'string', 'max:20', 'unique:utilisateur,telephone'],
            'code' => ['required', 'string', 'size:6'],
        ]);

        $otp = CodeOtp::query()
            ->where('telephone', $data['telephone'])
            ->latest('cree_le')
            ->first();

        if (! $otp || $otp->expire_le->isPast()) {
            throw ValidationException::withMessages(['code' => 'Code invalide ou expiré.']);
        }
        if ($otp->essais >= 5) {
            throw ValidationException::withMessages(['code' => 'Trop de tentatives. Demandez un nouveau code.']);
        }
        if (! Hash::check($data['code'], $otp->code_hache)) {
            $otp->increment('essais');
            throw ValidationException::withMessages(['code' => 'Code incorrect.']);
        }

        $otp->delete();
        $user->telephone = $data['telephone'];
        $user->save();

        return response()->json(['utilisateur' => $this->payload($user->fresh())]);
    }

    /** PUT /me/pin — définit le code PIN du compte (RF-CPT-10). */
    public function setPin(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pin' => ['required', 'string', 'regex:/^\d{4,6}$/'],
        ]);

        $user = $request->user();
        $user->pin_hache = Hash::make($data['pin']);
        $user->save();

        return response()->json(['pin_defini' => true]);
    }

    /** DELETE /me/pin — supprime le code PIN. */
    public function deletePin(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->pin_hache = null;
        $user->save();

        return response()->json(['pin_defini' => false]);
    }

    /** POST /me/pin/verify — vérifie le PIN (step-up, biométrie côté app) (RF-CPT-10). */
    public function verifyPin(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pin' => ['required', 'string', 'regex:/^\d{4,6}$/'],
        ]);

        $user = $request->user();
        abort_unless($user->pin_hache && Hash::check($data['pin'], $user->pin_hache), 422, 'Code PIN incorrect.');

        return response()->json(['valide' => true]);
    }

    /** GET /me/blacklist — statut de liste noire du compte (RF-CNF-06). */
    public function blacklistStatus(Request $request): JsonResponse
    {
        $entree = ListeNoire::query()
            ->where('utilisateur_id', $request->user()->id)
            ->where('actif', true)
            ->first();

        return response()->json([
            'blackliste' => (bool) $entree,
            'motif' => $entree?->motif,
            'date_ajout' => $entree?->date_ajout,
            'recours' => $entree?->recours,
            'recours_envoye' => $entree?->recours !== null,
        ]);
    }

    /** POST /me/blacklist/appeal — dépôt d'un recours (RF-CNF-06). */
    public function blacklistAppeal(Request $request): JsonResponse
    {
        $data = $request->validate([
            'recours' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $entree = ListeNoire::query()
            ->where('utilisateur_id', $request->user()->id)
            ->where('actif', true)
            ->firstOrFail();

        $entree->recours = $data['recours'];
        $entree->save();

        return response()->json(['recours_envoye' => true]);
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
