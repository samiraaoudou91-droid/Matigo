# Intégration de MATIGO Backend 2

## 1. Préconditions

- Backend 1 : Laravel 12, PHP >= 8.2, Sanctum 4.
- PostgreSQL 16 et schéma MATIGO issu du MPD.
- Migrations du socle 000001, 000002 et 000003 déjà appliquées.
- `MATIGO_PERMISSION`, `MATIGO_ROLE_PERMISSION`, les tables de workflow, documents, inventaire unitaire, idempotence et outbox doivent exister.
- Sauvegarde PostgreSQL vérifiée avant toute intégration.

Ce paquet est une extension du socle existant. Il ne contient ni `artisan`, ni `composer.json`, ni `vendor/`, ni `.env`, ni migration destructive. Il n'installe pas une deuxième application Laravel.

## 2. Copie des fichiers

Depuis PowerShell, dans le dossier extrait du ZIP :

```powershell
Set-ExecutionPolicy -Scope Process Bypass
.\integration\INSTALL.ps1 -BackendPath 'C:\wamp64\www\MATIGO\backend'
```

Le script refuse d'écraser un fichier existant. En cas de collision, arrêter et examiner le fichier au lieu de le remplacer automatiquement.

## 3. Enregistrement des routes

Dans `backend/routes/api.php`, à l'intérieur du groupe déjà protégé par :

```php
Route::middleware(['auth:sanctum', 'active.user', 'throttle:matigo-api'])->group(function (): void {
```

ajouter :

```php
require __DIR__.'/api/v1.php';
```

Ne pas ajouter un deuxième préfixe `v1` autour du fichier : le groupe `Route::prefix('v1')` existant l'applique déjà.

## 4. Permissions

Exécuter après confirmation que les tables d'extension existent :

```powershell
php artisan db:seed --class="Database\Seeders\MatigoBusinessPermissionSeeder"
```

Le seeder ajoute les permissions manquantes et conserve les permissions déjà présentes/désactivées. **Il n'accorde aucun droit à un rôle.** La matrice des rôles doit être validée par les responsables de l'IAI-Cameroun puis configurée via l'administration des rôles.

## 5. Configuration métier du stock

Le socle bloque volontairement les mouvements si les statuts institutionnels autorisés ne sont pas définis. Après validation formelle du processus par l'IAI-Cameroun, ajouter dans le `.env` local :

```dotenv
MATIGO_STOCK_RECEIPT_ALLOWED_STATUSES=VALIDEE
MATIGO_STOCK_DEMAND_ALLOWED_STATUSES=APPROUVEE
MATIGO_DOCUMENT_DISK=local
MATIGO_DOCUMENT_MAX_KB=10240
```

Ne pas activer ces deux listes de statuts avant confirmation que les termes `VALIDEE` et `APPROUVEE` correspondent au processus effectivement retenu.

## 6. Contrôles après intégration

```powershell
php artisan optimize:clear
php artisan route:list --path=api/v1
php artisan test
```

Vérifier également que les tables attendues sont présentes et que les rôles ont reçu uniquement les permissions approuvées. Les tests d'intégration PostgreSQL doivent être exécutés sur une base de test restaurée, jamais sur la base de production ou la base de travail unique.

## 7. Interdictions

Ne jamais exécuter `migrate:fresh`, `db:wipe`, `schema:drop` ou le MPD initial sur une base MATIGO déjà utilisée. Ce paquet ne nécessite aucune nouvelle migration. Il ne modifie pas la structure du MPD.
