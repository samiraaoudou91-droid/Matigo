# Notes de déploiement — MATIGO Backend V1.2

## 1. Statuts de mise en stock

Le modèle ne fournit pas de dictionnaire institutionnel fermé pour les valeurs de `DEMANDE.statut` et `RECEPTION.statut`. Le code ne doit donc pas inventer ces valeurs.

Avant d'autoriser les mouvements issus de ces sources, obtenir le dictionnaire approuvé par l'IAI-Cameroun et renseigner :

- `MATIGO_STOCK_RECEIPT_ALLOWED_STATUSES` : statuts autorisant une entrée issue d'une réception ;
- `MATIGO_STOCK_DEMAND_ALLOWED_STATUSES` : statuts autorisant une sortie liée à une demande.

Tant que ces variables sont vides, les mouvements concernés restent refusés par défaut (fail-closed). Les ajustements doivent conserver leur motif et leur contrôle RBAC.

## 2. Catalogue RBAC et compte initial

Le seeder principal `Database\Seeders\DatabaseSeeder` appelle, dans l'ordre :

1. `MatigoRbacSeeder` : catalogue de permissions et matrice centralisée des rôles ;
2. `MatigoBootstrapAdminSeeder` : création facultative d'un compte technique dédié, si ses variables d'environnement sont renseignées ;
3. `MatigoWorkflowConfigurationSeeder` : création facultative d'un workflow de demande en brouillon inactif à partir d'une configuration explicite.

Le compte bootstrap utilise uniquement le rôle `Administrateur technique` défini par la matrice. Il ne reçoit pas de droits métier globaux. Le seeder refuse de promouvoir un compte préexistant.

Ne pas utiliser un ancien seeder isolé ni attribuer manuellement toutes les permissions à un rôle. Toute évolution de la matrice doit être examinée dans `MatigoRbacCatalog` puis testée avec `tools/verify-release.php` et PHPUnit sur un environnement doté des dépendances.

## 3. Base MATIGO existante

La base `matigo` est une base existante. Avant toute migration, comparer `php artisan migrate:status` aux tables réellement présentes et à l'historique d'application des scripts SQL déjà exécutés. Une migration indiquée « pending » alors que les objets correspondants existent nécessite une réconciliation contrôlée du registre Laravel ; ne pas l'exécuter à l'aveugle.

Créer et vérifier une sauvegarde restaurable avant toute opération de schéma. Ne jamais utiliser `migrate:fresh`, `db:wipe`, `schema:drop` ni rejouer le MPD initial sur la base utilisée.

## 4. Workflow institutionnel

Aucun circuit de validation de l'IAI-Cameroun n'est présumé. Laisser `MATIGO_WORKFLOW_DEMANDE_STEPS` vide jusqu'à approbation des étapes et responsabilités.

Lorsqu'une configuration approuvée est disponible, fournir une liste JSON d'étapes avec `code`, `label` et `permission`, et éventuellement `conditions`. Le seeder vérifie que les permissions existent et sont actives, puis crée une définition inactive. L'activation reste une opération administrative explicite après validation de la séquence.

Sans workflow actif compatible, la soumission d'une demande est refusée. Ne pas activer un workflow de démonstration en production.

## 5. CORS, Sanctum et limitation de débit

Configurer `MATIGO_CORS_ORIGINS` et `SANCTUM_STATEFUL_DOMAINS` pour les origines et ports réellement utilisés par les clients Web et Flutter. En production, limiter CORS aux origines autorisées ; ne pas utiliser `*` avec des cookies ou des identifiants.

Le limiteur utilise le cache Laravel. Un déploiement multi-instance doit employer un store partagé. Ne faire confiance aux adresses IP transmises par un reverse proxy que si la liste des proxies de confiance est explicitement configurée.

## 6. Tâches planifiées et idempotence

Le nettoyage des clés d'idempotence est fourni par la commande `matigo:idempotency-prune`. Vérifier son enregistrement et déclencher le planificateur Laravel par le mécanisme système prévu sur le serveur. Ne pas supposer que la tâche s'exécute tant que le scheduler n'est pas configuré.

## 7. Contrôles avant mise en service

Depuis `backend/` :

```bash
composer validate
php tools/verify-decimal.php
php tools/verify-business-package.php
php tools/verify-complement-rbac-map.php
php tools/verify-release.php
php artisan route:list --path=api/v1
php artisan test
vendor/bin/pint --test
```

Exécuter les contrôles Laravel et les tests d'intégration sur une base PostgreSQL de test restaurable, jamais sur l'unique base de travail. Vérifier notamment les transactions, les triggers, les autorisations par rôle, les transitions de workflow, l'idempotence, les pièces jointes et la concurrence sur les mouvements de stock.
