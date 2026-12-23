# Plan du projet Pléchap — Phase 0 (cadrage)

> Statut : **en attente de validation**. Aucun code applicatif ne sera écrit avant validation de ce plan.
> Références : `docs/reference/` (cahier des charges v1.1, dossier UML/Merise, script MPD, prompt de mission).

## 1. Résumé du projet

Pléchap est une marketplace togolaise (Lomé puis extension) qui réunit :

1. **Un site vitrine public** (catalogue, boutiques, livreurs disponibles, suivi par code) ;
2. **Une marketplace** : espace commerçant (boutique, articles, stock, commandes, finances) et parcours d'achat client (panier, commande, paiement) ;
3. **Une livraison de confiance** : attribution de livreurs, application livreur dédiée, suivi GPS temps réel, séquestre, caisse et preuves de remise.

Trois applications Flutter (client+commerçant, livreur, web admin/vitrine) sur une API Laravel unique (`/api/v1`), PostgreSQL+PostGIS, Redis, Reverb, stockage S3. 182 exigences fonctionnelles en 19 modules, priorisées MoSCoW (77 M, 80 S, 25 C). Le tout en monorepo Dart géré par Melos, avec Clean Architecture par fonctionnalité et fonctionnement hors connexion.

## 2. Périmètre et méthode

- **Priorité absolue : les 77 exigences M**, puis les S, puis les C sur demande. Jamais les W.
- Une branche par fonctionnalité, PR petites, commits conventionnels citant les RF (ex. `feat(cmd): RF-CMD-03 tunnel de commande`). Jamais de push direct sur `main`.
- Arrêt et compte-rendu à la fin de chaque phase/jalon.
- Les services externes (SMS, mobile money, FCM, stockage) passent par des interfaces avec **simulateurs** en développement. Aucun compte payant sans accord.

## 3. Plan des phases

Le découpage reprend les jalons du chapitre 4.2 et du Gantt du chapitre 18.1. Les durées sont des repères de planification alignés sur le calendrier de 16 semaines du cahier des charges ; l'avancement réel dépend de la validation.

| Phase | Contenu | Livrable démontrable | Réf. |
|---|---|---|---|
| **0. Cadrage** | Lecture des 3 documents, plan, traçabilité, questions, corrections du MPD | `docs/PLAN.md`, `docs/TRACABILITE.md`, `docs/DECISIONS.md` | ce document |
| **1. Socle** | Monorepo Melos/FVM, `core`, `design_system`, `l10n`, CI GitHub Actions, backend Laravel + Docker Compose (PostgreSQL/PostGIS, Redis, Reverb), migrations du modèle corrigé, auth e-mail + mot de passe (OTP conservé pour le changement de téléphone), seeders, OpenAPI de base | Connexion par identifiants fonctionnelle sur Android et web | sem. 1–7 |
| **2. Jalon A** | Vitrine publique (pages serveur légères + Flutter Web), comptes/rôles, boutique (création, validation admin), catalogue (articles, photos, variantes, stock), pages d'information | Un article publié est visible sur la vitrine | sem. 8–9 |
| **3. Jalon B** | Panier (invité et compte), tunnel de commande 4 étapes, calcul des frais par zones, commande manuelle WhatsApp, confirmation commerçant, gestion du stock | Une commande est confirmée | sem. 10–12 |
| **4. Jalon C** | Attribution (manuelle + automatique 60 s), app `plechap_courier`, positions GPS + Reverb, suivi en direct client, page de suivi légère <150 Ko, statuts commande/livraison, code de remise + géofence 150 m, notifications push/SMS simulées | Une commande est livrée et suivie en direct | sem. 13–14 |
| **5. Jalon D** | Paiement mobile money (interface + simulateur), séquestre, paiement à la livraison + caisse livreur, reversements, abonnements, litiges, avis, rapports, administration complète | Cycle complet sécurisé et piloté | sem. 14–16 |
| **6. Recette** | Les 12 scénarios du chapitre 20, tests de charge k6, mesures ENF, documentation, mini-guides | Démonstration stable | sem. 15–16 |

