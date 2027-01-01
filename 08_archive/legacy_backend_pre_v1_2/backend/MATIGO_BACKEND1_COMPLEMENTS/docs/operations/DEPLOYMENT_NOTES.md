# Notes de déploiement et paramètres métier à confirmer

## Statuts de mise en stock

Le MPD ne définit pas de contrainte fermée sur les valeurs de `DEMANDE.statut` et `RECEPTION.statut`. Le code ne doit donc pas inventer ces valeurs.

Avant d'activer la mise en stock, obtenir le dictionnaire de statuts approuvé par l'IAI-Cameroun et renseigner :

- `MATIGO_STOCK_RECEIPT_ALLOWED_STATUSES` : statuts autorisant une entrée issue d'une réception ;
- `MATIGO_STOCK_DEMAND_ALLOWED_STATUSES` : statuts autorisant une sortie liée à une demande.

Tant que ces variables sont vides, les opérations liées aux sources sont refusées par défaut (fail-closed).

## Permissions

Exécuter `php artisan db:seed --class="Database\Seeders\MatigoPermissionSeeder"` après migration des tables d'extension. Le seeder ajoute le catalogue des permissions sans attribuer automatiquement des droits à des rôles. Les associations `MATIGO_ROLE_PERMISSION` doivent être établies après validation de la matrice officielle des responsabilités.

## Base existante

Les migrations 000001 et 000002 créent les extensions et les jetons Sanctum. La migration 000003 ajoute un index d'unicité insensible à la casse sur l'email et deux triggers de protection du stock. Elle s'arrête volontairement si des doublons d'email ou un écart entre `quantite_servie` et les mouvements existants sont détectés.

Faire une sauvegarde restaurable, vérifier le schéma et exécuter `php artisan migrate --pretend` avant application. Ne jamais exécuter `migrate:fresh`, `db:wipe` ni le script MPD sur une base déjà utilisée.

## Limiteur de connexion et cache

Le limiteur utilise le cache Laravel. Sur un serveur unique, le cache fichier peut convenir à un déploiement local maîtrisé. Si plusieurs serveurs ou conteneurs API sont utilisés, configurer un store de cache partagé avant la mise en production afin que les quotas soient communs. Le reverse proxy doit transmettre l'adresse IP cliente uniquement via une configuration de proxies de confiance maîtrisée.

La purge des clés d'idempotence est planifiée quotidiennement par `matigo:idempotency-prune`. Le planificateur Laravel doit être déclenché par le mécanisme système prévu sur le serveur.
