# Référentiel géographique du Togo — Pléchap

Document de référence pour le système géographique national.
Extraction : 20 décembre 2026.

## Sources utilisées

| Source | Usage | Licence |
|---|---|---|
| gaisoft/Subdivision_administrative_Togo (`data/json/`) | Hiérarchie complète : régions, préfectures, communes, cantons, villes, quartiers | **ODbL** (Open Database License) — attribution requise |
| HDX COD-AB Togo (`cod-ab-tgo`) | Polygones administratifs + 373 localités (villages, lieux-dits) | OCHA COD-AB — usage humanitaire ouvert, attribution |

Données versionnées dans `backend/database/data/geographie/` (JSON, reproductibles
via `backend/gen_geo_data.php` — script conservé pour régénération).

## Couverture importée (`geo_unite`)

| Niveau | Nombre | Rattachement |
|---|---|---|
| Régions | 5 | — |
| Préfectures | 44 | région (39 gaisoft + 5 HDX à vérifier) |
| Communes | 117 | préfecture |
| Cantons | 385 | préfecture |
| Quartiers | 232 | commune |
| Villes | 23 | région |
| Localités (villages/lieux-dits) | 373 | préfecture (HDX) |
| **Total** | **1179** | |

- 417 unités disposent d'un polygone PostGIS (`geom`).
- 5 préfectures marquées `a_verifier` (rattachement région incertain).

## Écarts entre sources (documentés dans DECISIONS.md)

- **Préfectures** : gaisoft = 39 ; HDX = 40 polygones (ajouts récents type
  Lomé-Commune, Naki-Ouest). Import : les 39 gaisoft font foi pour la
  hiérarchie ; les HDX non appariés sont importés avec `a_verifier=true`.
- **Cantons** : gaisoft = 385 ; sources récentes citent 373–390 selon
  l'ancienneté des découpages. Le comptage gaisoft est conservé.
- **Communes** : 117 (gaisoft) — les polygones HDX admin3 ne sont PAS des
  communes mais des localités ; ne pas confondre.

## Modèle de données

Table unique `geo_unite` (UUID, `type`, `parent_id` auto-référencé,
`nom`, `nom_normalise` ASCII pour recherche sans accents, `code`,
`source`/`source_id` pour idempotence, `version_import`, `latitude`/
`longitude`, `geom geography(Geometry,4326)`, `a_verifier`, `actif`).

Les `zone`/`repere_lieu` existantes restent dédiées aux **zones de
livraison**, distinctes des subdivisions administratives.

## API

- `GET /api/v1/geo/regions` — 5 régions + nb préfectures
- `GET /api/v1/geo/tree?parent_id=&type=` — enfants directs
- `GET /api/v1/geo/search?q=&type=` — recherche insensible accents/casse
- `GET /api/v1/geo/{id}` — fiche + chemin hiérarchique
- `GET /api/v1/geo/{id}/children` — alias
- `GET /api/v1/geo/coverage` — rapport de couverture

## Mise à jour

1. Déposer les nouveaux JSON dans `database/data/geographie/`.
2. Incrémenter `GeographieTogoSeeder::VERSION`.
3. `php artisan db:seed --class=GeographieTogoSeeder` — upsert par
   `(type, source, source_id)`, jamais de suppression : les unités
   obsolètes passent `actif=false` manuellement (traçabilité audit).
4. Les adresses/commandes référencent `geo_unite_id` — aucune rupture.

## Limites connues

- Les coordonnées `latitude/longitude` gaisoft sont souvent nulles hors
  chef-lieux ; les polygones ne couvrent que régions/préfectures/localités HDX.
- Les quartiers ne sont renseignés que pour ~10 communes (données sources).
- Les villages UEMOA non importés (volume > 10 000, non consolidé avec les
  rattachements cantonaux) — extension possible via même pipeline.
