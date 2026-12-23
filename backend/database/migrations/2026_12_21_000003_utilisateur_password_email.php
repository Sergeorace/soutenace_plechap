<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE utilisateur ADD COLUMN IF NOT EXISTS password varchar(255)');
        DB::statement('ALTER TABLE utilisateur ALTER COLUMN telephone DROP NOT NULL');
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS utilisateur_email_unique ON utilisateur (lower(email)) WHERE email IS NOT NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS utilisateur_email_unique');
        DB::statement('ALTER TABLE utilisateur DROP COLUMN IF EXISTS password');
    }
};
