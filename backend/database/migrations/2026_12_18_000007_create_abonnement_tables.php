<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offre_abonnement', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 40)->unique();
            $table->string('libelle');
            $table->string('profil', 40); // commerçant | livreur
            $table->unsignedBigInteger('prix_mensuel');
            $table->string('devise', 3)->default('XOF');
            $table->decimal('taux_commission', 6, 2)->nullable();
            $table->unsignedInteger('limite_articles')->nullable();
            $table->unsignedInteger('essai_jours')->default(0);
            $table->boolean('active')->default(true);
            $table->timestampTz('cree_le')->useCurrent();
            $table->timestampTz('maj_le')->nullable();
        });
        DB::statement("ALTER TABLE offre_abonnement ADD CONSTRAINT offre_abonnement_profil_check CHECK (profil IN ('commercant','livreur'))");

        Schema::create('abonnement', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('statut', 30)->default('en_attente');
            $table->timestampTz('debut')->nullable();
            $table->timestampTz('echeance')->nullable();
            $table->timestampTz('essai_jusqu_au')->nullable();
            $table->timestampTz('prochain_rappel_le')->nullable();
            $table->string('profil', 40)->nullable(); // profil figé à la souscription (E9)
            $table->uuid('offre_abonnement_id');
            $table->uuid('utilisateur_id')->nullable();
            $table->uuid('boutique_id')->nullable();
            $table->uuid('livreur_id')->nullable();
            $table->timestampTz('cree_le')->useCurrent();
            $table->timestampTz('maj_le')->nullable();
            $table->timestampTz('supprime_le')->nullable();
            $table->foreign('offre_abonnement_id')->references('id')->on('offre_abonnement')->restrictOnDelete();
            $table->foreign('utilisateur_id')->references('id')->on('utilisateur')->nullOnDelete();
            $table->foreign('boutique_id')->references('id')->on('boutique')->nullOnDelete();
            $table->foreign('livreur_id')->references('id')->on('livreur')->nullOnDelete();
            $table->index('utilisateur_id');
        });

        DB::statement("ALTER TABLE abonnement ADD CONSTRAINT abonnement_statut_check CHECK (statut IN ('en_attente','actif','impaye','expire','annule','suspendu'))");

        Schema::create('facture_abonnement', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('numero', 40)->unique();
            $table->unsignedBigInteger('montant');
            $table->string('devise', 3)->default('XOF');
            $table->string('statut', 30)->default('emise');
            $table->string('pdf_url')->nullable();
            $table->timestampTz('emise_le')->useCurrent();
            $table->timestampTz('payee_le')->nullable();
            $table->uuid('abonnement_id');
            $table->foreign('abonnement_id')->references('id')->on('abonnement')->cascadeOnDelete();
            $table->index('abonnement_id');
        });
        DB::statement("ALTER TABLE facture_abonnement ADD CONSTRAINT facture_abonnement_statut_check CHECK (statut IN ('emise','payee','en_retard','annulee'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('facture_abonnement');
        Schema::dropIfExists('abonnement');
        Schema::dropIfExists('offre_abonnement');
    }
};
