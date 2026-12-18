<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LignePanier extends BaseModel
{
    protected $table = 'ligne_panier';

    public function panier(): BelongsTo
    {
        return $this->belongsTo(Panier::class, 'panier_id');
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class, 'article_id');
    }

    public function variante(): BelongsTo
    {
        return $this->belongsTo(VarianteArticle::class, 'variante_article_id');
    }
}
