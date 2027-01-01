# État de livraison — V1.1 HARDENED

## Corrections et renforcements inclus
- Permissions : contrôle du compte actif et de `MATIGO_PERMISSION.actif`.
- Authentification : normalisation de l'e-mail, jetons expirables avec capacité non wildcard, journalisation des échecs avec empreinte d'e-mail.
- Connexion : limite de tentatives configurable en secondes, par identifiant/IP et par IP.
- Modèles : fermeture du mass assignment sur les modèles métier.
- Stock : Value Object décimal exact sans `float`, contrôle de la nature consommable, validation des sources, des quantités et des permissions, motif obligatoire pour ajustements.
- PostgreSQL : index unique insensible à la casse pour les e-mails, protection du stock initial après mouvement et synchronisation transactionnelle de `quantite_servie` par trigger.
- Traçabilité : service `AuditLogger` et journalisation du mouvement de stock dans sa transaction.
- Idempotence : middleware prêt à être attaché aux futures routes mutatives JSON.
- Qualité : tests unitaires du type décimal, documentation des limites, scripts de validation et procédure d'installation prudente.

## Endpoints actuellement exposés
- `GET /api/v1/health`
- `POST /api/v1/auth/login`
- `POST /api/v1/auth/logout`
- `GET /api/v1/auth/me`

Le cas d'utilisation de mouvement de stock est préparé mais n'est pas exposé en HTTP, car le circuit d'approbation institutionnel et les statuts finaux des demandes/réceptions ne sont pas confirmés.

## Modules métier encore à construire
Les cas d'utilisation et API complètes des demandes, workflow d'approbation, approvisionnement, commandes, réception, gestion des stocks côté HTTP, biens, affectations, inventaires, maintenance, prêts, documents, communication et notifications restent à développer.

## Conditions nécessaires avant production
- Installer les dépendances avec Composer et conserver `composer.lock` généré par l'environnement validé.
- Exécuter PHPUnit, Pint, analyse statique et tests d'intégration sur PostgreSQL 16.
- Valider les valeurs exactes des statuts et la matrice rôle/permission avec l'IAI-Cameroun.
- Appliquer les migrations sur une copie restaurée et vérifier les triggers.
- Réaliser des tests de concurrence, de sécurité, de charge, de sauvegarde et de restauration.

Cette version ne constitue ni une certification de sécurité ni une livraison complète du système institutionnel.
