<?php

namespace Tests\Feature;

use App\Models\Abonnement;
use App\Models\Article;
use App\Models\Boutique;
use App\Models\Categorie;
use App\Models\Commande;
use App\Models\LigneCommande;
use App\Models\Notification;
use App\Models\OffreAbonnement;
use App\Models\OperationPortefeuille;
use App\Models\Portefeuille;
use App\Models\Utilisateur;
use App\Services\Abonnement\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase9Test extends TestCase
{
    use RefreshDatabase;

    private function utilisateur(): Utilisateur
    {
        return Utilisateur::query()->create(['telephone' => '+2289'.fake()->unique()->numerify('#######')]);
    }

    private function offre(array $attrs = []): OffreAbonnement
    {
        return OffreAbonnement::query()->create(array_merge([
            'code' => 'offre-'.fake()->unique()->numberBetween(1, 99999),
            'libelle' => 'Offre test',
            'profil' => 'commercant',
            'prix_mensuel' => 5000,
            'devise' => 'XOF',
            'taux_commission' => 5,
            'essai_jours' => 0,
            'active' => true,
        ], $attrs));
    }

    public function test_souscription_essai_active_avant_paiement(): void
    {
        $user = $this->utilisateur();
        $offre = $this->offre(['essai_jours' => 30]);
        Sanctum::actingAs($user);

        $res = $this->postJson('/api/v1/subscription/subscribe', ['offre_id' => $offre->id])->assertCreated();

        $this->assertSame('actif', $res->json('abonnement.statut'));
        $abo = Abonnement::query()->latest('cree_le')->first();
        $this->assertNotNull($abo->essai_jusqu_au);
        $this->assertSame('emise', $abo->facture->statut);
    }

    public function test_souscription_payante_sans_essai_en_attente(): void
    {
        $user = $this->utilisateur();
        $offre = $this->offre();
        Sanctum::actingAs($user);

        $res = $this->postJson('/api/v1/subscription/subscribe', ['offre_id' => $offre->id])->assertCreated();

        $this->assertSame('en_attente', $res->json('abonnement.statut'));
        $this->assertNotNull($res->json('paiement.id'));
    }

    public function test_changement_offre_resilie_et_souscrit(): void
    {
        $user = $this->utilisateur();
        $offre1 = $this->offre(['prix_mensuel' => 0]);
        $offre2 = $this->offre(['prix_mensuel' => 0]);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/subscription/subscribe', ['offre_id' => $offre1->id])->assertCreated();
        $res = $this->postJson('/api/v1/subscription/change', ['offre_id' => $offre2->id])->assertCreated();

        $this->assertSame('actif', $res->json('abonnement.statut'));
        $this->assertSame($offre2->id, $res->json('abonnement.offre.id'));
        $this->assertSame(1, Abonnement::query()->where('statut', 'annule')->count());
        $this->assertSame(1, Abonnement::query()->where('statut', 'actif')->count());
    }

    public function test_command_quotidien_expire_essai_impaye_et_notifie(): void
    {
        $user = $this->utilisateur();
        $offre = $this->offre(['essai_jours' => 30]);
        $abo = app(SubscriptionService::class)->souscrire($user, $offre->id);
        // Essai terminé hier, facture toujours impayée.
        $abo->essai_jusqu_au = now()->subDay();
        $abo->echeance = now()->subDay();
        $abo->save();

        $this->artisan('subscriptions:daily')->assertSuccessful();

        $this->assertSame('impaye', $abo->fresh()->statut);
        $this->assertSame(1, Notification::query()
            ->where('utilisateur_id', $user->id)->where('contenu', 'like', '%essai%')->count());
    }

    public function test_command_quotidien_envoie_rappel_j5(): void
    {
        $user = $this->utilisateur();
        $offre = $this->offre(['prix_mensuel' => 0]);
        $abo = app(SubscriptionService::class)->souscrire($user, $offre->id);
        $abo->echeance = now()->addDays(4);
        $abo->prochain_rappel_le = now()->subHour();
        $abo->save();

        $this->artisan('subscriptions:daily')->assertSuccessful();

        $abo->refresh();
        $this->assertTrue($abo->prochain_rappel_le->isSameDay($abo->echeance->copy()->subDay()));
        $this->assertSame(1, Notification::query()
            ->where('utilisateur_id', $user->id)->where('titre', 'Échéance abonnement')->count());
    }

    public function test_recu_pdf_commande(): void
    {
        // Scénario minimal : boutique + article + commande livrée.
        $client = $this->utilisateur();
        $proprio = $this->utilisateur();
        $boutique = Boutique::query()->create([
            'nom' => 'B9', 'slug' => 'b9-'.fake()->unique()->numberBetween(1, 99999),
            'statut' => 'active', 'utilisateur_id' => $proprio->id,
        ]);
        $categorie = Categorie::query()->create(['nom' => 'Cat', 'slug' => 'cat-'.fake()->unique()->numberBetween(1, 99999)]);
        $article = Article::query()->create([
            'titre' => 'Article', 'prix' => 5000, 'devise' => 'XOF', 'stock' => 5,
            'etat' => 'publie', 'etat_produit' => 'neuf', 'boutique_id' => $boutique->id, 'categorie_id' => $categorie->id,
        ]);
        $commande = Commande::query()->create([
            'numero' => 'CMD-TEST-1', 'total' => 10000, 'frais_livraison' => 1500,
            'mode_paiement' => 'a_la_livraison', 'statut' => 'livree',
            'boutique_id' => $boutique->id, 'utilisateur_id' => $client->id,
        ]);
        LigneCommande::query()->create([
            'quantite' => 2, 'prix_unitaire' => 5000, 'devise' => 'XOF',
            'commande_id' => $commande->id, 'article_id' => $article->id,
        ]);

        Sanctum::actingAs($client);
        $res = $this->get("/api/v1/orders/{$commande->id}/receipt.pdf");

        $res->assertOk();
        $this->assertStringContainsString('application/pdf', $res->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $res->getContent());
    }

    public function test_releve_csv_portefeuille(): void
    {
        $user = $this->utilisateur();
        $portefeuille = Portefeuille::query()->create([
            'type' => 'client', 'solde' => 1000, 'devise' => 'XOF', 'utilisateur_id' => $user->id,
        ]);
        OperationPortefeuille::query()->create([
            'type' => 'credit', 'montant' => 1000, 'devise' => 'XOF',
            'libelle' => 'Test', 'portefeuille_id' => $portefeuille->id, 'date_op' => now(),
        ]);
        Sanctum::actingAs($user);

        $res = $this->get('/api/v1/wallets/statement.csv');

        $res->assertOk();
        $this->assertStringContainsString('text/csv', $res->headers->get('content-type'));
        $this->assertStringContainsString('Test', $res->streamedContent());
    }
}
