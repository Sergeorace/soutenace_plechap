<?php

namespace Database\Seeders;

use App\Models\Categorie;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorieSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Mode & Beauté' => ['Vêtements', 'Chaussures', 'Sacs & Accessoires', 'Cosmétiques', 'Parfums'],
            'Électronique' => ['Téléphones', 'Informatique', 'Audio', 'Électroménager', 'Accessoires'],
            'Maison & Jardin' => ['Meubles', 'Décoration', 'Cuisine', 'Jardin', 'Bricolage'],
            'Alimentation' => ['Épicerie', 'Fruits & Légumes', 'Boissons', 'Boulangerie', 'Viandes & Poissons'],
            'Services' => ['Coiffure', 'Réparations', 'Cours particuliers', 'Événementiel'],
            'Artisanat & Culture' => ['Artisanat togolais', 'Tissu &Wax', 'Art & Peinture', 'Livres & Papeterie'],
        ];

        foreach ($categories as $parent => $enfants) {
            $categorie = Categorie::query()->updateOrCreate(
                ['slug' => Str::slug($parent)],
                ['nom' => $parent, 'parent_id' => null]
            );

            foreach ($enfants as $enfant) {
                Categorie::query()->updateOrCreate(
                    ['slug' => Str::slug($enfant)],
                    ['nom' => $enfant, 'parent_id' => $categorie->id]
                );
            }
        }
    }
}
