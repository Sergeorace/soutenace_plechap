<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            CategorieSeeder::class,
            PageInformationSeeder::class,
            ZoneSeeder::class,
            TarifLivraisonSeeder::class,
            ModeleMessageSeeder::class,
            DemoSeeder::class,
            // Seeders métier complémentaires (abonnements, zones, tarifs)
            // ajoutés par module aux phases suivantes.
        ]);
    }
}
