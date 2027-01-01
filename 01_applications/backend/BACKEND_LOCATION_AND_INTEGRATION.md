# Backend MATIGO — emplacement et intégration

## Où se trouve le backend ?

Le backend Laravel 12 actif de MATIGO se trouve dans **`01_applications/api/`**.

Ce dossier est la racine Laravel : il contient notamment `artisan`, `composer.json`, `app/`, `routes/`, `config/`, `database/`, `bootstrap/` et `tests/`. Dans l'arborescence monorepo demandée, le nom du répertoire applicatif est `api` ; il correspond bien au backend.

## Où sont les deux paquets transmis dans l'archive originale ?

Ils sont maintenant conservés explicitement, sans être supprimés ni écrasés, dans :

- `_integration_sources/MATIGO_BACKEND_BUSINESS_MODULES/`
- `_integration_sources/MATIGO_BACKEND1_COMPLEMENTS/`

Chaque paquet est recopié avec son arborescence et ses fichiers d'origine. Ce sont des **sources de référence d'intégration**, pas des applications Laravel autonomes à lancer séparément.

## Où se trouve le code actif intégré ?

Les classes intégrées et utilisées par l'application Laravel sont dans les emplacements Laravel habituels :

- `app/Modules/` : modules métier et services ;
- `routes/` : routes API actives ;
- `database/` : migrations et seeders actifs ;
- `tests/` et `tools/` : contrôles et tests disponibles.

La V1.2 contient des ajustements d'intégration par rapport à certains fichiers des paquets sources (notamment contrôleurs, seeders ou routes). **Ne recopiez pas les paquets de `_integration_sources/` par-dessus le code actif** : cela pourrait annuler les corrections d'intégration.

La comparaison fichier par fichier est disponible dans `../../07_quality/rapports/backend/INTEGRATION_SOURCES_COMPARISON.csv`.

## Démarrage

Consultez `README.md` dans ce dossier, puis le guide `../../05_documentation/technique/backend/operations/INSTALLATION.md`.

Le backend est une version candidate : Composer, les tests PHPUnit, l'exécution HTTP et l'intégration réelle PostgreSQL doivent être validés sur le poste de développement avant usage opérationnel.
