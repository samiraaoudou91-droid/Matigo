# MATIGO — Audit de traçabilité fonctionnelle / MPD
**Version :** 1.0.0  
**Date :** 28 décembre 2026  
**Périmètre :** archive consolidée de pré-intégration, Backend 1, Backend 2 inchangé, MPD PostgreSQL de référence.

## 1. Décision de méthode
Le MCD et le MLD validés ne sont pas repris. Le MPD existant sert de contrat de persistance pour V1. L’audit porte sur le code, les routes, les services, les permissions et les tables effectivement sollicitées. Aucun changement n’a été appliqué aux archives sources ni à une base de données.

## 2. Résultats structurants

### A. Inventaire : écart de périmètre confirmé — correction prioritaire
Le code de pré-intégration utilise `MATIGO_INVENTAIRE_BIEN` pour enregistrer un relevé par bien, puis `MATIGO_INVENTAIRE_CIBLE` pour figer la liste des biens attendus. Les migrations `2026_12_25_000001_create_matigo_extensions.php` et `2026_12_27_000004_create_inventory_snapshot.php` créent ces tables. Les services `InventoryCountService` et `InventoryReconciliationService` en dépendent.

Or, le périmètre fonctionnel retenu pour MATIGO décrit un inventaire agrégé par catégorie et état, à partir de `CAMPAGNE_INVENTAIRE` et `RESULTAT_INVENTAIRE`. Il ne requiert pas de scan individuel. Il faut donc retirer du périmètre V1 les routes de relevés unitaires et remplacer le rapprochement unitaire par un calcul agrégé fondé sur les biens déjà enregistrés dans `BIEN`, reliés à `ARTICLE` puis `CATEGORIE`, et sur les quantités constatées dans `RESULTAT_INVENTAIRE`.

**Conséquence :** les deux tables d’extension d’inventaire ne doivent pas être déployées pour la V1 agrégée. Il ne s’agit pas de modifier le MPD : c’est le code complémentaire qui doit respecter le MPD et le périmètre déjà retenus. Le scan QR individuel pourra être étudié en évolution ultérieure, si un besoin institutionnel le justifie.

### B. Prêts : route dupliquée — correction prioritaire
Trois déclarations `GET /prets` sont présentes :
- `routes/api/v1.php` → `LoanController::index` (Backend 2) ;
- `routes/api.php` → `LoanReadController::index` (route de compatibilité) ;
- `routes/api/matigo_complements.php` → `LoanReadController::index` (route nommée).

Il faut conserver une seule route effective, avec le contrôleur de lecture compatible et la permission RBAC explicite. Le fichier source Backend 2 ne sera pas modifié ; la correction se fera dans les routes d’intégration Backend 1 / compléments.

### C. Mouvements de stock : blocage de configuration
`config/matigo.php` lit `MATIGO_STOCK_RECEIPT_ALLOWED_STATUSES` et `MATIGO_STOCK_DEMAND_ALLOWED_STATUSES`, avec une valeur par défaut vide. `RecordStockMovement` refuse explicitement l’entrée ou la sortie si la liste correspondante est vide ou si le statut parent n’y figure pas.

Le MPD fixe les statuts initiaux `RECEPTION.statut = EN_CONTROLE` et `DEMANDE.statut = EN_ATTENTE`, mais ne définit pas à lui seul les statuts autorisant la mise en stock ou la sortie. Il ne faut donc pas assimiler automatiquement les statuts initiaux aux statuts de validation. Les statuts exacts doivent être repris du circuit métier validé, puis configurés et couverts par tests.

### D. Workflow : absence de circuit initial — blocage confirmé
Le seeder principal `DatabaseSeeder` appelle uniquement `MatigoRbacSeeder`. Ce seeder crée les rôles, permissions et associations RBAC, mais ne crée aucune ligne dans `MATIGO_WORKFLOW_DEFINITION` ni `MATIGO_WORKFLOW_STEP`. Or `RequestService::submit()` refuse explicitement la soumission si aucun circuit actif et doté d'étapes n'existe.

**Conséquence :** le module Demandes ne peut pas terminer son parcours nominal après installation initiale : la soumission échoue tant qu'un administrateur n'a pas créé manuellement le workflow. Il faut ajouter un seeder de configuration initiale, idempotent, après validation du circuit institutionnel exact. Ce seeder doit créer le circuit de demandes, ses étapes ordonnées et les permissions requises, sans modifier les tables MPD.

### E. Sécurité et cloisonnement
Les routes API sont regroupées derrière `auth:sanctum`, `active.user` et la limitation de débit, puis les routes Backend 2 sont filtrées par `EnforceMatigoBackend2Access`. Les routes complémentaires utilisent une table de correspondance dédiée. Les contrôles d’accès aux documents, workflows et données personnelles existent au niveau du middleware / service. Cela reste à prouver par des tests HTTP réels (accès autorisé, refus 403, ressource absente 404, cloisonnement par propriétaire).

## 3. Matrice fonctionnelle
Le fichier CSV joint établit, pour chaque domaine, les fonctionnalités, routes/contrôleurs/services, tables MPD utilisées, permissions et statut de vérification.

## 4. Plan de correction strictement ciblé
1. Recentrer l’inventaire sur les campagnes et résultats agrégés ; désactiver les routes de scan individuel ; ne pas exécuter les migrations créant `MATIGO_INVENTAIRE_BIEN` et `MATIGO_INVENTAIRE_CIBLE` pour la V1.
2. Unifier `GET /prets` dans une seule déclaration d’intégration ; conserver Backend 2 source inchangé.
3. Fixer les statuts d’entrée/sortie de stock à partir des statuts métier validés ; ne pas mettre de valeurs arbitraires.
4. Auditer le seeder et les circuits de workflow ; vérifier la cohérence permission/étape.
5. Exécuter les tests en couches : syntaxe PHP ; tests unitaires ; démarrage Laravel et `route:list` ; tests API HTTP ; tests PostgreSQL sur schéma de test ; recette fonctionnelle.

## 5. Niveau de validation — transparence
- **Inspection statique du code et des routes :** effectuée pour les points ci-dessus.
- **Syntaxe PHP :** le contrôle antérieur annoncé sur 111 fichiers n’est pas un test de démarrage Laravel.
- **Tests PHPUnit :** non revendiqués ici comme exécutés dans un environnement Laravel opérationnel.
- **Démarrage Laravel, `route:list`, API HTTP et PostgreSQL :** non exécutés dans cette phase.
- **Recette utilisateur / déploiement :** non réalisés.

## 6. Critère de sortie de cette phase
La phase est considérée techniquement cadrée lorsque les trois points prioritaires (inventaire, route des prêts, statuts de stock) sont corrigés ou explicitement paramétrés, et que le seeder/workflow est vérifié. Le projet peut alors passer aux tests d’intégration sans retoucher MCD/MLD.
