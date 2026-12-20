<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Avis;
use App\Models\Boutique;
use App\Models\Categorie;
use App\Models\CodePromo;
use App\Models\Commande;
use App\Models\LignePanier;
use App\Models\Livraison;
use App\Models\Panier;
use App\Models\Role;
use App\Models\Utilisateur;
use Database\Seeders\OffreAbonnementSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase20Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(OffreAbonnementSeeder::class);
    }

    private function user(): Utilisateur
    {
        return Utilisateur::query()->create(['telephone' => '+22890002'.fake()->unique()->numerify('##')]);
    }

    private function boutique(): Boutique
    {
        return Boutique::query()->create([
            'nom' => 'B20', 'slug' => 'b20-'.fake()->unique()->numberBetween(1, 99999),
            'statut' => 'active', 'utilisateur_id' => $this->user()->id, 'adresse_retrait' => 'Lomé',
        ]);
    }

    public function test_favoris_et_code_promo(): void
    {
        $user = $this->user();
        $article = Article::query()->create([
            'boutique_id' => $this->boutique()->id, 'titre' => 'A', 'prix' => 10000,
            'devise' => 'XOF', 'etat' => 'publie', 'suivi_stock' => false, 'categorie_id' => Categorie::query()->firstOrCreate(['nom' => 'Cat', 'slug' => 'cat-x'])->id,
        ]);
        $panier = Panier::query()->create(['utilisateur_id' => $user->id, 'jeton_invite' => 'guest-'.uniqid()]);
        LignePanier::query()->create([
            'panier_id' => $panier->id, 'article_id' => $article->id, 'quantite' => 2,
        ]);
        CodePromo::query()->create([
            'code' => 'PROMO10', 'type' => 'pourcentage', 'valeur' => 10,
            'devise' => 'XOF', 'actif' => true, 'utilisations' => 0,
        ]);

        Sanctum::actingAs($user);
        $this->postJson('/api/v1/favorites', ['article_id' => $article->id])->assertCreated();
        $this->getJson('/api/v1/favorites')->assertOk()->assertJsonCount(1, 'favoris');

        $this->postJson('/api/v1/cart/promo', ['code' => 'PROMO10'])
            ->assertOk()->assertJsonPath('remise', 2000)->assertJsonPath('total_apres_remise', 18000);
        $this->postJson('/api/v1/cart/promo', ['code' => 'INCONNU'])->assertUnprocessable();
    }

    public function test_acompte_credits_reponse_avis(): void
    {
        $proprio = $this->user();
        $client = $this->user();
        $boutique = Boutique::query()->create([
            'nom' => 'B', 'slug' => 'b-acompte', 'statut' => 'active',
            'utilisateur_id' => $proprio->id, 'adresse_retrait' => 'Lomé',
        ]);
        $commande = Commande::query()->create([
            'numero' => 'CMD-A1', 'total' => 20000, 'frais_livraison' => 1000,
            'mode_paiement' => 'mobile_money', 'statut' => 'confirmee',
            'utilisateur_id' => $client->id, 'boutique_id' => $boutique->id,
        ]);
        $avis = Avis::query()->create([
            'note' => 5, 'commentaire' => 'Super', 'cible_type' => 'boutique',
            'cible_id' => $boutique->id, 'utilisateur_id' => $client->id,
            'statut' => 'publie',
        ]);

        Sanctum::actingAs($client);
        $this->postJson('/api/v1/orders/'.$commande->id.'/acompte', ['montant' => 5000])->assertOk();
        $this->assertSame(5000.0, (float) $commande->fresh()->montant_acompte);

        Sanctum::actingAs($proprio);
        $this->postJson('/api/v1/avis/'.$avis->id.'/reply', ['reponse' => 'Merci !'])->assertOk();
        $this->assertSame('Merci !', $avis->fresh()->reponse);
        $this->getJson('/api/v1/wallet/credits')->assertOk();
    }

    public function test_livraison_label_courier_messages(): void
    {
        $client = $this->user();
        $proprio = $this->user();
        $boutique = Boutique::query()->create([
            'nom' => 'B', 'slug' => 'b-liv', 'statut' => 'active',
            'utilisateur_id' => $proprio->id, 'adresse_retrait' => 'Lomé',
        ]);
        $commande = Commande::query()->create([
            'numero' => 'CMD-L1', 'total' => 9000, 'frais_livraison' => 1000,
            'mode_paiement' => 'a_la_livraison', 'statut' => 'en_livraison',
            'utilisateur_id' => $client->id, 'boutique_id' => $boutique->id,
        ]);
        $livraison = Livraison::query()->create([
            'numero_suivi' => 'PL-TEST-1', 'statut' => 'en_cours_livraison',
            'commande_id' => $commande->id, 'creee_par_id' => $proprio->id,
        ]);

        Sanctum::actingAs($client);
        $this->getJson('/api/v1/deliveries/'.$livraison->id.'/label')->assertOk()
            ->assertJsonPath('numero_suivi', 'PL-TEST-1');
        $this->postJson('/api/v1/deliveries/'.$livraison->id.'/messages', ['contenu' => 'Bonjour'])->assertCreated();
        $this->getJson('/api/v1/deliveries/'.$livraison->id.'/messages')->assertOk()->assertJsonCount(1, 'messages');

        $etranger = $this->user();
        Sanctum::actingAs($etranger);
        $this->getJson('/api/v1/deliveries/'.$livraison->id.'/label')->assertForbidden();
    }

    public function test_from_share_simulate_promo_codes_import(): void
    {
        $user = $this->user();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/addresses/from-share', ['texte' => 'https://maps.google.com/?q=6.1725,1.2314'])
            ->assertCreated()->assertJsonPath('adresse.latitude', 6.1725);
        $this->postJson('/api/v1/addresses/from-share', ['texte' => 'pas de coords'])->assertUnprocessable();

        $this->getJson('/api/v1/subscription/simulate?profil=commercant&ca_mensuel=100000')
            ->assertOk()->assertJsonStructure(['simulation' => ['economie']]);
        $this->patchJson('/api/v1/subscription/payment-source', ['source' => 'gains_livreur'])->assertOk();
    }

    public function test_admin_promo_codes_et_interdiction_client(): void
    {
        $admin = $this->user();
        $role = Role::query()->where('code', 'administrateur')->firstOrFail();
        $admin->roles()->syncWithoutDetaching([$role->id]);
        Sanctum::actingAs($admin);

        $this->postJson('/api/v1/admin/promo-codes', [
            'code' => 'LANCEMENT', 'type' => 'montant_fixe', 'valeur' => 500, 'devise' => 'XOF',
        ])->assertCreated();
        $this->getJson('/api/v1/admin/promo-codes')->assertOk()->assertJsonCount(1, 'codes_promo');

        Sanctum::actingAs($this->user());
        $this->getJson('/api/v1/admin/promo-codes')->assertForbidden();
    }
}
