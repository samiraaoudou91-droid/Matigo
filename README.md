# MATIGO — Monorepo

Projet intégré de gestion et de traçabilité de la comptabilité-matières de l’IAI-Cameroun.


> **Emplacement du backend :** le backend Laravel 12 actif se trouve dans `01_applications/api/`. Les paquets d'origine `MATIGO_BACKEND_BUSINESS_MODULES` et `MATIGO_BACKEND1_COMPLEMENTS` sont conservés intégralement dans `01_applications/api/_integration_sources/` et leur code intégré est présent dans `01_applications/api/app/Modules/`, `routes/` et `database/`. Voir `01_applications/api/BACKEND_LOCATION_AND_INTEGRATION.md`.

## Architecture

- `01_applications/api/` — backend Laravel 12 V1.2.0 candidate.
- `01_applications/web/` — client Web Vue 3 + TypeScript + Vite.
- `01_applications/mobile/` — client Flutter.
- `02_shared/api-contracts/` — contrat API partagé.
- `02_shared/design-system/` — tokens et règles visuelles communes.
- `02_shared/assets/` — ressources multimédias partagées.
- `03_database/` — modèles et scripts SQL existants.
- `04_design/` — sources Figma, exports et prototypes.
- `05_documentation/` — documentation fonctionnelle, technique, API et utilisateur.
- `06_infrastructure/` — Nginx, scripts et modèles d’environnement.
- `07_quality/` — audits, validation et sécurité.
- `08_archive/` — anciennes versions, sources conservées et doublons consolidés.

## Démarrage Web

Voir `01_applications/web/README.md`.

## Démarrage API

Voir `01_applications/api/README.md` et `05_documentation/technique/backend/operations/INSTALLATION.md`.

## Démarrage Mobile

Voir `01_applications/mobile/README.md`.

## Conservation

Le journal `JOURNAL_REORGANISATION.md` recense chaque fichier de l’archive source et sa destination. L’archive source originale est conservée dans `08_archive/source_archive/`.
