<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Zone extends BaseModel
{
    protected $table = 'zone';

    public function reperes(): HasMany
    {
        return $this->hasMany(RepereLieu::class, 'zone_id');
    }

    public function adresses(): HasMany
    {
        return $this->hasMany(Adresse::class, 'zone_id');
    }
}
