<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE adresse ADD COLUMN IF NOT EXISTS geo_unite_id uuid REFERENCES geo_unite(id)');
        DB::statement('CREATE INDEX IF NOT EXISTS adresse_geo_unite_idx ON adresse (geo_unite_id)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE adresse DROP COLUMN IF EXISTS geo_unite_id');
    }
};
