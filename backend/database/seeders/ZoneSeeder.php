<?php

namespace Database\Seeders;

use App\Models\Zone;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Zones de livraison du Grand Lomé (RF-ADR-02/05, RF-CMD-04).
 * Contours approximatifs couvrant l'agglomération ; affinement possible ensuite.
 */
class ZoneSeeder extends Seeder
{
    public function run(): void
    {
        // Polygones WKT (lon lat) — emprise approximative de chaque zone.
        $zones = [
            ['code' => 'centre', 'nom' => 'Centre-ville', 'wkt' => 'POLYGON((1.20 6.13, 1.27 6.13, 1.27 6.19, 1.20 6.19, 1.20 6.13))'],
            ['code' => 'nord', 'nom' => 'Nord (Adidogomé, Bè-Kpota)', 'wkt' => 'POLYGON((1.20 6.19, 1.30 6.19, 1.30 6.27, 1.20 6.27, 1.20 6.19))'],
            ['code' => 'sud', 'nom' => 'Sud (Agoè, Aného route)', 'wkt' => 'POLYGON((1.18 6.05, 1.28 6.05, 1.28 6.13, 1.18 6.13, 1.18 6.05))'],
            ['code' => 'est', 'nom' => 'Est (Bè, Kouhémadji)', 'wkt' => 'POLYGON((1.27 6.10, 1.40 6.10, 1.40 6.22, 1.27 6.22, 1.27 6.10))'],
            ['code' => 'ouest', 'nom' => 'Ouest (Be-Kpota, Wacle)', 'wkt' => 'POLYGON((1.05 6.10, 1.20 6.10, 1.20 6.22, 1.05 6.22, 1.05 6.10))'],
        ];

        foreach ($zones as $z) {
            $zone = Zone::query()->updateOrCreate(
                ['code_lieu' => $z['code']],
                ['nom' => $z['nom']]
            );
            DB::statement(
                'UPDATE zone SET contour = ST_GeogFromText(?) WHERE id = ?',
                ["SRID=4326;{$z['wkt']}", $zone->id]
            );
        }
    }
}
