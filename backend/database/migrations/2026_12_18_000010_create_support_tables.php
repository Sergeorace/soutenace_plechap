<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modele_message', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 60)->unique();
            $table->string('canal', 20); // push | sms | whatsapp | email | in_app
            $table->string('titre')->nullable();
            $table->text('texte'); // placeholders {nom_boutique}, {montant}, {delai}… (E11)
            $table->boolean('actif')->default(true);
            $table->timestampTz('cree_le')->useCurrent();
            $table->timestampTz('maj_le')->nullable();
        });
        DB::statement("ALTER TABLE modele_message ADD CONSTRAINT modele_message_canal_check CHECK (canal IN ('push','sms','whatsapp','email','in_app'))");

        Schema::create('notification', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('canal', 20);
            $table->string('titre')->nullable();
            $table->text('contenu');
            $table->boolean('lue')->default(false);
            $table->timestampTz('envoyee_le')->nullable();
            $table->uuid('utilisateur_id');
            $table->uuid('modele_message_id')->nullable();
            $table->uuid('reference_id')->nullable(); // entité liée (commande, livraison…)
            $table->string('reference_type', 60)->nullable();
            $table->timestampTz('cree_le')->useCurrent();
            $table->foreign('utilisateur_id')->references('id')->on('utilisateur')->cascadeOnDelete();
            $table->foreign('modele_message_id')->references('id')->on('modele_message')->nullOnDelete();
            $table->index(['utilisateur_id', 'lue']);
        });
        DB::statement("ALTER TABLE notification ADD CONSTRAINT notification_canal_check CHECK (canal IN ('push','sms','whatsapp','email','in_app'))");

        Schema::create('ticket_support', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('sujet');
            $table->string('statut', 30)->default('ouvert');
            $table->uuid('commande_id')->nullable();
            $table->uuid('livraison_id')->nullable();
            $table->uuid('utilisateur_id');
            $table->uuid('traite_par_id')->nullable();
            $table->timestampTz('ouvert_le')->useCurrent();
            $table->timestampTz('clos_le')->nullable();
            $table->foreign('utilisateur_id')->references('id')->on('utilisateur')->cascadeOnDelete();
            $table->foreign('traite_par_id')->references('id')->on('utilisateur')->nullOnDelete();
            $table->foreign('commande_id')->references('id')->on('commande')->nullOnDelete();
            $table->foreign('livraison_id')->references('id')->on('livraison')->nullOnDelete();
            $table->index('utilisateur_id');
        });
        DB::statement("ALTER TABLE ticket_support ADD CONSTRAINT ticket_support_statut_check CHECK (statut IN ('ouvert','en_cours','resolu','ferme'))");

        Schema::create('message_ticket', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->text('contenu');
            $table->boolean('interne')->default(false); // note admin non visible client
            $table->uuid('ticket_support_id');
            $table->uuid('utilisateur_id');
            $table->timestampTz('date_msg')->useCurrent();
            $table->foreign('ticket_support_id')->references('id')->on('ticket_support')->cascadeOnDelete();
            $table->foreign('utilisateur_id')->references('id')->on('utilisateur')->cascadeOnDelete();
            $table->index('ticket_support_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_ticket');
        Schema::dropIfExists('ticket_support');
        Schema::dropIfExists('notification');
        Schema::dropIfExists('modele_message');
    }
};
