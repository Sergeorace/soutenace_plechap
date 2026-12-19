<?php

namespace App\Models;

use App\Models\Concerns\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Livreur extends BaseModel
{
    protected $table = 'livreur';

    //
    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }

    public function disponibilite(): HasOne
    {
        return $this->hasOne(DisponibiliteLivreur::class, 'livreur_id')->latest('depuis');
    }

    public function positions(): HasMany
    {
        return $this->hasMany(PositionGps::class, 'livreur_id')->orderByDesc('releve_le');
    }

    public function livraisons(): HasMany
    {
        return $this->hasMany(Livraison::class, 'livreur_id');
    }

    public function offres(): HasMany
    {
        return $this->hasMany(OffreCourse::class, 'livreur_id');
    }

    public function caisse(): HasOne
    {
        return $this->hasOne(CaisseLivreur::class, 'livreur_id');
    }

    public function portefeuille(): HasOne
    {
        return $this->hasOne(Portefeuille::class, 'livreur_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(DocumentLivreur::class, 'livreur_id');
    }

    /**
     * Score de fiabilité (RF-CNF-05) : taux de réussite sur les livraisons
     * terminées (livree/cloturee vs échecs/retours/litiges) + note moyenne.
     *
     * @return array{taux_reussite: float|null, livraisons_total: int, note_moyenne: float|null}
     */
    public function fiabilite(): array
    {
        $stats = $this->livraisons()
            ->whereIn('statut', ['livree', 'cloturee', 'echec_livraison', 'retournee', 'en_litige'])
            ->selectRaw('statut, count(*) as n')
            ->groupBy('statut')
            ->pluck('n', 'statut');

        $succes = (int) ($stats['livree'] ?? 0) + (int) ($stats['cloturee'] ?? 0);
        $total = (int) $stats->sum();

        return [
            'taux_reussite' => $total > 0 ? round($succes / $total * 100, 1) : null,
            'livraisons_total' => $total,
            'note_moyenne' => $this->note_moyenne !== null ? round((float) $this->note_moyenne, 1) : null,
        ];
    }
}
