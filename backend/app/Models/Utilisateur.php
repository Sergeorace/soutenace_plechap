<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Auth\Authenticatable as AuthenticatableTrait;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Laravel\Sanctum\HasApiTokens;

class Utilisateur extends BaseModel implements Authenticatable
{
    use AuthenticatableTrait, HasApiTokens;

    protected $table = 'utilisateur';

    protected $hidden = ['supprime_le', 'pin_hache'];

    protected function casts(): array
    {
        return [
            'supprime_le' => 'datetime',
            'cree_le' => 'datetime',
            'maj_le' => 'datetime',
            'preferences' => 'array',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'utilisateur_role', 'utilisateur_id', 'role_id')
            ->withPivot('cree_le');
    }

    public function appareils(): HasMany
    {
        return $this->hasMany(Appareil::class, 'utilisateur_id');
    }

    public function livreur(): HasOne
    {
        return $this->hasOne(Livreur::class, 'utilisateur_id');
    }

    public function hasRole(string $code): bool
    {
        return $this->roles->contains('code', $code)
            || $this->roles()->where('code', $code)->exists();
    }
}
