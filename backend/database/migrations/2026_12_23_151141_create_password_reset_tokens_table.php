<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Étend `password_reset_tokens` (créée par la migration users initiale)
     * pour le reset maison : expiration, usage unique, updated_at.
     */
    public function up(): void
    {
        Schema::table('password_reset_tokens', function (Blueprint $table) {
            if (! Schema::hasColumn('password_reset_tokens', 'expire_le')) {
                $table->timestamp('expire_le')->nullable()->after('token');
            }
            if (! Schema::hasColumn('password_reset_tokens', 'utilise_le')) {
                $table->timestamp('utilise_le')->nullable()->after('expire_le');
            }
            if (! Schema::hasColumn('password_reset_tokens', 'updated_at')) {
                $table->timestamp('updated_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('password_reset_tokens', function (Blueprint $table) {
            foreach (['expire_le', 'utilise_le', 'updated_at'] as $col) {
                if (Schema::hasColumn('password_reset_tokens', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
