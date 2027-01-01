# MATIGO — Manifeste du lot complémentaire Backend 1

## Règle de préservation

Le contenu de `MATIGO_BACKEND_BUSINESS_MODULES_V1.zip` reste inchangé. Ce paquet est un patch pour le Backend 1 ; il ne contient aucun fichier métier Backend 2 modifié.

## Fichiers à ajouter dans `MATIGO/backend/`

- `app/Modules/IdentityAccess/Presentation/Http/LoanReadController.php`
- `app/Modules/Inventory/Application/InventoryReconciliationService.php`
- `app/Modules/Inventory/Presentation/Http/InventoryReconciliationController.php`
- `app/Modules/Maintenance/Domain/MaintenanceState.php`
- `app/Modules/Maintenance/Application/MaintenanceLifecycleService.php`
- `app/Modules/Maintenance/Presentation/Http/MaintenanceController.php`
- `app/Modules/Shared/Presentation/Http/ReferenceDataController.php`
- `app/Modules/System/Application/OutboxPublisher.php`
- `app/Modules/System/Application/OutboxDispatcher.php`
- `database/migrations/2026_12_27_000004_create_inventory_snapshot.php`
- `database/seeders/MatigoComplementPermissionSeeder.php`
- `routes/api/matigo_complements.php`
- `tests/Unit/MaintenanceStateTest.php`

## Fichiers Backend 1 à remplacer ultérieurement

- `routes/api.php` — charge les routes Backend 2 dans le même groupe authentifié `/api/v1`, puis charge les substitutions et compléments.
- `routes/console.php` — conserve la purge d'idempotence et ajoute le dispatch planifié de l'Outbox.

Pour chacun, conserver une copie de la version existante avant remplacement. Ne pas écraser d'autres fichiers.

## Dépendance Backend 2

Le routage attend que le fichier immuable Backend 2 soit présent à :

`routes/api/v1.php`

Les contrôleurs et services Backend 2 doivent également être présents dans `app/Modules/` et le seeder Backend 2 dans `database/seeders/`.

## Base de données

Une migration additive crée uniquement `MATIGO_INVENTAIRE_CIBLE`. Elle vérifie la présence des tables métier préexistantes. Elle ne rejoue pas le MPD, ne supprime aucune table et son rollback refuse la suppression si le snapshot contient des lignes.

Aucune migration, commande Artisan ou opération PostgreSQL n'est à exécuter pendant la phase de conception.
