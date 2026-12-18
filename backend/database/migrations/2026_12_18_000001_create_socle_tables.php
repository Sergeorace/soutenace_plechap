<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 50)->unique();
            $table->string('libelle');
            $table->timestampTz('cree_le')->useCurrent();
            $table->timestampTz('maj_le')->nullable();
            $table->timestampTz('supprime_le')->nullable();
        });
        DB::statement("ALTER TABLE role ADD CONSTRAINT role_code_check CHECK (code IN ('client','commercant','livreur','administrateur','gestionnaire','support'))");

        Schema::create('utilisateur', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('telephone', 20)->unique();
            $table->string('nom')->nullable();
            $table->string('prenom')->nullable();
            $table->string('email')->nullable();
            $table->string('statut', 30)->default('en_attente');
            $table->timestampTz('cree_le')->useCurrent();
            $table->timestampTz('maj_le')->nullable();
            $table->timestampTz('supprime_le')->nullable();
        });
        DB::statement("ALTER TABLE utilisateur ADD CONSTRAINT utilisateur_statut_check CHECK (statut IN ('en_attente','actif','suspendu','desactive'))");

        Schema::create('utilisateur_role', function (Blueprint $table) {
            $table->uuid('utilisateur_id');
            $table->uuid('role_id');
            $table->timestampTz('cree_le')->useCurrent();
            $table->primary(['utilisateur_id', 'role_id']);
            $table->foreign('utilisateur_id')->references('id')->on('utilisateur')->cascadeOnDelete();
            $table->foreign('role_id')->references('id')->on('role')->cascadeOnDelete();
        });

        Schema::create('code_otp', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('telephone', 20)->index();
            $table->string('code_hache');
            $table->timestampTz('expire_le');
            $table->unsignedSmallInteger('essais')->default(0);
            $table->uuid('utilisateur_id')->nullable();
            $table->timestampTz('cree_le')->useCurrent();
            $table->foreign('utilisateur_id')->references('id')->on('utilisateur')->nullOnDelete();
        });

        Schema::create('appareil', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('plateforme', 30);
            $table->string('jeton_push')->nullable();
            $table->string('nom_appareil')->nullable();
            $table->timestampTz('vu_le')->nullable();
            $table->uuid('utilisateur_id');
            $table->timestampTz('cree_le')->useCurrent();
            $table->foreign('utilisateur_id')->references('id')->on('utilisateur')->cascadeOnDelete();
            $table->index('utilisateur_id');
        });

        Schema::create('session', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('jeton_renouv_hache');
            $table->timestampTz('expire_le');
            $table->boolean('revoquee')->default(false);
            $table->uuid('appareil_id');
            $table->uuid('utilisateur_id')->nullable();
            $table->timestampTz('cree_le')->useCurrent();
            $table->foreign('appareil_id')->references('id')->on('appareil')->cascadeOnDelete();
            $table->foreign('utilisateur_id')->references('id')->on('utilisateur')->nullOnDelete();
            $table->index('appareil_id');
        });

        Schema::create('consentement', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type', 80);
            $table->boolean('accorde');
            $table->timestampTz('date_accord')->nullable();
            $table->uuid('utilisateur_id');
            $table->timestampTz('cree_le')->useCurrent();
            $table->foreign('utilisateur_id')->references('id')->on('utilisateur')->cascadeOnDelete();
            $table->index('utilisateur_id');
        });

        Schema::create('journal_audit', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('action', 120);
            $table->string('cible', 120)->nullable();
            $table->uuid('cible_id')->nullable();
            $table->jsonb('details')->nullable();
            $table->timestampTz('date_action')->useCurrent();
            $table->uuid('utilisateur_id');
            $table->foreign('utilisateur_id')->references('id')->on('utilisateur');
            $table->index(['cible', 'cible_id']);
            $table->index('utilisateur_id');
        });
        // RG11 : journal inaltérable
        DB::statement('CREATE OR REPLACE FUNCTION refuse_update_delete() RETURNS trigger AS $$ BEGIN RAISE EXCEPTION \'table inaltérable\'; END; $$ LANGUAGE plpgsql');
        DB::statement('CREATE TRIGGER trg_journal_audit_inalterable BEFORE UPDATE OR DELETE ON journal_audit FOR EACH ROW EXECUTE FUNCTION refuse_update_delete()');

        Schema::create('app_config', function (Blueprint $table) {
            $table->string('cle', 120)->primary();
            $table->jsonb('valeur');
            $table->string('description')->nullable();
            $table->timestampTz('maj_le')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_config');
        Schema::dropIfExists('journal_audit');
        Schema::dropIfExists('consentement');
        Schema::dropIfExists('session');
        Schema::dropIfExists('appareil');
        Schema::dropIfExists('code_otp');
        Schema::dropIfExists('utilisateur_role');
        Schema::dropIfExists('utilisateur');
        Schema::dropIfExists('role');
        DB::statement('DROP FUNCTION IF EXISTS refuse_update_delete()');
    }
};
