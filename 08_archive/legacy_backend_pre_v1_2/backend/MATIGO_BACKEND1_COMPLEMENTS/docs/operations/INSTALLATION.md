# Installation MATIGO Backend V1.1

Prérequis : PHP 8.2+, extensions PHP déclarées dans `composer.json`, Composer 2.x, PostgreSQL 16.

1. Extraire le dossier `backend` dans la racine du projet MATIGO.
2. Depuis `backend/` : sur le poste de développement initial, exécuter `composer update` une seule fois après validation des contraintes, contrôler les versions, puis conserver `composer.lock` dans le dépôt. Pour les installations suivantes, exécuter `composer install` avec ce fichier lock. La présente archive ne contient pas encore `composer.lock` car Composer n’était pas disponible dans l’environnement de préparation.
3. Copier `.env.example` vers `.env` et renseigner la connexion à la base existante.
4. `php artisan key:generate`.
5. `php artisan about` et `php artisan migrate:status`.
6. Sauvegarder la base et vérifier la restauration.
7. Inspecter le SQL : `php artisan migrate --pretend`.
8. Tester les migrations additives sur une copie de la base.
9. Appliquer les migrations approuvées avec `php artisan migrate`.
10. Vérifier les calculs décimaux sans dépendre de Laravel : `php tools/verify-decimal.php`, puis `powershell -ExecutionPolicy Bypass -File tools/verify-static.ps1`.
11. Initialiser le catalogue : `php artisan db:seed --class="Database\Seeders\MatigoPermissionSeeder"`.
12. Configurer les associations rôle/permission et les statuts métier conformément aux décisions de l'IAI-Cameroun.
13. Démarrer localement : `php artisan serve`.

Ne pas utiliser `migrate:fresh`, `db:wipe` ou exécuter le MPD sur une base MATIGO existante. Ne jamais copier un vrai `.env` dans une archive partagée.
