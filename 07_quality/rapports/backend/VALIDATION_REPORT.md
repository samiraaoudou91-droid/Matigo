> **Rapport historique de l'extension Backend Business Modules V1.** Il décrit un paquet complémentaire avant assemblage, et non l'état final V1.2. Pour les modules désormais intégrés, le RBAC centralisé, les routes et les résultats actuels, consulter `../operations/LOT2_LOT3_REPORT.md` et `../operations/FINAL_VALIDATION.md`. Les instructions de raccordement de ce rapport ne doivent plus être rejouées.

# Rapport de validation — MATIGO Backend Business Modules V1

## Verdict

**Validation statique réussie. Validation d'intégration et validation de production non réalisées dans l'environnement de préparation.** Ce ZIP est une extension backend structurée et testée statiquement ; il ne doit pas être qualifié de production-ready avant l'exécution des portes de validation Laravel/PostgreSQL indiquées ci-dessous.

## Sources examinées

- `MATIGO_BACKEND_FINAL_V1_1_HARDENED.zip` : archive réelle du socle Laravel 12, inventoriée et ouverte ; ses namespaces, routes, middleware, services applicatifs, migrations et configuration ont été examinés.
- `MATIGO_MPD_FINAL_POSTGRESQL.sql` : schéma métier de référence utilisé pour vérifier les tables et colonnes ciblées.
- Rapport d'audit antérieur du Backend Pro V1 : consulté comme contexte historique, mais les corrections ont été confrontées au contenu de V1.1 quand celui-ci était disponible.

## Contrôles exécutés sur cette extension

| Contrôle | Résultat |
|---|---|
| Intégrité des fichiers PHP | 30 fichiers passés à `php -l` avec PHP 8.4.24 |
| Assertions autonomes du catalogue | 10 assertions réussies |
| Références routes → classes/méthodes | 56 références résolues statiquement |
| Références de tables SQL | 34 tables référencées retrouvées dans le MPD ou les migrations du socle |
| Calcul décimal du socle | 9 contrôles autonomes réussis via `tools/verify-decimal.php` du Backend 1 |
| Ressources sensibles hors CRUD générique | Utilisateurs et journal d'audit non exposés ; `ARTICLE.stock_initial` exclu |
| Secrets/dépendances embarqués | Aucun `.env`, `vendor/` ou `composer.lock` dans le paquet |
| Migrations destructives dans le paquet | Aucune migration ajoutée |

Environnement de préparation : PHP 8.4.24. La cible déclarée par le socle reste PHP 8.2+ / Laravel 12.

## Contrôles non exécutés — blocage environnement

L'environnement de préparation ne fournit pas Composer, PHPUnit, `psql`, ni l'extension PHP `pdo_pgsql`. En conséquence, les contrôles suivants n'ont pas été exécutés :

- `composer validate` et résolution réelle des dépendances ;
- `php artisan route:list` après intégration dans le Backend 1 ;
- `php artisan test` et exécution des tests PHPUnit du paquet ;
- tests HTTP avec Sanctum, middleware et permissions en base ;
- tests PostgreSQL des triggers, contraintes, transactions et requêtes SQL ;
- tests de concurrence sur les stocks, réceptions, prêts et affectations ;
- exécution du script PowerShell sous Windows ;
- analyse statique PHPStan/Larastan, Pint et audit de sécurité dynamique.

Nombre total de fichiers livrés dans cette archive : 39, tous non vides. Aucun fichier `.env`, `vendor/` ou `composer.lock` n’est embarqué.

## Compatibilité et prérequis

Cette extension dépend de classes et middleware déjà présents dans le Backend 1 V1.1 : `PermissionChecker`, `AuditLogger`, `RecordStockMovement`, `DecimalAmount`, `active.user`, `matigo.idempotent` et des tables d'extension créées par les migrations du socle. Elle n'ajoute pas de migration et ne recrée aucune table.

Les permissions sont ajoutées par `MatigoBusinessPermissionSeeder`, mais aucun rôle n'est prérempli. La matrice des habilitations doit être validée par l'IAI-Cameroun.

Le moteur de workflow livré couvre les demandes (`DEMANDE`) ; les transitions de statut d'autres domaines restent à spécifier. Les valeurs autorisant l'entrée en stock et la sortie sur demande restent bloquées tant que les variables de configuration correspondantes ne sont pas renseignées après validation institutionnelle.

## Portes obligatoires avant utilisation réelle

1. Faire une sauvegarde PostgreSQL et vérifier sa restauration.
2. Intégrer les fichiers sans écraser les fichiers du socle.
3. Ajouter le `require` des routes dans le groupe authentifié `/api/v1`.
4. Exécuter le seeder des permissions, puis attribuer les droits selon une matrice approuvée.
5. Configurer et activer le workflow des demandes.
6. Exécuter `php artisan route:list --path=api/v1`, `php artisan test` et Pint.
7. Exécuter les tests d'intégration sur une copie restaurée de PostgreSQL 16.
8. Tester les rejets, doublons, erreurs de validation, accès inter-utilisateurs et concurrence.
9. Vérifier la configuration HTTPS, CORS, `APP_DEBUG=false`, stockage privé et droits SQL.

Ne jamais utiliser `migrate:fresh`, `db:wipe`, `schema:drop` ou rejouer le MPD initial sur la base MATIGO existante.
