# MATIGO — Matrice définitive des rôles et permissions (RBAC)

**Version :** 1.0.0  
**Date :** 27 décembre 2026  
**Périmètre :** Backend 1 V1.1 + Backend 2 V1 + MPD PostgreSQL final  
**Règle de conservation :** Backend 2 demeure figé. Les corrections et compléments d'autorisation seront réalisés dans Backend 1.

---

## 1. Décision d'architecture RBAC

MATIGO utilise un modèle **RBAC (Role-Based Access Control)** avec contrôle d'état du compte et des permissions :

1. Chaque utilisateur possède un rôle principal via `UTILISATEUR.id_role`.
2. Les permissions sont attribuées au rôle dans `MATIGO_ROLE_PERMISSION`.
3. Une permission n'est effective que si le compte est `ACTIF` et si la permission correspondante est elle-même `actif = true`.
4. Les règles de propriété et de périmètre des données restent obligatoires : une permission de consultation personnelle ne doit jamais devenir une consultation globale.
5. Les décisions de workflow sont contrôlées par la permission inscrite sur l'étape, pas uniquement par le nom du rôle.

**Important :** le MPD ne prévoit qu'un seul `id_role` par utilisateur. La matrice retient donc un rôle principal par compte. Si une personne cumule plusieurs fonctions, on lui attribuera un rôle composite explicitement défini, plutôt que de lui donner des privilèges implicites.

### Légende

- **✓** : permission attribuée au rôle.
- **Pers.** : accès limité aux données de l'utilisateur connecté ; le contrôleur doit appliquer ce périmètre.
- **Global** : accès transversal aux enregistrements du domaine.
- **—** : permission non attribuée.
- **À créer** : code complémentaire qui n'est pas encore présent dans les seeders actuels et doit être ajouté dans Backend 1.
- **À protéger** : permission déjà présente, mais son périmètre d'action doit être affiné par un contrôle complémentaire de Backend 1.

Abréviations des rôles :

| Code | Rôle MATIGO |
|---|---|
| AT | Administrateur technique (développeur / maintenancier) |
| RR | Représentant résident |
| DAF | Directeur administratif et financier |
| SD | Sous-directrice comptabilité matières et patrimoine |
| CS | Chef de service comptabilité matières et patrimoine |
| RQ | Requérant |

---

## 2. Principes de séparation des responsabilités

| Domaine | Responsable opérationnel | Contrôle / validation | Limite de séparation |
|---|---|---|---|
| Comptes et habilitations | AT | Contrôle par audit et procédure institutionnelle | AT n'obtient pas automatiquement les droits métier. |
| Demandes de matériel | RQ | CS → SD → DAF → RR, selon le circuit validé | Le demandeur ne valide jamais son propre circuit. |
| Référentiels métiers | CS pour la saisie courante ; SD propriétaire fonctionnel | SD | Les modifications sont auditées. |
| Approvisionnement et commandes | CS / SD | DAF pour le contrôle financier ; RR selon seuils approuvés | Le backend actuel ne possède pas encore de workflow de validation des commandes. |
| Réceptions | CS pour l'enregistrement | SD pour la validation | Le code actuel réutilise `receiving.manage` pour enregistrer et valider ; un garde-fou distinct est nécessaire. |
| Stock | CS pour les mouvements ordinaires | SD pour les ajustements | Un ajustement sensible doit être justifié et audité ; une double validation reste à ajouter si l'IAI l'exige. |
| Patrimoine et affectations | CS | SD | Les requérants ne doivent pas obtenir un accès global à tous les biens. |
| Inventaire physique | CS pour les relevés | SD pour la clôture et le résultat | Le code actuel utilise `inventory.manage` pour plusieurs actions ; les actions doivent être différenciées par Backend 1. |
| Maintenance | CS pour le suivi | SD ; DAF pour le contrôle financier | Le signalement par un requérant nécessite un endpoint limité dédié. |
| Prêts | CS / SD | SD | Les requérants ne peuvent pas créer directement un prêt au nom de l'institution. |
| Audit | Lecture par RR, DAF et SD | Journal append-only | Aucune permission de modification/suppression d'audit n'est prévue. |

Le circuit **CS → SD → DAF → RR** constitue une proposition de référence pour les demandes nécessitant les quatre visas. Les seuils financiers, les catégories de demandes concernées, les délégations et les cas de dispense doivent être validés par l'IAI-Cameroun avant activation. Le code actuel ne doit pas être considéré comme appliquant automatiquement ces seuils.

