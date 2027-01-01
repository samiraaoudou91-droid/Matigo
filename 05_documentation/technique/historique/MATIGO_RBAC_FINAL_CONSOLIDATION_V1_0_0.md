# MATIGO — Clôture de la conception RBAC V1.0.0

**Statut : conception RBAC consolidée ; intégration et validation d'exécution non encore réalisées.**

## 1. Architecture retenue

MATIGO reste une seule application Laravel et une seule base PostgreSQL. Il existe une seule autorité RBAC dans le Backend 1 : `MatigoRbacCatalog`, `MatigoRbacSeeder` et `PermissionChecker`.

Les ZIP sont des paquets de livraison distincts, pas des systèmes d'identité séparés :

1. `MATIGO_RBAC_BACKEND1_CORE_V1_0_0.zip` : catalogue, rôles, permissions, seeder, vérificateur, et routes du Backend 1.
2. `MATIGO_RBAC_BACKEND2_ADAPTER_V1_0_0.zip` : passerelle de protection et allowlist des routes Backend 2.
3. `MATIGO_RBAC_BACKEND_COMPLEMENT_V1_0_0.zip` : allowlist dédiée du lot complémentaire et mise à jour du middleware commun.

Le code métier du Backend 2 reste inchangé. Le troisième paquet remplace uniquement deux fichiers de la couche RBAC du Backend 1/adaptateur et ajoute une carte dédiée ; il ne modifie aucun contrôleur ni service du Backend 2 métier.

## 2. Couverture du lot complémentaire

Le fichier `routes/api/matigo_complements.php` contient 15 noms de routes. `BackendComplementPermissionMap` couvre exactement les 15 noms.

Permissions associées :

- `inventory.manage` : démarrer le snapshot d'une campagne ;
- `inventory.campaign.close` : clôturer une campagne, avec un contrôle métier additionnel `inventory.manage` ;
- `inventory.read` : consulter un rapprochement, avec restriction au propriétaire sauf droit global ;
- `maintenance.read` : consulter les incidents et opérations, avec restriction aux données propres sauf droit global ;
- `maintenance.manage` : planifier, modifier l'estimation, démarrer et clôturer une maintenance ;
- `referential.read` et `referential.manage` : consulter/administrer `SERVICE` et `ORGANISME` ;
- `loan.read` ou `loan.manage` : consulter la liste des prêts ; `loan.read.all` détermine la portée globale dans le contrôleur.

Les noms inconnus dans les familles `api.v1.inventory.*`, `api.v1.maintenance.*` et `api.v1.referentials.*` sont traités comme appartenant au périmètre complémentaire, puis refusés en l'absence d'une règle explicite. Ils ne retombent pas sur la carte générique Backend 2.

## 3. Collision de fichiers à régler avant toute copie

L'audit croisé des six archives a relevé huit chemins dupliqués. Les décisions de résolution sont les suivantes :

| Chemin relatif | Archives en collision | Version à conserver |
|---|---|---|
| `backend/routes/api.php` | Backend 1 base, Backend complément, RBAC Core | **RBAC Core** : charge Backend 2 et les routes complémentaires sous le pare-feu RBAC. |
| `backend/routes/console.php` | Backend 1 base, Backend complément | **Backend complément** : conserve les commandes `matigo:about` et `matigo:idempotency-prune`, ajoute le dispatch Outbox et sa planification. |
| `backend/database/seeders/DatabaseSeeder.php` | Backend 1 base, RBAC Core | **RBAC Core** : appelle le seeder central `MatigoRbacSeeder`. |
| `backend/app/Modules/IdentityAccess/Application/PermissionChecker.php` | Backend 1 base, RBAC Core | **RBAC Core** : inclut l'équivalence de lecture `*.read.all` vers `*.read`, nécessaire à la portée. |
| `backend/app/Modules/IdentityAccess/Presentation/Http/LoanReadController.php` | Backend complément, RBAC Core | Contenus identiques selon SHA-256 ; conserver une seule copie. |
| `backend/app/Http/Middleware/EnforceMatigoBackend2Access.php` | RBAC Backend 2 Adapter, RBAC complément | **RBAC complément**, appliqué en dernier. |
| `backend/app/Modules/IdentityAccess/Application/Backend2PermissionMap.php` | RBAC Backend 2 Adapter, RBAC complément | **RBAC complément**, qui sépare les routes de ses propres modules. |
| `backend/tests/Unit/Backend2PermissionMapTest.php` | RBAC Backend 2 Adapter, RBAC complément | **RBAC complément**, tests actualisés pour la séparation des cartes. |

