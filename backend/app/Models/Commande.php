<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Commande extends BaseModel
{
    protected $table = 'commande';

    public function boutique(): BelongsTo
    {
        return $this->belongsTo(Boutique::class, 'boutique_id');
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }

    public function adresse(): BelongsTo
    {
        return $this->belongsTo(Adresse::class, 'adresse_id');
    }

    public function panier(): BelongsTo
    {
        return $this->belongsTo(Panier::class, 'panier_id');
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(LigneCommande::class, 'commande_id');
    }

    public function historique(): HasMany
    {
        return $this->hasMany(HistoriqueCommande::class, 'commande_id')->orderBy('date_statut');
    }

    public function livraison(): HasOne
    {
        return $this->hasOne(Livraison::class, 'commande_id');
    }

    public function paiements(): HasMany
    {
        return $this->hasMany(Paiement::class, 'commande_id');
    }

    /** Commande modifiable par le client (avant confirmation commerçant). */
    public function isModifiableParClient(): bool
    {
        return in_array($this->statut, ['panier', 'en_attente_paiement', 'en_attente_confirmation'], true);
    }

    /** Le stock a été décrémenté (à partir de la confirmation). */
    public function stockDecremente(): bool
    {
        return in_array($this->statut, ['confirmee', 'en_preparation', 'prete', 'en_livraison', 'livree', 'cloturee', 'en_litige', 'echec_livraison', 'retournee'], true);
    }
}
