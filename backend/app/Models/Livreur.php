<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Livreur extends BaseModel
{
    protected $table = 'livreur';

    //
    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }

    public function disponibilite(): HasOne
    {
        return $this->hasOne(DisponibiliteLivreur::class, 'livreur_id')->latest('depuis');
    }

    public function positions(): HasMany
    {
        return $this->hasMany(PositionGps::class, 'livreur_id')->orderByDesc('releve_le');
    }

    public function livraisons(): HasMany
    {
        return $this->hasMany(Livraison::class, 'livreur_id');
    }

    public function offres(): HasMany
    {
        return $this->hasMany(OffreCourse::class, 'livreur_id');
    }

    public function caisse(): HasOne
    {
        return $this->hasOne(CaisseLivreur::class, 'livreur_id');
    }

    public function portefeuille(): HasOne
    {
        return $this->hasOne(Portefeuille::class, 'livreur_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(DocumentLivreur::class, 'livreur_id');
    }
}
