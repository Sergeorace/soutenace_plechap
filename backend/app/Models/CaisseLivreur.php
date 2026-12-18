<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CaisseLivreur extends BaseModel
{
    protected $table = 'caisse_livreur';

    //
    public function livreur(): BelongsTo
    {
        return $this->belongsTo(Livreur::class, 'livreur_id');
    }

    public function reversements(): HasMany
    {
        return $this->hasMany(Reversement::class, 'caisse_livreur_id');
    }
}
