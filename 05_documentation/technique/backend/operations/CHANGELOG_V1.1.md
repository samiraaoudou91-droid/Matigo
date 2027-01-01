# Changelog — V1.1 HARDENED

## Modifié
- `PermissionChecker` vérifie désormais `MATIGO_PERMISSION.actif`.
- Authentification : e-mail normalisé, jetons non wildcard, limite de connexion exacte en secondes, journaux d'échec expurgés.
- Modèles de persistance : mass assignment fermé.
- `RecordStockMovement` : calcul exact, validations strictes, contrôles métier de source, permissions et ajustements justifiés.

## Ajouté
- `DecimalAmount` pour les calculs DECIMAL(15,2).
- `LoginRateLimit`.
- `AuditLogger` et journalisation transactionnelle du mouvement de stock.
- `IdempotencyMiddleware` pour futures routes mutatives.
- Seeder du catalogue de permissions sans attribution arbitraire aux rôles.
- Migration additive 000003 : unicité e-mail insensible à la casse, protection du stock initial et synchronisation de `quantite_servie`.
- Tests unitaires du Value Object décimal et documentation d'exploitation.

## Non livré dans cette version
- API métier et workflow complet de tous les modules.
- Gestion documentaire opérationnelle et antivirus.
- Interface Web et Flutter.
- `composer.lock` et tests exécutés contre la base réelle.
- La migration 000003 vérifie aussi qu'une action de workflow ne référence pas une étape d'une autre définition de workflow.
- Les rollbacks des migrations initiales refusent désormais de supprimer les tables d'extension ou les jetons Sanctum lorsqu'elles contiennent des données.
- Le journal `JOURNAL_AUDIT` est désormais append-only via trigger PostgreSQL (UPDATE/DELETE refusés).
