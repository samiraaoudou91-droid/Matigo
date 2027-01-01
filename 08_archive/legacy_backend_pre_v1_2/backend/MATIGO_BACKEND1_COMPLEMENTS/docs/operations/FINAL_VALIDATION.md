# Validation de MATIGO Backend V1.1 HARDENED

## Contrôles effectivement exécutés pendant la préparation de l'archive

- Intégrité de l'archive source initiale et inventaire de la version préparée.
- Analyse syntaxique PHP : 52 fichiers PHP du projet, plus `artisan` et `tools/verify-decimal.php` (54 contrôles réussis).
- Lecture JSON de `composer.json` avec `JSON_THROW_ON_ERROR`.
- Vérification autonome de `DecimalAmount` : addition, soustraction, agrégat négatif, limite DECIMAL(15,2), rejet des formats invalides et dépassement.
- Inspection statique des colonnes et relations utilisées par rapport au MPD fourni.
- Vérification statique : aucun calcul `float` dans le service de stock, aucun `$guarded = []` dans les modèles métier et aucune instruction de suppression de table dans la migration additive 000003.

## Contrôles non exécutés dans l'environnement de préparation

L'environnement ne dispose pas de Composer, du répertoire `vendor/` ni de l'extension `pdo_pgsql`. Par conséquent, les points suivants restent à exécuter sur le poste MATIGO et sur une copie restaurée de la base :

- `composer validate`, résolution des dépendances et génération/commit de `composer.lock`.
- `php artisan test` et `vendor/bin/pint --test`.
- `php artisan migrate:status` et `php artisan migrate --pretend`.
- Application des migrations additives sur une copie de test PostgreSQL.
- Tests d'intégration PostgreSQL des triggers, de l'immutabilité du stock initial, de la synchronisation de `quantite_servie` et des relations workflow.
- Tests HTTP de connexion, jetons expirés/révoqués, permissions désactivées, limitation de débit et idempotence.
- Tests de concurrence sur un même article et une même ligne de demande.
- Vérification des sauvegardes et de la restauration.

Aucun résultat de ces tests d'environnement n'est revendiqué dans le présent ZIP. Ne pas déployer tant que les portes de validation applicables ne sont pas vertes.
