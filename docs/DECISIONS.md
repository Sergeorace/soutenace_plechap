# Journal des décisions — Pléchap

> Toute évolution du modèle ou choix d'architecture est consignée ici. Ordre de priorité en cas de contradiction : arbitrages du prompt (§9) > cahier des charges > conception UML/Merise > script SQL.

## Corrections du script SQL (arbitrages §9 du prompt)

| # | Décision | Détail |
|---|---|---|
| C1 | Paiement avant confirmation | Le paiement mobile money est initié et confirmé (webhook) **avant** la confirmation du commerçant, contrairement à la figure 2 du cahier. Séquence : commande créée → paiement → séquestre bloqué → notification commerçant → confirmation. |
| C2 | Champs manquants | `devise` (XOF) à côté de chaque montant ; `cree_le`/`maj_le` (horodatage) sur toutes les tables ; `supprime_le` (suppression logique) sur les données métier ; clés d'idempotence sur les créations. |
| C3 | Statuts contraints | CHECK sur `utilisateur.statut`, `boutique.statut`, `article.etat`, `commande.statut`, `livraison.statut`, `abonnement.statut`, `litige.statut`, `paiement.statut`, `sequestre.statut`, `offre_course.reponse`, `disponibilite_livreur.etat`, `ecriture_comptable.sens`, avec les valeurs des chapitres 14 et 17. |
| C4 | Avis multi-cibles | `avis` devient polymorphe : `cible_type` ∈ {livraison, article, boutique} + `cible_id`, en plus du lien `commande_id`. Unicité (auteur, cible). Couvre RF-EVA-01 (livraison) et RF-EVA-02 (article/boutique). |
| C5 | Litige ↔ livraison | `litige.livraison_id` (nullable) ajouté ; le litige référence commande **et/ou** livraison. |
| C6 | Portefeuilles multiples | `portefeuille` : `type` ∈ {client, boutique, livreur}, `utilisateur_id` nullable, `boutique_id` / `livreur_id` nullables, unicité par (type, propriétaire). Un commerçant a un portefeuille de boutique, un livreur un portefeuille de livreur. |
| C7 | Paiement d'abonnement | `paiement.commande_id` devient nullable ; ajout de `paiement.facture_abonnement_id` (nullable) et `paiement.type` ∈ {commande, abonnement}. |
| C8 | Livraison sans commande | `livraison` : `destinataire_nom`, `destinataire_telephone`, `montant_encaisse`, `mode_encaisse` ajoutés ; `commission.commande_id` nullable + `commission.livraison_id` nullable (commission sur la livraison). |

## Écarts supplémentaires relevés dans le MPD (proposés — à valider)

| # | Décision | Détail |
|---|---|---|
| E1 | OTP avant compte | `code_otp.utilisateur_id` nullable ; ajout de `telephone` sur `code_otp` (indexé). L'OTP est demandé avant l'existence du compte. |
| E2 | Variante dans le panier | `ligne_panier.variante_article_id` ajouté (nullable). |
| E3 | Historique complet | `historique_commande` et `historique_livraison` : `auteur_id` (qui) + `position` géographique — exigence §11.2. |
| E4 | Instantané commande | `commande.adresse_id`, `devise`, `cle_idempotence`, `montant_acompte` ; `ligne_commande.prix_promo_unitaire` + `promotion_id` pour figer les prix. |
| E5 | Livraison enrichie | `livraison.qr_code` (jeton de scan), `devise` sur les montants encaissés. |
| E6 | Tarification par boutique | `tarif_livraison.boutique_id` (nullable) : une boutique peut avoir sa propre grille ou utiliser la grille par zones ; `parametre_boutique` référence les zones desservies. |
| E7 | Table `app_config` | Nouvelle table (hors des 60 entités) : version minimale d'app, mode maintenance, interrupteurs de fonctionnalités — RF-MOB-04, RF-ADM-09. |
| E8 | Facture d'abonnement | `facture_abonnement` : `devise`, `statut`, `pdf_url` ; lien vers `paiement` via `paiement.facture_abonnement_id`. |
| E9 | Abonnement détaillé | `abonnement.essai_jusqu_au`, `prochain_rappel_le`, `profil` figé au moment de la souscription. |
| E10 | Inaltérabilité | `ecriture_comptable` et `journal_audit` : UPDATE/DELETE interdits (permissions applicatives + trigger de blocage). |
| E11 | Modèles de messages | `modele_message` : placeholders `{nom_boutique}`, `{montant}`, `{delai}`… ; un texte par canal (push/sms/whatsapp). |
| E12 | Signalement d'abus | Table `signalement` (cible_type, cible_id, motif, description, statut) pour RF-SUP-05 — absente des 60 entités. |
| E13 | Code promo | Table `code_promo` (code, type, valeur, debut, fin, limite, boutique_id nullable) pour RF-ART-08/CMD-11 (priorité C, créée dès la phase 1 pour éviter une migration tardive). |
| E14 | Devise et fuseau | Devise `XOF` (FCFA BCEAO) stockée sur chaque montant ; fuseau `Africa/Lome` (= UTC+0) pour l'affichage ; dates stockées en UTC. |
| E15 | Clés uniques | `avis(auteur_id, cible_type, cible_id)`, `favori(utilisateur_id, article_id)`, `ligne_panier(panier_id, article_id, variante_article_id)` avec COALESCE pour les variantes nulles. |
| E22 | État article ambigu | Le MPD n'a qu'une colonne `article.etat`. RF-ART-01 exige « état (neuf ou occasion) » et RF-ART-04 le cycle de vie (brouillon, publié, masqué, épuisé, archivé). Décision : `article.etat` = cycle de vie (CHECK), nouvelle colonne `article.etat_produit` ∈ {neuf, occasion} (CHECK) ; `taille_colis` ∈ {petit, moyen, volumineux, fragile} (CHECK). |

