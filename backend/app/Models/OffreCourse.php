<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OffreCourse extends BaseModel
{
    protected $table = 'offre_course';

    protected $casts = ['expire_le' => 'datetime', 'envoyee_le' => 'datetime'];

    //
    public function livraison(): BelongsTo
    {
        return $this->belongsTo(Livraison::class, 'livraison_id');
    }

    public function livreur(): BelongsTo
    {
        return $this->belongsTo(Livreur::class, 'livreur_id');
    }
}
