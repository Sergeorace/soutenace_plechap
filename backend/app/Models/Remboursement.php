<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Remboursement extends BaseModel
{
    protected $table = 'remboursement';

    //

    public function paiement(): BelongsTo
    {
        return $this->belongsTo(Paiement::class, 'paiement_id');
    }

    public function demandePar(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'demande_par_id');
    }
}
