# Rapport de finalisation — MATIGO Backend, lots 2 et 3

**Version de livraison :** V1.2.0 — candidate d'intégration Web/Flutter  
**API :** `/api/v1`  
**Socle :** Laravel 12 · PHP 8.2+ · PostgreSQL 16 · Sanctum

## 1. Résultat de la finalisation

Les lots 2 et 3 sont intégrés dans cette archive. Les sources métier existantes ont été conservées autant que possible ; les corrections ont ciblé le routage, l'autorisation, la précision des données, les contrats frontend et les outils de contrôle.

Le périmètre livré permet de commencer la conception et l'intégration du frontend Web et Flutter sur un contrat commun. Il ne constitue pas encore une certification de fonctionnement en production : le démarrage Laravel, les tests PHPUnit/HTTP et les tests d'intégration sur PostgreSQL doivent être exécutés sur le poste WAMP et sur une base de test.

## 2. Lot 2 — API, routes et contrats frontend

### Routes et contrôleurs

- Une seule route `GET /prets` est conservée. Elle utilise `LoanReadController` et son nom de route dédié pour l'allowlist RBAC.
- Les routes de démarrage et de clôture d'une campagne d'inventaire utilisent le contrôleur de snapshot/rapprochement. Les anciennes déclarations simplifiées en doublon ont été retirées.
- Les écritures de maintenance ne passent plus par le CRUD générique : la planification et les transitions utilisent `MaintenanceController`. Les lectures historiques du catalogue restent disponibles en GET.
- Le détail d'un prêt accepte `loan.read` ou `loan.manage`, conformément au contrôle réalisé par le contrôleur. La portée globale reste conditionnée par `loan.read.all`.
- Le défaut latent du contrôleur de prêts qui référençait une propriété `PermissionChecker` non injectée a été corrigé par résolution du service.

### Exactitude des décimaux

Le CRUD générique normalise les champs décimaux `articles.seuil_alert` et `biens.valeur_acquisition` avant persistance. Il transmet des chaînes décimales canoniques à PostgreSQL et refuse les floats JSON, les formats invalides et les valeurs dépassant la précision prévue. Le frontend doit envoyer les quantités et montants sous forme de chaînes (par exemple `"12.50"`) ou d'entiers.

### Contrat Web et Flutter

Le document de référence est `docs/API/CONTRAT_FRONTEND_WEB_FLUTTER_V1.md`. Il couvre les routes effectives par module, les principales charges utiles, les enveloppes HTTP, les erreurs, la pagination, l'idempotence, les champs décimaux, les portées d'accès et l'ordre d'intégration recommandé. `docs/API/openapi.yaml` reste un index OpenAPI partiel ; le Markdown constitue le contrat fonctionnel détaillé livré dans cette version.

Les deux clients consomment la même API `/api/v1`. Les permissions et transitions métier restent décidées par le serveur ; les contrôles du frontend servent à guider l'interface et ne remplacent jamais le RBAC backend.

## 3. Lot 3 — configuration, sécurité et qualité

- Le catalogue RBAC est centralisé dans `MatigoRbacCatalog` et initialisé par `MatigoRbacSeeder`. Les trois anciens points d’entrée de seeders ont été conservés comme alias rétrocompatibles et délèguent désormais à cette source unique.
- Le compte bootstrap facultatif est créé avec le rôle `Administrateur technique` et uniquement les permissions associées à ce rôle. Le seeder refuse de promouvoir un compte existant et n'attribue pas de privilèges métier globaux.
- Le workflow initial n'est créé que depuis `MATIGO_WORKFLOW_DEMANDE_STEPS` explicitement fourni. La définition est créée inactive ; aucune chaîne de validation institutionnelle de l'IAI-Cameroun n'est inventée ni activée automatiquement.
- Les variables de statuts de réception et de demande liées aux mouvements de stock restent vides dans `.env.example`. Le backend conserve le refus par défaut tant que les statuts n'ont pas été confirmés par l'établissement.
- La configuration CORS et Sanctum est présente ; elle doit être adaptée aux véritables origines, ports et domaines utilisés localement.
- Les contrôles autonomes sont disponibles dans `tools/`, notamment `verify-release.php` et `verify-complement-rbac-map.php`.

## 4. Résultats effectivement vérifiés dans cet environnement

| Contrôle | Résultat |
|---|---:|
| Syntaxe PHP (`app`, `bootstrap`, `config`, `database`, `routes`, `tests`, `tools`, `public`) | 115 fichiers validés |
| Syntaxe du lanceur `artisan` | 1 fichier validé séparément |
| Parsing JSON de `composer.json` | Réussi |
| `tools/verify-decimal.php` | 9 vérifications réussies |
| `tools/verify-business-package.php` | 10 vérifications réussies |
| `tools/verify-complement-rbac-map.php` | 15 routes protégées et 9 permissions vérifiées |
| `tools/verify-release.php` | 193 contrôles statiques réussis |

Les nombres par outil sont des contrôles internes à chaque script ; ils ne sont pas présentés comme des tests PHPUnit.

## 5. Limites non masquées

L'environnement de préparation ne contient pas Composer, `vendor/` ni l'extension PHP `pdo_pgsql`. En conséquence, les contrôles suivants ne sont pas revendiqués comme exécutés :

- `composer install`, `composer validate` via Composer, résolution des dépendances et génération de `composer.lock` ;
- démarrage complet de Laravel et `php artisan route:list` ;
- exécution PHPUnit (`php artisan test`) et Pint ;
- exécution des seeders sur la base réelle ;
- migrations et tests HTTP sur PostgreSQL ;
- tests de concurrence, de transactions réelles, de triggers, de sauvegarde/restauration.

Les fichiers de test PHPUnit sont inclus, et leurs sources passent `php -l`, mais ils devront être exécutés sur l'environnement disposant des dépendances.

## 6. Actions techniques avant la première démonstration intégrée

Sur le poste WAMP, à partir du dossier `backend/` :

1. Exécuter `composer install`, puis conserver le `composer.lock` créé lors de cette première résolution.
2. Configurer `.env` sans recopier de secret d'exemple ; définir l'accès PostgreSQL, la clé applicative, CORS et Sanctum.
3. Contrôler `php artisan migrate:status` et confronter son résultat aux tables réellement présentes. Ne lancer aucune migration à l'aveugle sur la base MATIGO déjà mise à niveau.
4. Définir le compte bootstrap avec une adresse dédiée et un mot de passe unique. Ne laisser aucune valeur d'exemple.
5. Exécuter les seeders sur une base de test contrôlée, après vérification du schéma.
6. Exécuter les quatre scripts `tools/verify-*.php`, `php artisan route:list --path=api/v1`, puis `php artisan test`.
7. Tester les parcours Web et Flutter contre le même serveur API et une base de test restaurable.

**Base PostgreSQL :** aucune donnée, table, migration ou configuration de la base de l'utilisateur n'a été modifiée pendant cette finalisation des lots 2 et 3.
