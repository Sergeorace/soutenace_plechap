<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class FactureAbonnement extends BaseModel
{
    protected $table = 'facture_abonnement';

    //

    public function abonnement(): BelongsTo
    {
        return $this->belongsTo(Abonnement::class, 'abonnement_id');
    }

    public function paiement(): HasOne
    {
        return $this->hasOne(Paiement::class, 'facture_abonnement_id');
    }
}
