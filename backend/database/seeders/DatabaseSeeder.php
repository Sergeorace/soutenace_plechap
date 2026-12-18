<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);
        // Seeders métier (catalogue, zones, tarifs, offres d'abonnement)
        // ajoutés par module aux phases suivantes.
    }
}
