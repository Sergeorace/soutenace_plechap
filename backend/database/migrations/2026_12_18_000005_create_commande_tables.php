<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('panier', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('jeton_invite', 80)->unique(); // panier invité (RF-CMD-01)
            $table->uuid('utilisateur_id')->nullable();
            $table->timestampTz('cree_le')->useCurrent();
            $table->timestampTz('maj_le')->nullable();
            $table->foreign('utilisateur_id')->references('id')->on('utilisateur')->nullOnDelete();
            $table->index('utilisateur_id');
        });

        Schema::create('ligne_panier', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedInteger('quantite')->default(1);
            $table->uuid('panier_id');
            $table->uuid('article_id');
            $table->uuid('variante_article_id')->nullable();
            $table->timestampTz('cree_le')->useCurrent();
            $table->foreign('panier_id')->references('id')->on('panier')->cascadeOnDelete();
            $table->foreign('article_id')->references('id')->on('article')->cascadeOnDelete();
            $table->foreign('variante_article_id')->references('id')->on('variante_article')->nullOnDelete();
            $table->index('panier_id');
        });
        DB::statement('CREATE UNIQUE INDEX ligne_panier_unique ON ligne_panier (panier_id, article_id, COALESCE(variante_article_id, \'00000000-0000-0000-0000-000000000000\'::uuid))');

        Schema::create('commande', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('numero', 30)->unique();
            $table->unsignedBigInteger('total')->default(0); // FCFA
            $table->string('devise', 3)->default('XOF');
            $table->unsignedBigInteger('frais_livraison')->default(0);
            $table->string('devise_frais', 3)->default('XOF');
            $table->unsignedBigInteger('montant_acompte')->default(0);
            $table->string('mode_paiement', 40)->nullable(); // mobile_money | a_la_livraison | mixte
            $table->string('statut', 40)->default('panier');
            $table->string('cle_idempotence', 80)->nullable()->unique();
            $table->uuid('code_promo_id')->nullable();
            $table->uuid('adresse_id')->nullable(); // instantané d'adresse (E4)
            $table->uuid('utilisateur_id')->nullable(); // invité possible (CPT-03)
            $table->uuid('boutique_id');
            $table->uuid('panier_id')->nullable();
            $table->timestampTz('cree_le')->useCurrent();
            $table->timestampTz('maj_le')->nullable();
            $table->timestampTz('supprime_le')->nullable();
            $table->foreign('code_promo_id')->references('id')->on('code_promo')->nullOnDelete();
            $table->foreign('adresse_id')->references('id')->on('adresse')->nullOnDelete();
            $table->foreign('utilisateur_id')->references('id')->on('utilisateur')->nullOnDelete();
            $table->foreign('boutique_id')->references('id')->on('boutique')->restrictOnDelete();
            $table->foreign('panier_id')->references('id')->on('panier')->nullOnDelete();
            $table->index(['utilisateur_id', 'statut']);
            $table->index('boutique_id');
        });
        DB::statement("ALTER TABLE commande ADD CONSTRAINT commande_statut_check CHECK (statut IN ('panier','en_attente_paiement','en_attente_confirmation','confirmee','en_preparation','prete','en_livraison','livree','cloturee','annulee','retournee','en_litige','echec_livraison'))");
        DB::statement("ALTER TABLE commande ADD CONSTRAINT commande_mode_paiement_check CHECK (mode_paiement IS NULL OR mode_paiement IN ('mobile_money','a_la_livraison','mixte','especes'))");

        Schema::create('ligne_commande', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedInteger('quantite');
            $table->unsignedBigInteger('prix_unitaire');
            $table->string('devise', 3)->default('XOF');
            $table->unsignedBigInteger('prix_promo_unitaire')->nullable();
            $table->uuid('promotion_id')->nullable();
            $table->uuid('commande_id');
            $table->uuid('article_id');
            $table->uuid('variante_article_id')->nullable();
            $table->timestampTz('cree_le')->useCurrent();
            $table->foreign('commande_id')->references('id')->on('commande')->cascadeOnDelete();
            $table->foreign('article_id')->references('id')->on('article')->restrictOnDelete();
            $table->foreign('variante_article_id')->references('id')->on('variante_article')->nullOnDelete();
            $table->foreign('promotion_id')->references('id')->on('promotion')->nullOnDelete();
            $table->index('commande_id');
        });

        Schema::create('historique_commande', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('statut', 40);
            $table->timestampTz('date_statut')->useCurrent();
            $table->uuid('auteur_id')->nullable(); // qui a fait la transition (§11.2)
            $table->text('commentaire')->nullable();
            $table->uuid('commande_id');
            $table->foreign('commande_id')->references('id')->on('commande')->cascadeOnDelete();
            $table->foreign('auteur_id')->references('id')->on('utilisateur')->nullOnDelete();
            $table->index('commande_id');
        });
        DB::statement('ALTER TABLE historique_commande ADD COLUMN position geography(Point,4326)');
    }

    public function down(): void
    {
        Schema::dropIfExists('historique_commande');
        Schema::dropIfExists('ligne_commande');
        Schema::dropIfExists('commande');
        Schema::dropIfExists('ligne_panier');
        Schema::dropIfExists('panier');
    }
};
