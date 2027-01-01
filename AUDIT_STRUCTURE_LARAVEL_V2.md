# Audit ciblé de la structure Laravel — MATIGO V2

Cet audit concerne le projet actif `01_applications/api/` de l’archive MATIGO.

## Dossiers déjà présents dans l’archive analysée

- `database/factories/` : présent (avec `.gitkeep`).
- `storage/framework/cache/data/` : présent (avec `.gitkeep`).
- `storage/framework/sessions/` : présent (avec `.gitkeep`).
- `storage/framework/views/` : présent (avec `.gitkeep`).
- `tools/` : présent (scripts `verify-*.php` et `verify-static.ps1`).
- `tests/` : présent. Laravel utilise le nom pluriel `tests/`, pas `test/`.

## Dossiers absents ajoutés dans cette version corrigée

- `bootstrap/cache/` : dossier de cache du bootstrap Laravel.
- `resources/views/` : emplacement des vues Blade, conservé comme point d’extension ; l’API MATIGO est principalement consommée par le frontend Vue séparé.
- `storage/logs/` : emplacement configuré pour les fichiers de journalisation Laravel (`storage/logs/laravel.log`).
- `storage/app/private/` : racine configurée pour le disque local privé (`config/filesystems.php`).
- `storage/framework/testing/` : emplacement réservé aux fichiers temporaires liés aux tests.

## Limites de cet audit

La présence de répertoires ne certifie pas le démarrage de Laravel. Les dépendances Composer (`vendor/`) ne sont pas incluses dans l’archive. Il faudra exécuter `composer install`, puis les commandes de validation sur le poste de développement.

Aucun fichier existant de l’archive source n’a été supprimé ou modifié par cette correction : les fichiers ci-dessus sont ajoutés.
