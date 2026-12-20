<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Paramètre clé/valeur (table app_config, PK = cle, valeur jsonb).
 * Pas d'UUID : la clé métier est l'identifiant.
 */
class AppConfig extends Model
{
    protected $table = 'app_config';

    protected $primaryKey = 'cle';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'valeur' => 'array',
            'maj_le' => 'datetime',
        ];
    }
}
