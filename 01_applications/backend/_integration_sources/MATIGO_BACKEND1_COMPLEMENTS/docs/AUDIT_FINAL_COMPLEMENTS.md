# MATIGO — Audit final et compléments Backend 1

**Version du paquet :** 1.0.0  
**Date :** 27 décembre 2026  
**Référence Backend 1 :** `MATIGO_BACKEND_FINAL_V1_1_HARDENED.zip`  
**Référence Backend 2 :** `MATIGO_BACKEND_BUSINESS_MODULES_V1.zip`  
**Référence données :** `MATIGO_MPD_FINAL_POSTGRESQL.sql`

## 1. Décision d'architecture

Le Backend 2 reste strictement inchangé. Les compléments sont apportés exclusivement dans le Backend 1, sous forme de services, contrôleurs, migration additive, seeder de permissions et fichiers d'intégration.

Architecture maintenue : un monolithe modulaire Laravel, une API versionnée `/api/v1`, un PostgreSQL partagé, utilisé par les interfaces Web et Flutter.

## 2. Constats vérifiés

### 2.1 Inventaire physique

Le Backend 2 enregistre des relevés unitaires dans `MATIGO_INVENTAIRE_BIEN`. Son endpoint de résultats restitue principalement la liste des relevés. La clôture de campagne change le statut de `CAMPAGNE_INVENTAIRE`, mais ne matérialise pas le rapprochement des biens attendus, des biens scannés et des biens non scannés dans `RESULTAT_INVENTAIRE`.

**Complément livré :** migration additive `MATIGO_INVENTAIRE_CIBLE`, snapshot du périmètre au démarrage, rapprochement au moment de la clôture, agrégation par catégorie et état, classification `NON_SCANNÉ` et signalement des relevés hors périmètre. Le rapport expose également les biens créés après le snapshot.

Une campagne déjà en cours sans snapshot ne peut pas être rapprochée rétroactivement de manière fiable. Le nouveau contrôleur bloque explicitement cette clôture complémentaire au lieu de reconstruire artificiellement un périmètre après le début de l'inventaire.

### 2.2 Maintenance

Le MPD prévoit `INCIDENT` et `OPERATION_MAINTENANCE` avec des colonnes de planification, réalisation, coûts estimés et réels. Le Backend 2 expose des ressources génériques, mais pas un cycle applicatif complet de planification, démarrage et clôture.

**Complément livré :** création contrôlée d'une opération à partir d'un incident ou d'un résultat d'inventaire clôturé, prévention des doublons actifs, mise à jour du coût estimé uniquement à l'état planifié, démarrage à partir de la date prévue, enregistrement du coût réel et date de réalisation, clôture de l'incident associé. Les routes génériques de création et de mise à jour des opérations sont substituées dans Backend 1 pour éviter de contourner ce cycle.

États appliqués par ce complément : opération `PLANIFIEE → EN_COURS → TERMINEE`, incident `SIGNALE → EN_COURS → RESOLU`. Ces libellés doivent être confirmés par les responsables métier avant mise en production ; le MPD n'impose pas une nomenclature complète par contrainte SQL.

### 2.3 Référentiels

Le catalogue générique Backend 2 expose fournisseurs, catégories, articles, biens, incidents, campagnes et opérations, mais pas d'API dédiée pour `SERVICE` et `ORGANISME`.

**Complément livré :** consultation, création et mise à jour contrôlées de ces deux référentiels, avec liste blanche de colonnes, pagination, recherche, validation, permissions dédiées et journalisation.

### 2.4 Consultation des prêts

Dans `LoanController::index()` du Backend 2, la variable `$this->permissions` est utilisée alors qu'aucune propriété de ce nom n'est déclarée ni injectée dans ce contrôleur. La méthode risque donc une erreur à l'exécution après le contrôle d'accès initial.

**Complément livré :** route de substitution `GET /prets` vers un contrôleur du Backend 1 qui injecte explicitement `PermissionChecker`, applique le contrôle `loan.read` / `loan.manage` et limite par défaut les résultats aux prêts du demandeur sauf permission `loan.read.all`. Le fichier Backend 2 n'est pas modifié.

La méthode `show()` du contrôleur Backend 2 utilise, elle, un checker local ; elle n'est donc pas remplacée par ce correctif.

### 2.5 Réceptions partielles

Le trigger MPD `trg_matigo_ligne_reception` verrouille la ligne de commande et vérifie que le cumul des quantités réceptionnées ne dépasse pas la quantité commandée. `ReceivingService` crée des réceptions et des lignes ; le déclencheur PostgreSQL demeure le contrôle final en concurrence.

**Décision :** aucun nouveau moteur de réception partielle n'est ajouté. Le contrat existant est conservé et devra être testé sur PostgreSQL.

### 2.6 Outbox et notifications

