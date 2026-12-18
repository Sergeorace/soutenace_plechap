<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PreuveLitige extends BaseModel
{
    protected $table = 'preuve_litige';

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'auteur_id');
    }

    public function litige(): BelongsTo
    {
        return $this->belongsTo(Litige::class, 'litige_id');
    }
}