---

## 3. Matrice des permissions existantes

### 3.1 Administration, sécurité et gouvernance

| Permission | AT | RR | DAF | SD | CS | RQ | Portée / règle |
|---|:---:|:---:|:---:|:---:|:---:|:---:|---|
| `user.manage` | ✓ | — | — | — | — | — | Administrer les comptes, sans pouvoir modifier son propre statut. |
| `role.manage` | ✓ | — | — | — | — | — | Administrer les rôles et leurs permissions ; contrôle renforcé requis. |
| `workflow.manage` | — | — | — | ✓ | — | — | Configurer les circuits métier après validation institutionnelle. |
| `workflow.read.all` | — | ✓ | ✓ | ✓ | ✓ | — | Consulter tous les circuits et leur historique. |
| `audit.read` | — | ✓ | ✓ | ✓ | — | — | Consulter les journaux d'audit. |
| `communication.use` | — | ✓ | ✓ | ✓ | ✓ | ✓ | Utiliser la messagerie interne ; les messages restent soumis aux règles de participation. |

### 3.2 Référentiels, stocks et patrimoine

| Permission | AT | RR | DAF | SD | CS | RQ | Portée / règle |
|---|:---:|:---:|:---:|:---:|:---:|:---:|---|
| `supplier.read` | — | ✓ | ✓ | ✓ | ✓ | — | Consulter les fournisseurs. |
| `supplier.manage` | — | — | — | ✓ | — | — | Gérer le référentiel fournisseur ; propriétaire fonctionnel SD. |
| `inventory.read` | — | ✓ | ✓ | ✓ | ✓ | ✓ | Consulter catégories/articles et ses propres campagnes, selon les contrôles de ressource. |
| `inventory.read.all` | — | ✓ | ✓ | ✓ | ✓ | — | Consulter toutes les campagnes d'inventaire. |
| `inventory.manage` | — | — | — | ✓ | ✓ | — | Gestion actuelle des articles, catégories et opérations d'inventaire ; voir les garde-fous §5. |
| `stock.read` | — | ✓ | ✓ | ✓ | ✓ | — | Consulter les stocks et mouvements globaux. |
| `stock.entry` | — | — | — | ✓ | ✓ | — | Enregistrer les entrées de stock autorisées. |
| `stock.exit` | — | — | — | ✓ | ✓ | — | Enregistrer les sorties de stock autorisées. |
| `stock.adjust` | — | — | — | ✓ | — | — | Ajustement manuel réservé à SD, avec motif et audit obligatoires. |
| `asset.read` | — | ✓ | ✓ | ✓ | ✓ | — | Consultation globale du patrimoine ; ne pas attribuer aux requérants. |
| `asset.manage` | — | — | — | ✓ | ✓ | — | Créer et mettre à jour les biens patrimoniaux. |
| `asset.assign` | — | — | — | ✓ | ✓ | — | Affecter et restituer les biens. |

### 3.3 Demandes, approvisionnement, commandes et réceptions

| Permission | AT | RR | DAF | SD | CS | RQ | Portée / règle |
|---|:---:|:---:|:---:|:---:|:---:|:---:|---|
| `request.create` | — | — | — | — | — | ✓ | Créer une demande personnelle. |
| `request.update` | — | — | — | — | — | ✓ | Modifier uniquement ses demandes en brouillon ou retournées. |
| `request.read` | — | — | — | — | — | ✓ | Consulter uniquement ses propres demandes. |
| `request.submit` | — | — | — | — | — | ✓ | Soumettre uniquement ses propres demandes. |
| `request.read.all` | — | ✓ | ✓ | ✓ | ✓ | — | Consultation transversale des demandes. |
| `request.update.any` | — | — | — | — | — | — | Non attribuée : évite la modification de demandes d'autrui par délégation non contrôlée. |
| `request.submit.any` | — | — | — | — | — | — | Non attribuée : la soumission doit rester une action du demandeur. |
| `request.approve` | — | — | — | — | — | — | Permission historique ; non utilisée directement par le workflow métier actuel. |
| `request.reject` | — | — | — | — | — | — | Permission historique ; non utilisée directement par le workflow métier actuel. |
| `procurement.read` | — | ✓ | ✓ | ✓ | ✓ | — | Consulter les approvisionnements. |
| `procurement.manage` | — | — | — | ✓ | ✓ | — | Créer et gérer les approvisionnements. |
| `order.read` | — | ✓ | ✓ | ✓ | ✓ | — | Consulter les commandes. |
| `order.manage` | — | — | — | ✓ | ✓ | — | Créer et gérer les commandes ; contrôle financier distinct à ajouter. |
| `receiving.read` | — | ✓ | ✓ | ✓ | ✓ | — | Consulter les réceptions. |
| `receiving.manage` | — | — | — | ✓ | ✓ | — | Droit technique actuel d'enregistrer et de valider une réception ; une permission supplémentaire doit limiter la validation à SD. |

