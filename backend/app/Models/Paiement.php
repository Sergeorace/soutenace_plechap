<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Paiement extends BaseModel
{
    protected $table = 'paiement';

    //

    public function commande(): BelongsTo
    {
        return $this->belongsTo(Commande::class, 'commande_id');
    }

    public function sequestre(): HasOne
    {
        return $this->hasOne(Sequestre::class, 'paiement_id');
    }

    public function initiePar(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'initie_par_id');
    }

    public function facture(): BelongsTo
    {
        return $this->belongsTo(FactureAbonnement::class, 'facture_abonnement_id');
    }
}
