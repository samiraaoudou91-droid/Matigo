# MATIGO Backend — V1.2 intégration finale candidate

Backend REST modulaire MATIGO pour le projet de comptabilité-matières et de traçabilité du patrimoine de l'IAI-Cameroun.

**Socle technique :** Laravel 12, PHP 8.2+, PostgreSQL 16, Sanctum, API versionnée `/api/v1`.  
**Architecture :** monolithe modulaire, modules métier séparés, RBAC central, workflow central, journal d'audit et contrats d'intégration explicites.  
**Clients :** Web et Flutter consomment la même API.

## Périmètre intégré

- Authentification, profil, habilitations, rôles et contrôle d'accès central ;
- catégories, articles, fournisseurs, biens et affectations ;
- demandes, workflow configurable, approvisionnement, commandes, réceptions et mouvements de stock ;
- prêts, inventaire unitaire avec snapshot/rapprochement et maintenance ;
- documents privés, conversations, notifications et audit ;
- services et organismes comme référentiels ;
- idempotence des mutations critiques, audit transactionnel et contrôles décimaux exacts.

## Contrats et installation

- Contrat Web/Flutter : `../../02_shared/api-contracts/CONTRAT_FRONTEND_WEB_FLUTTER_V1.md`
- Installation : `../../05_documentation/technique/backend/operations/INSTALLATION.md`
- Rapport des lots 2 et 3 : `../../07_quality/rapports/backend/LOT2_LOT3_REPORT.md`
- Architecture : `../../05_documentation/technique/backend/architecture/ARCHITECTURE.md` et `../../05_documentation/technique/backend/ARCHITECTURE/MODULES.md`

## Initialisation

1. Installer les dépendances avec Composer et conserver le `composer.lock` généré au premier verrouillage.
2. Configurer `.env` depuis `.env.example`.
3. Vérifier l'état des migrations et la présence des tables d'extension ; ne pas rejouer une migration sur une table déjà créée par le patch SQL.
4. Configurer le compte initial avec `MATIGO_BOOTSTRAP_ADMIN_EMAIL` et `MATIGO_BOOTSTRAP_ADMIN_PASSWORD` (rôle Administrateur technique, sans privilège métier global), puis lancer `php artisan db:seed`.
5. Configurer le workflow uniquement après validation institutionnelle ; sa configuration initiale reste inactive.

## État de validation — transparence

Les contrôles statiques PHP, RBAC, catalogue métier et précision décimale sont fournis dans `tools/`. Les fichiers PHP ont été vérifiés par `php -l` lors de l'assemblage. L'archive de préparation ne contient pas `vendor/` ni `composer.lock` ; par conséquent, le démarrage HTTP Laravel, `route:list`, les tests PHPUnit complets et les tests d'intégration PostgreSQL ne sont pas certifiés depuis cet environnement de préparation. Ils doivent être exécutés sur le poste WAMP dans une base de test avant toute démonstration ou déploiement.

Les statuts d'entrée/sortie de stock et le circuit institutionnel de validation sont volontairement non inventés : les paramètres concernés restent à renseigner après validation de l'IAI-Cameroun.

## Paquets sources conservés

Les deux paquets reçus dans l'archive initiale sont conservés sans modification dans `_integration_sources/` : `MATIGO_BACKEND_BUSINESS_MODULES/` et `MATIGO_BACKEND1_COMPLEMENTS/`. Le code actif V1.2.0 est intégré aux répertoires Laravel `app/Modules/`, `routes/` et `database/`. Ne pas écraser les fichiers actifs avec les variantes historiques des paquets. Voir `BACKEND_LOCATION_AND_INTEGRATION.md` et `../../07_quality/rapports/backend/INTEGRATION_SOURCES_COMPARISON.csv`.
