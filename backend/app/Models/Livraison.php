<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Livraison extends BaseModel
{
    protected $table = 'livraison';

    protected $casts = ['cree_le' => 'datetime', 'maj_le' => 'datetime'];

    //
    public function commande(): BelongsTo
    {
        return $this->belongsTo(Commande::class, 'commande_id');
    }

    public function adresse(): BelongsTo
    {
        return $this->belongsTo(Adresse::class, 'adresse_id');
    }

    public function livreur(): BelongsTo
    {
        return $this->belongsTo(Livreur::class, 'livreur_id');
    }

    public function creePar(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'creee_par_id');
    }

    public function historique(): HasMany
    {
        return $this->hasMany(HistoriqueLivraison::class, 'livraison_id')->orderBy('date_statut');
    }

    public function offres(): HasMany
    {
        return $this->hasMany(OffreCourse::class, 'livraison_id');
    }

    public function preuves(): HasMany
    {
        return $this->hasMany(PreuveLivraison::class, 'livraison_id');
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class, 'livraison_id');
    }
}