### 3.4 Maintenance, prêts et documents

| Permission | AT | RR | DAF | SD | CS | RQ | Portée / règle |
|---|:---:|:---:|:---:|:---:|:---:|:---:|---|
| `maintenance.read` | — | — | — | ✓ | ✓ | ✓ | Consulter ses incidents et opérations ; le requérant est limité à ses propres enregistrements. |
| `maintenance.read.all` | — | ✓ | ✓ | ✓ | ✓ | — | Consulter tous les incidents et opérations. |
| `maintenance.manage` | — | — | — | ✓ | ✓ | — | Gérer les incidents et maintenances via les routes actuelles ; pas pour le simple signalement requérant. |
| `loan.read` | — | ✓ | ✓ | ✓ | ✓ | ✓ | Consulter ses propres prêts / enregistrements liés à son compte. |
| `loan.read.all` | — | ✓ | ✓ | ✓ | ✓ | — | Consulter tous les prêts. |
| `loan.manage` | — | — | — | ✓ | ✓ | — | Créer et gérer les prêts / restitutions. |
| `document.manage` | — | — | — | ✓ | ✓ | — | Déposer des documents pour les entités prévues. |
| `document.read.all` | — | ✓ | ✓ | ✓ | — | — | Télécharger tout document ; les autres rôles ne téléchargent que leurs propres dépôts. |

---

## 4. Permissions complémentaires à créer dans Backend 1

Ces permissions ne doivent pas être présentées comme déjà actives. Elles constituent la cible d'extension RBAC de Backend 1. Backend 2 reste inchangé.

| Nouveau code | AT | RR | DAF | SD | CS | RQ | Usage attendu |
|---|:---:|:---:|:---:|:---:|:---:|:---:|---|
| `workflow.demande.validation_service` | — | — | — | — | ✓ | — | Visa opérationnel initial du CS. |
| `workflow.demande.validation_patrimoine` | — | — | — | ✓ | — | — | Visa patrimonial de SD. |
| `workflow.demande.validation_financiere` | — | — | ✓ | — | — | — | Visa financier DAF. |
| `workflow.demande.validation_direction` | — | ✓ | — | — | — | — | Décision finale RR lorsque le circuit l'exige. |
| `receiving.record` | — | — | — | — | ✓ | — | Enregistrer une réception sans pouvoir la valider. |
| `receiving.validate` | — | — | — | ✓ | — | — | Valider une réception enregistrée par un autre agent. |
| `inventory.scan.record` | — | — | — | — | ✓ | — | Enregistrer les relevés physiques. |
| `inventory.campaign.close` | — | — | — | ✓ | — | — | Clôturer une campagne et figer les résultats. |
| `maintenance.report` | — | — | — | ✓ | ✓ | ✓ | Signaler un incident, sans donner le droit de gérer les maintenances. |
| `asset.read.own` | — | — | — | — | — | ✓ | Consulter uniquement les biens affectés au requérant. |
| `document.upload.own.request` | — | — | — | — | — | ✓ | Joindre un document uniquement à une demande dont le requérant est propriétaire. |
| `profile.update.self` | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | Modifier uniquement les champs non sensibles de son propre profil. |

Les nouveaux droits `receiving.*`, `inventory.*` et `maintenance.report` doivent être vérifiés par des contrôleurs ou middlewares propres à Backend 1. Il ne suffit pas d'insérer leurs lignes dans `MATIGO_PERMISSION` : les routes doivent réellement les exiger.

Pour `asset.read.own`, `document.upload.own.request` et `profile.update.self`, un endpoint Backend 1 limité est nécessaire, car les routes existantes n'offrent pas ces périmètres précis.

