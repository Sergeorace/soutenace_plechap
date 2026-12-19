<?php

namespace Tests\Feature;

use App\Models\Abonnement;
use App\Models\Adresse;
use App\Models\Article;
use App\Models\Boutique;
use App\Models\Categorie;
use App\Models\Commande;
use App\Models\DisponibiliteLivreur;
use App\Models\ListeNoire;
use App\Models\Livraison;
use App\Models\Livreur;
use App\Models\OffreAbonnement;
use App\Models\RepereLieu;
use App\Models\Role;
use App\Models\Utilisateur;
use App\Models\Zone;
use App\Services\Abonnement\SubscriptionService;
use App\Services\Livraison\DeliveryService;
use App\Services\Notifications\SmsGateway;
use Database\Seeders\ModeleMessageSeeder;
use Database\Seeders\OffreAbonnementSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ZoneSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase14Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(ModeleMessageSeeder::class);
        $this->seed(ZoneSeeder::class);
        $this->seed(OffreAbonnementSeeder::class);
    }

    private function utilisateur(array $attrs = []): Utilisateur
    {
        return Utilisateur::query()->create(array_merge(
            ['telephone' => '+2289'.fake()->unique()->numerify('#######')],
            $attrs
        ));
    }

    private function boutique(): array
    {
        $proprio = $this->utilisateur();
        $boutique = Boutique::query()->create([
            'nom' => 'B14', 'slug' => 'b14-'.fake()->unique()->numberBetween(1, 99999),
            'statut' => 'active', 'utilisateur_id' => $proprio->id, 'adresse_retrait' => 'Lomé',
        ]);

        return [$proprio, $boutique];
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

    private function livraisonAvecLivreur(Livreur $livreur, string $statut = 'en_cours_livraison'): Livraison
    {
        [$proprio, $boutique] = $this->boutique();
        $client = $this->utilisateur();
        $commande = Commande::query()->create([
            'numero' => 'CMD-'.fake()->unique()->numberBetween(1000, 99999),
            'total' => 10000, 'frais_livraison' => 2000, 'mode_paiement' => 'a_la_livraison',
            'statut' => 'confirmee', 'boutique_id' => $boutique->id, 'utilisateur_id' => $client->id,
        ]);
        $livraison = app(DeliveryService::class)->creerPourCommande($commande);
        $livraison->livreur_id = $livreur->id;
        $livraison->statut = $statut;
        $livraison->save();

        return $livraison;
    }

    // --- RF-VIT-11 : pages Open Graph ---

    public function test_pages_partage_og(): void
    {
        [, $boutique] = $this->boutique();
        $categorie = Categorie::query()->create(['nom' => 'Cat', 'slug' => 'cat-'.fake()->unique()->numberBetween(1, 99999)]);
        $article = Article::query()->create([
            'titre' => 'Tissu wax', 'prix' => 8000, 'devise' => 'XOF', 'stock' => 5,
            'suivi_stock' => false, 'etat' => 'publie', 'etat_produit' => 'neuf',
            'boutique_id' => $boutique->id, 'categorie_id' => $categorie->id,
        ]);

        $this->get("/partage/articles/{$article->id}")
            ->assertOk()->assertSee('og:title', false)->assertSee('Tissu wax');
        $this->get("/partage/boutiques/{$boutique->slug}")
            ->assertOk()->assertSee('og:title', false)->assertSee('B14');

        // Article non publié → 404.
        $article->update(['etat' => 'brouillon']);
        $this->get("/partage/articles/{$article->id}")->assertNotFound();
    }

    // --- RF-CNF-04 : badge boutique vérifiée ---

    public function test_badge_verifiee_vitrine(): void
    {
        [, $boutique] = $this->boutique();

        $this->getJson("/api/v1/vitrine/boutiques/{$boutique->slug}")->assertOk()
            ->assertJsonPath('boutique.verifiee', true);

        $boutique->update(['statut' => 'suspendue']);
        // Suspendue → plus visible dans la vitrine (404 attendu).
        $this->getJson("/api/v1/vitrine/boutiques/{$boutique->slug}")->assertNotFound();
    }

    // --- RF-CNF-05 : score fiabilité livreur ---

    public function test_fiabilite_livreur(): void
    {
        $livreur = $this->livreurValide();
        $this->livraisonAvecLivreur($livreur, 'livree');
        $this->livraisonAvecLivreur($livreur, 'echec_livraison');
        $this->livraisonAvecLivreur($livreur, 'en_cours_livraison'); // non terminée → exclue

        Sanctum::actingAs($livreur->utilisateur);
        $res = $this->getJson('/api/v1/courier/profile')->assertOk();
        $this->assertEquals(50.0, $res->json('livreur.fiabilite.taux_reussite'));
        $this->assertSame(2, $res->json('livreur.fiabilite.livraisons_total'));

        // Visible aussi dans l'annuaire livreurs.
        $this->getJson('/api/v1/livreurs')->assertOk()
            ->assertJsonPath('livreurs.0.fiabilite.livraisons_total', 2);
    }

    // --- RF-CNF-06 : liste noire + recours ---

    public function test_blacklist_recours(): void
    {
        $user = $this->utilisateur();
        ListeNoire::query()->create([
            'utilisateur_id' => $user->id, 'motif' => 'Fraude', 'actif' => true,
        ]);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/me/blacklist')->assertOk()
            ->assertJsonPath('blackliste', true)
            ->assertJsonPath('motif', 'Fraude')
            ->assertJsonPath('recours_envoye', false);

        $this->postJson('/api/v1/me/blacklist/appeal', ['recours' => 'Je conteste cette sanction, voici ma version des faits.'])
            ->assertOk()->assertJsonPath('recours_envoye', true);

        $this->getJson('/api/v1/me/blacklist')->assertOk()
            ->assertJsonPath('recours_envoye', true);

        // Hors liste noire → 404 au recours.
        $autre = $this->utilisateur();
        Sanctum::actingAs($autre);
        $this->postJson('/api/v1/me/blacklist/appeal', ['recours' => 'Recours sans sanction.'])->assertNotFound();
    }

    // --- RF-ADR-08 : suggestions de repères ---

    public function test_suggestions_adresses(): void
    {
        $user = $this->utilisateur();
        $zone = Zone::query()->firstOrFail();
        RepereLieu::query()->create(['nom' => 'Hôpital Campus', 'type' => 'hopital', 'zone_id' => $zone->id]);
        Adresse::query()->create([
            'libelle' => 'Domicile', 'quartier' => 'Bè-Kpota', 'ville' => 'Lomé',
            'utilisateur_id' => $user->id, 'zone_id' => $zone->id,
        ]);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/addresses/suggestions?q=hôpital')->assertOk()
            ->assertJsonPath('suggestions.0.type', 'repere')
            ->assertJsonPath('suggestions.0.nom', 'Hôpital Campus');

        $this->getJson('/api/v1/addresses/suggestions?q=Bè')->assertOk()
            ->assertJsonPath('suggestions.0.type', 'adresse');

        $this->getJson('/api/v1/addresses/suggestions?q=x')->assertUnprocessable();
    }

    // --- RF-ABO-06 : grâce 7 j puis downgrade ---

    public function test_grace_puis_downgrade(): void
    {
        $user = $this->utilisateur();
        $user->roles()->attach(Role::query()->where('code', 'commercant')->firstOrFail());
        $offre = OffreAbonnement::query()->where('profil', 'commercant')->where('prix_mensuel', '>', 0)->firstOrFail();

        // Abonnement actif arrivé à échéance depuis 8 jours → expire (downgrade).
        $abonnement = Abonnement::query()->create([
            'statut' => 'actif', 'debut' => now()->subDays(40), 'echeance' => now()->subDays(8),
            'profil' => 'commercant', 'offre_abonnement_id' => $offre->id, 'utilisateur_id' => $user->id,
        ]);

        $this->artisan('subscriptions:daily')->assertSuccessful();
        $this->assertSame('expire', $abonnement->fresh()->statut);

        // L'offre effective retombe sur le gratuit.
        $effective = app(SubscriptionService::class)->offreEffective($user->fresh());
        $this->assertSame(0, (int) $effective->prix_mensuel);
    }

    // --- RF-ABO-07 : impayé livreur → fin missions ---

    public function test_livreur_impaye_bloque_missions(): void
    {
        $livreur = $this->livreurValide();
        $livraison = $this->livraisonAvecLivreur($livreur, 'en_cours_livraison');
        $offre = OffreAbonnement::query()->where('profil', 'livreur')->firstOrFail();
        Abonnement::query()->create([
            'statut' => 'impaye', 'debut' => now()->subDays(30), 'echeance' => now()->subDays(2),
            'profil' => 'livreur', 'offre_abonnement_id' => $offre->id, 'livreur_id' => $livreur->id,
            'utilisateur_id' => $livreur->utilisateur_id,
        ]);

        Sanctum::actingAs($livreur->utilisateur);
        $this->postJson("/api/v1/courier/missions/{$livraison->id}/status", ['statut' => 'arrive_destination'])
            ->assertForbidden()->assertJsonPath('message', 'abonnement_impaye');
    }

    // --- RF-CNF-02 : photo de retrait ---

    public function test_photo_retrait_preuve(): void
    {
        $livreur = $this->livreurValide();
        $livraison = $this->livraisonAvecLivreur($livreur, 'en_route_retrait');

        Sanctum::actingAs($livreur->utilisateur);
        $this->postJson("/api/v1/courier/missions/{$livraison->id}/status", [
            'statut' => 'colis_recupere',
            'photo_url' => 'https://cdn.plechap.app/preuves/colis.jpg',
        ])->assertOk();

        $this->assertDatabaseHas('preuve_livraison', [
            'livraison_id' => $livraison->id,
            'type' => 'photo_retrait',
        ]);
    }

    // --- RF-SUI-08 : SMS de suivi ---

    public function test_sms_suivi_livraison(): void
    {
        $envoyes = [];
        $fake = new class($envoyes) implements SmsGateway
        {
            public array $envoyes = [];

            public function sendOtp(string $telephone, string $code): void {}

            public function send(string $telephone, string $message): void
            {
                $this->envoyes[] = [$telephone, $message];
            }
        };
        $this->app->instance(SmsGateway::class, $fake);

        $livreur = $this->livreurValide();
        $livraison = $this->livraisonAvecLivreur($livreur, 'en_cours_livraison');

        Sanctum::actingAs($livreur->utilisateur);
        $this->postJson("/api/v1/courier/missions/{$livraison->id}/status", [
            'statut' => 'arrive_destination',
            'position' => ['latitude' => 6.17, 'longitude' => 1.23],
        ])->assertOk();

        // Le client a reçu une copie SMS du changement de statut.
        $this->assertNotEmpty($fake->envoyes);
        $clientTel = $livraison->commande->utilisateur->telephone;
        $this->assertContains($clientTel, array_column($fake->envoyes, 0));
    }
}
