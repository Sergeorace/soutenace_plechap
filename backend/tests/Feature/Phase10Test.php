<?php

namespace Tests\Feature;

use App\Models\Abonnement;
use App\Models\Article;
use App\Models\Avis;
use App\Models\Boutique;
use App\Models\Categorie;
use App\Models\Commande;
use App\Models\LigneCommande;
use App\Models\Litige;
use App\Models\Livraison;
use App\Models\OffreAbonnement;
use App\Models\Role;
use App\Models\Utilisateur;
use Database\Seeders\OffreAbonnementSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase10Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(OffreAbonnementSeeder::class);
        Storage::fake('s3');
    }

    private function utilisateur(): Utilisateur
    {
        return Utilisateur::query()->create(['telephone' => '+2289'.fake()->unique()->numerify('#######')]);
    }

    /** Boutique active + article, retourne [proprio, boutique, categorie]. */
    private function boutiqueAvecArticle(string $etatArticle = 'brouillon'): array
    {
        $proprio = $this->utilisateur();
        $boutique = Boutique::query()->create([
            'nom' => 'B10', 'slug' => 'b10-'.fake()->unique()->numberBetween(1, 99999),
            'statut' => 'active', 'utilisateur_id' => $proprio->id, 'adresse_retrait' => 'Lomé',
        ]);
        $categorie = Categorie::query()->create(['nom' => 'Cat', 'slug' => 'cat-'.fake()->unique()->numberBetween(1, 99999)]);
        $article = Article::query()->create([
            'titre' => 'Article', 'prix' => 5000, 'devise' => 'XOF', 'stock' => 10,
            'suivi_stock' => false, 'etat' => $etatArticle, 'etat_produit' => 'neuf',
            'boutique_id' => $boutique->id, 'categorie_id' => $categorie->id,
        ]);

        return [$proprio, $boutique, $categorie, $article];
    }

    /** Commande livrée par [client] sur [boutique] contenant [article]. */
    private function commandeLivree(Utilisateur $client, Boutique $boutique, Article $article): Commande
    {
        $commande = Commande::query()->create([
            'numero' => 'CMD-'.fake()->unique()->numberBetween(1000, 99999),
            'total' => 5000, 'frais_livraison' => 0, 'mode_paiement' => 'a_la_livraison',
            'statut' => 'livree', 'boutique_id' => $boutique->id,
            'utilisateur_id' => $client->id,
        ]);
        LigneCommande::query()->create([
            'quantite' => 1, 'prix_unitaire' => 5000, 'devise' => 'XOF',
            'commande_id' => $commande->id, 'article_id' => $article->id,
        ]);

        return $commande;
    }

    // --- RF-ABO-09 : limite d'articles par offre ---

    public function test_publication_bloquee_par_limite_offre(): void
    {
        [$proprio, $boutique, $categorie] = $this->boutiqueAvecArticle('publie');
        $article2 = Article::query()->create([
            'titre' => 'A2', 'prix' => 1000, 'devise' => 'XOF', 'stock' => 5,
            'suivi_stock' => false, 'etat' => 'brouillon', 'etat_produit' => 'neuf',
            'boutique_id' => $boutique->id, 'categorie_id' => $categorie->id,
        ]);

        // Offre active avec limite 1 article.
        $offre = OffreAbonnement::query()->create([
            'code' => 'limite1-'.fake()->unique()->numberBetween(1, 99999),
            'libelle' => 'Limite 1', 'profil' => 'commercant', 'prix_mensuel' => 0,
            'devise' => 'XOF', 'taux_commission' => 5, 'limite_articles' => 1,
            'essai_jours' => 0, 'active' => true,
        ]);
        Abonnement::query()->create([
            'statut' => 'actif', 'debut' => now(), 'echeance' => now()->addMonth(),
            'offre_abonnement_id' => $offre->id, 'utilisateur_id' => $proprio->id,
        ]);

        Sanctum::actingAs($proprio);
        $this->patchJson("/api/v1/articles/{$article2->id}/state", ['etat' => 'publie'])
            ->assertUnprocessable();
        $this->assertSame('brouillon', $article2->fresh()->etat);
    }

    public function test_publication_autorisee_sous_limite(): void
    {
        [$proprio, $boutique, $categorie, $article] = $this->boutiqueAvecArticle('brouillon');
        // Offre gratuite par défaut : limite 20 → OK.
        Sanctum::actingAs($proprio);
        $this->patchJson("/api/v1/articles/{$article->id}/state", ['etat' => 'publie'])
            ->assertOk();
        $this->assertSame('publie', $article->fresh()->etat);
    }

    // --- RF-EVA-01/02 : avis achat vérifié ---

    public function test_avis_article_exige_achat_verifie(): void
    {
        [$proprio, $boutique, , $article] = $this->boutiqueAvecArticle('publie');
        $client = $this->utilisateur();
        Sanctum::actingAs($client);

        // Sans commande livrée → refus.
        $this->postJson('/api/v1/avis', [
            'cible_type' => 'article', 'cible_id' => $article->id, 'note' => 5,
        ])->assertUnprocessable();

        $commande = $this->commandeLivree($client, $boutique, $article);
        $this->postJson('/api/v1/avis', [
            'cible_type' => 'article', 'cible_id' => $article->id,
            'note' => 4, 'commentaire' => 'Bien', 'commande_id' => $commande->id,
        ])->assertCreated();

        $this->assertSame(1, Avis::query()->where('cible_type', 'article')->count());
    }

    public function test_avis_livraison_exige_achat_verifie(): void
    {
        [$proprio, $boutique, , $article] = $this->boutiqueAvecArticle('publie');
        $client = $this->utilisateur();
        $commande = $this->commandeLivree($client, $boutique, $article);
        $livraison = Livraison::query()->create([
            'numero_suivi' => 'LIV-'.fake()->unique()->numberBetween(1000, 99999),
            'statut' => 'livree', 'commande_id' => $commande->id,
        ]);
        Sanctum::actingAs($client);

        $this->postJson('/api/v1/avis', [
            'cible_type' => 'livraison', 'cible_id' => $livraison->id, 'note' => 3,
        ])->assertCreated();

        // Un autre client sans achat → refus.
        $autre = $this->utilisateur();
        Sanctum::actingAs($autre);
        $this->postJson('/api/v1/avis', [
            'cible_type' => 'livraison', 'cible_id' => $livraison->id, 'note' => 1,
        ])->assertUnprocessable();
    }

    // --- RF-EVA-03 : moyennes exposées dans la vitrine ---

    public function test_vitrine_expose_note_moyenne_et_badge(): void
    {
        [$proprio, $boutique, , $article] = $this->boutiqueAvecArticle('publie');
        $client = $this->utilisateur();
        $commande = $this->commandeLivree($client, $boutique, $article);
        Avis::query()->create([
            'note' => 4, 'cible_type' => 'boutique', 'cible_id' => $boutique->id,
            'utilisateur_id' => $client->id, 'commande_id' => $commande->id, 'date_avis' => now(),
        ]);
        Avis::query()->create([
            'note' => 2, 'cible_type' => 'article', 'cible_id' => $article->id,
            'utilisateur_id' => $client->id, 'commande_id' => $commande->id, 'date_avis' => now(),
        ]);

        $home = $this->getJson('/api/v1/vitrine/home')->assertOk();
        $b = collect($home->json('boutiques'))->firstWhere('id', $boutique->id);
        $this->assertEquals(4.0, $b['note_moyenne']);
        $this->assertSame(1, $b['avis_count']);

        $fiche = $this->getJson("/api/v1/vitrine/articles/{$article->id}")->assertOk();
        $this->assertEquals(2.0, $fiche->json('article.note_moyenne'));
        $this->assertSame(1, $fiche->json('article.avis_count'));
    }

    public function test_avis_article_endpoint_public(): void
    {
        [$proprio, $boutique, , $article] = $this->boutiqueAvecArticle('publie');
        $res = $this->getJson("/api/v1/articles/{$article->id}/avis")->assertOk();
        $this->assertSame(0, $res->json('nombre'));
    }

    // --- RF-INC-06/07 : preuves et suivi des litiges ---

    public function test_preuve_litige_et_detail_parties(): void
    {
        Storage::fake('s3');
        [$proprio, $boutique, , $article] = $this->boutiqueAvecArticle('publie');
        $client = $this->utilisateur();
        $commande = $this->commandeLivree($client, $boutique, $article);

        Sanctum::actingAs($client);
        $litige = Litige::query()->create([
            'motif' => 'defaut', 'statut' => 'ouvert',
            'commande_id' => $commande->id, 'utilisateur_id' => $client->id,
        ]);

        $this->postJson("/api/v1/litiges/{$litige->id}/preuves", [
            'fichier' => UploadedFile::fake()->image('preuve.jpg'),
            'legende' => 'Article cassé',
        ])->assertCreated();

        $detail = $this->getJson("/api/v1/litiges/{$litige->id}")->assertOk();
        $this->assertCount(1, $detail->json('litige.preuves'));
        $this->assertSame('Article cassé', $detail->json('litige.preuves.0.legende'));
    }

    public function test_preuve_litige_interdite_etranger(): void
    {
        [$proprio, $boutique, , $article] = $this->boutiqueAvecArticle('publie');
        $client = $this->utilisateur();
        $commande = $this->commandeLivree($client, $boutique, $article);
        $litige = Litige::query()->create([
            'motif' => 'defaut', 'statut' => 'ouvert',
            'commande_id' => $commande->id, 'utilisateur_id' => $client->id,
        ]);

        $etranger = $this->utilisateur();
        Sanctum::actingAs($etranger);
        $this->getJson("/api/v1/litiges/{$litige->id}")->assertForbidden();
        $this->postJson("/api/v1/litiges/{$litige->id}/preuves", [
            'fichier' => UploadedFile::fake()->image('p.jpg'),
        ])->assertForbidden();
    }

    public function test_admin_voit_file_et_detail_litige(): void
    {
        [$proprio, $boutique, , $article] = $this->boutiqueAvecArticle('publie');
        $client = $this->utilisateur();
        $commande = $this->commandeLivree($client, $boutique, $article);
        $litige = Litige::query()->create([
            'motif' => 'defaut', 'statut' => 'ouvert',
            'commande_id' => $commande->id, 'utilisateur_id' => $client->id,
        ]);

        $admin = $this->utilisateur();
        $admin->roles()->attach(Role::query()->where('code', 'administrateur')->firstOrFail());
        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/admin/litiges')->assertOk()
            ->assertJsonPath('meta.total', 1);
        $this->getJson("/api/v1/litiges/{$litige->id}")->assertOk();
    }
}
