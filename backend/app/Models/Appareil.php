<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Appareil extends BaseModel
{
    protected $table = 'appareil';

    protected function casts(): array
    {
        return [
            'vu_le' => 'datetime',
            'cree_le' => 'datetime',
        ];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(SessionAppareil::class, 'appareil_id');
    }
}
