<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['code' => 'client', 'libelle' => 'Client'],
            ['code' => 'commercant', 'libelle' => 'Commerçant'],
            ['code' => 'livreur', 'libelle' => 'Livreur'],
            ['code' => 'administrateur', 'libelle' => 'Administrateur'],
            ['code' => 'gestionnaire', 'libelle' => 'Gestionnaire'],
            ['code' => 'support', 'libelle' => 'Support client'],
        ];

        foreach ($roles as $role) {
            Role::query()->updateOrCreate(['code' => $role['code']], $role);
        }
    }
}
