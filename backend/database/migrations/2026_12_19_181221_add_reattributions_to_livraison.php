<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('livraison', function (Blueprint $table) {
            $table->unsignedSmallInteger('reattributions')->default(0)->after('statut');
        });
    }

    public function down(): void
    {
        Schema::table('livraison', function (Blueprint $table) {
            $table->dropColumn('reattributions');
        });
    }
};
