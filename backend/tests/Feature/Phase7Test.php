<?php

namespace Tests\Feature;

use App\Models\Adresse;
use App\Models\Article;
use App\Models\Boutique;
use App\Models\Categorie;
use App\Models\Commande;
use App\Models\DisponibiliteLivreur;
use App\Models\LigneCommande;
use App\Models\Livreur;
use App\Models\MouvementStock;
use App\Models\Utilisateur;
use App\Models\Zone;
use App\Services\Livraison\DeliveryService;
use Database\Seeders\ModeleMessageSeeder;
use Database\Seeders\ZoneSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase7Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ModeleMessageSeeder::class);
        $this->seed(ZoneSeeder::class);
    }

    private function utilisateur(): Utilisateur
    {
        return Utilisateur::query()->create(['telephone' => '+2289'.fake()->unique()->numerify('#######')]);
    }

    private function scenario(): array
    {
        $client = $this->utilisateur();
        $proprio = $this->utilisateur();
        $boutique = Boutique::query()->create([
            'nom' => 'B7', 'slug' => 'b7-'.fake()->unique()->numberBetween(1, 99999),
            'statut' => 'active', 'utilisateur_id' => $proprio->id, 'adresse_retrait' => 'Lomé',
        ]);
        $categorie = Categorie::query()->create(['nom' => 'Cat', 'slug' => 'cat-'.fake()->unique()->numberBetween(1, 99999)]);
        $article = Article::query()->create([
            'titre' => 'Article',
            'prix' => 5000, 'devise' => 'XOF', 'stock' => 10, 'suivi_stock' => true, 'etat' => 'publie',
            'etat_produit' => 'neuf', 'boutique_id' => $boutique->id, 'categorie_id' => $categorie->id,
        ]);
        $adresse = Adresse::query()->create([
            'libelle' => 'D', 'quartier' => 'Bè', 'ville' => 'Lomé',
            'utilisateur_id' => $client->id, 'zone_id' => Zone::query()->firstOrFail()->id,
        ]);
        DB::statement('UPDATE adresse SET position = ST_GeogFromText(?) WHERE id = ?', ['SRID=4326;POINT(1.23 6.17)', $adresse->id]);

        $commande = Commande::query()->create([
            'numero' => 'CMD-'.fake()->unique()->numberBetween(1000, 99999),
            'total' => 7500, 'frais_livraison' => 2500, 'mode_paiement' => 'a_la_livraison',
            'statut' => 'confirmee', 'boutique_id' => $boutique->id,
            'utilisateur_id' => $client->id, 'adresse_id' => $adresse->id,
        ]);
        LigneCommande::query()->create([
            'quantite' => 2, 'prix_unitaire' => 5000, 'devise' => 'XOF',
            'commande_id' => $commande->id, 'article_id' => $article->id,
        ]);
        // Stock décrémenté comme à la confirmation.
        $article->stock = 8;
        $article->save();

        $livraison = app(DeliveryService::class)->creerPourCommande($commande);

        return [$client, $proprio, $boutique, $article, $commande, $livraison];
    }

    private function livreurValide(): Livreur
    {
        $user = $this->utilisateur();
        $livreur = Livreur::query()->create([
            'utilisateur_id' => $user->id, 'vehicule' => 'Moto', 'statut_validation' => 'valide',
        ]);
        DisponibiliteLivreur::query()->create(['livreur_id' => $livreur->id, 'etat' => 'disponible', 'depuis' => now()]);

        return $livreur;
    }

    public function test_reprogrammation_remet_en_attente_avec_creneau(): void
    {
        [$client, , , , , $livraison] = $this->scenario();
        $livreur = $this->livreurValide();
        app(DeliveryService::class)->assigner($livraison, $livreur, $client);
        Sanctum::actingAs($client);

        $res = $this->postJson("/api/v1/deliveries/{$livraison->id}/reschedule", [
            'creneau' => 'demain 14h-16h', 'commentaire' => 'Absent',
        ])->assertOk();

        $this->assertSame('en_attente_livreur', $res->json('livraison.statut'));
        $this->assertSame('demain 14h-16h', $res->json('livraison.creneau'));
        $this->assertNull($livraison->fresh()->livreur_id);
    }

    public function test_retour_remet_stock_et_synchronise_commande(): void
    {
        [$client, $proprio, , $article, $commande, $livraison] = $this->scenario();
        $livreur = $this->livreurValide();
        app(DeliveryService::class)->assigner($livraison, $livreur, $proprio);

        // Le livreur échoue puis retourne le colis.
        $svc = app(DeliveryService::class);
        $svc->transition($livraison->fresh(), 'acceptee', $livreur->utilisateur);
        $svc->transition($livraison->fresh(), 'en_route_retrait', $livreur->utilisateur);
        $svc->transition($livraison->fresh(), 'colis_recupere', $livreur->utilisateur);
        $svc->transition($livraison->fresh(), 'echec_livraison', $livreur->utilisateur, 'Client injoignable');

        Sanctum::actingAs($livreur->utilisateur);
        $res = $this->postJson("/api/v1/deliveries/{$livraison->id}/return", ['commentaire' => 'Colis non récupérable'])
            ->assertOk();

        $this->assertSame('retournee', $res->json('livraison.statut'));
        $this->assertSame('retournee', $commande->fresh()->statut);
        $this->assertSame(10, (int) $article->fresh()->stock);
        $this->assertSame(1, MouvementStock::query()->where('motif', 'like', 'Retour livraison%')->count());
    }

    public function test_retour_refuse_depuis_statut_non_autorise(): void
    {
        [, , , , , $livraison] = $this->scenario();
        Sanctum::actingAs($this->utilisateur());
        // findVisible → 403 pour un étranger.
        $this->postJson("/api/v1/deliveries/{$livraison->id}/return")->assertForbidden();
    }
}
