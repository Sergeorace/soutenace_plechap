<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Grille tarifaire : déplacée ici car tarif_livraison référence boutique (E6)
        Schema::create('tarif_livraison', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('montant'); // FCFA
            $table->string('devise', 3)->default('XOF');
            $table->string('urgence', 30)->default('standard');
            $table->uuid('zone_depart_id');
            $table->uuid('zone_arrivee_id');
            $table->uuid('boutique_id')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestampTz('cree_le')->useCurrent();
            $table->timestampTz('maj_le')->nullable();
            $table->timestampTz('supprime_le')->nullable();
            $table->foreign('zone_depart_id')->references('id')->on('zone')->cascadeOnDelete();
            $table->foreign('zone_arrivee_id')->references('id')->on('zone')->cascadeOnDelete();
            $table->foreign('boutique_id')->references('id')->on('boutique')->nullOnDelete();
            $table->index(['zone_depart_id', 'zone_arrivee_id']);
        });
        DB::statement("ALTER TABLE tarif_livraison ADD CONSTRAINT tarif_livraison_urgence_check CHECK (urgence IN ('standard','urgent'))");

        Schema::create('livreur', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('vehicule', 60)->nullable();
            $table->string('plaque', 20)->nullable();
            $table->decimal('note_moyenne', 6, 2)->nullable();
            $table->string('statut_validation', 30)->default('en_attente');
            $table->boolean('visible_vitrine')->default(false); // consentement RF-VIT-06/07
            $table->uuid('utilisateur_id')->unique();
            $table->timestampTz('cree_le')->useCurrent();
            $table->timestampTz('maj_le')->nullable();
            $table->timestampTz('supprime_le')->nullable();
            $table->foreign('utilisateur_id')->references('id')->on('utilisateur')->cascadeOnDelete();
        });
        DB::statement("ALTER TABLE livreur ADD CONSTRAINT livreur_statut_validation_check CHECK (statut_validation IN ('en_attente','valide','rejete','suspendu'))");

        Schema::create('document_livreur', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type', 60); // cni, permis, carte_grise, assurance, photo
            $table->string('fichier_url');
            $table->string('statut', 30)->default('en_attente');
            $table->uuid('livreur_id');
            $table->timestampTz('cree_le')->useCurrent();
            $table->foreign('livreur_id')->references('id')->on('livreur')->cascadeOnDelete();
            $table->index('livreur_id');
        });
        DB::statement("ALTER TABLE document_livreur ADD CONSTRAINT document_livreur_statut_check CHECK (statut IN ('en_attente','valide','rejete'))");

        Schema::create('disponibilite_livreur', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('etat', 30)->default('indisponible');
            $table->timestampTz('depuis')->useCurrent();
            $table->uuid('livreur_id');
            $table->foreign('livreur_id')->references('id')->on('livreur')->cascadeOnDelete();
            $table->index('livreur_id');
        });
        DB::statement("ALTER TABLE disponibilite_livreur ADD CONSTRAINT disponibilite_livreur_etat_check CHECK (etat IN ('disponible','indisponible','en_mission','pause'))");

        Schema::create('livraison', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('numero_suivi', 30)->unique();
            $table->string('code_remise_hache')->nullable(); // code 4 chiffres haché (RF-CNF-01)
            $table->string('statut', 40)->default('cree');
            $table->string('creneau', 60)->nullable();
            $table->string('urgence', 30)->default('standard');
            $table->uuid('commande_id')->nullable()->unique(); // livraison simple possible (C8)
            $table->uuid('adresse_id')->nullable();
            $table->uuid('livreur_id')->nullable();
            // Livraison sans commande : destinataire (C8)
            $table->string('destinataire_nom')->nullable();
            $table->string('destinataire_telephone', 20)->nullable();
            $table->unsignedBigInteger('montant_encaisse')->default(0);
            $table->string('devise_encaisse', 3)->default('XOF');
            $table->string('mode_encaisse', 30)->nullable(); // especes | mobile_money
            $table->string('qr_code')->nullable(); // jeton de scan (E5)
            $table->uuid('creee_par_id')->nullable(); // auteur si création manuelle
            $table->timestampTz('cree_le')->useCurrent();
            $table->timestampTz('maj_le')->nullable();
            $table->timestampTz('supprime_le')->nullable();
            $table->foreign('commande_id')->references('id')->on('commande')->nullOnDelete();
            $table->foreign('adresse_id')->references('id')->on('adresse')->nullOnDelete();
            $table->foreign('livreur_id')->references('id')->on('livreur')->nullOnDelete();
            $table->foreign('creee_par_id')->references('id')->on('utilisateur')->nullOnDelete();
            $table->index(['livreur_id', 'statut']);
            $table->index('statut');
        });
        DB::statement("ALTER TABLE livraison ADD CONSTRAINT livraison_statut_check CHECK (statut IN ('cree','en_attente_livreur','assignee','acceptee','en_route_retrait','colis_recupere','en_cours_livraison','arrive_destination','livree','cloturee','echec_livraison','reprogrammee','retournee','annulee','en_litige'))");
        DB::statement("ALTER TABLE livraison ADD CONSTRAINT livraison_urgence_check CHECK (urgence IN ('standard','urgent'))");

        Schema::create('historique_livraison', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('statut', 40);
            $table->timestampTz('date_statut')->useCurrent();
            $table->uuid('auteur_id')->nullable();
            $table->text('commentaire')->nullable();
            $table->uuid('livraison_id');
            $table->foreign('livraison_id')->references('id')->on('livraison')->cascadeOnDelete();
            $table->foreign('auteur_id')->references('id')->on('utilisateur')->nullOnDelete();
            $table->index('livraison_id');
        });
        DB::statement('ALTER TABLE historique_livraison ADD COLUMN position geography(Point,4326)');
        DB::statement('CREATE INDEX historique_livraison_position_gist ON historique_livraison USING GIST (position)');

        Schema::create('offre_course', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('gain'); // FCFA
            $table->string('devise', 3)->default('XOF');
            $table->timestampTz('envoyee_le')->useCurrent();
            $table->timestampTz('expire_le');
            $table->string('reponse', 20)->default('en_attente');
            $table->uuid('livraison_id');
            $table->uuid('livreur_id');
            $table->timestampTz('cree_le')->useCurrent();
            $table->foreign('livraison_id')->references('id')->on('livraison')->cascadeOnDelete();
            $table->foreign('livreur_id')->references('id')->on('livreur')->cascadeOnDelete();
            $table->index(['livreur_id', 'reponse']);
        });
        DB::statement("ALTER TABLE offre_course ADD CONSTRAINT offre_course_reponse_check CHECK (reponse IN ('en_attente','acceptee','refusee','expiree','annulee'))");
        DB::statement("CREATE INDEX offre_course_en_cours ON offre_course (livraison_id) WHERE reponse = 'en_attente'");

        Schema::create('position_gps', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->decimal('vitesse', 6, 2)->nullable(); // m/s
            $table->timestampTz('releve_le')->useCurrent();
            $table->uuid('livreur_id');
            $table->foreign('livreur_id')->references('id')->on('livreur')->cascadeOnDelete();
            $table->index(['livreur_id', 'releve_le']);
        });
        DB::statement('ALTER TABLE position_gps ADD COLUMN position geography(Point,4326) NOT NULL');
        DB::statement('CREATE INDEX position_gps_position_gist ON position_gps USING GIST (position)');
        DB::statement('CREATE INDEX position_gps_releve_le ON position_gps (releve_le)'); // purge planifiée

        Schema::create('preuve_livraison', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type', 40); // photo | signature | code | qr
            $table->string('photo_url')->nullable();
            $table->text('donnees')->nullable(); // signature/base64, code saisi, résultat scan
            $table->timestampTz('prise_le')->useCurrent();
            $table->uuid('livraison_id');
            $table->foreign('livraison_id')->references('id')->on('livraison')->cascadeOnDelete();
            $table->index('livraison_id');
        });
        DB::statement('ALTER TABLE preuve_livraison ADD COLUMN position geography(Point,4326)');

        Schema::create('incident', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('motif', 120);
            $table->text('description')->nullable();
            $table->string('photo_url')->nullable();
            $table->timestampTz('date_incident')->useCurrent();
            $table->uuid('livraison_id');
            $table->uuid('declare_par_id')->nullable();
            $table->foreign('livraison_id')->references('id')->on('livraison')->cascadeOnDelete();
            $table->foreign('declare_par_id')->references('id')->on('utilisateur')->nullOnDelete();
            $table->index('livraison_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incident');
        Schema::dropIfExists('preuve_livraison');
        Schema::dropIfExists('position_gps');
        Schema::dropIfExists('offre_course');
        Schema::dropIfExists('historique_livraison');
        Schema::dropIfExists('livraison');
        Schema::dropIfExists('disponibilite_livreur');
        Schema::dropIfExists('document_livreur');
        Schema::dropIfExists('livreur');
        Schema::dropIfExists('tarif_livraison');
    }
};
