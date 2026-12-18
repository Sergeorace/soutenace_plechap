<?php

namespace Tests\Feature;

use App\Models\Abonnement;
use App\Models\Adresse;
use App\Models\Avis;
use App\Models\Boutique;
use App\Models\Commande;
use App\Models\Commission;
use App\Models\DisponibiliteLivreur;
use App\Models\EcritureComptable;
use App\Models\FactureAbonnement;
use App\Models\Livreur;
use App\Models\Notification;
use App\Models\OffreAbonnement;
use App\Models\Paiement;
use App\Models\Portefeuille;
use App\Models\Role;
use App\Models\Sequestre;
use App\Models\Utilisateur;
use App\Models\Zone;
use App\Services\Livraison\DeliveryService;
use App\Services\Paiement\PaymentService;
use Database\Seeders\ModeleMessageSeeder;
use Database\Seeders\OffreAbonnementSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ZoneSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class Phase5Test extends TestCase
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

    private function boutique(Utilisateur $proprio): Boutique
    {
        return Boutique::query()->create([
            'nom' => 'Boutique P5',
            'slug' => 'boutique-p5-'.fake()->unique()->numberBetween(1, 99999),
            'statut' => 'active',
            'utilisateur_id' => $proprio->id,
            'adresse_retrait' => 'Rue du Commerce, Lomé',
        ]);
    }

    private function commande(Utilisateur $client, Boutique $boutique, string $mode = 'mobile_money'): Commande
    {
        return Commande::query()->create([
            'numero' => 'CMD-'.fake()->unique()->numberBetween(1000, 99999),
            'total' => 12500,
            'frais_livraison' => 2500,
            'mode_paiement' => $mode,
            'statut' => 'confirmee',
            'boutique_id' => $boutique->id,
            'utilisateur_id' => $client->id,
        ]);
    }

    private function livreurValide(): Livreur
    {
        $user = $this->utilisateur();
        $livreur = Livreur::query()->create([
            'utilisateur_id' => $user->id,
            'vehicule' => 'Moto',
            'statut_validation' => 'valide',
        ]);
        DisponibiliteLivreur::query()->create(['livreur_id' => $livreur->id, 'etat' => 'disponible', 'depuis' => now()]);

        return $livreur;
    }

    private function adresseAvecPosition(Utilisateur $user): Adresse
    {
        $a = Adresse::query()->create([
            'libelle' => 'Domicile',
            'quartier' => 'Bè-Kpota',
            'ville' => 'Lomé',
            'utilisateur_id' => $user->id,
            'zone_id' => Zone::query()->firstOrFail()->id,
        ]);
        DB::statement('UPDATE adresse SET position = ST_GeogFromText(?) WHERE id = ?',
            ['SRID=4326;POINT(1.23 6.17)', $a->id]);

        return $a;
    }

    private function signature(string $reference, array $payload = []): string
    {
        return hash_hmac('sha256', $reference.'|'.json_encode($payload),
            config('services.mobile_money.webhook_secret', 'plechap-sim-secret'));
    }

    // ---------- Paiements mobile money ----------

    public function test_initier_paiement_puis_webhook_confirme_et_sequestre(): void
    {
        $client = $this->utilisateur();
        $proprio = $this->utilisateur();
        $boutique = $this->boutique($proprio);
        $commande = $this->commande($client, $boutique);
        Sanctum::actingAs($client);

        $res = $this->postJson('/api/v1/payments', ['commande_id' => $commande->id])
            ->assertCreated();
        $paiement = Paiement::query()->findOrFail($res->json('paiement.id'));
        $this->assertSame('en_attente', $paiement->statut);
        $this->assertSame(12500, (int) $paiement->montant);

        // Webhook valide → confirmé + séquestre bloqué + écriture comptable.
        $this->postJson('/api/v1/webhooks/payment/tmoney', [
            'reference' => $paiement->reference,
            'statut' => 'success',
            'payload' => ['tx' => 'abc123'],
        ], ['X-Signature' => $this->signature($paiement->reference, ['tx' => 'abc123'])])
            ->assertOk()->assertJsonPath('paiement.statut', 'confirme');

        $this->assertSame('bloque', Sequestre::query()->sole()->statut);
        $this->assertSame(12500, (int) Sequestre::query()->sole()->montant);
        $this->assertSame(1, EcritureComptable::query()->where('sens', 'credit')->count());
    }

    public function test_webhook_idempotent_et_signature_requise(): void
    {
        $client = $this->utilisateur();
        $proprio = $this->utilisateur();
        $commande = $this->commande($client, $this->boutique($proprio));
        $paiement = app(PaymentService::class)->initierPourCommande($commande);

        $payload = ['tx' => 'x1'];
        $sig = $this->signature($paiement->reference, $payload);

        // Signature invalide → 401.
        $this->postJson('/api/v1/webhooks/payment/tmoney', [
            'reference' => $paiement->reference, 'statut' => 'success', 'payload' => $payload,
        ], ['X-Signature' => 'mauvaise'])->assertUnauthorized();

        // Deux confirmations → une seule séquestre.
        foreach ([0, 1] as $_) {
            $this->postJson('/api/v1/webhooks/payment/tmoney', [
                'reference' => $paiement->reference, 'statut' => 'success', 'payload' => $payload,
            ], ['X-Signature' => $sig])->assertOk();
        }
        $this->assertSame(1, Sequestre::query()->count());
        $this->assertSame('confirme', $paiement->fresh()->statut);
    }

    public function test_paiement_deja_confirme_refuse_nouvel_init(): void
    {
        $client = $this->utilisateur();
        $commande = $this->commande($client, $this->boutique($this->utilisateur()));
        $service = app(PaymentService::class);
        $service->initierPourCommande($commande);
        $p = $commande->paiements()->first();
        $service->confirmerWebhook($p->reference, $this->signature($p->reference, []));

        $this->expectException(HttpException::class);
        $service->initierPourCommande($commande);
    }

    // ---------- Séquestre & reversements ----------

    public function test_liberation_sequestre_credite_boutique_net_commission(): void
    {
        $client = $this->utilisateur();
        $proprio = $this->utilisateur();
        $boutique = $this->boutique($proprio);
        $commande = $this->commande($client, $boutique);
        $service = app(PaymentService::class);

        // Abonnement pro actif → commission 2 %.
        Abonnement::query()->create([
            'statut' => 'actif', 'debut' => now(), 'echeance' => now()->addMonth(),
            'profil' => 'commercant', 'offre_abonnement_id' => OffreAbonnement::query()->where('code', 'pro_commercant')->where('profil', 'commercant')->firstOrFail()->id,
            'utilisateur_id' => $proprio->id,
            'boutique_id' => $boutique->id,
        ]);

        $paiement = $service->initierPourCommande($commande);
        $service->confirmerWebhook($paiement->reference, $this->signature($paiement->reference, []));
        $service->libererSequestre($commande);

        $portefeuille = Portefeuille::query()->where('boutique_id', $boutique->id)->sole();
        $this->assertSame(12250, (int) $portefeuille->solde); // 12500 - 2 %
        $this->assertSame('libere', Sequestre::query()->sole()->statut);
        $this->assertSame(250, (int) Commission::query()->sole()->montant);
    }

    public function test_reversement_boutique_et_portefeuilles(): void
    {
        $proprio = $this->utilisateur();
        $boutique = $this->boutique($proprio);
        $service = app(PaymentService::class);
        $service->portefeuilleBoutique($boutique->id, create: true);
        Portefeuille::query()->where('boutique_id', $boutique->id)->update(['solde' => 8000]);
        Sanctum::actingAs($proprio);

        $this->postJson("/api/v1/shops/{$boutique->id}/payouts", ['montant' => 3000])
            ->assertCreated()->assertJsonPath('operation.solde', 5000);

        // Solde insuffisant → 422.
        $this->postJson("/api/v1/shops/{$boutique->id}/payouts", ['montant' => 99999])
            ->assertUnprocessable();

        $this->getJson('/api/v1/wallets')->assertOk()
            ->assertJsonPath('portefeuilles.0.solde', 5000);
    }

    public function test_encaissement_especes_a_la_livraison_et_reversement_livreur(): void
    {
        $client = $this->utilisateur();
        $adresse = $this->adresseAvecPosition($client);
        $commande = $this->commande($client, $this->boutique($this->utilisateur()), 'a_la_livraison');
        $commande->adresse_id = $adresse->id;
        $commande->save();
        $livraison = app(DeliveryService::class)->creerPourCommande($commande->fresh());
        $livreur = $this->livreurValide();
        $livraison->livreur_id = $livreur->id;
        $livraison->statut = 'en_cours_livraison';
        $livraison->save();

        $service = app(PaymentService::class);
        $contenu = Notification::query()->where('contenu', 'like', '%Code de remise :%')
            ->latest('cree_le')->firstOrFail()->contenu;
        $code = substr($contenu, strpos($contenu, 'Code de remise : ') + 17, 4);
        app(DeliveryService::class)->deliver($livraison->fresh(), $livreur, $code, 6.1705, 1.2305, $livreur->utilisateur);

        // Paiement espèces tracé + solde caisse livreur.
        $this->assertSame(1, Paiement::query()->where('operateur', 'especes')->where('statut', 'confirme')->count());
        $this->assertSame(12500, app(DeliveryService::class)->soldeCaisse($livreur));

        // Reversement livreur.
        $rev = $service->reversementLivreur($livreur, 5000);
        $this->assertSame('effectue', $rev->statut);
        $this->assertSame(7500, app(DeliveryService::class)->soldeCaisse($livreur->fresh()));
    }

    // ---------- Abonnements ----------

    public function test_catalogue_et_abonnement_gratuit(): void
    {
        $user = $this->utilisateur();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/subscription/plans')->assertOk()
            ->assertJsonCount(4, 'plans');

        $gratuit = OffreAbonnement::query()->where('code', 'gratuit_commercant')->where('profil', 'commercant')->firstOrFail();
        $this->postJson('/api/v1/subscription/subscribe', ['offre_id' => $gratuit->id])
            ->assertCreated()->assertJsonPath('abonnement.statut', 'actif');

        $this->getJson('/api/v1/subscription/me')->assertOk()
            ->assertJsonPath('offre.code', 'gratuit_commercant');
    }

    public function test_abonnement_payant_active_apres_webhook(): void
    {
        $proprio = $this->utilisateur();
        $boutique = $this->boutique($proprio);
        // Donne le rôle commerçant pour l'offre effective.
        $proprio->roles()->sync(Role::query()->where('code', 'commercant')->firstOrFail()->id);
        Sanctum::actingAs($proprio);

        $offre = OffreAbonnement::query()->where('code', 'pro_commercant')->where('profil', 'commercant')->firstOrFail();
        $res = $this->postJson('/api/v1/subscription/subscribe', ['offre_id' => $offre->id])
            ->assertCreated()->assertJsonPath('abonnement.statut', 'en_attente');

        $paiementId = $res->json('paiement.id');
        $paiement = Paiement::query()->findOrFail($paiementId);
        $this->assertSame('abonnement', $paiement->type);

        // Simulation du paiement → webhook → abonnement actif + facture payée.
        $this->postJson('/api/v1/webhooks/payment/tmoney', [
            'reference' => $paiement->reference, 'statut' => 'success', 'payload' => [],
        ], ['X-Signature' => $this->signature($paiement->reference, [])])->assertOk();

        $this->assertSame('actif', Abonnement::query()->sole()->statut);
        $this->assertSame('payee', FactureAbonnement::query()->sole()->statut);
    }

    public function test_stats_abonnements_admin(): void
    {
        $admin = $this->utilisateur();
        $admin->roles()->sync(Role::query()->where('code', 'administrateur')->firstOrFail()->id);
        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/admin/subscriptions/stats')->assertOk()
            ->assertJsonStructure(['par_statut', 'mrr', 'total']);
    }

    // ---------- Litiges & avis ----------

    public function test_litige_cycle_complet(): void
    {
        $client = $this->utilisateur();
        $proprio = $this->utilisateur();
        $commande = $this->commande($client, $this->boutique($proprio), 'a_la_livraison');
        Sanctum::actingAs($client);

        $litige = $this->postJson('/api/v1/litiges', [
            'commande_id' => $commande->id, 'motif' => 'litige_livraison', 'description' => 'Colis endommagé',
        ])->assertCreated()->json('litige.id');

        $this->getJson('/api/v1/litiges/mine')->assertOk()->assertJsonCount(1, 'litiges');

        // Un tiers ne peut pas résoudre.
        $autre = $this->utilisateur();
        Sanctum::actingAs($autre);
        $this->getJson('/api/v1/admin/litiges')->assertForbidden();

        $admin = $this->utilisateur();
        $admin->roles()->sync(Role::query()->where('code', 'administrateur')->firstOrFail()->id);
        Sanctum::actingAs($admin);
        $this->postJson("/api/v1/admin/litiges/{$litige}/resolve", [
            'decision' => 'resolu', 'commentaire' => 'Remboursement accordé',
        ])->assertOk()->assertJsonPath('litige.statut', 'resolu');
    }

    public function test_avis_boutique_exige_commande_livree(): void
    {
        $client = $this->utilisateur();
        $proprio = $this->utilisateur();
        $boutique = $this->boutique($proprio);
        $commande = $this->commande($client, $boutique, 'a_la_livraison');
        Sanctum::actingAs($client);

        // Commande non livrée → refus.
        $this->postJson('/api/v1/avis', [
            'cible_type' => 'boutique', 'cible_id' => $boutique->id, 'note' => 5,
        ])->assertUnprocessable();

        $commande->statut = 'livree';
        $commande->save();

        $this->postJson('/api/v1/avis', [
            'cible_type' => 'boutique', 'cible_id' => $boutique->id, 'note' => 4, 'commentaire' => 'Top',
            'commande_id' => $commande->id,
        ])->assertCreated();

        $this->getJson("/api/v1/boutiques/{$boutique->id}/avis")->assertOk()
            ->assertJsonPath('note_moyenne', 4)
            ->assertJsonCount(1, 'avis');
    }

    // ---------- Rapports ----------

    public function test_rapport_ventes_csv(): void
    {
        $proprio = $this->utilisateur();
        $boutique = $this->boutique($proprio);
        $commande = $this->commande($this->utilisateur(), $boutique, 'a_la_livraison');
        $commande->statut = 'livree';
        $commande->save();
        Sanctum::actingAs($proprio);

        $res = $this->get("/api/v1/shops/{$boutique->id}/reports/sales.csv");
        $res->assertOk();
        $this->assertStringContainsString('text/csv', (string) $res->headers->get('content-type'));
        $this->assertStringContainsString($commande->numero, $res->streamedContent());
    }

    public function test_rapport_finance_admin_seulement(): void
    {
        $user = $this->utilisateur();
        Sanctum::actingAs($user);
        $this->get('/api/v1/admin/reports/finance.csv')->assertForbidden();

        $admin = $this->utilisateur();
        $admin->roles()->sync(Role::query()->where('code', 'administrateur')->firstOrFail()->id);
        Sanctum::actingAs($admin);
        $this->get('/api/v1/admin/reports/finance.csv')->assertOk();
    }
}
