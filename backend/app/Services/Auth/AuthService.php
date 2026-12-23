<?php

namespace App\Services\Auth;

use App\Models\Appareil;
use App\Models\CodeOtp;
use App\Models\Role;
use App\Models\SessionAppareil;
use App\Models\Utilisateur;
use App\Services\Notifications\SmsGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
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

    public const PASSWORD_RESET_TTL_MINUTES = 30;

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
     * Inscription email + mot de passe (remplace le flux OTP).
     * Le téléphone reste optionnel pour la livraison SMS.
     */
    public function registerByEmail(array $data, array $device = []): array
    {
        return DB::transaction(function () use ($data, $device): array {
            $utilisateur = Utilisateur::query()->create([
                'email' => strtolower(trim($data['email'])),
                'password' => Hash::make($data['password']),
                'nom' => $data['nom'] ?? null,
                'prenom' => $data['prenom'] ?? null,
                'telephone' => $data['telephone'] ?? null,
                'statut' => 'actif',
            ]);

            $role = Role::query()->where('code', 'client')->first();
            if ($role) {
                $utilisateur->roles()->syncWithoutDetaching([$role->id]);
            }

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

    /** Connexion email + mot de passe. */
    public function loginByEmail(string $email, string $password, array $device = []): array
    {
        $utilisateur = Utilisateur::query()->whereRaw('lower(email) = ?', [strtolower(trim($email))])->first();

        if (! $utilisateur || ! $utilisateur->password || ! Hash::check($password, $utilisateur->password)) {
            // Journalise l'échec sans exposer le mot de passe ni l'e-mail en clair.
            Log::warning('security.login_failed', [
                'email_hash' => hash('sha256', strtolower(trim($email))),
                'compte_existe' => (bool) $utilisateur,
            ]);
            throw ValidationException::withMessages(['email' => 'Identifiants incorrects.']);
        }
        if ($utilisateur->supprime_le !== null) {
            throw ValidationException::withMessages(['email' => 'Ce compte a été supprimé.']);
        }
        if ($utilisateur->statut !== 'actif') {
            $utilisateur->update(['statut' => 'actif']);
        }

        $appareil = $this->resolveAppareil($utilisateur, $device);
        $tokens = $this->issueTokens($utilisateur, $appareil);

        return [
            'utilisateur' => $utilisateur,
            'access_token' => $tokens['access_token'],
            'refresh_token' => $tokens['refresh_token'],
        ];
    }

    /**
     * Demande de réinitialisation : jeton aléatoire stocké haché SHA-256,
     * valable 30 min, usage unique. Réponse identique que le compte existe
     * ou non (pas d'énumération d'e-mails).
     */
    public function requestPasswordReset(string $email): void
    {
        $email = strtolower(trim($email));
        $utilisateur = Utilisateur::query()->whereRaw('lower(email) = ?', [$email])->first();

        if (! $utilisateur) {
            return;
        }

        $code = strtoupper(Str::random(10));

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'token' => hash('sha256', $code),
                'expire_le' => now()->addMinutes(self::PASSWORD_RESET_TTL_MINUTES),
                'utilise_le' => null,
                'updated_at' => now(),
                'created_at' => now(),
            ],
        );

        Mail::raw(
            "Votre code de réinitialisation Pléchap : {$code}\n\n"
            .'Ce code est valable '.self::PASSWORD_RESET_TTL_MINUTES." minutes et ne peut être utilisé qu'une fois.\n"
            ."Si vous n'êtes pas à l'origine de cette demande, ignorez cet e-mail.",
            fn ($message) => $message->to($email)->subject('Réinitialisation de votre mot de passe Pléchap'),
        );

        Log::info('password_reset.requested', ['utilisateur_id' => $utilisateur->id]);
    }

    /**
     * Réinitialisation : vérifie le jeton (hash, expiration, usage unique),
     * change le mot de passe et révoque toutes les sessions actives.
     */
    public function resetPassword(string $email, string $code, string $password): void
    {
        $email = strtolower(trim($email));

        $row = DB::table('password_reset_tokens')->where('email', $email)->first();

        $invalid = ! $row
            || $row->utilise_le !== null
            || $row->expire_le === null
            || now()->greaterThan($row->expire_le)
            || ! hash_equals($row->token, hash('sha256', trim($code)));

        if ($invalid) {
            Log::warning('password_reset.failed', ['email' => $email]);
            throw ValidationException::withMessages(['code' => 'Code invalide ou expiré.']);
        }

        $utilisateur = Utilisateur::query()->whereRaw('lower(email) = ?', [$email])->firstOrFail();

        DB::transaction(function () use ($utilisateur, $email, $password): void {
            $utilisateur->update(['password' => Hash::make($password)]);

            DB::table('password_reset_tokens')
                ->where('email', $email)
                ->update(['utilise_le' => now()]);

            // Révoque jetons d'accès et sessions de renouvellement.
            $utilisateur->tokens()->delete();
            SessionAppareil::query()
                ->where('utilisateur_id', $utilisateur->id)
                ->where('revoquee', false)
                ->update(['revoquee' => true]);
        });

        Log::info('password_reset.completed', ['utilisateur_id' => $utilisateur->id]);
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