### Architecture technique retenue (rappel des décisions)

- **Serveur** : Laravel (PHP 8.3+), API REST JSON `/api/v1`, OpenAPI (Scribe ou Scramble), migrations Laravel dérivées du MPD corrigé, queues (Redis), Reverb pour le WebSocket, storage S3-compatible (MinIO en dev).
- **Données** : PostgreSQL + PostGIS, Redis (cache, files, dernières positions livreurs).
- **Clients** : Flutter stable figé par FVM ; Riverpod, go_router, dio, freezed, Drift, flutter_secure_storage, flutter_map, geolocator, firebase_messaging.
- **Pages publiques légères** : HTML servi par Laravel (Blade) pour suivi par code et aperçus Open Graph — pas Flutter Web.
- **Monorepo** : structure exacte du §9.4 du prompt (`apps/`, `packages/`, `backend/`, `melos.yaml`).

## 4. Corrections du script SQL (arbitrages §9 du prompt + écarts relevés)

Le MPD est converti en **migrations Laravel** en conservant tables et noms. Corrections appliquées (détail dans `docs/DECISIONS.md`) :

**Arbitrages imposés (§9) :**

1. Paiement mobile money **avant** confirmation du commerçant (séquence UML 1.24, MCT commande).
2. Ajout : `devise` à côté de chaque montant (XOF), horodatages `cree_le`/`maj_le`, suppression logique `supprime_le`, clés d'idempotence.
3. Colonnes `statut`/`etat`/`reponse`/`sens` contraintes par CHECK avec les valeurs des chapitres 14 et 17.
4. `avis` : cible polymorphe (livraison, article ou boutique) + note + commentaire ; unicité (auteur, cible).
5. `litige` : ajout de `livraison_id` (nullable) en plus de `commande_id`.
6. `portefeuille` : typé (`client` / `boutique` / `livreur`) avec `boutique_id` / `livreur_id` nullables — un portefeuille de boutique et un de livreur coexistent.
7. `paiement` : `commande_id` nullable + `facture_abonnement_id` nullable + `type` (`commande` / `abonnement`) — le paiement règle aussi une facture d'abonnement.
8. Livraison sans commande : `livraison.destinataire_nom`, `destinataire_telephone`, `montant_encaisse`, `mode_encaisse` ; `commission.livraison_id` nullable en plus de `commande_id`.

**Écarts supplémentaires relevés (proposés, cf. DECISIONS.md) :**

- `code_otp.utilisateur_id` NOT NULL empêche l'inscription (OTP avant création du compte) → nullable, index sur `telephone`.
- `ligne_panier` sans `variante_article_id` → ajouté (les articles ont des variantes).
- `historique_commande` / `historique_livraison` sans auteur → `auteur_id` + `position` (exigence §11.2).
- `commande` : instantané d'adresse (`adresse_id`), `devise`, clé d'idempotence, `code_promo_id` (C), `montant_acompte`.
- `ligne_commande` : `prix_promo_unitaire` + `promotion_id` pour figer le prix promo.
- `livraison` : `destinataire_*`, montants encaissés, `qr_code` (jeton de scan), lien vers `adresse`.
- `tarif_livraison` : liaison boutique↔zones (`tarif_livraison.boutique_id` nullable ou table `zone_boutique`) pour RF-BOU-04.
- `modele_message` : placeholders `{nom_boutique}` etc., un texte par canal.
- Table `app_config` (absente des 60 entités) : version minimale, maintenance, interrupteurs (RF-MOB-04, RF-ADM-09).
- `facture_abonnement` : `devise`, `statut`, `pdf_url`, lien vers `paiement`.
- `abonnement` : `essai_jusqu_au`, `prochain_rappel_le`, `profil` figé.
- `position_gps` : index GIST + purge planifiée ; `offre_course` : index partiel sur offres en cours.
- Contraintes CHECK sur `role.code`, `utilisateur.statut`, `etat` article, statuts boutique/livraison/commande/abonnement/litige.
- Clés uniques : `avis(auteur, cible)`, `favori(user, article)`, `ligne_panier(panier, article, variante)`.
- `ecriture_comptable` et `journal_audit` : triggers/permissions interdisant UPDATE/DELETE (inaltérabilité RG11).

