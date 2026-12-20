<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Adresse extends BaseModel
{
    protected $table = 'adresse';

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class, 'zone_id');
    }

    public function repereLieu(): BelongsTo
    {
        return $this->belongsTo(RepereLieu::class, 'repere_lieu_id');
    }

    /** Unité géographique du référentiel national (région → localité). */
    public function geoUnite(): BelongsTo
    {
        return $this->belongsTo(GeoUnite::class, 'geo_unite_id');
    }

    public function commandes(): HasMany
    {
        return $this->hasMany(Commande::class, 'adresse_id');
    }
}
