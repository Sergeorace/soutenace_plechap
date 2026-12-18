<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PreuveLivraison extends BaseModel
{
    protected $table = 'preuve_livraison';

    protected $casts = ['prise_le' => 'datetime'];

    //
    public function livraison(): BelongsTo
    {
        return $this->belongsTo(Livraison::class, 'livraison_id');
    }
}
