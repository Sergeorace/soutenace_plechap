<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('avis', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedTinyInteger('note'); // 1..5
            $table->text('commentaire')->nullable();
            $table->string('cible_type', 20); // livraison | article | boutique (C4)
            $table->uuid('cible_id');
            $table->uuid('commande_id')->nullable();
            $table->uuid('utilisateur_id');
            $table->timestampTz('date_avis')->useCurrent();
            $table->foreign('commande_id')->references('id')->on('commande')->nullOnDelete();
            $table->foreign('utilisateur_id')->references('id')->on('utilisateur')->cascadeOnDelete();
            $table->unique(['utilisateur_id', 'cible_type', 'cible_id'], 'avis_auteur_cible_unique');
        });
        DB::statement("ALTER TABLE avis ADD CONSTRAINT avis_cible_type_check CHECK (cible_type IN ('livraison','article','boutique'))");
        DB::statement('ALTER TABLE avis ADD CONSTRAINT avis_note_check CHECK (note BETWEEN 1 AND 5)');

        Schema::create('litige', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('motif', 120);
            $table->text('description')->nullable();
            $table->string('statut', 30)->default('ouvert');
            $table->text('decision')->nullable();
            $table->uuid('commande_id')->nullable();
            $table->uuid('livraison_id')->nullable(); // C5
            $table->uuid('paiement_id')->nullable();
            $table->uuid('utilisateur_id'); // déclarant
            $table->uuid('traite_par_id')->nullable();
            $table->timestampTz('cree_le')->useCurrent();
            $table->timestampTz('maj_le')->nullable();
            $table->timestampTz('resolu_le')->nullable();
            $table->foreign('commande_id')->references('id')->on('commande')->nullOnDelete();
            $table->foreign('livraison_id')->references('id')->on('livraison')->nullOnDelete();
            $table->foreign('paiement_id')->references('id')->on('paiement')->nullOnDelete();
            $table->foreign('utilisateur_id')->references('id')->on('utilisateur')->cascadeOnDelete();
            $table->foreign('traite_par_id')->references('id')->on('utilisateur')->nullOnDelete();
            $table->index(['statut', 'cree_le']);
        });
        DB::statement("ALTER TABLE litige ADD CONSTRAINT litige_statut_check CHECK (statut IN ('ouvert','en_cours','en_attente_preuves','resolu','rejete','clos'))");
        DB::statement('ALTER TABLE litige ADD CONSTRAINT litige_cible_check CHECK (commande_id IS NOT NULL OR livraison_id IS NOT NULL)');

        Schema::create('preuve_litige', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('fichier_url');
            $table->string('legende')->nullable();
            $table->uuid('auteur_id')->nullable();
            $table->timestampTz('cree_le')->useCurrent();
            $table->uuid('litige_id');
            $table->foreign('litige_id')->references('id')->on('litige')->cascadeOnDelete();
            $table->foreign('auteur_id')->references('id')->on('utilisateur')->nullOnDelete();
            $table->index('litige_id');
        });

        Schema::create('liste_noire', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('motif', 120);
            $table->timestampTz('date_ajout')->useCurrent();
            $table->text('recours')->nullable();
            $table->boolean('actif')->default(true);
            $table->uuid('utilisateur_id')->unique();
            $table->uuid('ajoute_par_id')->nullable();
            $table->foreign('utilisateur_id')->references('id')->on('utilisateur')->cascadeOnDelete();
            $table->foreign('ajoute_par_id')->references('id')->on('utilisateur')->nullOnDelete();
        });

        Schema::create('signalement', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('cible_type', 30); // article | boutique | livreur | utilisateur | avis | livraison
            $table->uuid('cible_id');
            $table->string('motif', 120);
            $table->text('description')->nullable();
            $table->string('statut', 30)->default('ouvert');
            $table->uuid('utilisateur_id')->nullable(); // auteur du signalement
            $table->text('resolution')->nullable();
            $table->uuid('traite_par_id')->nullable();
            $table->timestampTz('cree_le')->useCurrent();
            $table->timestampTz('maj_le')->nullable();
            $table->foreign('utilisateur_id')->references('id')->on('utilisateur')->nullOnDelete();
            $table->foreign('traite_par_id')->references('id')->on('utilisateur')->nullOnDelete();
            $table->index(['cible_type', 'cible_id']);
        });
        DB::statement("ALTER TABLE signalement ADD CONSTRAINT signalement_statut_check CHECK (statut IN ('ouvert','en_cours','resolu','rejete'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('signalement');
        Schema::dropIfExists('liste_noire');
        Schema::dropIfExists('preuve_litige');
        Schema::dropIfExists('litige');
        Schema::dropIfExists('avis');
    }
};
