<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('avis', function (Blueprint $table) {
            $table->string('statut', 20)->default('publie')->after('note');
        });
        DB::statement("ALTER TABLE avis ADD CONSTRAINT avis_statut_check CHECK (statut IN ('publie','masque','signale'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE avis DROP CONSTRAINT IF EXISTS avis_statut_check');
        Schema::table('avis', function (Blueprint $table) {
            $table->dropColumn('statut');
        });
    }
};
