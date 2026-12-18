<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisponibiliteLivreur extends BaseModel
{
    protected $table = 'disponibilite_livreur';

    protected $casts = ['depuis' => 'datetime'];

    //
    public function livreur(): BelongsTo
    {
        return $this->belongsTo(Livreur::class, 'livreur_id');
    }
}
