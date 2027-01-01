# MATIGO — Compléments Backend 1 (V1.0.0)

## Périmètre

Ce paquet complète le socle **MATIGO_BACKEND_FINAL_V1_1_HARDENED**. Il ne contient pas de copie modifiée du Backend 2 et ne demande aucune modification de ses fichiers.

Les ajouts sont limités à :

1. Snapshot de périmètre et rapprochement des inventaires physiques.
2. Cycle de vie des opérations de maintenance.
3. Administration des référentiels `SERVICE` et `ORGANISME`.
4. Correction de compatibilité de la route `GET /prets` par une route de substitution dans le Backend 1.
5. Traitement fiable des événements Outbox pour créer les notifications internes.

Les réceptions partielles sont déjà contrôlées dans le schéma MPD par `trg_matigo_ligne_reception`, qui empêche que le cumul des quantités reçues dépasse la quantité commandée. Il n'est donc pas ajouté de doublon dans le Backend 1.

Pour éviter les imprécisions binaires de JSON/PHP sur les montants `DECIMAL(15,2)`, les endpoints complémentaires attendent les coûts sous forme de chaîne décimale (ex. `"1250.00"`) ou d'entier. Ne pas envoyer de flottant JSON pour `cout_estime` ou `cout_reel`.

## Ce que le paquet ne fait pas

- Il ne modifie pas les fichiers du ZIP Backend 2.
- Il ne réexécute pas le MPD initial.
- Il ne supprime ni ne remplace les tables métier existantes.
- Il n'attribue aucune permission à un rôle.
- Il n'exécute aucune migration ni commande dans l'environnement de l'utilisateur.
- Il ne prétend pas à une validation d'exécution Laravel/PostgreSQL : cette validation nécessite l'environnement du projet.

## Organisation de l'archive

- `backend/` : fichiers à ajouter ou à remplacer dans le Backend 1.
- `docs/` : audit et contrat d'intégration.
- `SOURCE_BASELINES.sha256` : empreintes des archives sources vérifiées.

## Installation — à effectuer ultérieurement, pas pendant la phase de conception

Les fichiers sous `backend/` reproduisent les chemins relatifs attendus par l'application Laravel `MATIGO/backend`.

**Fichiers nouveaux :** copier les répertoires/fichiers absents sans écraser un fichier existant.

**Fichiers de remplacement ciblé :**
- `backend/routes/api.php`
- `backend/routes/console.php`

Avant leur remplacement, conserver une copie des versions actuelles. Le nouveau `routes/api.php` inclut, dans le même groupe authentifié `/api/v1`, le fichier Backend 2 situé à `routes/api/v1.php`, puis les routes complémentaires. Il est donc nécessaire que l'intégration du ZIP Backend 2 ait placé ce fichier à ce chemin.

## Ordre de préparation ultérieure

1. Intégrer les fichiers Backend 2 sans collision.
2. Ajouter les nouveaux fichiers Backend 1 et remplacer uniquement les deux fichiers de routes précisés.
3. Vérifier le schéma de base et l'état des migrations.
4. Examiner `2026_12_27_000004_create_inventory_snapshot.php` sur une base de test restaurée.
5. Après validation, appliquer les migrations prévues sur la base cible selon la procédure institutionnelle.
6. Exécuter les seeders de permissions, puis attribuer les droits selon la matrice validée par l'IAI-Cameroun.
7. Exécuter tests Laravel, tests PostgreSQL et essais de concurrence.

Interdictions maintenues : `migrate:fresh`, `db:wipe`, `schema:drop` et rejeu du MPD initial sur une base existante.
