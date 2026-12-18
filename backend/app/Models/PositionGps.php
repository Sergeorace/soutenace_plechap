<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PositionGps extends BaseModel
{
    protected $table = 'position_gps';

    protected $casts = ['releve_le' => 'datetime'];

    //
    public function livreur(): BelongsTo
    {
        return $this->belongsTo(Livreur::class, 'livreur_id');
    }
}
