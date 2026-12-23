<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Boutique;
use App\Models\Categorie;
use App\Models\HoraireBoutique;
use App\Models\ParametreBoutique;
use App\Models\PhotoArticle;
use App\Models\Role;
use App\Models\Utilisateur;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Données de démonstration jalon A : une boutique active avec des articles
 * publiés visibles sur la vitrine.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $proprietaire = Utilisateur::query()->updateOrCreate(
            ['telephone' => '+22890000001'],
            ['nom' => 'Agbeko', 'prenom' => 'Kossi', 'statut' => 'actif']
        );
        $roleCommercant = Role::query()->where('code', 'commercant')->first();
        if ($roleCommercant) {
            $proprietaire->roles()->syncWithoutDetaching([$roleCommercant->id]);
        }

        // Comptes de démonstration email + mot de passe (auth par identifiants).
        $comptes = [
            ['email' => 'commercant@plechap.tg', 'telephone' => '+22890000001', 'nom' => 'Agbeko', 'prenom' => 'Kossi', 'roles' => ['commercant', 'client']],
            ['email' => 'client@plechap.tg', 'telephone' => '+22890000002', 'nom' => 'Mensah', 'prenom' => 'Ama', 'roles' => ['client']],
            ['email' => 'livreur@plechap.tg', 'telephone' => '+22890000003', 'nom' => 'Koffi', 'prenom' => 'Yao', 'roles' => ['livreur', 'client']],
            ['email' => 'admin@plechap.tg', 'telephone' => '+22890000004', 'nom' => 'Admin', 'prenom' => 'Pléchap', 'roles' => ['administrateur']],
        ];
        foreach ($comptes as $c) {
            $u = Utilisateur::query()->where('telephone', $c['telephone'])
                ->orWhere('email', $c['email'])
                ->first() ?? new Utilisateur;
            $u->fill([
                'email' => $c['email'],
                'password' => Hash::make('plechap2026'),
                'telephone' => $c['telephone'],
                'nom' => $c['nom'],
                'prenom' => $c['prenom'],
                'statut' => 'actif',
            ])->save();
            $ids = Role::query()->whereIn('code', $c['roles'])->pluck('id');
            $u->roles()->syncWithoutDetaching($ids);
        }

        $boutique = Boutique::query()->updateOrCreate(
            ['slug' => 'nana-togo-mode'],
            [
                'nom' => 'Nana Togo Mode',
                'description' => 'Wax, pagnes et mode togolaise. Livraison dans tout le Grand Lomé.',
                'adresse_retrait' => 'Rue de la Paix, Lomé',
                'statut' => 'active',
                'utilisateur_id' => $proprietaire->id,
            ]
        );

        // Position : Lomé centre (lat 6.1725, lon 1.2314)
        DB::statement(
            "UPDATE boutique SET position = ST_GeogFromText('SRID=4326;POINT(1.2314 6.1725)') WHERE id = ?",
            [$boutique->id]
        );

        ParametreBoutique::query()->updateOrCreate(
            ['boutique_id' => $boutique->id],
            ['payeur_frais' => 'client', 'seuil_livraison_offerte' => 25000]
        );

        for ($jour = 0; $jour < 7; $jour++) {
            HoraireBoutique::query()->updateOrCreate(
                ['boutique_id' => $boutique->id, 'jour' => $jour],
                ['ouverture' => '08:00', 'fermeture' => '19:00', 'ferme' => $jour === 0]
            );
        }

        $categories = Categorie::query()->pluck('id', 'slug');

        $articles = [
            [
                'titre' => 'Pagne wax 6 yards « Heritage »',
                'description' => 'Wax authentique, motifs floraux. Idéal pour les tenues traditionnelles.',
                'prix' => 15000,
                'categorie' => 'artisanat-togolais',
                'etat_produit' => 'neuf',
                'taille_colis' => 'moyen',
                'stock' => 20,
                'couleur' => '#0ca678',
            ],
            [
                'titre' => 'Chemise en tissu togolais',
                'description' => 'Chemise homme en tissu tissé main, tailles S à XXL.',
                'prix' => 12000,
                'categorie' => 'vetements',
                'etat_produit' => 'neuf',
                'taille_colis' => 'petit',
                'stock' => 15,
                'couleur' => '#1971c2',
            ],
            [
                'titre' => 'Sac en pagne tissé',
                'description' => 'Sac à main solidement tissé, doublure en coton.',
                'prix' => 8500,
                'categorie' => 'sacs-accessoires',
                'etat_produit' => 'neuf',
                'taille_colis' => 'petit',
                'stock' => 0,
                'etat' => 'epuise',
                'couleur' => '#e8590c',
            ],
        ];

        foreach ($articles as $data) {
            $categorieId = $categories[$data['categorie']] ?? $categories->first();
            $couleur = $data['couleur'];
            $etat = $data['etat'] ?? 'publie';
            unset($data['categorie'], $data['couleur'], $data['etat']);

            $article = Article::query()->updateOrCreate(
                ['titre' => $data['titre'], 'boutique_id' => $boutique->id],
                $data + [
                    'etat' => $etat,
                    'suivi_stock' => true,
                    'categorie_id' => $categorieId,
                ]
            );

            $this->ajouterPhotos($article, $couleur);
        }
    }

    private function ajouterPhotos(Article $article, string $couleur): void
    {
        if ($article->photos()->exists()) {
            return;
        }

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="800" height="800">
  <rect width="800" height="800" fill="{$couleur}"/>
  <text x="400" y="410" font-family="sans-serif" font-size="48" fill="#ffffff" text-anchor="middle">{$article->titre}</text>
</svg>
SVG;

        try {
            $path = "articles/{$article->id}/photo-1.svg";
            Storage::disk('s3')->put($path, $svg, 'public');
            $url = Storage::disk('s3')->url($path);
        } catch (\Throwable) {
            $url = '/images/placeholder.svg';
        }

        PhotoArticle::query()->create([
            'article_id' => $article->id,
            'url' => $url,
            'ordre' => 0,
        ]);
    }
}
