<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Boutique;
use App\Models\Categorie;
use App\Models\PageInformation;
use App\Models\Role;
use App\Models\Utilisateur;
use Database\Seeders\CategorieSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase2Test extends TestCase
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

    public function test_vitrine_home_retourne_contenu(): void
    {
        $this->seed(CategorieSeeder::class);

        $this->getJson('/api/v1/vitrine/home')
            ->assertOk()
            ->assertJsonStructure(['bannieres', 'categories', 'articles', 'boutiques']);
    }

    public function test_article_publie_visible_brouillon_cache(): void
    {
        $user = $this->utilisateur();
        $boutique = $this->boutiqueActive($user);
        $cat = $this->categorie();
        $publié = $this->article($boutique, $cat, ['etat' => 'publie', 'titre' => 'Visible']);
        $this->article($boutique, $cat, ['etat' => 'brouillon', 'titre' => 'Cache']);

        $response = $this->getJson('/api/v1/vitrine/articles');
        $response->assertOk();
        $ids = collect($response->json('data'))->pluck('id');

        $this->assertContains($publié->id, $ids);
        $this->assertCount(1, $ids);
    }

    public function test_article_invisible_si_boutique_non_active(): void
    {
        $user = $this->utilisateur();
        $boutique = $this->boutiqueActive($user, ['statut' => 'en_attente']);
        $cat = $this->categorie();
        $this->article($boutique, $cat);

        $this->getJson('/api/v1/vitrine/articles')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_fiche_boutique_par_slug(): void
    {
        $user = $this->utilisateur();
        $boutique = $this->boutiqueActive($user, ['slug' => 'ma-boutique']);
        $cat = $this->categorie();
        $this->article($boutique, $cat);

        $this->getJson('/api/v1/vitrine/boutiques/ma-boutique')
            ->assertOk()
            ->assertJsonPath('boutique.slug', 'ma-boutique')
            ->assertJsonCount(1, 'boutique.articles');
    }

    public function test_page_information_publique(): void
    {
        $auteur = $this->utilisateur();
        PageInformation::query()->create([
            'slug' => 'faq', 'titre' => 'FAQ', 'contenu' => 'Contenu', 'utilisateur_id' => $auteur->id,
        ]);

        $this->getJson('/api/v1/vitrine/pages/faq')
            ->assertOk()
            ->assertJsonPath('page.titre', 'FAQ');
    }

    public function test_creation_boutique_puis_validation_admin(): void
    {
        $this->seed(RoleSeeder::class);
        $commercant = $this->utilisateur();
        Sanctum::actingAs($commercant);

        $response = $this->postJson('/api/v1/shops', ['nom' => 'Ma Boutique']);
        $response->assertCreated()->assertJsonPath('boutique.statut', 'en_attente');
        $boutiqueId = $response->json('boutique.id');

        $this->assertTrue($commercant->fresh()->hasRole('commercant'));

        // Un client lambda ne peut pas valider.
        Sanctum::actingAs($this->utilisateur());
        $this->patchJson("/api/v1/admin/shops/{$boutiqueId}/statut", ['statut' => 'active'])->assertForbidden();

        // Un admin valide.
        $admin = $this->utilisateur();
        $admin->roles()->attach(Role::query()->where('code', 'administrateur')->firstOrFail());
        Sanctum::actingAs($admin);
        $this->patchJson("/api/v1/admin/shops/{$boutiqueId}/statut", ['statut' => 'active'])->assertOk();

        // La boutique validée rend ses articles visibles une fois publiés.
        $this->assertSame('active', Boutique::query()->find($boutiqueId)->statut);
    }

    public function test_cycle_article_complet(): void
    {
        $commercant = $this->utilisateur();
        Sanctum::actingAs($commercant);

        $boutiqueId = $this->postJson('/api/v1/shops', ['nom' => 'Cycle Shop'])->json('boutique.id');
        $cat = $this->categorie();

        // Boutique en attente : publication refusée.
        $article = $this->postJson("/api/v1/shops/{$boutiqueId}/articles", [
            'titre' => 'Produit', 'prix' => 5000, 'categorie_id' => $cat->id, 'stock' => 10, 'suivi_stock' => true,
        ])->assertCreated()->json('article');

        $this->patchJson("/api/v1/articles/{$article['id']}/state", ['etat' => 'publie'])->assertStatus(422);

        // Validation admin.
        $admin = $this->utilisateur();
        $admin->roles()->attach(Role::query()->firstOrCreate(['code' => 'administrateur'], ['libelle' => 'Admin']));
        Sanctum::actingAs($admin);
        $this->patchJson("/api/v1/admin/shops/{$boutiqueId}/statut", ['statut' => 'active'])->assertOk();
        Sanctum::actingAs($commercant);

        // Publication OK, visible sur la vitrine.
        $this->patchJson("/api/v1/articles/{$article['id']}/state", ['etat' => 'publie'])->assertOk();
        $this->getJson('/api/v1/vitrine/articles')->assertJsonCount(1, 'data');

        // Stock à zéro → épuisé, disparaît de la vitrine.
        $this->patchJson("/api/v1/articles/{$article['id']}/stock", ['type' => 'sortie', 'quantite' => 10])->assertOk();
        $this->assertSame('epuise', Article::query()->find($article['id'])->etat);
        $this->getJson('/api/v1/vitrine/articles')->assertJsonCount(0, 'data');

        // Réassort → repasse publié.
        $this->patchJson("/api/v1/articles/{$article['id']}/stock", ['type' => 'entree', 'quantite' => 5])->assertOk();
        $this->assertSame('publie', Article::query()->find($article['id'])->etat);
    }

    public function test_variantes_et_mouvements_stock(): void
    {
        $commercant = $this->utilisateur();
        Sanctum::actingAs($commercant);
        $boutiqueId = $this->postJson('/api/v1/shops', ['nom' => 'Var Shop'])->json('boutique.id');
        $cat = $this->categorie();
        $article = $this->postJson("/api/v1/shops/{$boutiqueId}/articles", [
            'titre' => 'T-shirt', 'prix' => 5000, 'categorie_id' => $cat->id,
        ])->json('article');

        $v = $this->postJson("/api/v1/articles/{$article['id']}/variants", [
            'libelle' => 'Rouge / M', 'prix' => 5500, 'stock' => 3,
        ])->assertCreated()->json('variante');

        $this->assertSame('Rouge / M', $v['libelle']);
        $this->patchJson("/api/v1/variants/{$v['id']}", ['prix' => 6000])->assertOk();

        $this->patchJson("/api/v1/articles/{$article['id']}/stock", [
            'type' => 'entree', 'quantite' => 7, 'motif' => 'Livraison fournisseur',
        ])->assertOk();

        $mouvements = $this->getJson("/api/v1/articles/{$article['id']}/stock-movements")->assertOk()->json('mouvements');
        $this->assertCount(1, $mouvements);
        $this->assertSame('entree', $mouvements[0]['type']);
        $this->assertSame(7, $mouvements[0]['quantite']);
    }

    public function test_un_autre_commercant_ne_peut_pas_modifier(): void
    {
        $a = $this->utilisateur();
        $b = $this->utilisateur();
        $boutique = $this->boutiqueActive($a, ['statut' => 'en_attente']);
        $cat = $this->categorie();
        $article = $this->article($boutique, $cat, ['etat' => 'brouillon']);

        Sanctum::actingAs($b);
        $this->getJson("/api/v1/articles/{$article->id}")->assertForbidden();
        $this->patchJson("/api/v1/articles/{$article->id}", ['titre' => 'Hack'])->assertForbidden();
        $this->getJson("/api/v1/shops/{$boutique->id}")->assertForbidden();
    }

    public function test_patch_me(): void
    {
        $user = $this->utilisateur();
        Sanctum::actingAs($user);

        $this->patchJson('/api/v1/me', ['nom' => 'Koffi', 'email' => 'koffi@example.com'])
            ->assertOk()
            ->assertJsonPath('utilisateur.nom', 'Koffi')
            ->assertJsonPath('utilisateur.email', 'koffi@example.com');
    }
}
