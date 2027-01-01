# Rapport de validation — Assemblage MATIGO V1.0.0

## Résumé

Le paquet consolidé rassemble les six lots source dans une seule racine `backend/`. Les collisions ont été résolues explicitement et les fichiers source du Backend 2 ont été comparés octet pour octet après assemblage.

## Décisions de collision

- `PermissionChecker.php` : RBAC Core remplace le socle.
- `DatabaseSeeder.php` : RBAC Core devient l'entrée unique de seed RBAC.
- `routes/api.php` : RBAC Core est conservé ; la variante d'entrypoint du lot métier complémentaire n'est pas copiée.
- `routes/console.php` : Backend complément métier est conservé car il ajoute la commande et la planification Outbox tout en conservant les commandes historiques.
- `EnforceMatigoBackend2Access.php`, `Backend2PermissionMap.php`, `Backend2PermissionMapTest.php` : versions du paquet RBAC Backend complément conservées, car elles ajoutent la carte des routes complémentaires.
- `LoanReadController.php` : les versions Core et complément sont byte-identiques ; une seule copie.

## Vérifications réalisables dans l'environnement de construction

- Intégrité ZIP des six sources : vérifiée.
- Unicité des chemins dans le backend consolidé : vérifiée après application de la politique de collision.
- Conservation octet pour octet des fichiers Backend 2 : vérifiée pour chaque fichier du Backend 2 source.
- Syntaxe PHP des fichiers du backend consolidé : **111/111 fichiers passent `php -l`** avec PHP CLI 8.4.24.
- Tests statiques unitaires sans dépendances Laravel : **24 méthodes / 301 assertions réussies** au moyen d’un harnais léger local, sur le catalogue RBAC, les cartes de routes, le catalogue des ressources et les transitions de maintenance. Ce harnais n’est pas PHPUnit et ne remplace pas son exécution native.

## Limites explicites

- Le `vendor/` de Composer est absent des archives ; PHPUnit/Laravel n'ont donc pas été exécutés dans leur environnement normal. Les 24 tests mentionnés ci-dessus ont été exécutés avec un harnais de substitution, pas via `artisan test`.
- Aucun serveur Laravel, HTTP, PostgreSQL, pdo_pgsql ou schéma de test n'a été utilisé pour valider les contrôleurs, les migrations ou les transactions.
- Aucun seeder ni migration n'a été exécuté.
- Les contrôles statiques ne prouvent pas le fonctionnement bout en bout.

## Dépendances de schéma

Le MPD doit exister avant les migrations d'extension. La migration 000001 crée `MATIGO_INVENTAIRE_BIEN`; la migration 000004 du lot complément crée `MATIGO_INVENTAIRE_CIBLE` et dépend donc de la migration 000001. Cette dépendance est satisfaite dans l'ordre des migrations du paquet. La base réelle doit néanmoins être inspectée avant l'application de migrations.

## RBAC

Le catalogue central fournit 6 rôles, 56 permissions et 124 attributions rôle-permission. Les anciens seeders Backend 1/2/complément sont conservés comme source, mais `DatabaseSeeder` utilise le seeder central RBAC ; les seeders historiques ne doivent pas être chaînés en parallèle.
