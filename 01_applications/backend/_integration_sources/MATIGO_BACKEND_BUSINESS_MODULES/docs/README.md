# MATIGO Backend 2 — Modules métier API v1

**Type de livraison :** extension intégrable du Backend 1 Laravel 12.  
**Base technique cible :** PHP 8.2+, Laravel 12, Sanctum 4, PostgreSQL 16.  
**API :** `/api/v1` — clients Web et Flutter.

## Ce que contient cette livraison

- Gestion métier des demandes, corrections, soumissions et circuits de validation.
- Administration des définitions et étapes de workflow.
- Approvisionnements, commandes avec lignes et réceptions partielles.
- Consultation du stock et enregistrement de mouvements via le cas d'utilisation sécurisé du socle.
- Gestion des catégories, articles, fournisseurs, biens, incidents et opérations de maintenance.
- Affectations, restitutions, inventaire physique unitaire et prêts.
- Dépôt privé et téléchargement contrôlé des documents.
- Conversations, messages, notifications internes.
- Administration des utilisateurs, rôles et permissions.
- Consultation du journal d'audit.
- Routes REST, validation des entrées, transactions, contrôles d'accès et tests unitaires du catalogue de ressources.

## Ce que ce ZIP n'est pas

Ce n'est pas une seconde application Laravel autonome. Il ne contient pas `artisan`, `composer.json`, `vendor/`, `.env`, ni une copie du Backend 1. Il n'ajoute aucune migration et ne recrée aucune table métier. Il utilise les modèles de données du MPD MATIGO et les extensions déjà présentes dans Backend 1 V1.1.

## Dépendances vérifiées dans le socle de référence

Le paquet s'appuie sur les classes existantes `PermissionChecker`, `AuditLogger`, `RecordStockMovement`, `DecimalAmount`, les middlewares `active.user` et `matigo.idempotent`, ainsi que les tables `MATIGO_PERMISSION`, `MATIGO_ROLE_PERMISSION`, `MATIGO_WORKFLOW_*`, `MATIGO_DOCUMENT`, `MATIGO_INVENTAIRE_BIEN` et `MATIGO_IDEMPOTENCY_KEY`.

## Installation

Lire impérativement `backend/docs/INSTALLATION/INTEGRATION.md`. Le script `integration/INSTALL.ps1` copie uniquement les nouveaux fichiers et refuse les collisions. L'inclusion des routes dans le groupe authentifié existant reste une opération explicite.

Le fichier `SOURCE_BASELINE_SHA256.txt` conserve les empreintes des deux sources de référence utilisées pour cette construction.

## Validation de cette archive

Les contrôles effectués pour cette livraison sont listés dans `backend/docs/INSTALLATION/VALIDATION_REPORT.md`. La syntaxe PHP a été vérifiée avec PHP 8.4.24 dans l'environnement de préparation. L'environnement ne fournit pas Composer, PHPUnit installé, PostgreSQL/psql ni `pdo_pgsql` : les tests Laravel et PostgreSQL réels ne sont donc pas revendiqués. Une validation d'intégration sur une copie restaurée de la base MATIGO reste obligatoire avant utilisation réelle.
