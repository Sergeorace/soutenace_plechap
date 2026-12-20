<?php

namespace Tests\Feature;

use App\Models\AppConfig;
use App\Models\Livreur;
use App\Models\Role;
use App\Models\Utilisateur;
use App\Models\Zone;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase18Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function admin(): Utilisateur
    {
        $user = Utilisateur::query()->create(['telephone' => '+22890000'.fake()->unique()->numerify('##')]);
        $role = Role::query()->where('code', 'administrateur')->firstOrFail();
        $user->roles()->syncWithoutDetaching([$role->id]);

        return $user;
    }

    private function client(): Utilisateur
    {
        return Utilisateur::query()->create(['telephone' => '+22890000'.fake()->unique()->numerify('##')]);
    }

    public function test_admin_gere_zones_tarifs_offres_bannieres(): void
    {
        Sanctum::actingAs($this->admin());

        $zone = $this->postJson('/api/v1/admin/zones', ['nom' => 'Golfe', 'code_lieu' => 'GLF'])->assertCreated();
        $zoneId = $zone->json('zone.id');
        $this->patchJson('/api/v1/admin/zones/'.$zoneId, ['nom' => 'Golfe 1'])->assertOk();
        $this->getJson('/api/v1/admin/zones')->assertOk()->assertJsonCount(1, 'zones');

        $arrivee = Zone::query()->create(['nom' => 'Lomé Centre']);
        $tarif = $this->postJson('/api/v1/admin/tariffs', [
            'montant' => 1500, 'devise' => 'XOF', 'urgence' => 'standard',
            'zone_depart_id' => $zoneId, 'zone_arrivee_id' => $arrivee->id,
        ])->assertCreated();
        $this->patchJson('/api/v1/admin/tariffs/'.$tarif->json('tarif.id'), ['montant' => 2000])->assertOk();
        $this->getJson('/api/v1/admin/tariffs')->assertOk();

        $offre = $this->postJson('/api/v1/admin/plans', [
            'code' => 'pro_test', 'libelle' => 'Pro', 'profil' => 'commercant', 'prix_mensuel' => 5000,
        ])->assertCreated();
        $this->patchJson('/api/v1/admin/plans/'.$offre->json('offre.id'), ['active' => false])->assertOk();

        $this->postJson('/api/v1/admin/banners', ['image_url' => 'https://x/b.png', 'position' => 1])->assertCreated();
        $this->getJson('/api/v1/admin/banners')->assertOk()->assertJsonCount(1, 'bannieres');
    }

    public function test_admin_config_et_validation_livreur(): void
    {
        Sanctum::actingAs($this->admin());

        $this->patchJson('/api/v1/admin/config', ['cle' => 'maintenance.mode', 'valeur' => 'non'])->assertOk();
        $this->assertSame('non', AppConfig::query()->where('cle', 'maintenance.mode')->value('valeur'));
        $this->getJson('/api/v1/admin/config')->assertOk();

        $user = $this->client();
        $livreur = Livreur::query()->create([
            'utilisateur_id' => $user->id, 'vehicule' => 'Moto', 'statut_validation' => 'en_attente',
        ]);

        $this->getJson('/api/v1/admin/couriers')->assertOk()
            ->assertJsonFragment(['id' => $livreur->id]);
        $this->patchJson('/api/v1/admin/couriers/'.$livreur->id, ['statut_validation' => 'valide'])->assertOk();
        $this->assertSame('valide', $livreur->fresh()->statut_validation);
    }

    public function test_referentiels_interdits_au_client(): void
    {
        Sanctum::actingAs($this->client());
        $this->getJson('/api/v1/admin/zones')->assertForbidden();
        $this->patchJson('/api/v1/admin/config', ['cle' => 'x', 'valeur' => 'y'])->assertForbidden();
    }
}
