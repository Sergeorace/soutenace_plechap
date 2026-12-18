<?php

namespace App\Services\Auth;

use App\Models\Appareil;
use App\Models\CodeOtp;
use App\Models\SessionAppareil;
use App\Models\Utilisateur;
use App\Services\Notifications\SmsGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Authentification OTP : demande de code, vérification, émission et
 * rotation des jetons (accès 15 min, renouvellement rotatif).
 */
class AuthService
{
    public const ACCESS_TOKEN_MINUTES = 15;

    public const REFRESH_TOKEN_DAYS = 30;

    public const OTP_TTL_MINUTES = 10;

    public const OTP_MAX_ATTEMPTS = 5;

    public function __construct(private readonly SmsGateway $sms) {}

    /**
     * Demande un code OTP pour un numéro de téléphone.
     * Retourne le code en clair UNIQUEMENT pour le simulateur de dev.
     */
    public function requestOtp(string $telephone): string
    {
        $code = (string) random_int(100000, 999999);

        CodeOtp::query()->where('telephone', $telephone)->delete();

        CodeOtp::query()->create([
            'telephone' => $telephone,
            'code_hache' => Hash::make($code),
            'expire_le' => now()->addMinutes(self::OTP_TTL_MINUTES),
            'essais' => 0,
        ]);

        $this->sms->sendOtp($telephone, $code);

        return $code;
    }

    /**
     * Vérifie le code et connecte (ou crée) l'utilisateur.
     *
     * @param  array{plateforme?: string, nom_appareil?: string, jeton_push?: string, role?: string}  $device
     * @return array{utilisateur: Utilisateur, access_token: string, refresh_token: string, appareil: Appareil}
     */
    public function verifyOtp(string $telephone, string $code, array $device = []): array
    {
        $otp = CodeOtp::query()
            ->where('telephone', $telephone)
            ->latest('cree_le')
            ->first();

        if (! $otp || $otp->expire_le->isPast()) {
            throw ValidationException::withMessages(['code' => 'Code invalide ou expiré.']);
        }
        if ($otp->essais >= self::OTP_MAX_ATTEMPTS) {
            throw ValidationException::withMessages(['code' => 'Trop de tentatives. Demandez un nouveau code.']);
        }
        if (! Hash::check($code, $otp->code_hache)) {
            $otp->increment('essais');
            throw ValidationException::withMessages(['code' => 'Code incorrect.']);
        }

        return DB::transaction(function () use ($otp, $telephone, $device): array {
            $otp->delete();

            $utilisateur = $this->resolveUtilisateur($telephone);
            $appareil = $this->resolveAppareil($utilisateur, $device);

            $tokens = $this->issueTokens($utilisateur, $appareil);

            return [
                'utilisateur' => $utilisateur,
                'access_token' => $tokens['access_token'],
                'refresh_token' => $tokens['refresh_token'],
                'appareil' => $appareil,
            ];
        });
    }

    /**
     * Renouvelle la paire de jetons (rotation : l'ancien refresh est révoqué).
     *
     * @return array{utilisateur: Utilisateur, access_token: string, refresh_token: string}
     */
    public function refresh(string $refreshToken): array
    {
        $hash = $this->hashToken($refreshToken);

        $session = SessionAppareil::query()
            ->where('jeton_renouv_hache', $hash)
            ->where('revoquee', false)
            ->where('expire_le', '>', now())
            ->with('appareil.utilisateur')
            ->first();

        if (! $session || ! $session->appareil?->utilisateur) {
            throw ValidationException::withMessages(['refresh_token' => 'Session expirée, reconnectez-vous.']);
        }

        return DB::transaction(function () use ($session): array {
            $session->update(['revoquee' => true]);

            $tokens = $this->issueTokens($session->appareil->utilisateur, $session->appareil);

            return [
                'utilisateur' => $session->appareil->utilisateur,
                'access_token' => $tokens['access_token'],
                'refresh_token' => $tokens['refresh_token'],
            ];
        });
    }

    /** Révoque la session correspondant au refresh token. */
    public function logout(string $refreshToken): void
    {
        SessionAppareil::query()
            ->where('jeton_renouv_hache', $this->hashToken($refreshToken))
            ->update(['revoquee' => true]);
    }

    private function resolveUtilisateur(string $telephone): Utilisateur
    {
        $utilisateur = Utilisateur::query()->where('telephone', $telephone)->first();
        if ($utilisateur) {
            if ($utilisateur->supprime_le !== null) {
                throw ValidationException::withMessages(['telephone' => 'Ce compte a été supprimé.']);
            }
            if ($utilisateur->statut !== 'actif') {
                $utilisateur->update(['statut' => 'actif']);
            }

            return $utilisateur;
        }

        return Utilisateur::query()->create([
            'telephone' => $telephone,
            'statut' => 'actif',
        ]);
    }

    private function resolveAppareil(Utilisateur $utilisateur, array $device): Appareil
    {
        if (empty($device['plateforme'])) {
            return Appareil::query()->create([
                'utilisateur_id' => $utilisateur->id,
                'plateforme' => 'inconnu',
                'jeton_push' => $device['jeton_push'] ?? null,
                'nom_appareil' => $device['nom_appareil'] ?? null,
            ]);
        }

        return Appareil::query()->updateOrCreate(
            [
                'utilisateur_id' => $utilisateur->id,
                'plateforme' => $device['plateforme'],
                'nom_appareil' => $device['nom_appareil'] ?? null,
            ],
            [
                'jeton_push' => $device['jeton_push'] ?? null,
                'vu_le' => now(),
            ],
        );
    }

    /** @return array{access_token: string, refresh_token: string} */
    private function issueTokens(Utilisateur $utilisateur, Appareil $appareil): array
    {
        $refreshToken = Str::random(80);

        SessionAppareil::query()->create([
            'jeton_renouv_hache' => $this->hashToken($refreshToken),
            'expire_le' => now()->addDays(self::REFRESH_TOKEN_DAYS),
            'revoquee' => false,
            'appareil_id' => $appareil->id,
            'utilisateur_id' => $utilisateur->id,
        ]);

        $accessToken = $utilisateur->createToken(
            'plechap-app',
            ['*'],
            now()->addMinutes(self::ACCESS_TOKEN_MINUTES),
        )->plainTextToken;

        return [
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
        ];
    }

    private function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }
}
