<?php

// Injecte les relations Eloquent des modèles phase 5 (paiements, abonnements,
// litiges, avis, caisse) avant l'accolade finale de chaque classe.

$rels = [
    'Paiement' => [
        'commande' => ['belongsTo', 'Commande', 'commande_id'],
        'sequestre' => ['hasOne', 'Sequestre', 'paiement_id'],
        'initiePar' => ['belongsTo', 'Utilisateur', 'initie_par_id'],
        'facture' => ['belongsTo', 'FactureAbonnement', 'facture_abonnement_id'],
    ],
    'Sequestre' => [
        'paiement' => ['belongsTo', 'Paiement', 'paiement_id'],
    ],
    'Portefeuille' => [
        'operations' => ['hasMany', 'OperationPortefeuille', 'portefeuille_id'],
        'utilisateur' => ['belongsTo', 'Utilisateur', 'utilisateur_id'],
        'boutique' => ['belongsTo', 'Boutique', 'boutique_id'],
        'livreur' => ['belongsTo', 'Livreur', 'livreur_id'],
    ],
    'OperationPortefeuille' => [
        'portefeuille' => ['belongsTo', 'Portefeuille', 'portefeuille_id'],
    ],
    'EcritureComptable' => [
        'paiement' => ['belongsTo', 'Paiement', 'paiement_id'],
        'portefeuille' => ['belongsTo', 'Portefeuille', 'portefeuille_id'],
    ],
    'Abonnement' => [
        'offre' => ['belongsTo', 'OffreAbonnement', 'offre_abonnement_id'],
        'utilisateur' => ['belongsTo', 'Utilisateur', 'utilisateur_id'],
        'boutique' => ['belongsTo', 'Boutique', 'boutique_id'],
        'livreur' => ['belongsTo', 'Livreur', 'livreur_id'],
        'facture' => ['hasOne', 'FactureAbonnement', 'abonnement_id'],
    ],
    'FactureAbonnement' => [
        'abonnement' => ['belongsTo', 'Abonnement', 'abonnement_id'],
        'paiement' => ['hasOne', 'Paiement', 'facture_abonnement_id'],
    ],
    'Litige' => [
        'commande' => ['belongsTo', 'Commande', 'commande_id'],
        'livraison' => ['belongsTo', 'Livraison', 'livraison_id'],
        'utilisateur' => ['belongsTo', 'Utilisateur', 'utilisateur_id'],
        'paiement' => ['belongsTo', 'Paiement', 'paiement_id'],
        'traitePar' => ['belongsTo', 'Utilisateur', 'traite_par_id'],
    ],
    'Avis' => [
        'utilisateur' => ['belongsTo', 'Utilisateur', 'utilisateur_id'],
        'commande' => ['belongsTo', 'Commande', 'commande_id'],
    ],
    'Reversement' => [
        'caisseLivreur' => ['belongsTo', 'CaisseLivreur', 'caisse_livreur_id'],
    ],
    'Commission' => [
        'commande' => ['belongsTo', 'Commande', 'commande_id'],
        'livraison' => ['belongsTo', 'Livraison', 'livraison_id'],
    ],
    'Remboursement' => [
        'paiement' => ['belongsTo', 'Paiement', 'paiement_id'],
        'demandePar' => ['belongsTo', 'Utilisateur', 'demande_par_id'],
    ],
    'JournalAudit' => [
        'utilisateur' => ['belongsTo', 'Utilisateur', 'utilisateur_id'],
    ],
];

$kindMap = [
    'belongsTo' => ['BelongsTo', 'belongsTo'],
    'hasOne' => ['HasOne', 'hasOne'],
    'hasMany' => ['HasMany', 'hasMany'],
];

foreach ($rels as $model => $methods) {
    $path = __DIR__.'/../backend/app/Models/'.$model.'.php';
    $code = file_get_contents($path);
    if ($code === false || $code === '') {
        fwrite(STDERR, "ERREUR lecture $model\n");
        exit(1);
    }

    $imports = [];
    $body = '';
    foreach ($methods as $name => [$kind, $target, $fk]) {
        [$relClass, $method] = $kindMap[$kind];
        $imports[$relClass] = true;
        $body .= "\n    public function {$name}(): {$relClass}\n"
            ."    {\n"
            ."        return \$this->{$method}({$target}::class, '{$fk}');\n"
            ."    }\n";
    }

    // Insère les imports manquants après le use BaseModel.
    foreach (array_keys($imports) as $relClass) {
        $use = "use Illuminate\\Database\\Eloquent\\Relations\\{$relClass};";
        if (! str_contains($code, $use)) {
            $code = preg_replace(
                '/use App\\\\Models\\\\Concerns\\\\BaseModel;\n/',
                "use App\\Models\\Concerns\\BaseModel;\n{$use}\n",
                $code,
                1
            );
        }
    }

    // Insère les méthodes avant la dernière accolade.
    $pos = strrpos($code, '}');
    if ($pos === false) {
        fwrite(STDERR, "ERREUR structure $model\n");
        exit(1);
    }
    $code = substr($code, 0, $pos).$body."}\n";

    if (file_put_contents($path, $code) === false) {
        fwrite(STDERR, "ERREUR écriture $model\n");
        exit(1);
    }
    echo "$model ok\n";
}
