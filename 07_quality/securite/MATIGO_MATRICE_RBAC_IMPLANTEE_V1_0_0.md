# Matrice RBAC implémentée MATIGO — V1.0.0

- Rôles : 6
- Permissions : 56
- Associations rôle-permission initiales : 124

| Permission | Administrateur technique | Représentant résident | Directeur administratif et financier | Sous-directrice comptabilité matières et patrimoine | Chef de service comptabilité matières et patrimoine | Requérant |
|---|---|---|---|---|---|---|
| **user.manage** — Administrer les comptes utilisateurs | ✓ | — | — | — | — | — |
| **role.manage** — Administrer les rôles et leurs habilitations | ✓ | — | — | — | — | — |
| **profile.update.self** — Modifier son profil non sensible | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| **workflow.manage** — Configurer les circuits de validation | — | — | — | ✓ | — | — |
| **workflow.read.all** — Consulter les circuits et historiques globaux | — | ✓ | ✓ | ✓ | ✓ | — |
| **workflow.demande.validation_service** — Valider une demande au niveau du service | — | — | — | — | ✓ | — |
| **workflow.demande.validation_patrimoine** — Valider une demande au niveau du patrimoine | — | — | — | ✓ | — | — |
| **workflow.demande.validation_financiere** — Valider une demande au niveau financier | — | — | ✓ | — | — | — |
| **workflow.demande.validation_direction** — Prendre la décision de direction sur une demande | — | ✓ | — | — | — | — |
| **audit.read** — Consulter le journal d’audit | — | ✓ | ✓ | ✓ | — | — |
| **communication.use** — Utiliser la messagerie interne | — | ✓ | ✓ | ✓ | ✓ | ✓ |
| **supplier.read** — Consulter les fournisseurs | — | ✓ | ✓ | ✓ | ✓ | — |
| **supplier.manage** — Créer et modifier les fournisseurs | — | — | — | ✓ | — | — |
| **referential.read** — Consulter les référentiels services et organismes | — | ✓ | ✓ | ✓ | ✓ | — |
| **referential.manage** — Administrer les référentiels services et organismes | — | — | — | ✓ | — | — |
| **inventory.read** — Consulter le catalogue et les données d’inventaire autorisées | — | ✓ | ✓ | ✓ | ✓ | ✓ |
| **inventory.read.all** — Consulter toutes les campagnes et données d’inventaire | — | ✓ | ✓ | ✓ | ✓ | — |
| **inventory.manage** — Gérer les articles, catégories et campagnes | — | — | — | ✓ | ✓ | — |
| **inventory.scan.record** — Enregistrer les relevés physiques d’inventaire | — | — | — | — | ✓ | — |
| **inventory.campaign.close** — Clôturer une campagne d’inventaire | — | — | — | ✓ | — | — |
| **stock.read** — Consulter les stocks et mouvements | — | ✓ | ✓ | ✓ | ✓ | — |
| **stock.entry** — Enregistrer les entrées de stock | — | — | — | ✓ | ✓ | — |
| **stock.exit** — Enregistrer les sorties de stock | — | — | — | ✓ | ✓ | — |
| **stock.adjust** — Effectuer les ajustements de stock | — | — | — | ✓ | — | — |
| **asset.read** — Consulter le patrimoine global | — | ✓ | ✓ | ✓ | ✓ | — |
| **asset.read.own** — Consulter uniquement ses biens affectés | — | — | — | — | — | ✓ |
| **asset.manage** — Créer et modifier les biens patrimoniaux | — | — | — | ✓ | ✓ | — |
| **asset.assign** — Affecter et restituer les biens | — | — | — | ✓ | ✓ | — |
| **maintenance.read** — Consulter ses incidents et opérations | — | — | — | ✓ | ✓ | ✓ |
| **maintenance.read.all** — Consulter tous les incidents et opérations | — | ✓ | ✓ | ✓ | ✓ | — |
| **maintenance.manage** — Gérer les incidents et opérations de maintenance | — | — | — | ✓ | ✓ | — |
| **maintenance.report** — Signaler un incident sans administrer la maintenance | — | — | — | ✓ | ✓ | ✓ |
| **procurement.read** — Consulter les approvisionnements | — | ✓ | ✓ | ✓ | ✓ | — |
| **procurement.manage** — Gérer les approvisionnements | — | — | — | ✓ | ✓ | — |
| **order.read** — Consulter les commandes | — | ✓ | ✓ | ✓ | ✓ | — |
| **order.manage** — Créer et gérer les commandes | — | — | — | ✓ | ✓ | — |
| **receiving.read** — Consulter les réceptions | — | ✓ | ✓ | ✓ | ✓ | — |
| **receiving.manage** — Droit métier de compatibilité pour les réceptions | — | — | — | ✓ | ✓ | — |
| **receiving.record** — Enregistrer une réception | — | — | — | — | ✓ | — |
| **receiving.validate** — Valider une réception | — | — | — | ✓ | — | — |
| **request.create** — Créer une demande personnelle | — | — | — | — | — | ✓ |
| **request.update** — Modifier sa demande en brouillon ou retournée | — | — | — | — | — | ✓ |
| **request.read** — Consulter ses propres demandes | — | — | — | — | — | ✓ |
| **request.read.all** — Consulter toutes les demandes | — | ✓ | ✓ | ✓ | ✓ | — |
| **request.submit** — Soumettre sa propre demande | — | — | — | — | — | ✓ |
| **request.update.any** — Modifier une demande appartenant à un tiers | — | — | — | — | — | — |
| **request.submit.any** — Soumettre une demande appartenant à un tiers | — | — | — | — | — | — |
| **request.approve** — Permission historique de validation de demande | — | — | — | — | — | — |
| **request.reject** — Permission historique de rejet de demande | — | — | — | — | — | — |
| **loan.read** — Consulter ses prêts autorisés | — | ✓ | ✓ | ✓ | ✓ | — |
| **loan.read.all** — Consulter tous les prêts | — | ✓ | ✓ | ✓ | ✓ | — |
| **loan.manage** — Créer et gérer les prêts et restitutions | — | — | — | ✓ | ✓ | — |
| **document.manage** — Déposer des documents pour les entités autorisées | — | — | — | ✓ | ✓ | — |
| **document.read.all** — Consulter et télécharger tous les documents | — | ✓ | ✓ | ✓ | ✓ | — |
| **document.upload.own.request** — Joindre un document à sa propre demande | — | — | — | — | — | ✓ |
| **document.read.own.request** — Consulter les documents de ses propres demandes | — | — | — | — | — | ✓ |

## Décisions et réserves

- Le rôle Administrateur technique ne reçoit aucun droit métier par défaut.
- Le rôle Requérant est limité à ses propres demandes, signalements, biens affectés et documents de ses demandes.
- `loan.read` n’est pas attribué au Requérant car `PRET.id_user` représente actuellement le créateur du prêt, pas nécessairement le bénéficiaire.
- Les circuits de workflow et seuils financiers doivent être validés par l’IAI-Cameroun avant activation.
- Le seeder ajoute les associations initiales mais ne modifie aucun `UTILISATEUR.id_role`.