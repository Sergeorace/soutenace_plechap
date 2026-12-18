<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('boutique', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nom');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('logo_url')->nullable();
            $table->string('adresse_retrait')->nullable();
            $table->string('statut', 40)->default('en_attente');
            $table->uuid('utilisateur_id');
            $table->timestampTz('cree_le')->useCurrent();
            $table->timestampTz('maj_le')->nullable();
            $table->timestampTz('supprime_le')->nullable();
            $table->foreign('utilisateur_id')->references('id')->on('utilisateur')->cascadeOnDelete();
            $table->index('utilisateur_id');
        });
        DB::statement("ALTER TABLE boutique ADD CONSTRAINT boutique_statut_check CHECK (statut IN ('en_attente','active','suspendue','fermee_temporairement','rejetee','fermee'))");
        DB::statement('ALTER TABLE boutique ADD COLUMN position geography(Point,4326)');
        DB::statement('CREATE INDEX boutique_position_gist ON boutique USING GIST (position)');

        Schema::create('employe_boutique', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->jsonb('droits')->nullable();
            $table->boolean('actif')->default(true);
            $table->uuid('utilisateur_id');
            $table->uuid('boutique_id');
            $table->timestampTz('cree_le')->useCurrent();
            $table->timestampTz('maj_le')->nullable();
            $table->timestampTz('supprime_le')->nullable();
            $table->foreign('utilisateur_id')->references('id')->on('utilisateur')->cascadeOnDelete();
            $table->foreign('boutique_id')->references('id')->on('boutique')->cascadeOnDelete();
            $table->unique(['utilisateur_id', 'boutique_id']);
        });

        Schema::create('horaire_boutique', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedTinyInteger('jour'); // 0 = dimanche ... 6 = samedi
            $table->time('ouverture')->nullable();
            $table->time('fermeture')->nullable();
            $table->boolean('ferme')->default(false);
            $table->uuid('boutique_id');
            $table->timestampTz('cree_le')->useCurrent();
            $table->foreign('boutique_id')->references('id')->on('boutique')->cascadeOnDelete();
            $table->index('boutique_id');
        });

        Schema::create('parametre_boutique', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->jsonb('moyens_paiement')->nullable();
            $table->string('payeur_frais', 30)->default('client');
            $table->unsignedInteger('seuil_livraison_offerte')->default(0);
            $table->uuid('zone_id')->nullable(); // zone desservie (RF-BOU-04)
            $table->uuid('boutique_id')->unique();
            $table->timestampTz('cree_le')->useCurrent();
            $table->timestampTz('maj_le')->nullable();
            $table->foreign('boutique_id')->references('id')->on('boutique')->cascadeOnDelete();
            $table->foreign('zone_id')->references('id')->on('zone')->nullOnDelete();
        });

        Schema::create('point_relais', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nom');
            $table->unsignedInteger('capacite')->nullable();
            $table->string('horaires')->nullable();
            $table->uuid('boutique_id')->nullable();
            $table->timestampTz('cree_le')->useCurrent();
            $table->foreign('boutique_id')->references('id')->on('boutique')->nullOnDelete();
            $table->index('boutique_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('point_relais');
        Schema::dropIfExists('parametre_boutique');
        Schema::dropIfExists('horaire_boutique');
        Schema::dropIfExists('employe_boutique');
        Schema::dropIfExists('boutique');
    }
};
