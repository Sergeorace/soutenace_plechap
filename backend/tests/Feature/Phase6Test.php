<?php

namespace Tests\Feature;

use App\Models\Boutique;
use App\Models\Commande;
use App\Models\EcritureComptable;
use App\Models\JournalAudit;
use App\Models\Notification;
use App\Models\Remboursement;
use App\Models\Role;
use App\Models\Utilisateur;
use App\Services\Paiement\PaymentService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase6Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function utilisateur(array $attrs = []): Utilisateur
    {
        return Utilisateur::query()->create(array_merge(
            ['telephone' => '+2289'.fake()->unique()->numerify('#######')],
            $attrs
        ));
    }

    private function admin(): Utilisateur
    {
        $u = $this->utilisateur();
        $u->roles()->sync(Role::query()->where('code', 'administrateur')->firstOrFail()->id);

        return $u;
    }

    private function paiementConfirme(): array
    {
        $client = $this->utilisateur();
        $boutique = Boutique::query()->create([
            'nom' => 'B', 'slug' => 'b-'.fake()->unique()->numberBetween(1, 99999),
            'statut' => 'active', 'utilisateur_id' => $this->utilisateur()->id,
            'adresse_retrait' => 'Lomé',
        ]);
        $commande = Commande::query()->create([
            'numero' => 'CMD-'.fake()->unique()->numberBetween(1000, 99999),
            'total' => 10000, 'mode_paiement' => 'mobile_money', 'statut' => 'confirmee',
            'boutique_id' => $boutique->id, 'utilisateur_id' => $client->id,
        ]);
        $service = app(PaymentService::class);
        $p = $service->initierPourCommande($commande);
        $service->confirmerWebhook($p->reference, hash_hmac('sha256', $p->reference.'|'.json_encode([]), 'plechap-sim-secret'));

        return [$client, $commande, $p->fresh()];
    }

    // ---------- Centre de notifications ----------

    public function test_notifications_index_read_all(): void
    {
        $user = $this->utilisateur();
        Notification::query()->create([
            'canal' => 'in_app', 'titre' => 'Bienvenue', 'contenu' => 'Test',
            'lue' => false, 'utilisateur_id' => $user->id,
        ]);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/notifications/unread-count')->assertOk()->assertJsonPath('non_lues', 1);
        $id = $this->getJson('/api/v1/notifications')->assertOk()->json('notifications.0.id');

        $this->postJson("/api/v1/notifications/{$id}/read")->assertOk();
        $this->getJson('/api/v1/notifications/unread-count')->assertOk()->assertJsonPath('non_lues', 0);

        // Notification d'un autre utilisateur → 404.
        $autre = $this->utilisateur();
        $n2 = Notification::query()->create([
            'canal' => 'in_app', 'titre' => 'X', 'contenu' => 'Y',
            'lue' => false, 'utilisateur_id' => $autre->id,
        ]);
        $this->postJson("/api/v1/notifications/{$n2->id}/read")->assertNotFound();
    }

    // ---------- Remboursements ----------

    public function test_remboursement_total_admin(): void
    {
        [$client, $commande, $paiement] = $this->paiementConfirme();
        Sanctum::actingAs($this->admin());

        $res = $this->postJson("/api/v1/payments/{$paiement->id}/refund", [
            'montant' => 10000, 'motif' => 'Commande jamais honorée',
        ])->assertCreated();

        $this->assertSame('rembourse', $res->json('remboursement.paiement_statut'));
        $this->assertSame('effectue', Remboursement::query()->sole()->statut);
        $this->assertSame('annule', $paiement->sequestre->fresh()->statut);
        $this->assertSame(1, EcritureComptable::query()->where('sens', 'debit')->count());
        $this->assertSame(1, JournalAudit::query()->where('action', 'paiement.remboursement')->count());
    }

    public function test_remboursement_refuse_non_admin_et_montant(): void
    {
        [, , $paiement] = $this->paiementConfirme();
        Sanctum::actingAs($this->utilisateur());
        $this->postJson("/api/v1/payments/{$paiement->id}/refund", ['montant' => 100, 'motif' => 'x'])->assertForbidden();

        Sanctum::actingAs($this->admin());
        $this->postJson("/api/v1/payments/{$paiement->id}/refund", ['montant' => 999999, 'motif' => 'x'])->assertUnprocessable();
    }

    // ---------- Admin : audit & utilisateurs ----------

    public function test_admin_audit_et_users(): void
    {
        $admin = $this->admin();
        JournalAudit::query()->create([
            'action' => 'test.action', 'cible' => 'test', 'cible_id' => (string) Str::uuid(),
            'date_action' => now(), 'utilisateur_id' => $admin->id,
        ]);
        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/admin/audit')->assertOk()
            ->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/admin/users?q=2289')->assertOk()
            ->assertJsonStructure(['utilisateurs', 'meta']);

        // Non-admin → 403.
        Sanctum::actingAs($this->utilisateur());
        $this->getJson('/api/v1/admin/audit')->assertForbidden();
        $this->getJson('/api/v1/admin/users')->assertForbidden();
    }
}
