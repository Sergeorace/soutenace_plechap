<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE avis ADD COLUMN IF NOT EXISTS reponse text');
        DB::statement('ALTER TABLE avis ADD COLUMN IF NOT EXISTS repondu_le timestamptz');

        DB::statement('
            CREATE TABLE IF NOT EXISTS message_livraison (
                id uuid PRIMARY KEY,
                livraison_id uuid NOT NULL REFERENCES livraison(id),
                utilisateur_id uuid NOT NULL REFERENCES utilisateur(id),
                contenu text NOT NULL,
                cree_le timestamptz NOT NULL DEFAULT now()
            )
        ');
        DB::statement('CREATE INDEX IF NOT EXISTS message_livraison_livraison_idx ON message_livraison (livraison_id)');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS message_livraison');
        DB::statement('ALTER TABLE avis DROP COLUMN IF EXISTS reponse');
        DB::statement('ALTER TABLE avis DROP COLUMN IF EXISTS repondu_le');
    }
};
