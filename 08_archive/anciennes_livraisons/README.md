# MATIGO — Assemblage consolidé de pré-intégration V1.0.0

## Statut

Ce paquet assemble les sources de développement en une seule racine Laravel, sans lancer Laravel, Composer, PHPUnit, PostgreSQL, migrations ou seeders. Il s'agit d'un paquet de pré-intégration/revue technique, pas d'une certification de production.

## Architecture

- Backend 1 V1.1 : socle Laravel 12 / PHP 8.2+ / PostgreSQL.
- Backend 2 métier V1 : modules métier conservés octet pour octet.
- Backend complément métier V1.0.0 : inventaire rapproché, cycle maintenance, référentiels, Outbox.
- RBAC Core : source unique des rôles, permissions et associations.
- RBAC Backend 2 Adapter et RBAC Backend complément : allowlists d'accès des routes, réunies par un middleware partagé.

Une seule application Laravel, une seule API `/api/v1`, une seule base PostgreSQL et une seule autorité RBAC.

## Fichiers structurants retenus

- `backend/routes/api.php` : version RBAC Core, qui charge `routes/api/v1.php` (Backend 2) et `routes/api/matigo_complements.php` (complément) dans le même périmètre authentifié et filtré.
- `backend/routes/console.php` : version complément métier, qui conserve les commandes existantes et ajoute le dispatch Outbox.
- `backend/app/Modules/IdentityAccess/Application/PermissionChecker.php` : version RBAC Core.
- `backend/app/Http/Middleware/EnforceMatigoBackend2Access.php` : version RBAC Backend complément, qui résout les cartes Backend 2 et complément.
- `backend/app/Modules/IdentityAccess/Application/Backend2PermissionMap.php` : version consolidée Backend 2.
- `backend/app/Modules/IdentityAccess/Application/BackendComplementPermissionMap.php` : allowlist des routes complémentaires.
- `backend/database/seeders/DatabaseSeeder.php` : version RBAC Core, qui appelle le seeder RBAC central.

## Règle d'immutabilité Backend 2

Aucun fichier source du Backend 2 métier n'a été modifié. Les empreintes de chacun des fichiers Backend 2 sont dans `docs/integration/BACKEND2_IMMUTABILITY_SHA256.csv`. Les fichiers Backend 2 ont simplement été placés dans la racine Laravel consolidée.

## Correction de consolidation

`MatigoRbacCatalog::permissionCandidates()` n'ajoute `*.read.all` que si le droit existe réellement dans le catalogue. Cela satisfait le test du périmètre `stock.read`, qui ne doit pas hériter d'un droit global inexistant.

## Important — ne pas installer sur le projet actif à ce stade

1. Extraire ce ZIP dans un dossier de revue distinct, pas par-dessus `C:\wamp64\www\MATIGO\backend`.
2. Ne pas exécuter `migrate`, `db:seed`, `migrate:fresh`, `db:wipe`, `composer setup` ou les anciens scripts `INSTALL.ps1`.
3. Avant déploiement, comparer les migrations aux versions réellement présentes dans la base et exécuter les tests d'intégration sur une copie de test.
4. Le MPD est un script d'initialisation de schéma vide et ne doit pas être rejoué sur une base MATIGO déjà peuplée.

## Ordre de référence des couches

1. Backend 1 base.
2. Backend 2 métier (inchangé).
3. Backend complément métier.
4. RBAC Backend 1 Core.
5. RBAC Backend 2 Adapter.
6. RBAC Backend complément, qui fournit la version finale commune des cartes et du middleware.

Les décisions de collision sont détaillées dans `docs/integration/COLLISION_DECISIONS.csv`.
