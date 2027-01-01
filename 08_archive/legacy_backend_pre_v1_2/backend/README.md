# MATIGO Backend — V1.1 HARDENED

Socle backend institutionnel basé sur **Laravel 12, PHP 8.2+ et PostgreSQL 16+**. Cette version consolide et corrige le socle PRO V1 : permissions actives, limitation de connexion en secondes, authentification normalisée, protections de mass assignment, calcul décimal exact des stocks, contrôle des sources, synchronisation SQL de `quantite_servie`, immuabilité du stock initial, journalisation et middleware d'idempotence.

> **Périmètre honnête :** V1.1 est un socle technique durci. Ce n'est pas encore l'application MATIGO complète : les routes et cas d'utilisation métier de demandes, workflow, commandes, réceptions, patrimoine, inventaires, maintenance, prêts, documents et notifications restent à développer et à tester.

## Installation

1. Extraire le dossier `backend` dans l'architecture MATIGO.
2. Depuis ce dossier : `composer install`.
3. Copier `.env.example` vers `.env`, renseigner la connexion PostgreSQL et conserver `APP_DEBUG=false` hors environnement local isolé.
4. Exécuter `php artisan key:generate`.
5. Vérifier les versions et l'état : `php artisan --version`, `php artisan about`, `php artisan migrate:status`.
6. Faire une sauvegarde PostgreSQL restaurable.
7. Vérifier le schéma réel, puis exécuter `php artisan migrate --pretend`.
8. Appliquer uniquement les migrations validées sur une copie de test, puis exécuter les tests.
9. Initialiser le catalogue des permissions : `php artisan db:seed --class="Database\Seeders\MatigoPermissionSeeder"`.

## Règles impératives

- Ne jamais exécuter `migrate:fresh`, `db:wipe` ou le script MPD sur une base déjà utilisée.
- Ne jamais écraser l'ancien backend avant d'avoir fait une copie de sauvegarde.
- Ne pas renseigner les statuts autorisant une entrée/sortie de stock avant validation institutionnelle.
- Le seeder crée le catalogue des permissions, mais ne distribue aucun droit aux rôles.
- Les migrations PostgreSQL additives 000001–000003 doivent être auditées sur une copie de la base avant application.

Voir `docs/operations/` et `docs/security/` pour la procédure complète et les limites de validation.
