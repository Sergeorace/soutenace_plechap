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

## Statut

Phase 0 — cadrage. Aucun code applicatif avant validation du plan.
