<?php

// Injecte les relations Eloquent dans les modèles phase 4.
$base = __DIR__.'/../backend/app/Models';

$relations = [
    'Livraison.php' => [
        'use App\\Models\\Concerns\\BaseModel;',
        'use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;',
        'use Illuminate\\Database\\Eloquent\\Relations\\HasMany;',
    ],
    'Livreur.php' => [
        'use App\\Models\\Concerns\\BaseModel;',
        'use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;',
        'use Illuminate\\Database\\Eloquent\\Relations\\HasMany;',
        'use Illuminate\\Database\\Eloquent\\Relations\\HasOne;',
    ],
];

// Corps de relations par modèle.
$bodies = [
    'Livraison.php' => <<<'PHP'

    public function commande(): BelongsTo
    {
        return $this->belongsTo(Commande::class, 'commande_id');
    }

    public function adresse(): BelongsTo
    {
        return $this->belongsTo(Adresse::class, 'adresse_id');
    }

    public function livreur(): BelongsTo
    {
        return $this->belongsTo(Livreur::class, 'livreur_id');
    }

    public function creePar(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'creee_par_id');
    }

    public function historique(): HasMany
    {
        return $this->hasMany(HistoriqueLivraison::class, 'livraison_id')->orderBy('date_statut');
    }

    public function offres(): HasMany
    {
        return $this->hasMany(OffreCourse::class, 'livraison_id');
    }

    public function preuves(): HasMany
    {
        return $this->hasMany(PreuveLivraison::class, 'livraison_id');
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class, 'livraison_id');
    }
PHP,
    'Livreur.php' => <<<'PHP'

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }

    public function disponibilite(): HasOne
    {
        return $this->hasOne(DisponibiliteLivreur::class, 'livreur_id')->latestOfMany('depuis');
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

    public function documents(): HasMany
    {
        return $this->hasMany(DocumentLivreur::class, 'livreur_id');
    }
PHP,
    'PositionGps.php' => <<<'PHP'

    public function livreur(): BelongsTo
    {
        return $this->belongsTo(Livreur::class, 'livreur_id');
    }
PHP,
    'OffreCourse.php' => <<<'PHP'

    public function livraison(): BelongsTo
    {
        return $this->belongsTo(Livraison::class, 'livraison_id');
    }

    public function livreur(): BelongsTo
    {
        return $this->belongsTo(Livreur::class, 'livreur_id');
    }
PHP,
    'DisponibiliteLivreur.php' => <<<'PHP'

    public function livreur(): BelongsTo
    {
        return $this->belongsTo(Livreur::class, 'livreur_id');
    }
PHP,
    'HistoriqueLivraison.php' => <<<'PHP'

    public function livraison(): BelongsTo
    {
        return $this->belongsTo(Livraison::class, 'livraison_id');
    }
PHP,
    'PreuveLivraison.php' => <<<'PHP'

    public function livraison(): BelongsTo
    {
        return $this->belongsTo(Livraison::class, 'livraison_id');
    }
PHP,
    'Incident.php' => <<<'PHP'

    public function livraison(): BelongsTo
    {
        return $this->belongsTo(Livraison::class, 'livraison_id');
    }
PHP,
    'CaisseLivreur.php' => <<<'PHP'

    public function livreur(): BelongsTo
    {
        return $this->belongsTo(Livreur::class, 'livreur_id');
    }

    public function reversements(): HasMany
    {
        return $this->hasMany(Reversement::class, 'caisse_livreur_id');
    }
PHP,
    'Notification.php' => <<<'PHP'

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id');
    }
PHP,
];

foreach ($bodies as $file => $body) {
    $path = $base.'/'.$file;
    $c = file_get_contents($path);
    // Ajoute les imports manquants.
    foreach ($relations[$file] ?? [] as $imp) {
        if (! str_contains($c, $imp)) {
            $c = str_replace('use App\\Models\\Concerns\\BaseModel;'."\n", 'use App\\Models\\Concerns\\BaseModel;'."\n".$imp."\n", $c);
        }
    }
    // Insère le corps avant l'accolade fermante de classe.
    $c = preg_replace('/\n\}\s*$/', $body."\n}\n", $c, 1);
    file_put_contents($path, $c);
    echo "$file OK\n";
}
