<?php

namespace Tests\Feature;

use App\Models\GeoUnite;
use Database\Seeders\GeographieTogoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Référentiel géographique Togo (régions → localités). */
class Phase23Test extends TestCase
{
    use RefreshDatabase;

    public function test_regions_cinq_regions(): void
    {
        $this->seed(GeographieTogoSeeder::class);

        $res = $this->getJson('/api/v1/geo/regions')->assertOk();
        $regions = $res->json('regions');
        $this->assertCount(5, $regions);
        $noms = array_column($regions, 'nom');
        foreach (['Maritime', 'Plateaux', 'Centrale', 'Kara', 'Savanes'] as $attendu) {
            $this->assertContains($attendu, $noms);
        }
    }

    public function test_hierarchie_et_compteurs(): void
    {
        $this->seed(GeographieTogoSeeder::class);

        $this->assertSame(117, GeoUnite::query()->where('type', 'commune')->count());
        $this->assertSame(385, GeoUnite::query()->where('type', 'canton')->count());
        $this->assertSame(373, GeoUnite::query()->where('type', 'localite')->count());

        // Chaque commune a une préfecture parente ; chaque canton aussi.
        $orphelines = GeoUnite::query()->whereIn('type', ['commune', 'canton', 'quartier'])
            ->whereNull('parent_id')->count();
        $this->assertSame(0, $orphelines);
    }

    public function test_recherche_insensible_accents(): void
    {
        $this->seed(GeographieTogoSeeder::class);

        // « agoe » sans accents doit trouver « Agoè-Nyivé ».
        $res = $this->getJson('/api/v1/geo/search?q=agoe&limit=5')->assertOk();
        $noms = array_column($res->json('resultats'), 'nom');
        $this->assertNotEmpty($noms);
        $this->assertStringContainsStringIgnoringCase('nyiv', implode(',', $noms));

        // Filtre par type.
        $res = $this->getJson('/api/v1/geo/search?q=maritime&type=region')->assertOk();
        $this->assertCount(1, $res->json('resultats'));
        $this->assertSame('region', $res->json('resultats.0.type'));
    }

    public function test_arbre_et_couverture(): void
    {
        $this->seed(GeographieTogoSeeder::class);

        $maritime = GeoUnite::query()->where('type', 'region')->where('nom', 'Maritime')->firstOrFail();
        $pref = $this->getJson('/api/v1/geo/tree?parent_id='.$maritime->id)->assertOk();
        $this->assertNotEmpty($pref->json('unites'));

        $couverture = $this->getJson('/api/v1/geo/coverage')->assertOk();
        $this->assertSame(5, $couverture->json('couverture.region.total'));
        $this->assertSame(373, $couverture->json('couverture.localite.avec_geom'));
    }

    public function test_search_reste_local(): void
    {
        // Recherche sans auth (endpoint public).
        $this->getJson('/api/v1/geo/search?q=lom')->assertOk();
        $this->getJson('/api/v1/geo/search?q=a')->assertUnprocessable(); // min:2
    }
}
