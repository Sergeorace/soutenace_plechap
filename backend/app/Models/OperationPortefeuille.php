<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OperationPortefeuille extends BaseModel
{
    protected $table = 'operation_portefeuille';

    //

    public function portefeuille(): BelongsTo
    {
        return $this->belongsTo(Portefeuille::class, 'portefeuille_id');
    }
}
