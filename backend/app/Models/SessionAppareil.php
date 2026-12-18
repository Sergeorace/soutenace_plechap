<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SessionAppareil extends BaseModel
{
    protected $table = 'session';

    protected function casts(): array
    {
        return [
            'expire_le' => 'datetime',
            'revoquee' => 'boolean',
            'cree_le' => 'datetime',
        ];
    }

    public function appareil(): BelongsTo
    {
        return $this->belongsTo(Appareil::class, 'appareil_id');
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }
}
