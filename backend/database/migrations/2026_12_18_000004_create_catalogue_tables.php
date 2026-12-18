<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categorie', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nom');
            $table->string('slug')->unique();
            $table->uuid('parent_id')->nullable();
            $table->timestampTz('cree_le')->useCurrent();
            $table->timestampTz('maj_le')->nullable();
            $table->timestampTz('supprime_le')->nullable();
            $table->index('parent_id');
        });
        Schema::table('categorie', function (Blueprint $table) {
            $table->foreign('parent_id')->references('id')->on('categorie')->nullOnDelete();
        });

        Schema::create('etiquette', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('libelle')->unique();
            $table->timestampTz('cree_le')->useCurrent();
        });

        Schema::create('article', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('titre');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('prix'); // FCFA
            $table->string('devise', 3)->default('XOF');
            $table->string('etat', 30)->default('brouillon');
            $table->string('etat_produit', 20)->nullable(); // neuf | occasion (RF-ART-01)
            $table->string('taille_colis', 30)->nullable();
            $table->integer('stock')->nullable();
            $table->boolean('suivi_stock')->default(false);
            $table->uuid('boutique_id');
            $table->uuid('categorie_id');
            $table->timestampTz('cree_le')->useCurrent();
            $table->timestampTz('maj_le')->nullable();
            $table->timestampTz('supprime_le')->nullable();
            $table->foreign('boutique_id')->references('id')->on('boutique')->cascadeOnDelete();
            $table->foreign('categorie_id')->references('id')->on('categorie')->restrictOnDelete();
            $table->index(['boutique_id', 'etat']);
            $table->index('categorie_id');
        });

        DB::statement("ALTER TABLE article ADD CONSTRAINT article_etat_check CHECK (etat IN ('brouillon','publie','masque','epuise','archive'))");
        DB::statement("ALTER TABLE article ADD CONSTRAINT article_etat_produit_check CHECK (etat_produit IS NULL OR etat_produit IN ('neuf','occasion'))");
        DB::statement("ALTER TABLE article ADD CONSTRAINT article_taille_colis_check CHECK (taille_colis IS NULL OR taille_colis IN ('petit','moyen','volumineux','fragile'))");

        Schema::create('photo_article', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('url');
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->uuid('article_id');
            $table->timestampTz('cree_le')->useCurrent();
            $table->foreign('article_id')->references('id')->on('article')->cascadeOnDelete();
            $table->index('article_id');
        });

        Schema::create('variante_article', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('libelle');
            $table->unsignedBigInteger('prix');
            $table->string('devise', 3)->default('XOF');
            $table->integer('stock')->nullable();
            $table->uuid('article_id');
            $table->timestampTz('cree_le')->useCurrent();
            $table->timestampTz('maj_le')->nullable();
            $table->timestampTz('supprime_le')->nullable();
            $table->foreign('article_id')->references('id')->on('article')->cascadeOnDelete();
            $table->index('article_id');
        });

        Schema::create('article_etiquette', function (Blueprint $table) {
            $table->uuid('article_id');
            $table->uuid('etiquette_id');
            $table->primary(['article_id', 'etiquette_id']);
            $table->foreign('article_id')->references('id')->on('article')->cascadeOnDelete();
            $table->foreign('etiquette_id')->references('id')->on('etiquette')->cascadeOnDelete();
        });

        Schema::create('mouvement_stock', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type', 30);
            $table->integer('quantite');
            $table->uuid('variante_article_id')->nullable();
            $table->uuid('article_id');
            $table->uuid('auteur_id')->nullable();
            $table->text('motif')->nullable();
            $table->timestampTz('date_mvt')->useCurrent();
            $table->foreign('article_id')->references('id')->on('article')->cascadeOnDelete();
            $table->foreign('variante_article_id')->references('id')->on('variante_article')->nullOnDelete();
            $table->index('article_id');
        });

        Schema::create('promotion', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('prix_promo');
            $table->string('devise', 3)->default('XOF');
            $table->timestampTz('debut');
            $table->timestampTz('fin');
            $table->uuid('article_id');
            $table->uuid('variante_article_id')->nullable();
            $table->boolean('active')->default(true);
            $table->timestampTz('cree_le')->useCurrent();
            $table->foreign('article_id')->references('id')->on('article')->cascadeOnDelete();
            $table->foreign('variante_article_id')->references('id')->on('variante_article')->nullOnDelete();
            $table->index('article_id');
        });

        Schema::create('favori', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->timestampTz('ajoute_le')->useCurrent();
            $table->uuid('utilisateur_id');
            $table->uuid('article_id');
            $table->foreign('utilisateur_id')->references('id')->on('utilisateur')->cascadeOnDelete();
            $table->foreign('article_id')->references('id')->on('article')->cascadeOnDelete();
            $table->unique(['utilisateur_id', 'article_id']);
        });

        Schema::create('code_promo', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 40)->unique();
            $table->string('type', 20); // pourcentage | montant_fixe
            $table->unsignedBigInteger('valeur');
            $table->string('devise', 3)->default('XOF');
            $table->timestampTz('debut')->nullable();
            $table->timestampTz('fin')->nullable();
            $table->unsignedInteger('limite_utilisation')->nullable();
            $table->unsignedInteger('utilisations')->default(0);
            $table->uuid('boutique_id')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestampTz('cree_le')->useCurrent();
            $table->timestampTz('maj_le')->nullable();
            $table->foreign('boutique_id')->references('id')->on('boutique')->nullOnDelete();
        });
        DB::statement("ALTER TABLE code_promo ADD CONSTRAINT code_promo_type_check CHECK (type IN ('pourcentage','montant_fixe'))");

        Schema::create('banniere', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('image_url');
            $table->string('lien')->nullable();
            $table->string('position', 30)->default('accueil');
            $table->boolean('active')->default(true);
            $table->uuid('utilisateur_id');
            $table->timestampTz('cree_le')->useCurrent();
            $table->foreign('utilisateur_id')->references('id')->on('utilisateur')->cascadeOnDelete();
        });

        Schema::create('page_information', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug')->unique();
            $table->string('titre');
            $table->text('contenu');
            $table->uuid('utilisateur_id');
            $table->timestampTz('cree_le')->useCurrent();
            $table->timestampTz('maj_le')->nullable();
            $table->foreign('utilisateur_id')->references('id')->on('utilisateur')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_information');
        Schema::dropIfExists('banniere');
        Schema::dropIfExists('code_promo');
        Schema::dropIfExists('favori');
        Schema::dropIfExists('promotion');
        Schema::dropIfExists('mouvement_stock');
        Schema::dropIfExists('article_etiquette');
        Schema::dropIfExists('variante_article');
        Schema::dropIfExists('photo_article');
        Schema::dropIfExists('article');
        Schema::dropIfExists('etiquette');
        Schema::dropIfExists('categorie');
    }
};