---

## 5. Garde-fous techniques obligatoires

### 5.1 Réception : enregistrer ≠ valider

Le Backend 2 utilise actuellement `receiving.manage` pour l'enregistrement (`POST /receptions`) et pour la validation (`POST /receptions/{id}/valider`). Il faut conserver ce droit de base pour la compatibilité, puis ajouter un contrôle Backend 1 par action :

- `POST /receptions` : `receiving.record` ;
- `POST /receptions/{id}/valider` : `receiving.validate`.

Ainsi, CS peut enregistrer ; SD peut valider. La validation doit aussi vérifier que l'agent validateur n'est pas l'auteur de l'enregistrement.

### 5.2 Inventaire : relever ≠ clôturer

`inventory.manage` est actuellement partagé entre le démarrage, le relevé et la clôture d'une campagne. Backend 1 doit ajouter les contrôles spécifiques :

- relevé unitaire : `inventory.scan.record` ;
- démarrage / clôture : réservé à SD, avec `inventory.campaign.close` pour la clôture ;
- clôture interdite si des relevés sont incohérents ou si des anomalies obligatoires ne sont pas traitées.

### 5.3 Signalement d'incident

Le catalogue actuel protège la création et la modification des incidents par `maintenance.manage`. Ce droit est trop large pour un requérant. Backend 1 doit fournir une route de signalement dédiée qui :

- fixe `id_user` à l'utilisateur authentifié côté serveur ;
- n'accepte que la nature, la description, l'urgence et le bien concerné ;
- interdit au requérant de choisir ou modifier le statut, la date de résolution, l'auteur ou les coûts ;
- exige `maintenance.report` et journalise l'opération.

### 5.4 Documents attachés aux demandes

Ne pas attribuer `document.manage` aux requérants : cette permission permet actuellement de déposer des documents pour plusieurs types d'entités, pas uniquement leurs demandes. L'upload limité doit vérifier la propriété de la demande avant d'enregistrer le fichier.

### 5.5 Validation des commandes et seuils financiers

Le Backend 2 permet actuellement de créer des commandes avec `order.manage`, sans circuit d'approbation financière dédié. Avant utilisation réelle, Backend 1 doit empêcher tout engagement de commande au-delà des délégations validées par l'IAI. Les seuils et le visa requis doivent être fournis par l'institution ; aucun montant arbitraire n'est fixé ici.

### 5.6 Administration des habilitations

`role.manage` permet de synchroniser la liste complète des permissions d'un rôle. Ce droit est réservé à AT, mais son usage doit être encadré :

- journaliser chaque changement ;
- interdire l'auto-élévation et la modification de son propre rôle ;
- exiger une validation institutionnelle documentée avant toute attribution de privilèges sensibles ;
- vérifier périodiquement les rôles et les permissions inactives.

### 5.7 Correction de consultation des prêts

L'autorisation de lecture `loan.read` ou `loan.read.all` ne suffit pas à rendre les routes de consultation fiables si le contrôleur de prêt conserve la dépendance non injectée identifiée lors de l'audit. Le correctif de compatibilité du lot Backend 1 doit être présent et devra être vérifié par test HTTP avant activation.

---

## 6. Règles d'accès aux données

1. **Refus par défaut** : absence de permission = accès refusé (HTTP 403).
2. **Compte inactif** : tout compte autre que `ACTIF` est refusé, même si son rôle possède la permission.
3. **Permission inactive** : une permission `actif = false` ne produit aucun droit.
4. **Propriété** : `request.read`, `loan.read`, `maintenance.read` et les ressources avec propriétaire sont limitées à l'utilisateur courant ; les variantes `.all` ouvrent le périmètre global.
5. **Pas d'accès global implicite** : ne pas accorder `asset.read`, `stock.read`, `document.read.all` ou `*.read.all` aux requérants.
6. **Aucune confiance dans le frontend** : les boutons masqués ne remplacent jamais les contrôles API côté serveur.
7. **Pas de rôle administrateur métier universel** : AT administre le système mais n'obtient pas automatiquement les droits de validation, de stock, de réception ou de patrimoine.
8. **Traçabilité** : toute attribution ou révocation de permission et toute opération sensible sont auditées.

---

## 7. Scénarios de tests d'autorisation à exiger

