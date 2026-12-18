<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zone', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nom');
            $table->string('code_lieu')->nullable();
            $table->timestampTz('cree_le')->useCurrent();
            $table->timestampTz('maj_le')->nullable();
            $table->timestampTz('supprime_le')->nullable();
        });
        DB::statement('ALTER TABLE zone ADD COLUMN contour geography(Polygon,4326)');
        DB::statement('CREATE INDEX zone_contour_gist ON zone USING GIST (contour)');

        Schema::create('repere_lieu', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nom');
            $table->string('type', 60)->nullable();
            $table->uuid('zone_id');
            $table->timestampTz('cree_le')->useCurrent();
            $table->foreign('zone_id')->references('id')->on('zone')->cascadeOnDelete();
            $table->index('zone_id');
        });
        DB::statement('ALTER TABLE repere_lieu ADD COLUMN position geography(Point,4326)');
        DB::statement('CREATE INDEX repere_lieu_position_gist ON repere_lieu USING GIST (position)');

        Schema::create('adresse', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('quartier')->nullable();
            $table->string('ville')->default('Lomé');
            $table->string('repere')->nullable();
            $table->text('precisions')->nullable();
            $table->string('code_lieu')->nullable();
            $table->string('libelle')->nullable(); // domicile, bureau, autre (RF-ADR-07)
            $table->boolean('principale')->default(false);
            $table->uuid('utilisateur_id')->nullable();
            $table->uuid('repere_lieu_id')->nullable();
            $table->uuid('zone_id');
            $table->timestampTz('cree_le')->useCurrent();
            $table->timestampTz('maj_le')->nullable();
            $table->timestampTz('supprime_le')->nullable();
            $table->foreign('utilisateur_id')->references('id')->on('utilisateur')->nullOnDelete();
            $table->foreign('repere_lieu_id')->references('id')->on('repere_lieu')->nullOnDelete();
            $table->foreign('zone_id')->references('id')->on('zone')->restrictOnDelete();
            $table->index(['utilisateur_id', 'supprime_le']);
        });
        DB::statement('ALTER TABLE adresse ADD COLUMN position geography(Point,4326)');
        DB::statement('CREATE INDEX adresse_position_gist ON adresse USING GIST (position)');
    }

    public function down(): void
    {
        Schema::dropIfExists('adresse');
        Schema::dropIfExists('repere_lieu');
        Schema::dropIfExists('zone');
    }
};
