<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Unité géographique du référentiel national (région → localité). */
class GeoUnite extends Model
{
    use HasUuids;

    protected $table = 'geo_unite';

    public const CREATED_AT = 'cree_le';

    public const UPDATED_AT = 'maj_le';

    public const TYPES = ['region', 'prefecture', 'commune', 'canton', 'ville', 'quartier', 'localite'];

    protected $fillable = [
        'type', 'parent_id', 'nom', 'nom_normalise', 'nom_alt', 'code',
        'source', 'source_id', 'version_import', 'latitude', 'longitude',
        'geom', 'a_verifier', 'actif',
    ];

    protected $casts = [
        'a_verifier' => 'boolean',
        'actif' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function enfants(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** Recherche insensible aux accents et à la casse (nom_normalise ASCII). */
    public static function normaliser(string $nom): string
    {
        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $nom) ?: $nom;

        return (string) preg_replace('/[^a-z0-9]+/', '', mb_strtolower($ascii));
    }
}
