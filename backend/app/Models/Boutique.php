<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Boutique extends BaseModel
{
    protected $table = 'boutique';

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'boutique_id');
    }

    public function horaires(): HasMany
    {
        return $this->hasMany(HoraireBoutique::class, 'boutique_id');
    }

    public function parametres(): HasOne
    {
        return $this->hasOne(ParametreBoutique::class, 'boutique_id');
    }

    public function employes(): HasMany
    {
        return $this->hasMany(EmployeBoutique::class, 'boutique_id');
    }

    public function commandes(): HasMany
    {
        return $this->hasMany(Commande::class, 'boutique_id');
    }

    public function portefeuille(): HasOne
    {
        return $this->hasOne(Portefeuille::class, 'boutique_id');
    }

    /** Avis ciblant cette boutique (cible_type = boutique). */
    public function avis(): HasMany
    {
        return $this->hasMany(Avis::class, 'cible_id')
            ->where('cible_type', 'boutique')->where('statut', 'publie');
    }
}