| ID | Scénario | Résultat attendu |
|---|---|---|
| RBAC-001 | Requérant consulte sa propre demande | 200 ; seules ses demandes sont visibles. |
| RBAC-002 | Requérant tente de consulter la demande d'un autre utilisateur | 404 ou 403 ; aucune donnée divulguée. |
| RBAC-003 | Requérant soumet la demande d'un autre utilisateur | 403. |
| RBAC-004 | Demandeur tente de valider son propre workflow | 403. |
| RBAC-005 | CS tente l'étape de validation financière DAF | 403. |
| RBAC-006 | DAF traite l'étape financière | Autorisé si l'étape exige `workflow.demande.validation_financiere`. |
| RBAC-007 | RR traite l'étape de décision finale | Autorisé si l'étape exige `workflow.demande.validation_direction`. |
| RBAC-008 | Même acteur tente de traiter deux étapes d'un même circuit | 403, conformément à la règle anti-cumul actuelle. |
| RBAC-009 | CS enregistre une réception | Autorisé avec `receiving.record` et le droit de compatibilité requis. |
| RBAC-010 | CS tente de valider sa propre réception | 403. |
| RBAC-011 | SD valide une réception enregistrée par CS | Autorisé et audité. |
| RBAC-012 | CS réalise des relevés d'inventaire | Autorisé avec `inventory.scan.record`. |
| RBAC-013 | CS tente de clôturer la campagne | 403. |
| RBAC-014 | SD clôture une campagne cohérente | Autorisé ; résultats figés et historisés. |
| RBAC-015 | Requérant signale un incident | Autorisé via la route dédiée ; auteur fixé côté serveur. |
| RBAC-016 | Requérant modifie le statut ou le coût d'une maintenance | 403 ou 422 ; aucune modification. |
| RBAC-017 | Requérant joint un fichier à sa propre demande | Autorisé uniquement via l'upload restreint. |
| RBAC-018 | Requérant joint un fichier à la demande d'un tiers | 403. |
| RBAC-019 | Administrateur technique tente une sortie de stock | 403 en l'absence de permission métier. |
| RBAC-020 | Compte suspendu réutilise un token Sanctum actif | 403 ; le compte inactif est bloqué. |
| RBAC-021 | Permission désactivée mais toujours liée au rôle | 403. |
| RBAC-022 | AT essaie de modifier les permissions de son propre rôle | 403. |
| RBAC-023 | Un rôle non autorisé consulte le journal d'audit | 403. |
| RBAC-024 | Un requérant consulte tous les biens patrimoniaux | 403 ; seul `asset.read.own` est permis via l'endpoint dédié. |
| RBAC-025 | Un utilisateur sans permission appelle directement l'API, sans passer par le frontend | 403. |

---

## 8. Points à valider formellement par l'IAI-Cameroun

Les points suivants sont des décisions de gouvernance et ne doivent pas être inventés par l'équipe de développement :

1. Confirmation des intitulés officiels des six rôles et du titulaire de chaque rôle.
2. Validation du circuit de demande (CS, SD, DAF, RR) et des variantes éventuelles.
3. Seuils financiers et délégations de signature pour approvisionnements et commandes.
4. Responsable de validation des réceptions, y compris les cas d'absence ou de délégation.
5. Qui peut autoriser un ajustement de stock et si une double validation est obligatoire.
6. Qui peut consulter les documents financiers et les journaux d'audit.
7. Politique de signalement et de suivi des incidents par les agents hors service Comptabilité-Matières.
8. Gestion des remplacements temporaires et des cumuls de fonctions.

---

## 9. État de validation et décision

**État :** matrice cible définie à partir des permissions trouvées dans les seeders Backend 1 et Backend 2, des contrôles réellement observés dans les services/contrôleurs et des six acteurs métier retenus pour MATIGO.

**Non réalisé à ce stade :** aucune attribution de rôle n'a été insérée dans PostgreSQL ; aucun seeder n'a été exécuté ; les permissions marquées « À créer » ne sont pas encore actives ; les tests HTTP n'ont pas été joués.

**Décision recommandée :** valider cette matrice fonctionnellement, puis développer dans Backend 1 le seeder RBAC idempotent, les garde-fous granulaires et les tests d'autorisation. Le ZIP Backend 2 ne sera ni modifié ni reconstruit.
