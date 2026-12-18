<?php

namespace Tests\Feature;

use App\Models\Abonnement;
use App\Models\Article;
use App\Models\Avis;
use App\Models\Boutique;
use App\Models\Categorie;
use App\Models\Commande;
use App\Models\EcritureComptable;
use App\Models\FactureAbonnement;
use App\Models\LigneCommande;
use App\Models\ListeNoire;
use App\Models\Livraison;
use App\Models\Livreur;
use App\Models\OffreAbonnement;
use App\Models\Role;
use App\Models\Utilisateur;
use App\Services\Livraison\DeliveryService;
use Database\Seeders\ModeleMessageSeeder;
use Database\Seeders\OffreAbonnementSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ZoneSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase11Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(OffreAbonnementSeeder::class);
        $this->seed(ModeleMessageSeeder::class);
        $this->seed(ZoneSeeder::class);
    }

    private function utilisateur(): Utilisateur
    {
        return Utilisateur::query()->create(['telephone' => '+2289'.fake()->unique()->numerify('#######')]);
    }

    private function admin(): Utilisateur
    {
        $admin = $this->utilisateur();
        $admin->roles()->attach(Role::query()->where('code', 'administrateur')->firstOrFail());

        return $admin;
    }

    private function boutiqueArticle(): array
    {
        $proprio = $this->utilisateur();
        $boutique = Boutique::query()->create([
            'nom' => 'B11', 'slug' => 'b11-'.fake()->unique()->numberBetween(1, 99999),
            'statut' => 'active', 'utilisateur_id' => $proprio->id, 'adresse_retrait' => 'Lomé',
        ]);
        $categorie = Categorie::query()->create(['nom' => 'Cat', 'slug' => 'cat-'.fake()->unique()->numberBetween(1, 99999)]);
        $article = Article::query()->create([
            'titre' => 'Article', 'prix' => 5000, 'devise' => 'XOF', 'stock' => 10,
            'suivi_stock' => false, 'etat' => 'publie', 'etat_produit' => 'neuf',
            'boutique_id' => $boutique->id, 'categorie_id' => $categorie->id,
        ]);

        return [$proprio, $boutique, $article];
    }

    private function avis(Utilisateur $auteur, string $type, string $cibleId, int $note = 4): Avis
    {
        return Avis::query()->create([
            'note' => $note, 'cible_type' => $type, 'cible_id' => $cibleId,
            'utilisateur_id' => $auteur->id, 'date_avis' => now(),
        ]);
    }

    // --- RF-EVA-04 : modération des avis ---

    public function test_moderation_avis_masque_le_cible_de_la_moyenne(): void
    {
        [, $boutique] = $this->boutiqueArticle();
        $auteur = $this->utilisateur();
        $avis = $this->avis($auteur, 'boutique', $boutique->id, 1);

        // Visible publiquement avant modération.
        $this->getJson("/api/v1/boutiques/{$boutique->id}/avis")
            ->assertOk()->assertJsonPath('nombre', 1);

        Sanctum::actingAs($this->admin());
        $this->patchJson("/api/v1/admin/avis/{$avis->id}", ['statut' => 'masque'])->assertOk();

        // Masqué : absent du listing public et de la moyenne vitrine.
        $this->getJson("/api/v1/boutiques/{$boutique->id}/avis")
            ->assertOk()->assertJsonPath('nombre', 0);
        $home = $this->getJson('/api/v1/vitrine/home')->assertOk();
        $b = collect($home->json('boutiques'))->firstWhere('id', $boutique->id);
        $this->assertNull($b['note_moyenne']);

        // Un non-admin ne peut pas modérer.
        Sanctum::actingAs($auteur);
        $this->patchJson("/api/v1/admin/avis/{$avis->id}", ['statut' => 'publie'])->assertForbidden();
    }

    public function test_admin_file_avis(): void
    {
        [, $boutique] = $this->boutiqueArticle();
        $this->avis($this->utilisateur(), 'boutique', $boutique->id);

        Sanctum::actingAs($this->admin());
        $res = $this->getJson('/api/v1/admin/avis')->assertOk();
        $this->assertSame(1, $res->json('meta.total'));
        $this->assertSame('publie', $res->json('avis.0.statut'));
    }

    // --- RF-ABO-10 : factures PDF ---

    public function test_factures_pdf_et_liste(): void
    {
        $user = $this->utilisateur();
        $offre = OffreAbonnement::query()->where('code', 'pro_commercant')->firstOrFail();
        $abo = Abonnement::query()->create([
            'statut' => 'actif', 'debut' => now(), 'echeance' => now()->addMonth(),
            'offre_abonnement_id' => $offre->id, 'utilisateur_id' => $user->id,
        ]);
        $facture = FactureAbonnement::query()->create([
            'numero' => 'FAC-'.fake()->unique()->numberBetween(1000, 99999),
            'montant' => 5000, 'devise' => 'XOF', 'statut' => 'payee',
            'emise_le' => now(), 'payee_le' => now(), 'abonnement_id' => $abo->id,
        ]);

        Sanctum::actingAs($user);
        $list = $this->getJson('/api/v1/subscription/invoices')->assertOk();
        $this->assertSame($facture->id, $list->json('factures.0.id'));

        $pdf = $this->get("/api/v1/subscription/invoices/{$facture->id}.pdf");
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('content-type'));
    }

    public function test_facture_pdf_interdite_etranger(): void
    {
        $user = $this->utilisateur();
        $offre = OffreAbonnement::query()->where('code', 'pro_commercant')->firstOrFail();
        $abo = Abonnement::query()->create([
            'statut' => 'actif', 'debut' => now(), 'offre_abonnement_id' => $offre->id,
            'utilisateur_id' => $user->id,
        ]);
        $facture = FactureAbonnement::query()->create([
            'numero' => 'FAC-'.fake()->unique()->numberBetween(1000, 99999),
            'montant' => 5000, 'abonnement_id' => $abo->id,
        ]);

        Sanctum::actingAs($this->utilisateur());
        $this->get("/api/v1/subscription/invoices/{$facture->id}.pdf")->assertNotFound();
    }

    // --- RF-ADM-05 : sanctions / liste noire ---

    public function test_blacklist_cycle_complet(): void
    {
        $admin = $this->admin();
        $user = $this->utilisateur();
        Sanctum::actingAs($admin);

        $res = $this->postJson('/api/v1/admin/blacklist', [
            'utilisateur_id' => $user->id, 'motif' => 'Fraude livraison',
        ])->assertCreated();
        $id = $res->json('entree.id');

        $this->getJson('/api/v1/admin/blacklist?actif=true')->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->deleteJson("/api/v1/admin/blacklist/{$id}")->assertOk();
        $this->assertFalse((bool) ListeNoire::query()->findOrFail($id)->actif);

        // Non-admin refusé.
        Sanctum::actingAs($user);
        $this->getJson('/api/v1/admin/blacklist')->assertForbidden();
    }

    // --- RF-LIV-09 : carte des livraisons en cours d'une boutique ---

    public function test_carte_livraisons_boutique(): void
    {
        [$proprio, $boutique, $article] = $this->boutiqueArticle();
        $client = $this->utilisateur();

        // Commande confirmée → livraison créée par le service.
        $commande = Commande::query()->create([
            'numero' => 'CMD-'.fake()->unique()->numberBetween(1000, 99999),
            'total' => 5000, 'frais_livraison' => 0, 'mode_paiement' => 'a_la_livraison',
            'statut' => 'confirmee', 'boutique_id' => $boutique->id, 'utilisateur_id' => $client->id,
        ]);
        LigneCommande::query()->create([
            'quantite' => 1, 'prix_unitaire' => 5000, 'devise' => 'XOF',
            'commande_id' => $commande->id, 'article_id' => $article->id,
        ]);
        $livraison = app(DeliveryService::class)->creerPourCommande($commande->fresh());

        // Livreur validé + position GPS.
        $livreurUser = $this->utilisateur();
        $livreur = Livreur::query()->create([
            'utilisateur_id' => $livreurUser->id, 'vehicule' => 'Moto', 'statut_validation' => 'valide',
        ]);
        app(DeliveryService::class)->assigner($livraison->fresh(), $livreur, $proprio);
        app(DeliveryService::class)->enregistrerPositions($livreur, [[
            'latitude' => 6.17, 'longitude' => 1.23, 'vitesse' => 15,
        ]]);

        Sanctum::actingAs($proprio);
        $res = $this->getJson("/api/v1/shops/{$boutique->id}/deliveries/map")->assertOk();
        $this->assertCount(1, $res->json('livraisons'));
        $l = $res->json('livraisons.0');
        $this->assertSame($livreur->id, $l['livreur']['id']);
        $this->assertEqualsWithDelta(6.17, $l['position']['latitude'], 0.001);
        $this->assertEqualsWithDelta(1.23, $l['position']['longitude'], 0.001);

        // Étranger → 403.
        Sanctum::actingAs($client);
        $this->getJson("/api/v1/shops/{$boutique->id}/deliveries/map")->assertForbidden();
    }

    // --- RF-RAP-05 : export PDF finance ---

    public function test_export_finance_pdf(): void
    {
        EcritureComptable::query()->create([
            'libelle' => 'Test écriture', 'sens' => 'credit', 'montant' => 1000,
            'devise' => 'XOF', 'date_ecr' => now(),
        ]);

        Sanctum::actingAs($this->admin());
        $pdf = $this->get('/api/v1/admin/reports/finance.pdf');
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('content-type'));
    }
}
