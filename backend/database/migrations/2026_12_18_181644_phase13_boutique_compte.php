<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('livreur', function (Blueprint $table) {
            $table->uuid('boutique_id')->nullable()->after('utilisateur_id');
            $table->foreign('boutique_id')->references('id')->on('boutique')->nullOnDelete();
        });

        Schema::table('utilisateur', function (Blueprint $table) {
            $table->string('pin_hache', 255)->nullable()->after('preferences');
        });
    }

    public function down(): void
    {
        Schema::table('livreur', function (Blueprint $table) {
            $table->dropForeign(['boutique_id']);
            $table->dropColumn('boutique_id');
        });

        Schema::table('utilisateur', function (Blueprint $table) {
            $table->dropColumn('pin_hache');
        });
    }
};
