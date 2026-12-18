<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeBoutique extends BaseModel
{
    protected $table = 'employe_boutique';

    protected function casts(): array
    {
        return ['droits' => 'array', 'actif' => 'boolean'];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }

    public function boutique(): BelongsTo
    {
        return $this->belongsTo(Boutique::class, 'boutique_id');
    }
}
