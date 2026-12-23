# Pléchap

Plateforme togolaise de vente locale : site vitrine, boutiques en ligne et livraison avec suivi en temps réel.
Projet de soutenance — CHAOLD Komi Serge, ADN Golfe 1.

## Documentation

- `docs/reference/` — cahier des charges v1.1, dossier de conception UML/Merise, script MPD, prompt de mission
- `docs/PLAN.md` — plan de phases (phase 0, en attente de validation)
- `docs/TRACABILITE.md` — 182 exigences fonctionnelles → écrans → endpoints → tables → tests
- `docs/DECISIONS.md` — corrections du MPD et choix techniques

## Structure

```
apps/        plechap_app, plechap_courier, plechap_web
packages/    core, design_system, domain, data, features_*, l10n
backend/     API Laravel + docker-compose
docs/        documentation
melos.yaml   monorepo Dart
```

## Services de développement

Deux options équivalentes pour PostgreSQL/PostGIS, Redis et SeaweedFS (S3) :

```bash
# Option A — Docker (recommandé, reproductible)
docker compose --env-file backend/.env up -d
docker compose --env-file backend/.env down

# Option B — installations portables (pas de Docker requis)
bash scripts/dev-services-up.sh
bash scripts/dev-services-down.sh
```

Les deux exposent les mêmes ports (`55432`, `6379`, `8333`) et identifiants
que `backend/.env`. Ne pas les faire tourner en même temps.

## Statut

Phase 0 — cadrage. Aucun code applicatif avant validation du plan.
