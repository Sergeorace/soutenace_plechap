<?php

namespace Tests\Feature;

use App\Models\Boutique;
use App\Models\EmployeBoutique;
use App\Models\Livreur;
use App\Models\Utilisateur;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase13Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function utilisateur(): Utilisateur
    {
        return Utilisateur::query()->create(['telephone' => '+2289'.fake()->unique()->numerify('#######')]);
    }

    private function boutique(): array
    {
        $proprio = $this->utilisateur();
        $boutique = Boutique::query()->create([
            'nom' => 'B13', 'slug' => 'b13-'.fake()->unique()->numberBetween(1, 99999),
            'statut' => 'active', 'utilisateur_id' => $proprio->id, 'adresse_retrait' => 'Lomé',
        ]);

        return [$proprio, $boutique];
    }

    // --- RF-BOU-04 / RF-PAI-03 : paramètres boutique ---

    public function test_shop_settings_upsert_et_permissions(): void
    {
        [$proprio, $boutique] = $this->boutique();
        Sanctum::actingAs($proprio);

        $this->patchJson("/api/v1/shops/{$boutique->id}/settings", [
            'payeur_frais' => 'boutique',
            'seuil_livraison_offerte' => 25000,
            'moyens_paiement' => ['especes', 'mobile_money'],
        ])->assertOk()->assertJsonPath('parametres.payeur_frais', 'boutique')
            ->assertJsonPath('parametres.seuil_livraison_offerte', 25000);

        // Mise à jour partielle.
        $this->patchJson("/api/v1/shops/{$boutique->id}/settings", [
            'payeur_frais' => 'client',
        ])->assertOk()->assertJsonPath('parametres.payeur_frais', 'client');

        // Le payload boutique expose les paramètres (propriétaire).
        $this->getJson("/api/v1/shops/{$boutique->id}")->assertOk()
            ->assertJsonPath('boutique.parametres.payeur_frais', 'client');

        // Un tiers ne peut pas modifier.
        Sanctum::actingAs($this->utilisateur());
        $this->patchJson("/api/v1/shops/{$boutique->id}/settings", ['payeur_frais' => 'boutique'])
            ->assertForbidden();
    }

    // --- RF-CPT-06 : employés boutique ---

    public function test_employes_crud(): void
    {
        [$proprio, $boutique] = $this->boutique();
        $employeUser = $this->utilisateur();
        Sanctum::actingAs($proprio);

        $res = $this->postJson("/api/v1/shops/{$boutique->id}/employees", [
            'telephone' => $employeUser->telephone,
            'droits' => ['commandes', 'articles'],
        ])->assertCreated();
        $employeId = $res->json('employe.id');

        $this->getJson("/api/v1/shops/{$boutique->id}/employees")->assertOk()
            ->assertJsonPath('employes.0.utilisateur.telephone', $employeUser->telephone);

        // Mise à jour des droits + désactivation.
        $this->patchJson("/api/v1/shops/{$boutique->id}/employees/{$employeId}", [
            'droits' => ['commandes'], 'actif' => false,
        ])->assertOk()->assertJsonPath('employe.actif', false);

        $this->deleteJson("/api/v1/shops/{$boutique->id}/employees/{$employeId}")->assertOk();
        $this->assertFalse(EmployeBoutique::query()->findOrFail($employeId)->actif);

        // Un employé ne peut pas gérer les employés.
        $this->assertDatabaseHas('employe_boutique', ['id' => $employeId]);
        Sanctum::actingAs($employeUser);
        EmployeBoutique::query()->where('id', $employeId)->update(['actif' => true]);
        $this->getJson("/api/v1/shops/{$boutique->id}/employees")->assertForbidden();
    }

    // --- RF-BOU-09 : livreurs privés ---

    public function test_livreurs_prives_boutique(): void
    {
        [$proprio, $boutique] = $this->boutique();
        [$autreProprio, $autreBoutique] = $this->boutique();
        $livreurUser = $this->utilisateur();
        $livreur = Livreur::query()->create([
            'utilisateur_id' => $livreurUser->id, 'statut_validation' => 'valide',
        ]);
        Sanctum::actingAs($proprio);

        $this->postJson("/api/v1/shops/{$boutique->id}/couriers", [
            'livreur_id' => $livreur->id,
        ])->assertCreated()->assertJsonPath('livreur.boutique_id', $boutique->id);

        $this->getJson("/api/v1/shops/{$boutique->id}/couriers")->assertOk()
            ->assertJsonPath('livreurs.0.id', $livreur->id);

        // Un livreur déjà rattaché à une autre boutique est refusé.
        Sanctum::actingAs($autreProprio);
        $this->postJson("/api/v1/shops/{$autreBoutique->id}/couriers", [
            'livreur_id' => $livreur->id,
        ])->assertUnprocessable();
        Sanctum::actingAs($proprio);

        // Détachement.
        $this->deleteJson("/api/v1/shops/{$boutique->id}/couriers/{$livreur->id}")->assertOk();
        $this->assertNull($livreur->fresh()->boutique_id);

        // Seul le propriétaire gère.
        Sanctum::actingAs($autreProprio);
        $this->postJson("/api/v1/shops/{$boutique->id}/couriers", ['livreur_id' => $livreur->id])
            ->assertForbidden();
    }

    // --- RF-CPT-11 : changement de téléphone ---

    public function test_changement_telephone_otp(): void
    {
        $user = $this->utilisateur();
        Sanctum::actingAs($user);

        $nouveau = '+2289'.fake()->unique()->numerify('#######');
        $code = $this->postJson('/api/v1/auth/otp/request', ['telephone' => $nouveau])->json('dev_code');
        $this->assertNotNull($code);

        $this->postJson('/api/v1/me/phone/change', [
            'telephone' => $nouveau, 'code' => $code,
        ])->assertOk()->assertJsonPath('utilisateur.telephone', $nouveau);
        $this->assertSame($nouveau, $user->fresh()->telephone);

        // Mauvais code → 422.
        $autre = '+2289'.fake()->unique()->numerify('#######');
        $this->postJson('/api/v1/auth/otp/request', ['telephone' => $autre]);
        $this->postJson('/api/v1/me/phone/change', [
            'telephone' => $autre, 'code' => '000000',
        ])->assertUnprocessable();
    }

    // --- RF-CPT-10 : PIN ---

    public function test_pin_set_verify_delete(): void
    {
        $user = $this->utilisateur();
        Sanctum::actingAs($user);

        // PIN trop court refusé.
        $this->putJson('/api/v1/me/pin', ['pin' => '12'])->assertUnprocessable();

        $this->putJson('/api/v1/me/pin', ['pin' => '123456'])->assertOk()
            ->assertJsonPath('pin_defini', true);

        $this->postJson('/api/v1/me/pin/verify', ['pin' => '123456'])->assertOk()
            ->assertJsonPath('valide', true);
        $this->postJson('/api/v1/me/pin/verify', ['pin' => '000000'])->assertUnprocessable();

        // Le hash n'est jamais exposé.
        $this->getJson('/api/v1/me')->assertOk()
            ->assertJsonMissingPath('utilisateur.pin_hache');

        $this->deleteJson('/api/v1/me/pin')->assertOk();
        $this->postJson('/api/v1/me/pin/verify', ['pin' => '123456'])->assertUnprocessable();
    }
}
