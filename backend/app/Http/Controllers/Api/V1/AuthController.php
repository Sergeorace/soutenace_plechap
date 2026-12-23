<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Livreur;
use App\Models\Panier;
use App\Models\Role;
use App\Services\Auth\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    /** POST /api/v1/auth/otp/request — envoi d'un code OTP (RF-CPT-01). */
    public function requestOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'telephone' => ['required', 'string', 'regex:/^\+?[0-9]{8,15}$/'],
        ]);

        $key = 'otp:'.$data['telephone'].'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'telephone' => 'Trop de demandes. Réessayez plus tard.',
            ]);
        }
        RateLimiter::hit($key, 3600);

        $devCode = null;
        if (app()->environment('local', 'testing')) {
            $devCode = $this->auth->requestOtp($data['telephone']);
        } else {
            $this->auth->requestOtp($data['telephone']);
        }

        $payload = ['message' => 'Si ce numéro est éligible, un code vient de vous être envoyé.'];
        if ($devCode !== null) {
            $payload['dev_code'] = $devCode; // simulateur uniquement
        }

        return response()->json($payload);
    }

    /** POST /api/v1/auth/otp/verify — vérification du code, jetons (RF-CPT-01/09). */
    /** POST /auth/signup — inscription email + mot de passe. */
    public function signup(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:190', 'unique:utilisateur,email'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
            'nom' => ['nullable', 'string', 'max:120'],
            'prenom' => ['nullable', 'string', 'max:120'],
            'telephone' => ['nullable', 'string', 'regex:/^\+?[0-9]{8,15}$/'],
            'plateforme' => ['nullable', 'string', Rule::in(['android', 'ios', 'web'])],
            'nom_appareil' => ['nullable', 'string', 'max:120'],
            'jeton_push' => ['nullable', 'string', 'max:512'],
        ]);

        $result = $this->auth->registerByEmail($data, $data);

        return response()->json([
            'access_token' => $result['access_token'],
            'refresh_token' => $result['refresh_token'],
            'token_type' => 'Bearer',
            'expires_in' => AuthService::ACCESS_TOKEN_MINUTES * 60,
            'utilisateur' => $this->userPayload($result['utilisateur']),
        ], 201);
    }

    /** POST /auth/login — connexion email + mot de passe. */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'plateforme' => ['nullable', 'string', Rule::in(['android', 'ios', 'web'])],
            'nom_appareil' => ['nullable', 'string', 'max:120'],
            'jeton_push' => ['nullable', 'string', 'max:512'],
        ]);

        $result = $this->auth->loginByEmail($data['email'], $data['password'], $data);

        return response()->json([
            'access_token' => $result['access_token'],
            'refresh_token' => $result['refresh_token'],
            'token_type' => 'Bearer',
            'expires_in' => AuthService::ACCESS_TOKEN_MINUTES * 60,
            'utilisateur' => $this->userPayload($result['utilisateur']),
        ]);
    }

    /** POST /auth/password/forgot — envoie un code de réinitialisation (30 min). */
    public function forgotPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:190'],
        ]);

        $this->auth->requestPasswordReset($data['email']);

        return response()->json(['message' => 'Si ce compte existe, un code de réinitialisation a été envoyé.']);
    }

    /** POST /auth/password/reset — change le mot de passe avec le code reçu. */
    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'code' => ['required', 'string', 'min:6', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ]);

        $this->auth->resetPassword($data['email'], $data['code'], $data['password']);

        return response()->json(['message' => 'Mot de passe réinitialisé. Vous pouvez vous connecter.']);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'telephone' => ['required', 'string', 'regex:/^\+?[0-9]{8,15}$/'],
            'code' => ['required', 'string', 'size:6'],
            'plateforme' => ['nullable', 'string', Rule::in(['android', 'ios', 'web'])],
            'nom_appareil' => ['nullable', 'string', 'max:120'],
            'jeton_push' => ['nullable', 'string', 'max:512'],
            'role' => ['nullable', 'string', Rule::in(['client', 'commercant', 'livreur'])],
            'jeton_invite' => ['nullable', 'string', 'max:80'],
        ]);

        $result = $this->auth->verifyOtp($data['telephone'], $data['code'], $data);

        // RF-CPT-03 : rattache le panier invité au compte fraîchement connecté.
        if (! empty($data['jeton_invite'])) {
            Panier::query()
                ->where('jeton_invite', $data['jeton_invite'])
                ->whereNull('utilisateur_id')
                ->update(['utilisateur_id' => $result['utilisateur']->id]);
        }

        if (! empty($data['role']) && $data['role'] !== 'client') {
            $role = Role::query()->where('code', $data['role'])->first();
            if ($role && ! $result['utilisateur']->hasRole($data['role'])) {
                $result['utilisateur']->roles()->syncWithoutDetaching([$role->id]);
            }
        }

        return response()->json([
            'access_token' => $result['access_token'],
            'refresh_token' => $result['refresh_token'],
            'token_type' => 'Bearer',
            'expires_in' => AuthService::ACCESS_TOKEN_MINUTES * 60,
            'utilisateur' => $this->userPayload($result['utilisateur']),
        ]);
    }

    /**
     * POST /api/v1/auth/register — inscription « devenir partenaire »
     * (RF-VIT-10) : vérifie l'OTP puis attache le rôle commerçant ou
     * livreur ; crée le dossier livreur en attente de validation.
     */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'telephone' => ['required', 'string', 'regex:/^\+?[0-9]{8,15}$/'],
            'code' => ['required', 'string', 'size:6'],
            'role' => ['required', 'string', Rule::in(['commercant', 'livreur'])],
            'nom' => ['nullable', 'string', 'max:120'],
            'prenom' => ['nullable', 'string', 'max:120'],
            'vehicule' => ['nullable', 'string', 'max:60', Rule::requiredIf(fn () => $request->input('role') === 'livreur')],
            'plateforme' => ['nullable', 'string', Rule::in(['android', 'ios', 'web'])],
            'nom_appareil' => ['nullable', 'string', 'max:120'],
            'jeton_push' => ['nullable', 'string', 'max:512'],
        ]);

        $result = $this->auth->verifyOtp($data['telephone'], $data['code'], $data);
        $user = $result['utilisateur'];

        if (! empty($data['nom'])) {
            $user->nom = $data['nom'];
        }
        if (! empty($data['prenom'])) {
            $user->prenom = $data['prenom'];
        }
        $user->save();

        $role = Role::query()->where('code', $data['role'])->firstOrFail();
        $user->roles()->syncWithoutDetaching([$role->id]);

        if ($data['role'] === 'livreur' && ! $user->livreur) {
            Livreur::query()->create([
                'utilisateur_id' => $user->id,
                'vehicule' => $data['vehicule'] ?? null,
                'statut_validation' => 'en_attente',
            ]);
        }

        return response()->json([
            'access_token' => $result['access_token'],
            'refresh_token' => $result['refresh_token'],
            'token_type' => 'Bearer',
            'expires_in' => AuthService::ACCESS_TOKEN_MINUTES * 60,
            'utilisateur' => $this->userPayload($user->fresh()),
        ]);
    }

    /** POST /api/v1/auth/refresh — rotation du refresh token (RF-CPT-09). */
    public function refresh(Request $request): JsonResponse
    {
        $data = $request->validate([
            'refresh_token' => ['required', 'string'],
        ]);

        $result = $this->auth->refresh($data['refresh_token']);

        return response()->json([
            'access_token' => $result['access_token'],
            'refresh_token' => $result['refresh_token'],
            'token_type' => 'Bearer',
            'expires_in' => AuthService::ACCESS_TOKEN_MINUTES * 60,
            'utilisateur' => $this->userPayload($result['utilisateur']),
        ]);
    }

    /** POST /api/v1/auth/logout — révocation de la session. */
    public function logout(Request $request): JsonResponse
    {
        $data = $request->validate([
            'refresh_token' => ['required', 'string'],
        ]);

        $this->auth->logout($data['refresh_token']);

        return response()->json(['message' => 'Déconnecté.']);
    }

    /** GET /api/v1/me — profil courant. */
    public function me(Request $request): JsonResponse
    {
        return response()->json(['utilisateur' => $this->userPayload($request->user())]);
    }

    /** @return array<string, mixed> */
    private function userPayload($utilisateur): array
    {
        return [
            'id' => $utilisateur->id,
            'telephone' => $utilisateur->telephone,
            'nom' => $utilisateur->nom,
            'prenom' => $utilisateur->prenom,
            'email' => $utilisateur->email,
            'statut' => $utilisateur->statut,
            'roles' => $utilisateur->roles->pluck('code'),
        ];
    }
}
