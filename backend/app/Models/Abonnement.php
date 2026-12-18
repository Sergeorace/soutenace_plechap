<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Abonnement extends BaseModel
{
    protected $table = 'abonnement';

    protected $casts = [
        'debut' => 'datetime',
        'echeance' => 'datetime',
        'essai_jusqu_au' => 'datetime',
        'prochain_rappel_le' => 'datetime',
    ];

    //

    public function offre(): BelongsTo
    {
        return $this->belongsTo(OffreAbonnement::class, 'offre_abonnement_id');
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }

    public function boutique(): BelongsTo
    {
        return $this->belongsTo(Boutique::class, 'boutique_id');
    }

    public function livreur(): BelongsTo
    {
        return $this->belongsTo(Livreur::class, 'livreur_id');
    }

    public function facture(): HasOne
    {
        return $this->hasOne(FactureAbonnement::class, 'abonnement_id');
    }
}
