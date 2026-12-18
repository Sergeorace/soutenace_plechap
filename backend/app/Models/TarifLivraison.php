<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TarifLivraison extends BaseModel
{
    protected $table = 'tarif_livraison';

    public function zoneDepart(): BelongsTo
    {
        return $this->belongsTo(Zone::class, 'zone_depart_id');
    }

    public function zoneArrivee(): BelongsTo
    {
        return $this->belongsTo(Zone::class, 'zone_arrivee_id');
    }

    public function boutique(): BelongsTo
    {
        return $this->belongsTo(Boutique::class, 'boutique_id');
    }
}
