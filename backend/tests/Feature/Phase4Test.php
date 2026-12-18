<?php

namespace Tests\Feature;

use App\Models\Adresse;
use App\Models\Boutique;
use App\Models\Commande;
use App\Models\DisponibiliteLivreur;
use App\Models\Livraison;
use App\Models\Livreur;
use App\Models\Notification;
use App\Models\OffreCourse;
use App\Models\PositionGps;
use App\Models\PreuveLivraison;
use App\Models\Utilisateur;
use App\Models\Zone;
use App\Services\Livraison\DeliveryService;
use Database\Seeders\ModeleMessageSeeder;
use Database\Seeders\ZoneSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class Phase4Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ModeleMessageSeeder::class);
        $this->seed(ZoneSeeder::class);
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
            'nom' => 'Boutique Liv',
            'slug' => 'boutique-liv-'.fake()->unique()->numberBetween(1, 99999),
            'statut' => 'active',
            'utilisateur_id' => $proprio->id,
            'adresse_retrait' => 'Rue du Commerce, Lomé',
        ]);
    }

    private function adresseAvecPosition(Utilisateur $user, float $lat = 6.17, float $lon = 1.23): Adresse
    {
        $a = Adresse::query()->create([
            'libelle' => 'Domicile',
            'quartier' => 'Bè-Kpota',
            'ville' => 'Lomé',
            'utilisateur_id' => $user->id,
            'zone_id' => Zone::query()->firstOrFail()->id,
        ]);
        DB::statement('UPDATE adresse SET position = ST_GeogFromText(?) WHERE id = ?',
            ["SRID=4326;POINT({$lon} {$lat})", $a->id]);

        return $a;
    }

    private function commandeConfirmee(Utilisateur $client, Boutique $boutique, ?Adresse $adresse = null): Commande
    {
        return Commande::query()->create([
            'numero' => 'CMD-'.fake()->unique()->numberBetween(1000, 99999),
            'total' => 12500,
            'frais_livraison' => 2500,
            'mode_paiement' => 'a_la_livraison',
            'statut' => 'confirmee',
            'boutique_id' => $boutique->id,
            'utilisateur_id' => $client->id,
            'adresse_id' => $adresse?->id,
        ]);
    }

    private function livreurValide(array $attrs = []): Livreur
    {
        $user = $this->utilisateur();
        $livreur = Livreur::query()->create(array_merge([
            'utilisateur_id' => $user->id,
            'vehicule' => 'Moto',
            'statut_validation' => 'valide',
        ], $attrs));
        DisponibiliteLivreur::query()->create(['livreur_id' => $livreur->id, 'etat' => 'disponible', 'depuis' => now()]);

        return $livreur;
    }

    /** Scénario complet : client + commerçant + commande confirmée + livraison. */
    private function scenario(): array
    {
        $client = $this->utilisateur();
        $proprio = $this->utilisateur();
        $boutique = $this->boutique($proprio);
        $adresse = $this->adresseAvecPosition($client);
        $commande = $this->commandeConfirmee($client, $boutique, $adresse);
        $livraison = app(DeliveryService::class)->creerPourCommande($commande);

        return [$client, $proprio, $boutique, $adresse, $commande, $livraison];
    }

    // ---------- Création & notification ----------

    public function test_livraison_creee_avec_code_et_notification(): void
    {
        [, , , , , $livraison] = $this->scenario();

        $this->assertSame('en_attente_livreur', $livraison->statut);
        $this->assertNotNull($livraison->code_remise_hache);
        $this->assertStringStartsWith('LV-', $livraison->numero_suivi);

        // Le client a été notifié (canal sms) avec le code de remise.
        $notif = Notification::query()->latest('cree_le')->first();
        $this->assertNotNull($notif);
        $this->assertMatchesRegularExpression('/Code de remise : \d{4}/', $notif->contenu);
    }

    public function test_double_livraison_refusee(): void
    {
        [, , , , $commande] = $this->scenario();
        $this->expectException(HttpException::class);
        app(DeliveryService::class)->creerPourCommande($commande);
    }

    // ---------- Attribution ----------

    public function test_attribution_manuelle(): void
    {
        [$client, $proprio, $boutique, , , $livraison] = $this->scenario();
        $livreur = $this->livreurValide();

        Sanctum::actingAs($proprio);
        $this->postJson("/api/v1/deliveries/{$livraison->id}/assign", ['livreur_id' => $livreur->id])
            ->assertOk()
            ->assertJsonPath('livraison.statut', 'assignee')
            ->assertJsonPath('livraison.livreur.id', $livreur->id);

        $this->assertSame(2, $livraison->fresh()->historique()->count());
    }

    public function test_attribution_livreur_non_valide_refusee(): void
    {
        [, $proprio, , , , $livraison] = $this->scenario();
        $livreur = $this->livreurValide(['statut_validation' => 'en_attente']);

        Sanctum::actingAs($proprio);
        $this->postJson("/api/v1/deliveries/{$livraison->id}/assign", ['livreur_id' => $livreur->id])
            ->assertUnprocessable();
    }

    public function test_offres_auto_puis_acceptation(): void
    {
        [$client, $proprio, , , , $livraison] = $this->scenario();
        $livreur = $this->livreurValide();

        Sanctum::actingAs($proprio);
        $this->postJson("/api/v1/deliveries/{$livraison->id}/offers", ['duree_secondes' => 60])
            ->assertOk()->assertJsonPath('offres', 1);

        $offre = OffreCourse::query()->firstOrFail();
        $this->assertSame($livreur->id, $offre->livreur_id);
        $this->assertTrue($offre->expire_le->isFuture());

        // Le livreur accepte via l'app.
        Sanctum::actingAs($livreur->utilisateur);
        $this->postJson("/api/v1/courier/offers/{$offre->id}/accept")
            ->assertOk()->assertJsonPath('livraison.statut', 'assignee');

        $this->assertSame('acceptee', $offre->fresh()->reponse);
        $this->assertSame($livreur->id, $livraison->fresh()->livreur_id);
    }

    public function test_offre_expiree_refusee(): void
    {
        [, , , , , $livraison] = $this->scenario();
        $livreur = $this->livreurValide();
        $offre = OffreCourse::query()->create([
            'livraison_id' => $livraison->id,
            'livreur_id' => $livreur->id,
            'gain' => 2500,
            'expire_le' => now()->subMinute(),
        ]);

        Sanctum::actingAs($livreur->utilisateur);
        $this->postJson("/api/v1/courier/offers/{$offre->id}/accept")->assertUnprocessable();
    }

    public function test_refus_offre(): void
    {
        [, , , , , $livraison] = $this->scenario();
        $livreur = $this->livreurValide();
        $offre = OffreCourse::query()->create([
            'livraison_id' => $livraison->id,
            'livreur_id' => $livreur->id,
            'gain' => 2500,
            'expire_le' => now()->addMinute(),
        ]);

        Sanctum::actingAs($livreur->utilisateur);
        $this->postJson("/api/v1/courier/offers/{$offre->id}/decline")
            ->assertOk()->assertJsonPath('offre.reponse', 'refusee');
    }

    // ---------- Positions GPS, ETA, suivi ----------

    public function test_positions_gps_et_suivi_public(): void
    {
        [, , , , , $livraison] = $this->scenario();
        $livreur = $this->livreurValide();
        $livraison->livreur_id = $livreur->id;
        $livraison->statut = 'en_cours_livraison';
        $livraison->save();

        Sanctum::actingAs($livreur->utilisateur);
        $this->postJson('/api/v1/courier/positions', [
            'positions' => [
                ['latitude' => 6.18, 'longitude' => 1.24, 'vitesse' => 5.5],
                ['latitude' => 6.181, 'longitude' => 1.241],
            ],
        ])->assertCreated()->assertJsonPath('enregistrees', 2);

        $this->assertSame(2, PositionGps::query()->count());

        // Suivi public : position + ETA exposés, pas de données perso.
        $track = $this->getJson("/api/v1/tracking/{$livraison->numero_suivi}")->assertOk();
        $this->assertSame('en_cours_livraison', $track->json('statut'));
        $this->assertNotNull($track->json('position'));
        $this->assertNotNull($track->json('eta'));
        $this->assertArrayNotHasKey('code_remise_hache', $track->json());
        $this->assertArrayNotHasKey('utilisateur_id', $track->json('livreur') ?? []);
    }

    public function test_suivi_inconnu_404(): void
    {
        $this->getJson('/api/v1/tracking/LV-20990101-9999')->assertNotFound();
    }

    // ---------- Livraison : code + géofence ----------

    private function livraisonEnCours(): array
    {
        [$client, , , $adresse, $commande, $livraison] = $this->scenario();
        $livreur = $this->livreurValide();
        $livraison->livreur_id = $livreur->id;
        $livraison->statut = 'en_cours_livraison';
        $livraison->save();

        return [$livreur, $livraison, $adresse];
    }

    private function codeDe(Livraison $livraison): string
    {
        // Le code en clair n'est jamais stocké : on le lit dans la notification.
        $notif = Notification::query()
            ->where('utilisateur_id', $livraison->commande->utilisateur_id)
            ->where('contenu', 'like', '%Code de remise :%')
            ->latest('cree_le')->firstOrFail();

        return substr($notif->contenu, strpos($notif->contenu, 'Code de remise : ') + 17, 4);
    }

    public function test_deliver_mauvais_code_refuse(): void
    {
        [$livreur, $livraison] = $this->livraisonEnCours();
        Sanctum::actingAs($livreur->utilisateur);

        $this->postJson("/api/v1/courier/missions/{$livraison->id}/deliver", [
            'code' => '0000',
            'latitude' => 6.17, 'longitude' => 1.23,
        ])->assertUnprocessable();
    }

    public function test_deliver_hors_geofence_refuse(): void
    {
        [$livreur, $livraison] = $this->livraisonEnCours();
        Sanctum::actingAs($livreur->utilisateur);

        // Code correct mais position à ~11 km (hors 150 m).
        $code = $this->codeDe($livraison);
        $this->postJson("/api/v1/courier/missions/{$livraison->id}/deliver", [
            'code' => $code,
            'latitude' => 6.30, 'longitude' => 1.40,
        ])->assertUnprocessable();
    }

    public function test_deliver_ok_puis_commande_livree(): void
    {
        [$livreur, $livraison] = $this->livraisonEnCours();
        Sanctum::actingAs($livreur->utilisateur);

        $code = $this->codeDe($livraison);
        $this->postJson("/api/v1/courier/missions/{$livraison->id}/deliver", [
            'code' => $code,
            'latitude' => 6.1705, 'longitude' => 1.2305,
        ])->assertOk()->assertJsonPath('livraison.statut', 'livree');

        $this->assertSame('livree', $livraison->commande->fresh()->statut);
        $this->assertSame(12500, (int) $livraison->fresh()->montant_encaisse);
        $this->assertSame(1, PreuveLivraison::query()->where('type', 'code')->count());
    }

    public function test_deliver_sans_position_code_seul(): void
    {
        [$livreur, $livraison] = $this->livraisonEnCours();
        Sanctum::actingAs($livreur->utilisateur);

        $code = $this->codeDe($livraison);
        $this->postJson("/api/v1/courier/missions/{$livraison->id}/deliver", ['code' => $code])
            ->assertOk()->assertJsonPath('livraison.statut', 'livree');
    }

    // ---------- Cycle complet & accès ----------

    public function test_cycle_complet_retrait_livraison(): void
    {
        [$client, $proprio, , , , $livraison] = $this->scenario();
        $livreur = $this->livreurValide();

        Sanctum::actingAs($proprio);
        $this->postJson("/api/v1/deliveries/{$livraison->id}/assign", ['livreur_id' => $livreur->id])->assertOk();

        Sanctum::actingAs($livreur->utilisateur);
        foreach (['acceptee', 'en_route_retrait', 'colis_recupere', 'en_cours_livraison', 'arrive_destination'] as $s) {
            $this->postJson("/api/v1/courier/missions/{$livraison->id}/status", ['statut' => $s])->assertOk();
        }

        $code = $this->codeDe($livraison);
        $this->postJson("/api/v1/courier/missions/{$livraison->id}/deliver", [
            'code' => $code, 'latitude' => 6.17, 'longitude' => 1.23,
        ])->assertOk();

        // Le client voit sa livraison livrée.
        Sanctum::actingAs($client);
        $this->getJson("/api/v1/deliveries/{$livraison->id}")
            ->assertOk()->assertJsonPath('livraison.statut', 'livree');
        $this->getJson('/api/v1/deliveries/mine')->assertOk();
    }

    public function test_acces_livraison_refuse_aux_etrangers(): void
    {
        [, , , , , $livraison] = $this->scenario();
        $etranger = $this->utilisateur();
        Sanctum::actingAs($etranger);
        $this->getJson("/api/v1/deliveries/{$livraison->id}")->assertForbidden();
    }

    public function test_livreur_non_inscrit_404(): void
    {
        $user = $this->utilisateur();
        Sanctum::actingAs($user);
        $this->getJson('/api/v1/courier/missions')->assertNotFound();
    }

    public function test_inscription_livreur_et_disponibilite(): void
    {
        $user = $this->utilisateur();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/courier/register', ['vehicule' => 'Vélo', 'plaque' => 'TG-123'])
            ->assertCreated()->assertJsonPath('livreur.statut_validation', 'en_attente');

        $livreur = Livreur::query()->where('utilisateur_id', $user->id)->firstOrFail();
        $this->postJson('/api/v1/courier/availability', ['etat' => 'disponible'])->assertOk();
        $this->assertSame('disponible', $livreur->fresh()->disponibilite->etat);
    }

    public function test_page_suivi_web(): void
    {
        [, , , , , $livraison] = $this->scenario();
        $this->get("/suivi/{$livraison->numero_suivi}")->assertOk();
        $this->get('/suivi/PAS-UN-NUMERO')->assertNotFound();
    }
}
