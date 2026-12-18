<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistoriqueLivraison extends BaseModel
{
    protected $table = 'historique_livraison';

    protected $casts = ['date_statut' => 'datetime'];

    //
    public function livraison(): BelongsTo
    {
        return $this->belongsTo(Livraison::class, 'livraison_id');
    }
}
