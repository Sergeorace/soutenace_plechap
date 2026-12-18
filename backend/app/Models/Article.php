<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Article extends BaseModel
{
    protected $table = 'article';

    public function boutique(): BelongsTo
    {
        return $this->belongsTo(Boutique::class, 'boutique_id');
    }

    public function categorie(): BelongsTo
    {
        return $this->belongsTo(Categorie::class, 'categorie_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(PhotoArticle::class, 'article_id')->orderBy('ordre');
    }

    public function variantes(): HasMany
    {
        return $this->hasMany(VarianteArticle::class, 'article_id');
    }

    public function mouvements(): HasMany
    {
        return $this->hasMany(MouvementStock::class, 'article_id')->latest('date_mvt');
    }

    public function etiquettes(): BelongsToMany
    {
        return $this->belongsToMany(Etiquette::class, 'article_etiquette', 'article_id', 'etiquette_id');
    }

    /** Avis ciblant cet article (cible_type = article). */
    public function avis(): HasMany
    {
        return $this->hasMany(Avis::class, 'cible_id')
            ->where('cible_type', 'article')->where('statut', 'publie');
    }

    /** Stock visible : celui de l'article ou la somme des variantes. */
    public function stockEffectif(): ?int
    {
        if ($this->variante_count ?? 0) {
            return (int) $this->variantes->sum('stock');
        }

        return $this->stock;
    }
}