## Environnement de développement (poste Windows, sans Docker)

| # | Décision | Détail |
|---|---|---|
| E16 | PHP | PHP 8.3.37 (winget) + php.ini dédié : pgsql, gd, intl, curl, zip, sodium, fileinfo, redis (phpredis 6.3.0). Composer 2.11.4. |
| E17 | PostgreSQL portable | Binaires officiels EDB 17.12 (ZIP, sans installation) dans `C:\Users\serge\dev-tools\pgsql`, cluster `data/pgdata`, **port 55432** (le port 5432 est refusé par le pare-feu Windows sur ce poste). Rôle `plechap`, base `plechap`, mot de passe dans `backend/.env` (non versionné). |
| E18 | PostGIS | Bundle OSGeo `postgis-bundle-pg17-3.7.0x64.zip` fusionné dans l'installation PostgreSQL ; `CREATE EXTENSION postgis` vérifié (3.7). Conflit OpenSSL résolu en restaurant les DLL EDB d'origine (`libcrypto`, `libssl`, `libcurl`). |
| E19 | Redis | Redis 5.0.14.1 portable (build Windows tporadowski) sur `127.0.0.1:6379`, DÉMARRE via `scripts/dev-services-up.sh`. phpredis 6.3.0 côté PHP. |
| E20 | Stockage S3 | **SeaweedFS 4.58** (`weed server -s3`, port 8333, bucket `plechap`) remplace MinIO : le projet open source MinIO est archivé et ne publie plus de binaires. Laravel `FILESYSTEM_DISK=s3` avec `AWS_ENDPOINT`. Bucket créé une fois via `echo "s3.bucket.create -name plechap" \| weed shell`. `league/flysystem-aws-s3-v3` requis (non installé par défaut par Laravel). |
| E21 | Services | `scripts/dev-services-up.sh` / `dev-services-down.sh` pour démarrer/arrêter PostgreSQL, Redis et SeaweedFS. En production : Docker Compose + services managés (cf. docker-compose.yml backend). |

