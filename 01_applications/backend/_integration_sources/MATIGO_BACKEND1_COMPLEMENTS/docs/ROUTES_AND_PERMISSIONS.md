# Routes et permissions — Compléments MATIGO

## Routes

| Méthode | Route | Permission |
|---|---|---|
| GET | `/api/v1/prets` | `loan.read` ou `loan.manage`; portée globale avec `loan.read.all` |
| POST | `/api/v1/campagnes-inventaire/{id}/demarrer` | `inventory.manage` |
| POST | `/api/v1/campagnes-inventaire/{id}/cloturer` | `inventory.manage` |
| GET | `/api/v1/campagnes-inventaire/{id}/rapprochement` | `inventory.read` ou `inventory.manage`; portée du créateur sauf `inventory.read.all` |
| GET | `/api/v1/maintenance/incidents` | `maintenance.read` ou `maintenance.manage` |
| GET | `/api/v1/maintenance/operations` | `maintenance.read` ou `maintenance.manage` |
| POST | `/api/v1/operations-maintenance` | `maintenance.manage` (route de substitution au catalogue Backend 2) |
| PUT/PATCH | `/api/v1/operations-maintenance/{id}` | `maintenance.manage` (coût estimé modifiable uniquement à l’état `PLANIFIEE`) |
| POST | `/api/v1/maintenance/operations` | `maintenance.manage` (alias) |
| POST | `/api/v1/maintenance/operations/{id}/demarrer` | `maintenance.manage` |
| POST | `/api/v1/maintenance/operations/{id}/terminer` | `maintenance.manage` |
| GET | `/api/v1/referentiels/{services\|organismes}` | `referential.read` |
| POST | `/api/v1/referentiels/{services\|organismes}` | `referential.manage` |
| GET | `/api/v1/referentiels/{services\|organismes}/{id}` | `referential.read` |
| PUT/PATCH | `/api/v1/referentiels/{services\|organismes}/{id}` | `referential.manage` |

## Attribution

Le seeder crée uniquement les deux codes de permissions référentielles. Il ne modifie aucun rôle. Les rôles et autorisations doivent être attribués séparément sur la base de la matrice validée par l'IAI-Cameroun.

## États de maintenance proposés

- Opération : `PLANIFIEE`, `EN_COURS`, `TERMINEE`.
- Incident : `SIGNALE`, `EN_COURS`, `RESOLU`.

Le MPD ne contient pas de CHECK sur ces valeurs. Les responsables métier doivent confirmer ces valeurs avant production.
