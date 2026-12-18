<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reversement extends BaseModel
{
    protected $table = 'reversement';

    //

    public function caisseLivreur(): BelongsTo
    {
        return $this->belongsTo(CaisseLivreur::class, 'caisse_livreur_id');
    }
}
