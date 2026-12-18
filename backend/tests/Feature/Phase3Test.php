<?php

namespace Tests\Feature;

use App\Models\Adresse;
use App\Models\Article;
use App\Models\Boutique;
use App\Models\Categorie;
use App\Models\Commande;
use App\Models\LignePanier;
use App\Models\MouvementStock;
use App\Models\ParametreBoutique;
use App\Models\Role;
use App\Models\Utilisateur;
use App\Models\Zone;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TarifLivraisonSeeder;
use Database\Seeders\ZoneSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase3Test extends TestCase
{
    use RefreshDatabase;

    private function utilisateur(array $attrs = []): Utilisateur
    {
        return Utilisateur::query()->create(array_merge(
            ['telephone' => '+2289'.fake()->unique()->numerify('#######')],
            $attrs
        ));
    }

    private function boutiqueActive(Utilisateur $proprio, array $attrs = []): Boutique
    {
        return Boutique::query()->create(array_merge([
            'nom' => 'Boutique Test',
            'slug' => 'boutique-test-'.fake()->unique()->numberBetween(1, 99999),
            'statut' => 'active',
            'utilisateur_id' => $proprio->id,
        ], $attrs));
    }

    private function categorie(): Categorie
    {
        return Categorie::query()->create(['nom' => 'Mode', 'slug' => 'mode-'.fake()->unique()->numberBetween(1, 99999)]);
    }

    private function article(Boutique $b, Categorie $c, array $attrs = []): Article
    {
        return Article::query()->create(array_merge([
            'titre' => 'Article Test',
            'prix' => 10000,
            'etat' => 'publie',
            'categorie_id' => $c->id,
            'boutique_id' => $b->id,
        ], $attrs));
    }

    private function zonesGeo(): array
    {
        $this->seed(ZoneSeeder::class);
        $this->seed(TarifLivraisonSeeder::class);

        return [
            Zone::query()->where('code_lieu', 'centre')->firstOrFail(),
            Zone::query()->where('code_lieu', 'nord')->firstOrFail(),
        ];
    }

    // ---------- Panier invité ----------

    public function test_panier_invite_add_show_update_remove(): void
    {
        $proprio = $this->utilisateur();
        $boutique = $this->boutiqueActive($proprio);
        $article = $this->article($boutique, $this->categorie(), ['prix' => 5000]);

        $token = 'guest-'.fake()->uuid();

        $this->withHeader('X-Guest-Token', $token)
            ->postJson('/api/v1/cart/items', ['article_id' => $article->id, 'quantite' => 2])
            ->assertCreated();

        $cart = $this->withHeader('X-Guest-Token', $token)->getJson('/api/v1/cart')->assertOk();
        $this->assertSame(1, $cart->json('panier.nb_articles'));
        $this->assertSame(10000, $cart->json('panier.total'));
        $ligneId = $cart->json('panier.lignes.0.id');

        // Quantité incrémentée via ré-ajout.
        $this->withHeader('X-Guest-Token', $token)
            ->postJson('/api/v1/cart/items', ['article_id' => $article->id])
            ->assertCreated();
        $this->assertSame(3, $this->withHeader('X-Guest-Token', $token)->getJson('/api/v1/cart')->json('panier.lignes.0.quantite'));

        // Mise à jour puis suppression.
        $this->withHeader('X-Guest-Token', $token)
            ->patchJson("/api/v1/cart/items/{$ligneId}", ['quantite' => 1])->assertOk();
        $this->withHeader('X-Guest-Token', $token)
            ->deleteJson("/api/v1/cart/items/{$ligneId}")->assertOk();
        $this->assertSame(0, $this->withHeader('X-Guest-Token', $token)->getJson('/api/v1/cart')->json('panier.nb_articles'));
    }

    public function test_panier_sans_token_refuse(): void
    {
        $this->getJson('/api/v1/cart')->assertUnprocessable();
    }

    // ---------- Tunnel de commande ----------

    public function test_commande_invite_scindee_par_boutique(): void
    {
        [$centre, $nord] = $this->zonesGeo();

        $proprioA = $this->utilisateur();
        $proprioB = $this->utilisateur();
        $boutiqueA = $this->boutiqueActive($proprioA);
        $boutiqueB = $this->boutiqueActive($proprioB);
        ParametreBoutique::query()->create(['boutique_id' => $boutiqueA->id, 'zone_id' => $centre->id]);
        ParametreBoutique::query()->create(['boutique_id' => $boutiqueB->id, 'zone_id' => $centre->id]);

        $cat = $this->categorie();
        $a1 = $this->article($boutiqueA, $cat, ['prix' => 10000]);
        $a2 = $this->article($boutiqueA, $cat, ['prix' => 20000]);
        $b1 = $this->article($boutiqueB, $cat, ['prix' => 5000]);

        $token = 'guest-'.fake()->uuid();
        foreach ([[$a1->id, 1], [$a2->id, 2], [$b1->id, 1]] as [$id, $q]) {
            $this->withHeader('X-Guest-Token', $token)
                ->postJson('/api/v1/cart/items', ['article_id' => $id, 'quantite' => $q])
                ->assertCreated();
        }

        $response = $this->withHeader('X-Guest-Token', $token)
            ->postJson('/api/v1/orders', [
                'mode_paiement' => 'a_la_livraison',
                'adresse' => ['zone_id' => $nord->id, 'quartier' => 'Adidogomé'],
            ]);

        $response->assertCreated()->assertJsonCount(2, 'commandes');

        $parBoutique = collect($response->json('commandes'))->keyBy('boutique.id');
        $this->assertSame(50000, $parBoutique[$boutiqueA->id]['total']); // 10000 + 2×20000
        $this->assertSame(5000, $parBoutique[$boutiqueB->id]['total']);
        // Frais grille centre→nord standard = 2500.
        $this->assertSame(2500, $parBoutique[$boutiqueA->id]['frais_livraison']);

        // Panier soldé.
        $this->assertSame(0, $this->withHeader('X-Guest-Token', $token)->getJson('/api/v1/cart')->json('panier.nb_articles'));
        $this->assertSame(0, LignePanier::query()->count());
    }

    public function test_commande_idempotente(): void
    {
        $proprio = $this->utilisateur();
        $boutique = $this->boutiqueActive($proprio);
        $article = $this->article($boutique, $this->categorie());

        $token = 'guest-'.fake()->uuid();
        $this->withHeader('X-Guest-Token', $token)
            ->postJson('/api/v1/cart/items', ['article_id' => $article->id])->assertCreated();

        $payload = ['mode_paiement' => 'a_la_livraison', 'cle_idempotence' => 'cle-123'];
        $r1 = $this->withHeader('X-Guest-Token', $token)->postJson('/api/v1/orders', $payload)->assertCreated();
        // Le panier est vide → on recrée une ligne pour rejouer la même clé.
        $this->withHeader('X-Guest-Token', $token)
            ->postJson('/api/v1/cart/items', ['article_id' => $article->id])->assertCreated();
        $r2 = $this->withHeader('X-Guest-Token', $token)->postJson('/api/v1/orders', $payload)->assertCreated();

        $this->assertSame($r1->json('commandes.0.id'), $r2->json('commandes.0.id'));
        $this->assertSame(1, Commande::query()->count());
    }

    public function test_commande_mobile_money_doit_statut_attente_paiement(): void
    {
        $proprio = $this->utilisateur();
        $boutique = $this->boutiqueActive($proprio);
        $article = $this->article($boutique, $this->categorie());

        $token = 'guest-'.fake()->uuid();
        $this->withHeader('X-Guest-Token', $token)
            ->postJson('/api/v1/cart/items', ['article_id' => $article->id])->assertCreated();

        $r = $this->withHeader('X-Guest-Token', $token)
            ->postJson('/api/v1/orders', ['mode_paiement' => 'mobile_money'])->assertCreated();

        $this->assertSame('en_attente_paiement', $r->json('commandes.0.statut'));
    }

    public function test_commande_stock_insuffisant_refusee(): void
    {
        $proprio = $this->utilisateur();
        $boutique = $this->boutiqueActive($proprio);
        $article = $this->article($boutique, $this->categorie(), ['suivi_stock' => true, 'stock' => 1]);

        $token = 'guest-'.fake()->uuid();
        $this->withHeader('X-Guest-Token', $token)
            ->postJson('/api/v1/cart/items', ['article_id' => $article->id, 'quantite' => 5])
            ->assertUnprocessable();
    }

    // ---------- Commerçant ----------

    public function test_commercant_confirme_et_stock_decremente(): void
    {
        $proprio = $this->utilisateur();
        $this->seed(RoleSeeder::class);
        $role = Role::query()->where('code', 'commercant')->firstOrFail();
        $proprio->roles()->attach($role->id);

        $boutique = $this->boutiqueActive($proprio);
        $cat = $this->categorie();
        $article = $this->article($boutique, $cat, ['suivi_stock' => true, 'stock' => 10]);

        $token = 'guest-'.fake()->uuid();
        $this->withHeader('X-Guest-Token', $token)
            ->postJson('/api/v1/cart/items', ['article_id' => $article->id, 'quantite' => 3])->assertCreated();
        $commande = $this->withHeader('X-Guest-Token', $token)
            ->postJson('/api/v1/orders', ['mode_paiement' => 'a_la_livraison'])
            ->json('commandes.0.id');

        Sanctum::actingAs($proprio);
        $this->postJson("/api/v1/shops/{$boutique->id}/orders/{$commande}/confirm")
            ->assertOk()->assertJsonPath('commande.statut', 'confirmee');

        $this->assertSame(7, $article->fresh()->stock);
        $this->assertSame(1, MouvementStock::query()->where('type', 'vente')->count());
    }

    public function test_commercant_annule_apres_confirmation_restocke(): void
    {
        $proprio = $this->utilisateur();
        $boutique = $this->boutiqueActive($proprio);
        $article = $this->article($boutique, $this->categorie(), ['suivi_stock' => true, 'stock' => 10]);

        $token = 'guest-'.fake()->uuid();
        $this->withHeader('X-Guest-Token', $token)
            ->postJson('/api/v1/cart/items', ['article_id' => $article->id, 'quantite' => 4])->assertCreated();
        $commande = $this->withHeader('X-Guest-Token', $token)
            ->postJson('/api/v1/orders', ['mode_paiement' => 'a_la_livraison'])
            ->json('commandes.0.id');

        Sanctum::actingAs($proprio);
        $this->postJson("/api/v1/shops/{$boutique->id}/orders/{$commande}/confirm")->assertOk();
        $this->assertSame(6, $article->fresh()->stock);

        $this->postJson("/api/v1/shops/{$boutique->id}/orders/{$commande}/status", [
            'statut' => 'annulee', 'commentaire' => 'Rupture',
        ])->assertOk()->assertJsonPath('commande.statut', 'annulee');

        $this->assertSame(10, $article->fresh()->stock);
        $this->assertSame(1, MouvementStock::query()->where('type', 'annulation')->count());
    }

    public function test_commercant_commande_manuelle(): void
    {
        $proprio = $this->utilisateur();
        $boutique = $this->boutiqueActive($proprio);
        $article = $this->article($boutique, $this->categorie(), ['suivi_stock' => true, 'stock' => 5]);

        Sanctum::actingAs($proprio);
        $response = $this->postJson("/api/v1/shops/{$boutique->id}/orders", [
            'lignes' => [['article_id' => $article->id, 'quantite' => 2]],
            'client_nom' => 'Afi Mensah',
            'client_telephone' => '+22890000099',
            'mode_paiement' => 'especes',
        ]);

        $response->assertCreated()
            ->assertJsonPath('commande.statut', 'confirmee')
            ->assertJsonPath('commande.total', 20000);

        $this->assertSame(3, $article->fresh()->stock);
    }

    public function test_commandes_boutique_autre_proprietaire_refusees(): void
    {
        $proprio = $this->utilisateur();
        $autre = $this->utilisateur();
        $boutique = $this->boutiqueActive($proprio);

        Sanctum::actingAs($autre);
        $this->getJson("/api/v1/shops/{$boutique->id}/orders")->assertForbidden();
    }

    // ---------- Adresses & devis ----------

    public function test_adresse_crud_et_zone_par_position(): void
    {
        [$centre] = $this->zonesGeo();
        $user = $this->utilisateur();
        Sanctum::actingAs($user);

        $created = $this->postJson('/api/v1/addresses', [
            'libelle' => 'Domicile',
            'quartier' => 'Bè-Kpota',
            'latitude' => 6.17,
            'longitude' => 1.23,
        ])->assertCreated();

        $this->assertSame($centre->id, $created->json('adresse.zone.id'));

        $id = $created->json('adresse.id');
        $this->patchJson("/api/v1/addresses/{$id}", ['principale' => true])->assertOk();
        $this->getJson('/api/v1/addresses')->assertOk()->assertJsonCount(1, 'adresses');
        $this->deleteJson("/api/v1/addresses/{$id}")->assertOk();
        $this->assertSame(0, Adresse::query()->count());
    }

    public function test_shipping_quote_par_zone(): void
    {
        [$centre, $nord] = $this->zonesGeo();

        $proprio = $this->utilisateur();
        $boutique = $this->boutiqueActive($proprio);
        ParametreBoutique::query()->create(['boutique_id' => $boutique->id, 'zone_id' => $centre->id]);
        $article = $this->article($boutique, $this->categorie());

        $token = 'guest-'.fake()->uuid();
        $this->withHeader('X-Guest-Token', $token)
            ->postJson('/api/v1/cart/items', ['article_id' => $article->id])->assertCreated();

        // Adresse dans la zone nord → tarif centre→nord.
        $quote = $this->withHeader('X-Guest-Token', $token)
            ->postJson('/api/v1/shipping/quote', [
                'adresse' => ['zone_id' => $nord->id, 'quartier' => 'Adidogomé'],
                'urgence' => 'urgent',
            ])->assertOk();

        $this->assertSame(4000, $quote->json('devis.0.frais_livraison'));
    }

    // ---------- WhatsApp & historique ----------

    public function test_whatsapp_lien_partage(): void
    {
        $proprio = $this->utilisateur();
        $boutique = $this->boutiqueActive($proprio);
        $article = $this->article($boutique, $this->categorie());

        $token = 'guest-'.fake()->uuid();
        $this->withHeader('X-Guest-Token', $token)
            ->postJson('/api/v1/cart/items', ['article_id' => $article->id])->assertCreated();
        $commande = $this->withHeader('X-Guest-Token', $token)
            ->postJson('/api/v1/orders', ['mode_paiement' => 'a_la_livraison'])
            ->json('commandes.0.id');

        $r = $this->withHeader('X-Guest-Token', $token)
            ->getJson("/api/v1/orders/{$commande}/whatsapp")->assertOk();

        $this->assertStringStartsWith('https://wa.me/?text=', $r->json('lien'));
        $this->assertStringContainsString($r->json('commandes.0.numero') ?? '', $r->json('message'));
    }
}
