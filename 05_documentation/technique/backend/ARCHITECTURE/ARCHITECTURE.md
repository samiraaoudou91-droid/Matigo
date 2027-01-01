# MATIGO Backend — architecture cible

## Décision
Monolithe modulaire, Clean Architecture pragmatique et DDD tactique. Les modules métier sont autonomes par responsabilité; les échanges inter-modules passent par des services applicatifs, contrats ou événements explicites. Pas de microservices sans besoin mesuré.

## Couches
- Presentation: routes, contrôleurs fins, Form Requests, Resources, middleware.
- Application: cas d'utilisation, orchestration, DTO, transactions, ports.
- Domain: règles métier, invariants, objets-valeurs et exceptions indépendants du framework autant que possible.
- Infrastructure: Eloquent, PostgreSQL, stockage privé, notifications, adaptateurs.

## Modules
IdentityAccess, Users, Requests, Workflow, Procurement, Suppliers, Orders, Receiving, Inventory, Assets, Assignments, Maintenance, Loans, Communication, Notifications, Audit, Documents, System.

## Règles de dépendance
1. Presentation dépend de Application; elle ne contient pas de règle métier.
2. Application orchestre le domaine et dépend des contrats, pas des détails techniques.
3. Domain ne dépend ni de Laravel ni d'Eloquent.
4. Infrastructure implémente les contrats et dépend des couches internes.
5. Un module ne modifie pas directement les tables d'un autre module hors contrat explicite.

## Données existantes
Le MPD initial demeure la référence du noyau métier. Les noms SQL sont en majuscules et les colonnes en minuscules; les modèles doivent déclarer explicitement table, clé primaire et timestamps. Le SQL d'origine est fourni en référence, jamais exécuté par l'installateur.
