# Installation et préparation locale MATIGO Backend V1.2

## 1. Prérequis

- PHP 8.2 ou supérieur et les extensions exigées dans `composer.json`, notamment `pdo_pgsql`, `mbstring`, `fileinfo`, `openssl` et `curl` ;
- Composer 2.x ;
- PostgreSQL 16 ;
- une copie de sauvegarde restaurable de la base MATIGO.

L'archive ne contient volontairement ni `vendor/`, ni `.env`, ni `composer.lock`. La première résolution Composer doit être faite sur le poste de développement et le `composer.lock` généré doit ensuite être conservé dans le projet.

## 2. Préparation du code

1. Extraire le dossier `backend` dans la racine locale du projet.
2. Depuis `backend/`, exécuter `composer install`. En l'absence de `composer.lock`, Composer résout les contraintes déclarées et génère le lock ; conserver ce fichier dès cette première résolution.
3. Copier `.env.example` vers `.env`.
4. Renseigner la connexion vers la base MATIGO existante, `APP_KEY`, `APP_DEBUG=false`, `MATIGO_CORS_ORIGINS` et `SANCTUM_STATEFUL_DOMAINS` avec le port réel du frontend.
5. Exécuter `php artisan key:generate` uniquement pour une nouvelle installation locale, jamais pour remplacer la clé d'une instance déjà utilisée.
6. Vérifier `php artisan --version`, `php artisan about` et `php artisan migrate:status`.

## 3. Base PostgreSQL existante

Le backend livré ne demande pas de recommencer le MPD ni de recréer les tables d'extension. Les tables de permissions, workflow, documents, inventaire unitaire, idempotence et outbox doivent déjà exister.

Avant toute commande de migration, comparer `php artisan migrate:status` avec les tables réellement présentes. Les extensions ont pu être appliquées par le script SQL MATIGO antérieur. Une migration marquée « pending » alors que ses tables existent doit faire l'objet d'une réconciliation contrôlée du registre Laravel ; ne pas la lancer à l'aveugle.

**Interdictions :** ne pas utiliser `migrate:fresh`, `db:wipe`, `schema:drop`, ni rejouer le MPD initial sur la base existante. Ne pas supprimer des tables pour contourner une erreur de migration.

## 4. Initialisation RBAC et compte initial

Le seeder principal est `Database\Seeders\DatabaseSeeder`. Il appelle, dans l'ordre :

1. `MatigoRbacSeeder` : catalogue RBAC central et matrice initiale des rôles ;
2. `MatigoBootstrapAdminSeeder` : création facultative du compte bootstrap si des identifiants dédiés sont renseignés ;
3. `MatigoWorkflowConfigurationSeeder` : ajout facultatif d'une définition de workflow inactive depuis une configuration explicite.

Pour créer le premier compte administratif, renseigner dans le `.env` local une adresse dédiée et un mot de passe unique d'au moins 12 caractères :

```dotenv
MATIGO_BOOTSTRAP_ADMIN_EMAIL=adresse-administrative@domaine.cm
MATIGO_BOOTSTRAP_ADMIN_NAME=Administrateur technique MATIGO
MATIGO_BOOTSTRAP_ADMIN_PASSWORD=mot-de-passe-unique-a-remplacer
```

Exécuter ensuite `php artisan db:seed`. Le compte bootstrap reçoit uniquement les permissions du rôle RBAC « Administrateur technique » (gestion des utilisateurs, des rôles et du profil), sans accès métier global. Le seeder ne promeut jamais un compte ordinaire déjà présent : en cas de collision d'adresse, il refuse l'opération sans modifier le rôle, le statut ni le mot de passe du compte existant.

Si les variables email/mot de passe restent vides, le seeder ignore simplement la création du compte initial et affiche un avertissement. Ne pas laisser un mot de passe d'exemple ou un mot de passe partagé dans `.env`.

## 5. Workflow institutionnel

Aucun circuit de validation IAI n'est présumé par le code. Laisser `MATIGO_WORKFLOW_DEMANDE_STEPS` vide tant que l'établissement n'a pas approuvé les étapes et leurs responsabilités.

Lorsqu'une configuration validée est disponible, fournir une liste JSON composée d'objets `code`, `label`, `permission` et éventuellement `conditions`. Le seeder vérifie les permissions actives et crée une définition **inactive**. L'activation est une action explicite via l'administration du workflow, après contrôle de la séquence.

En l'absence d'un workflow actif, la soumission des demandes retourne `422`. C'est le comportement sûr attendu, pas un circuit fictif.

## 6. Configuration du stock et CORS

Laisser `MATIGO_STOCK_RECEIPT_ALLOWED_STATUSES` et `MATIGO_STOCK_DEMAND_ALLOWED_STATUSES` vides jusqu'à validation officielle des statuts exacts du processus. Le backend refuse les mouvements dont les sources ne correspondent pas aux états autorisés configurés.

Pour le frontend local, adapter `MATIGO_CORS_ORIGINS` et `SANCTUM_STATEFUL_DOMAINS` au domaine et au port réels. En production, remplacer les origines locales par les seules origines autorisées ; ne pas utiliser `*`.

## 7. Contrôles locaux

Depuis `backend/` :

```bash
php tools/verify-decimal.php
php tools/verify-business-package.php
php tools/verify-complement-rbac-map.php
php tools/verify-release.php
php artisan route:list --path=api/v1
php artisan test
```

`php artisan route:list` et `php artisan test` nécessitent `vendor/` et un environnement Laravel correctement configuré. Les tests HTTP et PostgreSQL doivent utiliser une base de test restaurable, jamais l'unique base MATIGO de travail.

## 8. Démarrage local

```bash
php artisan serve
```

L'API est exposée sous `http://127.0.0.1:8000/api/v1`. Le contrat Web/Flutter est dans `docs/API/CONTRAT_FRONTEND_WEB_FLUTTER_V1.md`.
