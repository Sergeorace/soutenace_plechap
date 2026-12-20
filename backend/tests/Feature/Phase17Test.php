<?php

namespace Tests\Feature;

use App\Models\Appareil;
use App\Models\DisponibiliteLivreur;
use App\Models\Livreur;
use App\Models\Role;
use App\Models\Utilisateur;
use App\Services\Auth\AuthService;
use Database\Seeders\ModeleMessageSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase17Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(ModeleMessageSeeder::class);
    }

    private function utilisateur(array $attrs = []): Utilisateur
    {
        return Utilisateur::query()->create(array_merge(
            ['telephone' => '+2289'.fake()->unique()->numerify('#######')],
            $attrs
        ));
    }

    public function test_vitrine_couriers_ne_liste_que_les_consentants_disponibles(): void
    {
        $visible = Livreur::query()->create([
            'utilisateur_id' => $this->utilisateur(['prenom' => 'Kossi', 'nom' => 'A'])->id,
            'vehicule' => 'Moto', 'statut_validation' => 'valide', 'visible_vitrine' => true,
        ]);
        DisponibiliteLivreur::query()->create(['livreur_id' => $visible->id, 'etat' => 'disponible', 'depuis' => now()]);

        // Non visible / non validé / indisponible → exclus.
        $cache = Livreur::query()->create([
            'utilisateur_id' => $this->utilisateur()->id,
            'vehicule' => 'Voiture', 'statut_validation' => 'valide', 'visible_vitrine' => false,
        ]);
        DisponibiliteLivreur::query()->create(['livreur_id' => $cache->id, 'etat' => 'disponible', 'depuis' => now()]);

        $reponse = $this->getJson('/api/v1/vitrine/couriers')->assertOk();
        $ids = collect($reponse->json('livreurs'))->pluck('id');
        $this->assertTrue($ids->contains($visible->id));
        $this->assertFalse($ids->contains($cache->id));

        // Jamais de téléphone ni de position exacte (RF-VIT-07).
        $item = collect($reponse->json('livreurs'))->firstWhere('id', $visible->id);
        $this->assertArrayNotHasKey('telephone', $item);
        $this->assertArrayNotHasKey('position', $item);
        $this->assertSame('Kossi', $item['prenom']);
    }

    public function test_register_livreur_cree_le_dossier(): void
    {
        // OTP de dev : on simule la vérification en créant le code côté service.
        $service = app(AuthService::class);
        $code = $service->requestOtp('+22890000111');

        $reponse = $this->postJson('/api/v1/auth/register', [
            'telephone' => '+22890000111',
            'code' => $code,
            'role' => 'livreur',
            'prenom' => 'Ama',
            'nom' => 'Koffi',
            'vehicule' => 'Moto',
        ])->assertOk();

        $user = Utilisateur::query()->where('telephone', '+22890000111')->firstOrFail();
        $this->assertTrue($user->hasRole('livreur'));
        $livreur = $user->livreur;
        $this->assertNotNull($livreur);
        $this->assertSame('en_attente', $livreur->statut_validation);
        $this->assertSame('Moto', $livreur->vehicule);
        $this->assertNotEmpty($reponse->json('access_token'));
    }

    public function test_consents_et_appareils_et_suppression(): void
    {
        $user = $this->utilisateur();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/me/consents', ['type' => 'geolocalisation', 'accorde' => true])
            ->assertCreated();
        $this->getJson('/api/v1/me/consents')
            ->assertOk()
            ->assertJsonPath('consents.0.type', 'geolocalisation');

        $appareil = Appareil::query()->create([
            'utilisateur_id' => $user->id, 'plateforme' => 'android', 'nom_appareil' => 'Test',
        ]);
        $this->getJson('/api/v1/me/devices')->assertOk()->assertJsonCount(1, 'appareils');
        $this->deleteJson('/api/v1/me/devices/'.$appareil->id)->assertOk();
        $this->assertNull(Appareil::query()->find($appareil->id));

        $this->postJson('/api/v1/me/active-role', ['role' => 'client'])->assertUnprocessable();
        $role = Role::query()->where('code', 'client')->first() ?? Role::query()->create(['code' => 'client', 'libelle' => 'Client']);
        $user->roles()->syncWithoutDetaching([$role->id]);
        $this->postJson('/api/v1/me/active-role', ['role' => 'client'])->assertOk();

        $this->deleteJson('/api/v1/me')->assertOk();
        $user->refresh();
        $this->assertSame('desactive', $user->statut);
        $this->assertStringStartsWith('del-', $user->telephone);
    }
}
