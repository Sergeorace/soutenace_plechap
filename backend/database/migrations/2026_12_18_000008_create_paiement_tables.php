<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paiement', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('montant');
            $table->string('devise', 3)->default('XOF');
            $table->string('type', 20); // commande | abonnement (C7)
            $table->string('operateur', 60)->nullable(); // tmoney | moov | cartes | simulateur
            $table->string('reference', 120)->unique();
            $table->string('statut', 30)->default('initie');
            $table->string('cle_idempotence', 80)->nullable()->unique();
            $table->uuid('commande_id')->nullable();
            $table->uuid('facture_abonnement_id')->nullable(); // C7
            $table->uuid('initie_par_id')->nullable();
            $table->jsonb('payload_webhook')->nullable(); // trace webhook signé
            $table->timestampTz('cree_le')->useCurrent();
            $table->timestampTz('maj_le')->nullable();
            $table->timestampTz('confirme_le')->nullable();
            $table->timestampTz('supprime_le')->nullable();
            $table->foreign('commande_id')->references('id')->on('commande')->nullOnDelete();
            $table->foreign('facture_abonnement_id')->references('id')->on('facture_abonnement')->nullOnDelete();
            $table->foreign('initie_par_id')->references('id')->on('utilisateur')->nullOnDelete();
            $table->index('statut');
        });
        DB::statement("ALTER TABLE paiement ADD CONSTRAINT paiement_type_check CHECK (type IN ('commande','abonnement'))");
        DB::statement("ALTER TABLE paiement ADD CONSTRAINT paiement_statut_check CHECK (statut IN ('initie','en_attente','confirme','refuse','expire','echoue','rembourse'))");
        DB::statement("ALTER TABLE paiement ADD CONSTRAINT paiement_cible_check CHECK ((type = 'commande' AND commande_id IS NOT NULL) OR (type = 'abonnement' AND facture_abonnement_id IS NOT NULL))");

        Schema::create('sequestre', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('montant');
            $table->string('devise', 3)->default('XOF');
            $table->string('statut', 30)->default('bloque');
            $table->timestampTz('bloque_le')->useCurrent();
            $table->timestampTz('libere_le')->nullable();
            $table->uuid('paiement_id')->unique();
            $table->foreign('paiement_id')->references('id')->on('paiement')->cascadeOnDelete();
        });
        DB::statement("ALTER TABLE sequestre ADD CONSTRAINT sequestre_statut_check CHECK (statut IN ('bloque','libere','saisi','annule'))");

        Schema::create('portefeuille', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type', 20); // client | boutique | livreur (C6)
            $table->bigInteger('solde')->default(0); // FCFA, peut être négatif pour livreur ? plancher géré métier
            $table->string('devise', 3)->default('XOF');
            $table->uuid('utilisateur_id')->nullable();
            $table->uuid('boutique_id')->nullable();
            $table->uuid('livreur_id')->nullable();
            $table->timestampTz('cree_le')->useCurrent();
            $table->timestampTz('maj_le')->nullable();
            $table->timestampTz('supprime_le')->nullable();
            $table->foreign('utilisateur_id')->references('id')->on('utilisateur')->nullOnDelete();
            $table->foreign('boutique_id')->references('id')->on('boutique')->nullOnDelete();
            $table->foreign('livreur_id')->references('id')->on('livreur')->nullOnDelete();
        });
        DB::statement("ALTER TABLE portefeuille ADD CONSTRAINT portefeuille_type_check CHECK (type IN ('client','boutique','livreur'))");
        DB::statement("ALTER TABLE portefeuille ADD CONSTRAINT portefeuille_proprietaire_check CHECK ((type='client' AND utilisateur_id IS NOT NULL) OR (type='boutique' AND boutique_id IS NOT NULL) OR (type='livreur' AND livreur_id IS NOT NULL))");
        DB::statement('CREATE UNIQUE INDEX portefeuille_client_unique ON portefeuille (utilisateur_id) WHERE type = \'client\'');
        DB::statement('CREATE UNIQUE INDEX portefeuille_boutique_unique ON portefeuille (boutique_id) WHERE type = \'boutique\'');
        DB::statement('CREATE UNIQUE INDEX portefeuille_livreur_unique ON portefeuille (livreur_id) WHERE type = \'livreur\'');

        Schema::create('operation_portefeuille', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type', 30); // credit | debit | retenue | liberation | ajustement
            $table->bigInteger('montant'); // signé : + crédit, - débit
            $table->string('devise', 3)->default('XOF');
            $table->string('libelle')->nullable();
            $table->uuid('reference_id')->nullable(); // commande, paiement, etc.
            $table->uuid('portefeuille_id');
            $table->timestampTz('date_op')->useCurrent();
            $table->foreign('portefeuille_id')->references('id')->on('portefeuille')->cascadeOnDelete();
            $table->index('portefeuille_id');
        });
        DB::statement("ALTER TABLE operation_portefeuille ADD CONSTRAINT operation_portefeuille_type_check CHECK (type IN ('credit','debit','retenue','liberation','ajustement'))");

        Schema::create('caisse_livreur', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->bigInteger('solde_especes')->default(0);
            $table->bigInteger('plafond')->default(0);
            $table->string('devise', 3)->default('XOF');
            $table->uuid('livreur_id')->unique();
            $table->timestampTz('cree_le')->useCurrent();
            $table->timestampTz('maj_le')->nullable();
            $table->foreign('livreur_id')->references('id')->on('livreur')->cascadeOnDelete();
        });

        Schema::create('reversement', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('montant');
            $table->string('devise', 3)->default('XOF');
            $table->string('reference_tx', 120)->nullable();
            $table->string('statut', 30)->default('en_attente');
            $table->timestampTz('demande_le')->useCurrent();
            $table->timestampTz('effectue_le')->nullable();
            $table->uuid('caisse_livreur_id');
            $table->foreign('caisse_livreur_id')->references('id')->on('caisse_livreur')->cascadeOnDelete();
            $table->index('caisse_livreur_id');
        });
        DB::statement("ALTER TABLE reversement ADD CONSTRAINT reversement_statut_check CHECK (statut IN ('en_attente','effectue','echoue','annule'))");

        Schema::create('commission', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->decimal('taux', 6, 2)->nullable(); // % plateforme
            $table->unsignedBigInteger('montant');
            $table->string('devise', 3)->default('XOF');
            $table->uuid('commande_id')->nullable();
            $table->uuid('livraison_id')->nullable(); // commission sur livraison seule (C8)
            $table->timestampTz('cree_le')->useCurrent();
            $table->foreign('commande_id')->references('id')->on('commande')->nullOnDelete();
            $table->foreign('livraison_id')->references('id')->on('livraison')->nullOnDelete();
            $table->index(['commande_id', 'livraison_id']);
        });

        Schema::create('ecriture_comptable', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('libelle');
            $table->bigInteger('montant'); // signé
            $table->string('devise', 3)->default('XOF');
            $table->string('sens', 10); // debit | credit
            $table->timestampTz('date_ecr')->useCurrent();
            $table->uuid('paiement_id')->nullable();
            $table->uuid('portefeuille_id')->nullable();
            $table->uuid('reference_id')->nullable();
            $table->foreign('paiement_id')->references('id')->on('paiement')->nullOnDelete();
            $table->foreign('portefeuille_id')->references('id')->on('portefeuille')->nullOnDelete();
            $table->index('paiement_id');
        });
        DB::statement("ALTER TABLE ecriture_comptable ADD CONSTRAINT ecriture_comptable_sens_check CHECK (sens IN ('debit','credit'))");
        DB::statement('CREATE TRIGGER trg_ecriture_comptable_inalterable BEFORE UPDATE OR DELETE ON ecriture_comptable FOR EACH ROW EXECUTE FUNCTION refuse_update_delete()');

        Schema::create('remboursement', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('montant');
            $table->string('devise', 3)->default('XOF');
            $table->string('motif')->nullable();
            $table->string('statut', 30)->default('demande');
            $table->uuid('paiement_id');
            $table->uuid('demande_par_id')->nullable();
            $table->timestampTz('cree_le')->useCurrent();
            $table->timestampTz('traite_le')->nullable();
            $table->foreign('paiement_id')->references('id')->on('paiement')->cascadeOnDelete();
            $table->foreign('demande_par_id')->references('id')->on('utilisateur')->nullOnDelete();
            $table->index('paiement_id');
        });
        DB::statement("ALTER TABLE remboursement ADD CONSTRAINT remboursement_statut_check CHECK (statut IN ('demande','approuve','effectue','rejete'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('remboursement');
        Schema::dropIfExists('ecriture_comptable');
        Schema::dropIfExists('commission');
        Schema::dropIfExists('reversement');
        Schema::dropIfExists('caisse_livreur');
        Schema::dropIfExists('operation_portefeuille');
        Schema::dropIfExists('portefeuille');
        Schema::dropIfExists('sequestre');
        Schema::dropIfExists('paiement');
    }
};
