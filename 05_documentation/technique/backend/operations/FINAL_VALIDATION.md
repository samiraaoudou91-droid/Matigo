# Validation de MATIGO Backend V1.2 — lots 2 et 3

## Contrôles exécutables dans l'environnement de préparation

Les contrôles ci-dessous sont lancés sur les sources exactes contenues dans cette archive. Les résultats consolidés figurent dans `LOT2_LOT3_REPORT.md`.

- Analyse syntaxique de 115 fichiers PHP sous `app/`, `bootstrap/`, `config/`, `database/`, `routes/`, `tests/`, `tools/` et `public/`, plus le lanceur `artisan` (116 fichiers validés).
- Validation JSON de `composer.json`.
- Vérification autonome de `DecimalAmount` et de ses limites `DECIMAL(15,2)`.
- Vérification autonome du catalogue des ressources métier.
- Vérification du catalogue RBAC et des permissions des routes complémentaires.
- Vérification statique des contrats de routes, du bootstrap RBAC, de la normalisation décimale et des éléments de livraison : 193 contrôles réussis par `tools/verify-release.php`.

## Contrôles qui nécessitent l'environnement Laravel/PostgreSQL

L'environnement de préparation ne contient ni `vendor/`, ni Composer, ni instance PostgreSQL dédiée. Aucun des contrôles suivants n'est déclaré exécuté ici :

- résolution des dépendances et `composer.lock` via `composer install` ;
- `php artisan route:list`, boot complet Laravel et tests PHPUnit ;
- `vendor/bin/pint --test` ;
- `php artisan migrate:status` ou `migrate --pretend` ;
- exécution des seeders sur la base réelle ;
- tests HTTP, d'authentification, de révocation Sanctum, de débit et d'idempotence ;
- tests d'intégration des transactions, triggers et contraintes PostgreSQL ;
- tests de concurrence et restauration de sauvegarde.

**État de livraison :** le code et les contrats des lots 2 et 3 sont préparés et soumis aux vérifications statiques indiquées dans le rapport. Le backend est prêt pour la phase de validation d'intégration sur le poste WAMP ; il ne doit pas être qualifié de certifié en production avant les contrôles Laravel et PostgreSQL ci-dessus.
