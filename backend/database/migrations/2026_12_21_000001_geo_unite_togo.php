<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Référentiel géographique national (régions → localités).
 * Structure hiérarchique flexible : parent_id auto-référencé, le niveau
 * réel est porté par `type` (région, préfecture, commune, canton, ville,
 * quartier, localité). `geom` PostGIS optionnel (polygone de limite).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE TABLE IF NOT EXISTS geo_unite (
                id uuid PRIMARY KEY,
                type varchar(20) NOT NULL CHECK (type IN (
                    'region','prefecture','commune','canton','ville','quartier','localite'
                )),
                parent_id uuid REFERENCES geo_unite(id),
                nom varchar(160) NOT NULL,
                nom_normalise varchar(160) NOT NULL,
                nom_alt varchar(160),
                code varchar(40),
                source varchar(40) NOT NULL DEFAULT 'gausoft',
                source_id varchar(60),
                version_import int NOT NULL DEFAULT 1,
                latitude double precision,
                longitude double precision,
                geom geography(Geometry, 4326),
                a_verifier boolean NOT NULL DEFAULT false,
                actif boolean NOT NULL DEFAULT true,
                cree_le timestamptz NOT NULL DEFAULT now(),
                maj_le timestamptz NOT NULL DEFAULT now()
            )
        ");
        DB::statement('CREATE INDEX IF NOT EXISTS geo_unite_parent_idx ON geo_unite (parent_id)');
        DB::statement('CREATE INDEX IF NOT EXISTS geo_unite_type_idx ON geo_unite (type)');
        DB::statement('CREATE INDEX IF NOT EXISTS geo_unite_nom_idx ON geo_unite (nom_normalise)');
        DB::statement('CREATE INDEX IF NOT EXISTS geo_unite_code_idx ON geo_unite (code)');
        DB::statement('CREATE INDEX IF NOT EXISTS geo_unite_geom_idx ON geo_unite USING gist (geom)');
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS geo_unite_source_idx ON geo_unite (type, source, source_id)');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS geo_unite');
    }
};
