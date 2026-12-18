<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EcritureComptable extends BaseModel
{
    protected $table = 'ecriture_comptable';

    //

    public function paiement(): BelongsTo
    {
        return $this->belongsTo(Paiement::class, 'paiement_id');
    }

    public function portefeuille(): BelongsTo
    {
        return $this->belongsTo(Portefeuille::class, 'portefeuille_id');
    }
}
