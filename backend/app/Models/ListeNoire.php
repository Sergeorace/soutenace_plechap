<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListeNoire extends BaseModel
{
    protected $table = 'liste_noire';

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }

    public function ajoutePar(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'ajoute_par_id');
    }
}
