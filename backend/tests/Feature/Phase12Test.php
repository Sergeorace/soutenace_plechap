<?php

namespace Tests\Feature;

use App\Models\Boutique;
use App\Models\Livreur;
use App\Models\ModeleMessage;
use App\Models\Role;
use App\Models\Utilisateur;
use Database\Seeders\ModeleMessageSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase12Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(ModeleMessageSeeder::class);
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

    // --- RF-SUP-01 : aide / FAQ ---

    public function test_help_faqs_public(): void
    {
        $this->getJson('/api/v1/help/faqs')->assertOk()
            ->assertJsonStructure(['faqs', 'contact']);
    }

    // --- RF-SUP-02/04 : tickets support ---

    public function test_ticket_cycle_complet(): void
    {
        $client = $this->utilisateur();
        Sanctum::actingAs($client);

        $res = $this->postJson('/api/v1/tickets', [
            'sujet' => 'Colis non reçu', 'contenu' => 'Ma livraison tarde.',
        ])->assertCreated();
        $id = $res->json('ticket.id');

        $this->getJson('/api/v1/tickets')->assertOk()->assertJsonPath('meta.total', 1);

        // Réponse client.
        $this->postJson("/api/v1/tickets/{$id}/messages", ['contenu' => 'Relance'])->assertCreated();

        // Admin répond (visible) + note interne + clôture.
        Sanctum::actingAs($this->admin());
        $this->postJson("/api/v1/admin/tickets/{$id}/reply", [
            'contenu' => 'Nous vérifions.', 'interne' => false, 'statut' => 'en_cours',
        ])->assertCreated();
        $this->postJson("/api/v1/admin/tickets/{$id}/reply", [
            'contenu' => 'Note interne confidentielle', 'interne' => true,
        ])->assertCreated();
        $this->postJson("/api/v1/admin/tickets/{$id}/reply", [
            'contenu' => 'Résolu.', 'statut' => 'resolu',
        ])->assertCreated();

        // Le client voit les messages publics mais pas la note interne.
        Sanctum::actingAs($client);
        $detail = $this->getJson("/api/v1/tickets/{$id}")->assertOk();
        $contenus = collect($detail->json('ticket.messages'))->pluck('contenu');
        $this->assertContains('Nous vérifions.', $contenus);
        $this->assertNotContains('Note interne confidentielle', $contenus);
        $this->assertSame('resolu', $detail->json('ticket.statut'));

        // Ticket résolu : plus de message client.
        $this->postJson("/api/v1/tickets/{$id}/messages", ['contenu' => 'Encore ?'])->assertUnprocessable();
    }

    public function test_ticket_interdit_etranger(): void
    {
        $client = $this->utilisateur();
        Sanctum::actingAs($client);
        $res = $this->postJson('/api/v1/tickets', ['sujet' => 'A', 'contenu' => 'B'])->assertCreated();
        $id = $res->json('ticket.id');

        Sanctum::actingAs($this->utilisateur());
        $this->getJson("/api/v1/tickets/{$id}")->assertForbidden();
        $this->getJson('/api/v1/admin/tickets')->assertForbidden();
    }

    // --- RF-SUP-05 / RF-ART-07 : signalements ---

    public function test_signalement_cycle(): void
    {
        $user = $this->utilisateur();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/reports', [
            'cible_type' => 'article', 'cible_id' => (string) Str::uuid(),
            'motif' => 'arnaque', 'description' => 'Prix suspects',
        ])->assertCreated();

        Sanctum::actingAs($this->admin());
        $list = $this->getJson('/api/v1/admin/reports')->assertOk();
        $this->assertSame(1, $list->json('meta.total'));

        $id = $list->json('signalements.0.id');
        $this->patchJson("/api/v1/admin/reports/{$id}", [
            'statut' => 'resolu', 'resolution' => 'Article masqué',
        ])->assertOk()->assertJsonPath('signalement.statut', 'resolu');
    }

    // --- RF-COM-05 : préférences notifications ---

    public function test_preferences_notifications(): void
    {
        $user = $this->utilisateur();
        Sanctum::actingAs($user);

        $res = $this->patchJson('/api/v1/me/notification-prefs', [
            'push' => false, 'sms' => true,
        ])->assertOk();
        $this->assertFalse($res->json('preferences.notifications.push'));
        $this->assertTrue($res->json('preferences.notifications.sms'));

        // Merge : in_app ajouté sans écraser push=false.
        $res = $this->patchJson('/api/v1/me/notification-prefs', ['in_app' => false])->assertOk();
        $this->assertFalse($res->json('preferences.notifications.push'));
        $this->assertFalse($res->json('preferences.notifications.in_app'));
    }

    // --- RF-RAP-02 : stats livreur ---

    public function test_stats_livreur(): void
    {
        $user = $this->utilisateur();
        Livreur::query()->create([
            'utilisateur_id' => $user->id, 'vehicule' => 'Moto', 'statut_validation' => 'valide',
        ]);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/courier/stats')->assertOk()
            ->assertJsonStructure(['total_livraisons', 'livrees', 'taux_reussite', 'gains_encaisse', 'solde_caisse']);
    }

    // --- RF-RAP-03 : dashboard admin ---

    public function test_dashboard_admin(): void
    {
        Boutique::query()->create([
            'nom' => 'B', 'slug' => 'b-'.fake()->unique()->numberBetween(1, 99999),
            'statut' => 'active', 'utilisateur_id' => $this->utilisateur()->id, 'adresse_retrait' => 'L',
        ]);
        Sanctum::actingAs($this->admin());

        $res = $this->getJson('/api/v1/admin/dashboard')->assertOk();
        $this->assertSame(1, $res->json('boutiques'));
        $this->assertArrayHasKey('litiges_ouverts', $res->json());
        $this->assertArrayHasKey('tickets_ouverts', $res->json());
    }

    // --- RF-ADM-06 : modèles de messages ---

    public function test_modeles_messages_crud(): void
    {
        Sanctum::actingAs($this->admin());

        $this->getJson('/api/v1/admin/message-templates')->assertOk()
            ->assertJsonCount(7, 'modeles');

        $res = $this->postJson('/api/v1/admin/message-templates', [
            'code' => 'test_modele', 'canal' => 'push', 'texte' => 'Bonjour {nom}', 'actif' => true,
        ])->assertCreated();
        $id = $res->json('modele.id');

        $this->patchJson("/api/v1/admin/message-templates/{$id}", ['texte' => 'Salut {nom}'])->assertOk();
        $this->assertSame('Salut {nom}', ModeleMessage::query()->findOrFail($id)->texte);

        $this->deleteJson("/api/v1/admin/message-templates/{$id}")->assertOk();
        $this->assertNull(ModeleMessage::query()->find($id));

        // Doublon de code refusé.
        $this->postJson('/api/v1/admin/message-templates', [
            'code' => 'livraison_livree', 'canal' => 'push', 'texte' => 'x',
        ])->assertUnprocessable();
    }
}