**Décision route API : conserver impérativement `routes/api.php` du RBAC Core.** Le fichier du ZIP métier complémentaire ne doit pas l'écraser.

Le lot métier complémentaire contient aussi `MatigoComplementPermissionSeeder`, qui réinsère par `insertOrIgnore` deux permissions de référentiel déjà présentes dans le catalogue central. Il n'est pas requis. `MatigoRbacSeeder` reste le seeder de référence ; ne pas maintenir deux sources d'attribution.

## 4. État du catalogue central

- 6 rôles institutionnels.
- 56 codes de permission.
- Tous les codes utilisés par le lot complémentaire sont définis et attribués à au moins un rôle dans le catalogue central.
- 4 permissions sont volontairement non attribuées par défaut : `request.update.any`, `request.submit.any`, `request.approve`, `request.reject`. Elles restent réservées/historiques et ne doivent pas être distribuées automatiquement.
- Le seeder central ne modifie pas le rôle des comptes utilisateurs existants. L'affectation réelle d'un rôle à chaque compte demeure une décision institutionnelle à valider.

## 5. Validation effectuée dans l'environnement de préparation

- Syntaxe PHP : 66 fichiers PHP contrôlés à travers les archives Core RBAC, Backend 2 RBAC Adapter, Backend complément, Backend 2 métier et le nouveau paquet RBAC complément ; aucune erreur de syntaxe.
- Résolution des cartes : 13 méthodes de test (assertions de type PHPUnit exécutées avec un harnais léger car PHPUnit n'est pas installé dans l'environnement de préparation).
- Routage complémentaire : 15 noms déclarés / 15 noms mappés.
- Contrôle des permissions : 9 permissions utilisées par le lot complémentaire présentes et attribuées dans le catalogue central.
- Intégrité des archives sources et des ZIP livrés : contrôlée avec `ZipFile.testzip()`.

## 6. Ce qui reste à faire dans la phase d'intégration

Cette clôture n'est pas une certification de production. Après intégration sur une copie de travail et une base PostgreSQL de test, il restera à exécuter :

1. `php artisan route:list` pour vérifier les routes finales et les noms effectivement retenus après collisions ;
2. PHPUnit complet, incluant les tests d'authentification et de middleware ;
3. tests HTTP avec utilisateurs de chacun des six rôles ;
4. tests de portée (propre/global), interdiction de valider sa propre réception et transitions de workflow ;
5. tests PostgreSQL des seeders, transactions et contraintes.

Aucune commande n'a été lancée sur l'ordinateur de l'utilisateur, aucune migration n'a été exécutée et aucune donnée PostgreSQL n'a été modifiée.

## 7. Ordre d'assemblage futur

1. Backend 1 technique de référence.
2. Backend 2 métier, sans altération de son archive.
3. Lot métier complémentaire : appliquer ses ajouts et remplacements ciblés, mais **ne pas conserver son `routes/api.php` en concurrence**.
4. RBAC Backend 1 Core ; son `routes/api.php` doit être la version finale conservée.
5. RBAC Backend 2 Adapter.
6. RBAC Backend complémentaire, en dernier, pour remplacer la carte Backend 2 et le middleware commun par les versions séparant les deux périmètres.
7. Revue de l'arborescence finale et tests sur environnement de test avant toute migration sur une base utile.

Ne jamais lancer `migrate:fresh`, `db:wipe`, `schema:drop` ni rejouer le MPD initial sur une base déjà créée.
