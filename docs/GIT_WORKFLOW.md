# Workflow Git — Pléchap

Ce document fixe le modèle de branches, le circuit des fusions et l'état
du versioning du dépôt `Sergeorace/soutenace_plechap`. Il complète le
cahier des charges (voir `docs/PLAN.md`, `docs/TRACABILITE.md`).

## 1. Dépôt et accès

- Dépôt : `https://github.com/Sergeorace/soutenace_plechap`
- Toute intégration passe par une PR ; jamais de commit direct sur `main`.
- Les secrets ne sont **jamais** commités (`.env`, `google-services.json`,
  certificats…). Voir `.gitignore` et `backend/.env.example`.

## 2. Modèle de branches

```
main                         version stable, jamais de commit direct
└─ develop                   intégration de tous les espaces
   ├─ space/socle            packages core, design_system, domain, data,
   │                         l10n, CI, Docker
   ├─ space/api              backend Laravel
   ├─ space/vitrine          site vitrine public
   ├─ space/client           application cliente
   ├─ space/commercant       espace commerçant
   ├─ space/livreur          application Pléchap Livreur
   └─ space/admin            administration web
```

- `space/...` : branches longues, jamais supprimées.
- `feat/<espace>/<module>-<ref>-<description>` : créée **depuis** la branche
  de son espace, fusionnée en **squash** vers `space/<espace>`.
- Préfixes : `fix/`, `test/`, `docs/`, `chore/`, `hotfix/` (depuis `main`,
  urgences uniquement).
- Fonctionnalité transverse → une branche + une PR **par espace**, liées
  dans les descriptions.

### Nommage des commits

Conventional Commits, portée = espace, références CDC :

```
feat(commercant): publication rapide d'un article (RF-ART-05)
fix(livreur): corriger le rejeu des statuts hors connexion (ENF-10)
test(api): autorisations sur les commandes (RF-CMD-02)
docs(socle): décisions d'architecture
```

Première ligne ≤ 72 caractères, message en français, un sujet par commit.

## 3. Circuit des fusions

1. `feat/...` → PR vers `space/<espace>` : **squash**.
2. `space/<espace>` → PR vers `develop` (lot cohérent testé) : **merge commit**.
3. `develop` → PR vers `main` (fin de jalon A/B/C/D) : **merge commit** +
   tag `v0.1.0-jalon-a`, `v0.2.0-jalon-b`, `v0.3.0-jalon-c`, `v1.0.0-jalon-d`.
4. Après fusion vers `develop` : `git merge develop` dans les autres
   branches d'espace (jamais de réécriture d'historique).
5. `feat/...` supprimée après fusion. Jamais `main`, `develop`, `space/...`.

**Ordre imposé** : `space/socle` est fusionné dans `develop` en premier.

## 4. État des branches (au 2026-12-23)

| Branche | Rôle | État |
|---|---|---|
| `main` | stable | poussée (n'existait pas sur le remote — créée depuis l'historique local) |
| `develop` | intégration | créée depuis `main` |
| `space/socle` | socle | fusionné → `develop` : CI, template PR, docker-compose, l10n ×3, design tokens, packages vides supprimés, docs |
| `space/api` | backend Laravel | fusionné → `develop` : geo + auth/sécu — **160/160 tests** |
| `space/vitrine` | site vitrine | fusionné → `develop` : plechap_web (navbar, vitrine API) |
| `space/client` | app cliente | fusionné → `develop` : geo, auth, sécu, maquette, couleurs sémantiques |
| `space/commercant` | espace commerçant | = `develop` (écrans commerçant dans plechap_app → `space/client` en attendant le split des apps) |
| `space/livreur` | app livreur | fusionné → `develop` : shell initial plechap_courier (thème Pléchap) |
| `space/admin` | admin web | = `develop` (idem ; écrans admin dans plechap_app → `space/client`) |

### Mapping branches existantes → espaces (appliqué le 2026-12-23)

Décision : `plechap_app` est une application unique multi-rôles
(client/commerçant/livreur/admin cohabitent dans `lib/features/*`) —
tout son code cible `space/client` jusqu'au split physique des apps.
`plechap_courier` → `space/livreur`, `plechap_web` → `space/vitrine`,
`backend/` → `space/api`, `packages/` + `docs/` + `scripts/` → `space/socle`.

| Branche d'origine | Contenu | Espaces recevant |
|---|---|---|
| `feat/geography-togo` | référentiel géo Togo | api + client + socle (l10n/docs) |
| `feat/auth-email-password` | auth e-mail+mdp | api + client + socle — **incluse dans security-hardening** |
| `feat/site-vitrine` | landing + vitrine publique | vitrine |
| `security-hardening` | audit sécu 27 exigences | api + client + socle (l10n/docs/rapport) |

### Fonctionnalités en cours

| Branche | PR | État | Exigences |
|---|---|---|---|
| — | — | aucune en cours — intégration des branches existantes terminée | — |

> Mis à jour à chaque fonctionnalité. Voir aussi `docs/TRACABILITE.md`.

## 6. Hygiène du dépôt

- `.gitignore` couvre Flutter/Dart, Laravel, Docker, IDE ; verrous
  (`pubspec.lock`, `composer.lock`, `package-lock.json`) **commités**.
- Aucun dossier généré (`build/`, `.dart_tool/`, `vendor/`, `node_modules/`).
- Fichier > quelques Mo : prévenir avant commit.
- Secret poussé par erreur → **prévenir immédiatement** pour révocation
  (ne pas se contenter de supprimer le fichier : l'historique garde la clé).

## 7. Configuration GitHub à appliquer (actions manuelles)

`gh` CLI non installé sur la machine → ces étapes sont à faire dans
l'interface GitHub (ou installer `gh` et les scriptter) :

### Étiquettes (Labels)
Créer dans *Settings → Labels* (ou `gh label create`) :

```
espace:vitrine  espace:client  espace:commercant  espace:livreur
espace:admin    espace:api     espace:socle
priorité:M  priorité:S  priorité:C
jalon:A  jalon:B  jalon:C  jalon:D
```

### Jalon GitHub
*Issues → Milestones* : créer `Jalon A`, `Jalon B`, `Jalon C`, `Jalon D`.

### Issues
Une issue par module du cahier des charges, exigences en cases à cocher ;
chaque PR référence son issue (`Closes #n`).

### Protection des branches (*Settings → Branches → Add rule*)

**`main`** et **`develop`** :
- ☑ Require a pull request before merging
- ☑ Require status checks to pass → `Backend (Laravel)` + `Flutter (monorepo)`
- ☑ Require branches to be up to date
- ☑ Do not allow bypassing the above settings
- ☑ Block force pushes
- ☑ Restrict deletions

Branches `space/*` : protection identique **sauf** « Require PR » peut être
désactivée si le flux l'exige — recommandé : la garder aussi (PR `feat`→`space`).

### Branche par défaut
Le remote n'a pas de `main`/`develop` par défaut (`origin/HEAD` pointe sur
`feat/geography-togo`). Après validation : *Settings → General → Default
branch* → `develop` (ou `main`).

## 8. Intégration continue

`.github/workflows/ci.yml` s'exécute sur chaque PR et sur push vers
`main`/`develop`/`space/*`/`feat/*` :

- **Backend** : PHP 8.3, Postgres/PostGIS + Redis (services),
  `composer install`, `php artisan test --compact`, `pint --test`.
- **Flutter** : `dart pub get`, `dart analyze --fatal-infos`,
  `flutter test` (`apps/plechap_app`).
