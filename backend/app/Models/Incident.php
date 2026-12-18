<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Incident extends BaseModel
{
    protected $table = 'incident';

    protected $casts = ['date_incident' => 'datetime'];

    //
    public function livraison(): BelongsTo
    {
        return $this->belongsTo(Livraison::class, 'livraison_id');
    }
}