Le Backend 1 crée `MATIGO_OUTBOX`, mais ne fournit pas dans la version source un processeur complet des événements. Les notifications des nouveaux processus peuvent sinon être perdues en cas d'échec du traitement secondaire.

**Complément livré :** publication d'événements de notification, traitement transactionnel de la notification interne et du marquage `TRAITE`, reprise avec temporisation exponentielle, état terminal `ECHEC`, commande Artisan et planification chaque minute.

Le premier type d'événement pris en charge est `MATIGO.NOTIFICATION.REQUESTED`. Il est utilisé par les nouveaux processus d'inventaire et de maintenance. Les autres modules Backend 2 ne sont pas réécrits pour publier des événements.

## 3. Nouveaux éléments

| Élément | Rôle |
|---|---|
| `2026_12_27_000004_create_inventory_snapshot.php` | Stocke le périmètre patrimonial figé d'une campagne |
| `InventoryReconciliationService` | Démarrage, rapport et clôture avec agrégats |
| `InventoryReconciliationController` | Expose les opérations d'inventaire complémentaire |
| `MaintenanceState` | Centralise les états applicatifs de maintenance |
| `MaintenanceLifecycleService` | Planifie, ajuste le coût estimé, démarre et clôture les opérations |
| `MaintenanceController` | Expose les incidents et opérations |
| `LoanReadController` | Corrige la consultation globale des prêts |
| `ReferenceDataController` | Administre SERVICE et ORGANISME |
| `OutboxPublisher` / `OutboxDispatcher` | Publication et traitement des notifications différées |
| `MatigoComplementPermissionSeeder` | Ajoute referential.read et referential.manage sans accorder de droits |

## 4. Contrats de routes complémentaires

Toutes les routes ci-dessous sont chargées dans le groupe authentifié `/api/v1`.

- `GET /prets` — route corrigée ; remplace la route homonyme Backend 2.
- `POST /campagnes-inventaire/{id}/demarrer` — crée le snapshot puis démarre la campagne ; remplace la route Backend 2.
- `POST /campagnes-inventaire/{id}/cloturer` — calcule les résultats puis clôture ; remplace la route Backend 2.
- `GET /campagnes-inventaire/{id}/rapprochement` — synthèse, biens non scannés et relevés hors périmètre.
- `GET /maintenance/incidents`
- `GET /maintenance/operations`
- `POST /operations-maintenance` — remplace la création générique Backend 2 par la création métier contrôlée.
- `PUT|PATCH /operations-maintenance/{id}` — limite la modification du coût estimé aux opérations planifiées.
- `POST /maintenance/operations` — alias fonctionnel de création contrôlée.
- `POST /maintenance/operations/{id}/demarrer`
- `POST /maintenance/operations/{id}/terminer`
- `GET|POST /referentiels/services`
- `GET|PUT|PATCH /referentiels/services/{id}`
- `GET|POST /referentiels/organismes`
- `GET|PUT|PATCH /referentiels/organismes/{id}`

Les opérations mutatives sont protégées par le middleware d'idempotence, à l'exception des opérations de lecture.

## 5. Permissions nouvelles

Le seeder ajoute uniquement :

- `referential.read`
- `referential.manage`

Il ne distribue pas de droits aux rôles. Les permissions métier déjà fournies par les seeders Backend 1 et Backend 2 ne sont pas dupliquées. La matrice d'habilitation doit être approuvée avant attribution.

## 6. Limites et validations restantes

Les contrôles suivants ont été réalisés :

- intégrité des deux ZIP sources et contrôle SHA-256 du MPD ;
- comparaison des structures métier ciblées avec les tables/colonnes du MPD ;
- inspection des routes Backend 2 remplacées ou conservées ;
- validation syntaxique PHP de **98 fichiers** : 53 fichiers Backend 1 source, 30 fichiers Backend 2 source et 15 fichiers complémentaires ;
- contrôle des empreintes : le ZIP Backend 2 livré comme référence conserve exactement le SHA-256 `44b2d429661de9160414cb7a7c40ea3c3df3e29eeeabaeacc60489cc05d51661` ;
- test autonome en PHP des transitions de l'objet `MaintenanceState`.

Les contrôles suivants ne sont pas revendiqués comme exécutés :

- résolution Composer/Laravel et `artisan route:list` après intégration ;
- exécution PHPUnit, car Composer et PHPUnit ne sont pas disponibles dans l'environnement d'audit ;
- requêtes, migrations et triggers PostgreSQL, car le pilote `pdo_pgsql` et un serveur PostgreSQL de test ne sont pas disponibles ;
- tests de concurrence réels sur inventaire, maintenance et Outbox ;
- validation institutionnelle des états de maintenance et de la matrice d'habilitation.

**Verdict :** lot de développement complémentaire prêt pour revue et intégration contrôlée. Le Backend 2 n’a été ni modifié ni repackagé dans ce lot ; il demeure une dépendance distincte. Le lot n’est pas certifié prêt pour production avant les portes de validation ci-dessus.
