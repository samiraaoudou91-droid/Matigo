# Manifeste de patch — MATIGO RBAC Backend complément V1.0.0

Cible : racine de l'application Laravel `backend/`.

## Prérequis

- RBAC Core V1.0.0 présent.
- RBAC Backend 2 Adapter V1.0.0 présent.
- Lot métier complémentaire V1.0.0 présent.
- Conserver le Backend 2 métier intact.

## Fichiers à AJOUTER

| Action | Chemin relatif |
|---|---|
| ADD | `app/Modules/IdentityAccess/Application/BackendComplementPermissionMap.php` |
| ADD | `tests/Unit/BackendComplementPermissionMapTest.php` |
| ADD | `tests/Unit/Backend2PermissionMapComplementSeparationTest.php` |

## Fichiers à REMPLACER

| Action | Chemin relatif | Raison |
|---|---|---|
| REPLACE | `app/Http/Middleware/EnforceMatigoBackend2Access.php` | Sélectionne la carte correspondant à la famille de route ; refuse les routes complémentaires inconnues. |
| REPLACE | `app/Modules/IdentityAccess/Application/Backend2PermissionMap.php` | Retire les règles des routes complémentaires pour éviter une double définition. |
| REPLACE | `tests/Unit/Backend2PermissionMapTest.php` | Met à jour les tests Backend 2 après séparation des cartes. |

## Conflit de routes à résoudre lors de l’assemblage global

Le ZIP métier complémentaire et le ZIP RBAC Core contiennent tous deux `backend/routes/api.php`, avec des contenus différents. Le fichier du RBAC Core est la version à conserver : il charge les routes Backend 2 et `routes/api/matigo_complements.php` sous `EnforceMatigoBackend2Access`. Le `routes/api.php` du ZIP métier complémentaire ne doit jamais l’écraser.
Le Backend 1 de base et le lot complémentaire contiennent aussi `backend/routes/console.php`. Conserver la version du lot complémentaire, qui ajoute la commande et la planification du dispatch Outbox tout en conservant les commandes existantes.

`LoanReadController.php` existe aussi dans le Core et le lot complémentaire, mais les deux contenus contrôlés ont la même empreinte SHA-256 et sont identiques.

## Fichiers expressément non modifiés

- Tous les fichiers de l'archive métier `MATIGO_BACKEND_BUSINESS_MODULES_V1.zip`.
- Tous les fichiers du lot métier complémentaire.
- `app/Modules/IdentityAccess/Application/MatigoRbacCatalog.php` du RBAC Core.
- `app/Modules/IdentityAccess/Application/PermissionChecker.php` du RBAC Core.
- `database/seeders/MatigoRbacSeeder.php` du RBAC Core.
- `routes/api.php` du RBAC Core, qui enregistre déjà le fichier de routes complémentaire dans le middleware commun.
- Le MPD SQL et toutes les tables/données PostgreSQL.

## Ordre d'application

1. Appliquer les ajouts/remplacements RBAC Core.
2. Appliquer le RBAC Backend 2 Adapter.
3. Intégrer le lot métier Backend complémentaire.
4. Appliquer ce paquet RBAC Backend complémentaire en dernier.
5. À la phase de validation, exécuter les tests unitaires puis les tests HTTP/DB sur une base de test.

Aucune commande d'installation, migration, seeding ou test n'est demandée pendant la phase de conception actuelle.
