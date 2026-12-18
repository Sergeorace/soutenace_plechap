<?php

namespace Tests\Feature;

use App\Models\Adresse;
use App\Models\Article;
use App\Models\Boutique;
use App\Models\Categorie;
use App\Models\Commande;
use App\Models\DisponibiliteLivreur;
use App\Models\Incident;
use App\Models\LigneCommande;
use App\Models\Litige;
use App\Models\Livreur;
use App\Models\Utilisateur;
use App\Models\Zone;
use App\Services\Livraison\DeliveryService;
use Database\Seeders\ModeleMessageSeeder;
use Database\Seeders\ZoneSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase8Test extends TestCase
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

    private function scenario(string $statutLivraison = 'en_attente_livreur'): array
    {
        $client = $this->utilisateur();
        $proprio = $this->utilisateur();
        $boutique = Boutique::query()->create([
            'nom' => 'B8', 'slug' => 'b8-'.fake()->unique()->numberBetween(1, 99999),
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
        $article->stock = 8;
        $article->save();

        $livraison = app(DeliveryService::class)->creerPourCommande($commande);

        return [$client, $proprio, $boutique, $article, $commande, $livraison];
    }

    private function livreurAssigne(array $scenario): Livreur
    {
        [$client, $proprio, , , , $livraison] = $scenario;
        $user = $this->utilisateur();
        $livreur = Livreur::query()->create([
            'utilisateur_id' => $user->id, 'vehicule' => 'Moto', 'statut_validation' => 'valide',
        ]);
        DisponibiliteLivreur::query()->create(['livreur_id' => $livreur->id, 'etat' => 'disponible', 'depuis' => now()]);
        app(DeliveryService::class)->assigner($livraison->fresh(), $livreur, $proprio);

        return $livreur;
    }

    public function test_incident_motif_non_normalise_refuse(): void
    {
        $scenario = $this->scenario();
        $livreur = $this->livreurAssigne($scenario);
        [, , , , , $livraison] = $scenario;
        Sanctum::actingAs($livreur->utilisateur);

        $this->postJson("/api/v1/courier/missions/{$livraison->id}/incident", [
            'motif' => 'motif libre quelconque',
        ])->assertUnprocessable();
    }

    public function test_incident_bloquant_passe_en_echec_avec_photo(): void
    {
        $scenario = $this->scenario();
        $livreur = $this->livreurAssigne($scenario);
        [, , , , , $livraison] = $scenario;
        $svc = app(DeliveryService::class);
        $svc->transition($livraison->fresh(), 'acceptee', $livreur->utilisateur);
        $svc->transition($livraison->fresh(), 'en_route_retrait', $livreur->utilisateur);
        Sanctum::actingAs($livreur->utilisateur);

        $res = $this->postJson("/api/v1/courier/missions/{$livraison->id}/incident", [
            'motif' => 'client_indisponible',
            'description' => 'Personne au domicile après 2 passages',
            'photo_url' => 'https://exemple.test/photo.jpg',
            'bloquant' => true,
        ])->assertCreated();

        $this->assertSame('echec_livraison', $res->json('incident.statut_livraison'));
        $incident = Incident::query()->latest('date_incident')->first();
        $this->assertSame('client_indisponible', $incident->motif);
        $this->assertSame('https://exemple.test/photo.jpg', $incident->photo_url);
        $this->assertSame('echec_livraison', $livraison->fresh()->statut);
    }

    public function test_incident_non_bloquant_ne_change_pas_le_statut(): void
    {
        $scenario = $this->scenario();
        $livreur = $this->livreurAssigne($scenario);
        [, , , , , $livraison] = $scenario;
        Sanctum::actingAs($livreur->utilisateur);

        $res = $this->postJson("/api/v1/courier/missions/{$livraison->id}/incident", [
            'motif' => 'retardataire',
        ])->assertCreated();

        $this->assertSame('assignee', $res->json('incident.statut_livraison'));
    }

    public function test_return_request_cree_litige_et_passe_en_litige(): void
    {
        [$client, , , , $commande, $livraison] = $this->scenario();
        $livreur = $this->livreurAssigne([$client, null, null, null, $commande, $livraison]);
        $svc = app(DeliveryService::class);
        // Cycle complet jusqu'à livraison.
        foreach (['acceptee', 'en_route_retrait', 'colis_recupere', 'en_cours_livraison', 'arrive_destination', 'livree'] as $s) {
            $svc->transition($livraison->fresh(), $s, $livreur->utilisateur);
        }
        $this->assertSame('livree', $commande->fresh()->statut);

        Sanctum::actingAs($client);
        $res = $this->postJson("/api/v1/orders/{$commande->id}/return-request", [
            'motif' => 'defaut',
            'description' => 'Tache sur le tissu',
        ])->assertCreated();

        $this->assertSame('defaut', $res->json('litige.motif'));
        $this->assertSame('en_litige', $res->json('litige.livraison_statut'));
        $this->assertSame(1, Litige::query()->where('commande_id', $commande->id)->count());
        $this->assertSame('en_litige', $livraison->fresh()->statut);
        $this->assertSame('en_litige', $commande->fresh()->statut);
    }

    public function test_return_request_refuse_avant_livraison(): void
    {
        [$client, , , , $commande] = $this->scenario();
        Sanctum::actingAs($client);

        $this->postJson("/api/v1/orders/{$commande->id}/return-request", ['motif' => 'retour'])
            ->assertUnprocessable();
    }

    public function test_return_request_interdit_etranger(): void
    {
        [$client, , , , $commande, $livraison] = $this->scenario();
        $svc = app(DeliveryService::class);
        $livreur = $this->livreurAssigne([$client, null, null, null, $commande, $livraison]);
        foreach (['acceptee', 'en_route_retrait', 'colis_recupere', 'en_cours_livraison', 'arrive_destination', 'livree'] as $s) {
            $svc->transition($livraison->fresh(), $s, $livreur->utilisateur);
        }

        Sanctum::actingAs($this->utilisateur());
        $this->postJson("/api/v1/orders/{$commande->id}/return-request", ['motif' => 'retour'])
            ->assertForbidden();
    }
}
