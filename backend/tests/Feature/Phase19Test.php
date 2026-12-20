<?php

namespace Tests\Feature;

use App\Models\Boutique;
use App\Models\Commande;
use App\Models\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase19Test extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_stats_share_boutique(): void
    {
        $proprio = Utilisateur::query()->create(['telephone' => '+22890000101']);
        $boutique = Boutique::query()->create([
            'nom' => 'Dash', 'slug' => 'dash-test', 'statut' => 'active',
            'utilisateur_id' => $proprio->id, 'adresse_retrait' => 'Lomé',
        ]);
        Commande::query()->create([
            'numero' => 'CMD-D1', 'total' => 12000, 'frais_livraison' => 1000,
            'mode_paiement' => 'a_la_livraison', 'statut' => 'confirmee',
            'utilisateur_id' => $proprio->id, 'boutique_id' => $boutique->id,
        ]);

        Sanctum::actingAs($proprio);
        $this->getJson('/api/v1/shops/'.$boutique->id.'/dashboard')->assertOk()
            ->assertJsonPath('commandes_aujourdhui', 1)
            ->assertJsonPath('ca_aujourdhui', 12000);

        $this->getJson('/api/v1/shops/'.$boutique->id.'/stats?jours=7')->assertOk()
            ->assertJsonStructure(['periode_jours', 'par_jour', 'top_articles']);

        $share = $this->getJson('/api/v1/shops/'.$boutique->id.'/share')->assertOk();
        $this->assertStringContainsString('dash-test', $share->json('lien'));

        $etranger = Utilisateur::query()->create(['telephone' => '+22890000102']);
        Sanctum::actingAs($etranger);
        $this->getJson('/api/v1/shops/'.$boutique->id.'/dashboard')->assertForbidden();
    }
}
