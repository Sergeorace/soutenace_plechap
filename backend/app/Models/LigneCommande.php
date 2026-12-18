<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneCommande extends BaseModel
{
    protected $table = 'ligne_commande';

    public function commande(): BelongsTo
    {
        return $this->belongsTo(Commande::class, 'commande_id');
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
