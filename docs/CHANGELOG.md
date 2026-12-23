# Changelog — Pléchap

## [Non publié] — branche `feat/geography-togo`

### Ajouté
- Référentiel géographique national : table `geo_unite` (5 régions, 44 préfectures,
  117 communes, 385 cantons, 232 quartiers, 23 villes, 373 localités — 1179 unités,
  417 avec polygone PostGIS).
- API `/api/v1/geo/*` : régions, arbre hiérarchique, recherche sans accents, couverture.
- `adresse.geo_unite_id` : rattachement des adresses au référentiel.
- Flutter `features/geography/` : modèle, repository, providers cascade,
  `GeoCascadeField` + `GeoSearchField` intégrés au formulaire d'adresse.
- Documentation : `docs/reference/geographie-togo.md`, décisions G1–G6.