## 5. Traçabilité

`docs/TRACABILITE.md` liste les 182 RF avec : exigence, priorité, écrans, endpoints API, tables, type de test et statut. Elle sera tenue à jour à chaque PR.

## 6. Décisions techniques proposées (à valider)

| # | Sujet | Proposition |
|---|---|---|
| D1 | PHP local | Installer PHP 8.3 + Composer via winget **ou** Docker Desktop ; Docker Compose reste la référence de déploiement |
| D2 | PostgreSQL | Via Docker Compose en dev (PostGIS inclus) ; pas d'installation locale |
| D3 | FVM/Melos | FVM : `.fvmrc` figé sur Flutter 3.50.2 (déjà installé) ; Melos via `dart pub global activate` |
| D4 | Temps réel | Laravel Reverb auto-hébergé (gratuit) ; client via `web_socket_channel` compatible Pusher protocol |
| D5 | OpenAPI | Scramble (génération auto) ou Scribe ; à choisir à la phase 1 |
| D6 | iOS | Pas de machine Apple : développement Android + Web ; iOS reporté au simulateur/CI macOS (démonstration vidéo) |
| D7 | SMS | Simulateur en dev (code affiché/loggé) ; fournisseur réel à choisir avant pilote (hypothèse cahier §4.3) |
| D8 | Mobile money | Interface `PaymentGateway` + simulateur ; agrégateur réel à identifier (sandbox) |
| D9 | Stockage | Interface `Storage` ; MinIO en dev (S3-compatible), S3 réel ensuite |
| D10 | PWA | `plechap_web` Flutter Web expose manifest + service worker minimal |

## 7. Questions

### Bloquantes (avant la phase 1)

1. **Environnement backend** : puis-je installer PHP 8.3 + Composer et Docker Desktop sur ce poste (winget), ou préférez-vous fournir un accès à un serveur de dev ? Sans l'un des deux, le backend ne peut pas tourner.
2. **Fournisseurs externes** : confirmez-vous l'usage des simulateurs pour SMS, mobile money, FCM et stockage en développement ? (Recommandé : oui, conformément au §5.)
3. **Dépôt Git** : le monorepo doit-il être poussé sur un dépôt GitHub existant (lequel ?) ou créé localement en attendant ? Les workflows CI/CD supposent GitHub.
4. **iOS** : validez-vous la parade « Android + Web d'abord, iOS en simulateur » (cf. D6) ?

### Non bloquantes

5. Agrégateur mobile money envisagé pour la sandbox (FedaPay, CinetPay, Hub2, API opérateurs…) ?
6. Fournisseur SMS envisagé (Twilio, Africa's Talking, opérateur local) ?
7. Le compte Firebase (FCM, Crashlytics) existe-t-il déjà ou dois-je le créer avec vous ?
8. Nom de domaine / hébergement du pilote : VPS déjà prévu ?
9. Les tarifs des offres d'abonnement du §17.2/17.3 sont-ils figés comme données de seed, ou attend-on vos ajustements ?
10. Confirmez-vous le fuseau `Africa/Lome` (= UTC+0) et la devise `XOF` pour tous les montants ?

## 8. Accès et ressources nécessaires

- **Ce poste** : droits d'installation (PHP, Composer, Docker Desktop, `dart pub global`).
- **Comptes à créer ensemble** (gratuits) : Firebase, dépôt GitHub, MinIO local (Docker), OpenStreetMap (aucune clé requise).
- **Plus tard** : sandbox agrégateur paiement, compte SMS, compte Apple développeur (optionnel), VPS pilote.

## 9. Risques identifiés dès la phase 0

- Charge d'un seul développeur : les phases S/C sont sacrifiables ; la couverture domaine ≥70 % est exigée même pour les modules M.
- `position_gps` à fort volume : prévoir partitionnement ou purge stricte ; index GIST.
- Ambiguïtés du MPD résolues par arbitrage : toute évolution future passe par migration + `DECISIONS.md`.
