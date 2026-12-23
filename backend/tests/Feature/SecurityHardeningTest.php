<?php

namespace Tests\Feature;

use App\Models\Utilisateur;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Tests de non-régression sécurité : en-têtes, CORS, reset mot de passe,
 * contrôle d'accès admin, uploads, limitation de débit.
 */
class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function user(array $attrs = []): Utilisateur
    {
        return Utilisateur::query()->create(array_merge([
            'email' => 'secu@exemple.com',
            'password' => Hash::make('motdepasse123'),
            'statut' => 'actif',
        ], $attrs));
    }

    // --- En-têtes de sécurité ---

    public function test_entetes_securite_sur_reponse_api(): void
    {
        $res = $this->getJson('/api/v1/app-config')->assertOk();

        $res->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $csp = $res->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
    }

    // --- CORS ---

    public function test_cors_origine_autorisee(): void
    {
        $res = $this->withHeaders(['Origin' => 'http://localhost:7357'])
            ->getJson('/api/v1/app-config')
            ->assertOk();

        $this->assertSame('http://localhost:7357', $res->headers->get('Access-Control-Allow-Origin'));
    }

    public function test_cors_origine_non_autorisee_rejetee(): void
    {
        $res = $this->withHeaders(['Origin' => 'https://evil.example.com'])
            ->getJson('/api/v1/app-config')
            ->assertOk();

        $acao = $res->headers->get('Access-Control-Allow-Origin');
        $this->assertTrue($acao === null || $acao !== 'https://evil.example.com');
    }

    // --- Réinitialisation de mot de passe ---

    public function test_forgot_password_reponse_genérique(): void
    {
        $this->user();

        // Compte existant et inexistant → même réponse (pas d'énumération).
        $this->postJson('/api/v1/auth/password/forgot', ['email' => 'secu@exemple.com'])
            ->assertOk()
            ->assertJsonPath('message', fn ($m) => is_string($m));
        $this->postJson('/api/v1/auth/password/forgot', ['email' => 'inconnu@exemple.com'])
            ->assertOk();

        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'secu@exemple.com']);
        // Le jeton est stocké haché, jamais en clair.
        $token = DB::table('password_reset_tokens')->where('email', 'secu@exemple.com')->value('token');
        $this->assertSame(64, strlen($token));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
    }

    public function test_reset_password_avec_code_valide(): void
    {
        $user = $this->user();
        $user->createToken('test')->plainTextToken;

        $code = 'ABC123XYZ9';
        DB::table('password_reset_tokens')->insert([
            'email' => 'secu@exemple.com',
            'token' => hash('sha256', $code),
            'expire_le' => now()->addMinutes(30),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->postJson('/api/v1/auth/password/reset', [
            'email' => 'secu@exemple.com',
            'code' => $code,
            'password' => 'nouveau-mdp-2026',
            'password_confirmation' => 'nouveau-mdp-2026',
        ])->assertOk();

        $this->assertTrue(Hash::check('nouveau-mdp-2026', $user->fresh()->password));
        // Usage unique : le jeton est marqué utilisé.
        $this->assertNotNull(DB::table('password_reset_tokens')->where('email', 'secu@exemple.com')->value('utilise_le'));
        // Sessions révoquées : jetons Sanctum supprimés.
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_reset_password_code_invalide_ou_expire(): void
    {
        $this->user();

        DB::table('password_reset_tokens')->insert([
            'email' => 'secu@exemple.com',
            'token' => hash('sha256', 'BONCODE123'),
            'expire_le' => now()->subMinute(), // expiré
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->postJson('/api/v1/auth/password/reset', [
            'email' => 'secu@exemple.com',
            'code' => 'BONCODE123',
            'password' => 'nouveau-mdp-2026',
            'password_confirmation' => 'nouveau-mdp-2026',
        ])->assertUnprocessable();

        $this->assertTrue(Hash::check('motdepasse123', Utilisateur::first()->password));
    }

    public function test_reset_password_usage_unique(): void
    {
        $this->user();

        DB::table('password_reset_tokens')->insert([
            'email' => 'secu@exemple.com',
            'token' => hash('sha256', 'REUSECODE1'),
            'expire_le' => now()->addMinutes(30),
            'utilise_le' => now(), // déjà utilisé
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->postJson('/api/v1/auth/password/reset', [
            'email' => 'secu@exemple.com',
            'code' => 'REUSECODE1',
            'password' => 'nouveau-mdp-2026',
            'password_confirmation' => 'nouveau-mdp-2026',
        ])->assertUnprocessable();
    }

    // --- Contrôle d'accès ---

    public function test_route_admin_interdite_sans_role(): void
    {
        $user = $this->user();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/admin/dashboard')->assertForbidden();
        $this->getJson('/api/v1/admin/users')->assertForbidden();
    }

    public function test_route_admin_interdite_anonyme(): void
    {
        $this->getJson('/api/v1/admin/dashboard')->assertUnauthorized();
    }

    // --- Uploads ---

    public function test_upload_refuse_fichier_non_image(): void
    {
        $user = $this->user();
        Sanctum::actingAs($user);

        // Fichier texte déguisé en image.
        $fake = UploadedFile::fake()->createWithContent('shell.jpg', '<?php echo "pwn";');

        $this->postJson('/api/v1/uploads', ['fichier' => $fake])
            ->assertUnprocessable();
    }

    public function test_upload_refuse_extension_interdite(): void
    {
        $user = $this->user();
        Sanctum::actingAs($user);

        $fake = UploadedFile::fake()->create('payload.php', 10, 'application/x-php');

        $this->postJson('/api/v1/uploads', ['fichier' => $fake])
            ->assertUnprocessable();
    }

    // --- Limitation de débit ---

    public function test_login_limite_de_debit(): void
    {
        $this->user();

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'secu@exemple.com',
                'password' => 'mauvais-mdp',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/login', [
            'email' => 'secu@exemple.com',
            'password' => 'mauvais-mdp',
        ])->assertStatus(429);
    }
}
