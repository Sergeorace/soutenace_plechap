<?php

$base = __DIR__.'/../docs/reference/geographie/';

function wkt(array $geom): ?string
{
    $c = $geom['coordinates'];
    $t = $geom['type'];
    $pt = fn ($p) => $p[0].' '.$p[1];
    if ($t === 'Polygon') {
        $rings = array_map(fn ($r) => '('.implode(',', array_map($pt, $r)).')', $c);

        return 'POLYGON('.implode(',', $rings).')';
    }
    if ($t === 'MultiPolygon') {
        $polys = array_map(fn ($poly) => '('.implode(',', array_map(
            fn ($r) => '('.implode(',', array_map($pt, $r)).')', $poly
        )).')', $c);

        return 'MULTIPOLYGON('.implode(',', $polys).')';
    }

    return null;
}

$jobs = [
    'admin1' => ['out' => 'regions_hdx', 'lvl' => '1', 'parent' => null],
    'admin2' => ['out' => 'prefectures_hdx', 'lvl' => '2', 'parent' => 'adm1_pcode'],
    'admin3' => ['out' => 'localites_hdx', 'lvl' => '3', 'parent' => 'adm2_pcode'],
];
foreach ($jobs as $src => $j) {
    $d = json_decode(file_get_contents($base."hdx-boundaries/tgo_{$src}.geojson"), true);
    $lvl = $j['lvl'];
    $nameKey = "adm{$lvl}_name";
    $codeKey = "adm{$lvl}_pcode";
    $rows = [];
    foreach ($d['features'] as $f) {
        $p = $f['properties'];
        $rows[] = array_filter([
            'nom' => $p[$nameKey] ?? null,
            'code' => $p[$codeKey] ?? null,
            'pref_code' => $lvl === '3' ? ($p['adm2_pcode'] ?? null) : null,
            'reg_code' => $lvl === '2' ? ($p['adm1_pcode'] ?? null) : null,
            'geom' => wkt($f['geometry']),
        ]);
    }
    file_put_contents(
        __DIR__."/../backend/database/data/geographie/{$j['out']}.json",
        json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
    );
    echo "{$j['out']}: ".count($rows)."\n";
}
