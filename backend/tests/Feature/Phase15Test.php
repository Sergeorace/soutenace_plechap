<?php

namespace Tests\Feature;

use App\Models\Adresse;
use App\Models\Boutique;
use App\Models\Commande;
use App\Models\DisponibiliteLivreur;
use App\Models\Livraison;
use App\Models\Livreur;
use App\Models\OffreCourse;
use App\Models\Utilisateur;
use App\Models\Zone;
use App\Services\Livraison\DeliveryService;
use Database\Seeders\ModeleMessageSeeder;
use Database\Seeders\ZoneSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase15Test extends TestCase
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

    private function livreurDisponible(): Livreur
    {
        $livreur = Livreur::query()->create([
            'utilisateur_id' => $this->utilisateur()->id,
            'vehicule' => 'Moto', 'statut_validation' => 'valide',
        ]);
        DisponibiliteLivreur::query()->create(['livreur_id' => $livreur->id, 'etat' => 'disponible', 'depuis' => now()]);

        return $livreur;
    }

    private function livraisonEchec(?Livreur $livreur = null): Livraison
    {
        $proprio = $this->utilisateur();
        $boutique = Boutique::query()->create([
            'nom' => 'B15', 'slug' => 'b15-'.fake()->unique()->numberBetween(1, 99999),
            'statut' => 'active', 'utilisateur_id' => $proprio->id, 'adresse_retrait' => 'Lomé',
        ]);
        $client = $this->utilisateur();
        $commande = Commande::query()->create([
            'numero' => 'CMD-'.fake()->unique()->numberBetween(1000, 99999),
            'total' => 10000, 'frais_livraison' => 2000, 'mode_paiement' => 'a_la_livraison',
            'statut' => 'confirmee', 'boutique_id' => $boutique->id, 'utilisateur_id' => $client->id,
        ]);
        $livraison = app(DeliveryService::class)->creerPourCommande($commande);
        $livraison->statut = 'echec_livraison';
        $livraison->livreur_id = $livreur?->id;
        $livraison->maj_le = now();
        $livraison->save();

        return $livraison;
    }

    private function position(Livreur $livreur, float $lat, float $lon): void
    {
        DB::insert(
            'INSERT INTO position_gps (id, livreur_id, vitesse, releve_le, position)
             VALUES (?, ?, NULL, ?, ST_GeogFromText(?))',
            [(string) Str::uuid(), $livreur->id, now()->toDateTimeString(), "SRID=4326;POINT({$lon} {$lat})"]
        );
    }

    // --- RF-LIV-06 : réattribution automatique ---

    public function test_reattribution_auto_livraison_echec(): void
    {
        $echec = $this->livreurDisponible(); // disponible → recevra les nouvelles offres
        $livraison = $this->livraisonEchec($this->livreurDisponible());

        $this->artisan('livraisons:reattribution')->assertSuccessful();

        $livraison->refresh();
        $this->assertSame('en_attente_livreur', $livraison->statut);
        $this->assertNull($livraison->livreur_id);
        $this->assertSame(1, $livraison->reattributions);
        $this->assertGreaterThan(0, OffreCourse::query()->where('livraison_id', $livraison->id)->count());
        $this->assertNotNull($echec->id); // sanity
    }

    public function test_reattribution_limitee(): void
    {
        $this->livreurDisponible();
        $livraison = $this->livraisonEchec();
        $livraison->reattributions = 3;
        $livraison->save();

        $this->artisan('livraisons:reattribution')->assertSuccessful();
        $this->assertSame('echec_livraison', $livraison->fresh()->statut);
        $this->assertSame(3, $livraison->fresh()->reattributions);
    }

    // --- RF-COM-04 : priorité proximité dans les offres ---

    public function test_offres_priorisent_livreur_proche(): void
    {
        $proprio = $this->utilisateur();
        $boutique = Boutique::query()->create([
            'nom' => 'B15b', 'slug' => 'b15b-'.fake()->unique()->numberBetween(1, 99999),
            'statut' => 'active', 'utilisateur_id' => $proprio->id, 'adresse_retrait' => 'Lomé',
        ]);
        $client = $this->utilisateur();
        $adresse = Adresse::query()->create([
            'libelle' => 'Domicile', 'quartier' => 'Bè', 'ville' => 'Lomé',
            'utilisateur_id' => $client->id, 'zone_id' => Zone::query()->firstOrFail()->id,
        ]);
        DB::statement('UPDATE adresse SET position = ST_GeogFromText(?) WHERE id = ?',
            ['SRID=4326;POINT(1.23 6.17)', $adresse->id]);

        $commande = Commande::query()->create([
            'numero' => 'CMD-'.fake()->unique()->numberBetween(1000, 99999),
            'total' => 10000, 'frais_livraison' => 2000, 'mode_paiement' => 'a_la_livraison',
            'statut' => 'confirmee', 'boutique_id' => $boutique->id, 'utilisateur_id' => $client->id,
            'adresse_id' => $adresse->id,
        ]);
        $livraison = app(DeliveryService::class)->creerPourCommande($commande);

        $proche = $this->livreurDisponible();
        $eloigne = $this->livreurDisponible();
        // Proche : ~200 m du retrait ; eloigné : ~20 km.
        $this->position($proche, 6.171, 1.230);
        $this->position($eloigne, 6.35, 1.40);

        $offres = app(DeliveryService::class)->envoyerOffres($livraison);

        $this->assertCount(2, $offres);
        $this->assertSame($proche->id, $offres[0]->livreur_id);
        $this->assertSame($eloigne->id, $offres[1]->livreur_id);
    }
}
