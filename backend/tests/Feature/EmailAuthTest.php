<?php

namespace Tests\Feature;

use App\Models\Utilisateur;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EmailAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_signup_cree_compte_et_renvoie_tokens(): void
    {
        $response = $this->postJson('/api/v1/auth/signup', [
            'email' => 'Test@Exemple.com',
            'password' => 'motdepasse123',
            'nom' => 'Mensah',
            'prenom' => 'Ama',
            'telephone' => '+22890000010',
            'plateforme' => 'android',
        ]);

        $response->assertCreated()
            ->assertJsonStructure([
                'access_token', 'refresh_token', 'token_type', 'expires_in',
                'utilisateur' => ['id', 'email', 'statut', 'roles'],
            ])
            ->assertJsonPath('utilisateur.email', 'test@exemple.com')
            ->assertJsonPath('utilisateur.roles.0', 'client');

        $this->assertDatabaseHas('utilisateur', ['email' => 'test@exemple.com']);
        $this->assertTrue(
            Hash::check('motdepasse123', Utilisateur::where('email', 'test@exemple.com')->first()->password)
        );
    }

    public function test_signup_email_duplique_refuse(): void
    {
        Utilisateur::query()->create(['email' => 'deja@exemple.com']);

        $this->postJson('/api/v1/auth/signup', [
            'email' => 'deja@exemple.com',
            'password' => 'motdepasse123',
        ])->assertUnprocessable();
    }

    public function test_login_identifiants_valides(): void
    {
        Utilisateur::query()->create([
            'email' => 'user@exemple.com',
            'password' => Hash::make('secret123'),
            'statut' => 'actif',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'user@exemple.com',
            'password' => 'secret123',
        ])->assertOk()->assertJsonStructure(['access_token', 'refresh_token', 'utilisateur']);
    }

    public function test_login_mauvais_mot_de_passe(): void
    {
        Utilisateur::query()->create([
            'email' => 'user@exemple.com',
            'password' => Hash::make('secret123'),
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'user@exemple.com',
            'password' => 'mauvais',
        ])->assertUnprocessable();
    }

    public function test_login_email_inconnu(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'personne@exemple.com',
            'password' => 'secret123',
        ])->assertUnprocessable();
    }
}
