<?php

namespace Database\Seeders;

use App\Models\GeoUnite;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Référentiel géographique du Togo (5 régions → localités).
 *
 * Sources (données versionnées dans database/data/geographie/) :
 *  - gaisoft/Subdivision_administrative_Togo (ODbL) : hiérarchie
 *    régions/préfectures/communes/cantons/villes/quartiers.
 *  - HDX cod-ab-tgo (OCHA COD-AB) : polygones et 373 localités
 *    (villages, lieux-dits) rattachées aux préfectures.
 *
 * Écarts documentés : gaisoft = 39 préfectures / 385 cantons ;
 * HDX = 40 polygones préfectoraux (2 ajouts récents non couverts par
 * gaisoft : importés avec a_verifier=true) et 373 localités.
 */
class GeographieTogoSeeder extends Seeder
{
    private const VERSION = 1;

    /** @var array<string, GeoUnite> index nom_normalise+type → modèle */
    private array $index = [];

    public function run(): void
    {
        $dir = database_path('data/geographie');
        $load = fn (string $f) => json_decode(file_get_contents("$dir/$f"), true);

        // 1. Régions (gaisoft) + polygone HDX le cas échéant.
        $hdxRegions = collect($load('regions_hdx.json'))->keyBy(fn ($r) => GeoUnite::normaliser($r['nom']));
        foreach ($load('regions.json') as $r) {
            $norm = GeoUnite::normaliser($r['nom']);
            $this->upsert('region', null, $r['nom'], $r['code'] ?? null, $r['id'] ?? null,
                $r['latitude'] ?? null, $r['longitude'] ?? null, $hdxRegions[$norm]['geom'] ?? null);
        }

        // 2. Préfectures gaisoft rattachées à leur région.
        $regionParId = [];
        foreach (GeoUnite::query()->where('type', 'region')->get() as $reg) {
            $regionParId[$reg->source_id] = $reg;
        }
        $prefByNorm = [];
        foreach ($load('prefectures.json') as $p) {
            $parent = $regionParId[$p['region_id']] ?? null;
            $u = $this->upsert('prefecture', $parent?->id, $p['nom'], null, $p['id'],
                $p['latitude'] ?: null, $p['longitude'] ?: null);
            $prefByNorm[GeoUnite::normaliser($p['nom'])] = $u;
        }

        // 2bis. Préfectures HDX non couvertes par gaisoft (ex. Lomé-Commune, Naki-Ouest).
        $hdxPref = collect($load('prefectures_hdx.json'));
        $hdxPrefParNom = [];
        foreach ($hdxPref as $hp) {
            $norm = GeoUnite::normaliser($hp['nom']);
            if (isset($prefByNorm[$norm])) {
                $hdxPrefParNom[$hp['code']] = $prefByNorm[$norm];
                // Enrichit le polygone sur la préfecture existante.
                if ($hp['geom'] && ! $prefByNorm[$norm]->geom) {
                    $prefByNorm[$norm]->forceFill(['geom' => $hp['geom']])->save();
                }

                continue;
            }
            $u = $this->upsert('prefecture', null, $hp['nom'], $hp['code'], $hp['code'], null, null, $hp['geom'], 'hdx');
            $u->forceFill(['a_verifier' => true])->save();
            $prefByNorm[$norm] = $u;
            $hdxPrefParNom[$hp['code']] = $u;
        }

        // 3. Communes → préfecture.
        $commById = [];
        foreach ($load('communes.json') as $c) {
            $pref = $this->prefBySourceId($c['prefecture_id']);
            $u = $this->upsert('commune', $pref?->id, $c['nom'], null, $c['id'],
                $c['latitude'] ?: null, $c['longitude'] ?: null);
            $commById[$c['id']] = $u;
        }

        // 4. Cantons → préfecture (id gaisoft = prefecture_id du fichier plat).
        foreach ($load('cantons.json') as $c) {
            $pref = $this->prefBySourceId($c['prefecture_id']);
            $this->upsert('canton', $pref?->id, $c['nom'], null, $c['id'], null, null);
        }

        // 5. Villes → région (rattachement régional documenté ; ville ≠ commune).
        foreach ($load('villes.json') as $v) {
            $region = GeoUnite::query()->where('type', 'region')->where('source_id', (string) $v['region_id'])->first();
            $this->upsert('ville', $region?->id, $v['nom'], null, $v['id'], null, null);
        }

        // 6. Quartiers → commune.
        foreach ($load('quartiers.json') as $q) {
            $comm = $commById[$q['commune_id']] ?? null;
            $this->upsert('quartier', $comm?->id, $q['nom'], null, $q['id'],
                $q['latitude'] ?: null, $q['longitude'] ?: null);
        }

        // 7. Localités HDX (villages, lieux-dits) → préfecture via code HDX.
        foreach ($load('localites_hdx.json') as $l) {
            $pref = $hdxPrefParNom[$l['pref_code']] ?? null;
            $this->upsert('localite', $pref?->id, $l['nom'], null, $l['code'], null, null, $l['geom'], 'hdx');
        }

        $this->command?->info('geo_unite : '.GeoUnite::query()->count().' unités importées (v'.self::VERSION.').');
    }

    private function prefBySourceId(int $id): ?GeoUnite
    {
        return GeoUnite::query()->where('type', 'prefecture')->where('source', 'gausoft')->where('source_id', (string) $id)->first();
    }

    private function upsert(string $type, ?string $parentId, string $nom, ?string $code, $sourceId,
        $lat, $lng, ?string $geomWkt = null, string $source = 'gausoft'): GeoUnite
    {
        $attrs = [
            'type' => $type,
            'parent_id' => $parentId,
            'nom' => $nom,
            'nom_normalise' => GeoUnite::normaliser($nom),
            'code' => $code,
            'source' => $source,
            'source_id' => $sourceId !== null ? (string) $sourceId : null,
            'version_import' => self::VERSION,
            'latitude' => $lat,
            'longitude' => $lng,
            'actif' => true,
        ];
        $u = GeoUnite::query()->updateOrCreate(
            ['type' => $type, 'source' => $source, 'source_id' => $attrs['source_id']],
            $attrs
        );
        if ($geomWkt) {
            DB::statement('UPDATE geo_unite SET geom = ST_GeomFromText(?) WHERE id = ?', ["SRID=4326;$geomWkt", $u->id]);
        }
        $this->index[$type.'|'.$u->nom_normalise] = $u;

        return $u;
    }
}
