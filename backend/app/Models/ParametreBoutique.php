<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParametreBoutique extends BaseModel
{
    protected $table = 'parametre_boutique';

    protected function casts(): array
    {
        return ['moyens_paiement' => 'array'];
    }

    public function boutique(): BelongsTo
    {
        return $this->belongsTo(Boutique::class, 'boutique_id');
    }
}