| E22 | Codes de statut | Les colonnes `statut`/`etat`/`reponse` stockent des **codes snake_case** (`en_attente_confirmation`, `en_cours_livraison`…) correspondant aux libellés du ch. 14 ; la correspondance code↔libellé vit dans `packages/l10n` (ARB) pour l'affichage. |
| E23 | Tests backend | `phpunit.xml` pointe sur PostgreSQL `plechap_test` (port 55432) car les migrations exigent PostGIS ; `.env.testing` (non versionné) porte les identifiants locaux. |
| E24 | Créneau/urgence commande | Le MPD ne porte `creneau`/`urgence` que sur `livraison`, mais la livraison n'est créée qu'à la confirmation (longtemps après le checkout). Ajout de `commande.creneau` + `commande.urgence` (migration dédiée) pour véhiculer le choix jusqu'à `creerPourCommande`. |
| E25 | Authentification | **E-mail + mot de passe** remplace l'OTP pour l'inscription et la connexion (`POST /auth/signup`, `POST /auth/login`) : pas de dépendance SMS, fonctionne hors connexion SMS, conforme à la recette. `utilisateur.password` (hash bcrypt) + index unique sur `lower(email)` ; `telephone` devient **nullable** (optionnel à l'inscription, toujours requis pour la livraison SMS). Les endpoints OTP (`/auth/otp/*`) sont **conservés** pour le changement de téléphone (RF-CPT-11) et la compatibilité. Comptes démo seedés : `commercant@`, `client@`, `livreur@`, `admin@plechap.tg` / `plechap2026`. |

## Choix techniques

| # | Décision | Détail |
|---|---|---|
| T1 | Backend | Laravel 11/12 (PHP 8.3+), API `/api/v1`, OpenAPI via Scramble (à confirmer phase 1), queues Redis, Laravel Reverb pour le temps réel, Sanctum/Passport pour les jetons (15 min + refresh rotatif). |
| T2 | Monorepo | Melos + FVM ; Flutter figé sur la stable installée (3.50.2). Structure exacte §9.4. |
| T3 | Temps réel | Reverb auto-hébergé ; repli client : polling API 15 s (RF-SUI). |
| T4 | Hors connexion | Drift (SQLite) + file persistée avec `cle_idempotence` et UUID local temporaire ; rejeu ordonné. |
| T5 | iOS | Pas de machine Apple : cibles Android + Web ; iOS via simulateur/CI macOS plus tard (à valider). |
| T6 | Services externes | Interfaces `SmsGateway`, `PaymentGateway`, `PushGateway`, `Storage` avec simulateurs en dev. Aucun compte payant sans accord. |
| T7 | Pages légères | Blade/HTML servi par Laravel pour `/suivi/{code}` et aperçus Open Graph ; <150 Ko, <4 s en 3G. |
| T8 | Tests | flutter_test + mocktail (≥70 % domaine), Pest/PHPUnit (API, autorisations, idempotence), k6 (charge), integration_test (parcours critiques). |
| T9 | Structure des features | Les fonctionnalités vivent dans `apps/plechap_app/lib/features/*` (Riverpod + go_router). Les packages `packages/{data,domain,features_*}` sont des coquilles vides réservées à une future migration Clean Architecture : ils restent membres du workspace Melos mais **ne sont pas des dépendances** de `plechap_app` (dépendances retirées le 2026-12-23, aucune importation réelle). Références `package:plechap_*` réellement utilisées : `core`, `design_system`, `l10n`. |

## Points ouverts (questions posées au donneur d'ordre)

Voir `docs/PLAN.md` §7 : environnement PHP/Docker, fournisseurs externes, dépôt Git, iOS, agrégateur mobile money, SMS, Firebase, domaine/hébergement, tarifs d'abonnement.

## Référentiel géographique national (feat/geography-togo, 2026-12-21)

| # | Décision | Détail |
|---|---|---|
| G1 | Sources | gaisoft/Subdivision_administrative_Togo (ODbL) pour la hiérarchie ; HDX COD-AB Togo pour les polygones et les 373 localités. Données versionnées dans `backend/database/data/geographie/`. |
| G2 | Écarts de comptage | gaisoft = 39 préfectures / 385 cantons / 117 communes / 232 quartiers ; HDX = 40 polygones préfectoraux / 373 localités. Les 5 préfectures HDX non appariées à gaisoft sont importées avec `a_verifier=true` (rattachement région à confirmer). Le comptage gaisoft fait foi pour la hiérarchie. |
| G3 | Modèle | Table unique `geo_unite` auto-référencée (`type` + `parent_id`) plutôt que 8 tables : les relations varient (villes→région, quartiers→commune, cantons→préfecture, localités→préfecture) et les niveaux ne sont pas tous des subdivisions administratives strictes. |
| G4 | Séparation métier | `zone`/`repere_lieu` restent les zones de **livraison** ; `geo_unite` est le référentiel **administratif**. `adresse.geo_unite_id` relie les deux mondes sans casser l'existant. |
| G5 | Recherche | `nom_normalise` ASCII calculé à l'import (recherche insensible accents/casse sans extension Postgres). |
| G6 | Idempotence | Upsert par `(type, source, source_id)` ; jamais de suppression — obsolescence via `actif=false`. |
