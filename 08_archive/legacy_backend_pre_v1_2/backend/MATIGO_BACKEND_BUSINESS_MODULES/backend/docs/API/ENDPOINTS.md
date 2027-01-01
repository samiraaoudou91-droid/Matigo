# Contrat des routes métier `/api/v1`

Les quantités et prix décimaux des commandes/réceptions doivent être envoyés sous forme de chaînes (`"12.50"`) pour préserver la précision. Les fichiers documentaires acceptés sont PDF, JPEG et PNG.

Toutes les routes ci-dessous sont destinées à être incluses dans le groupe `auth:sanctum`, `active.user`, `throttle:matigo-api` du Backend 1. Les écritures JSON utilisent un en-tête `Idempotency-Key` de 16 à 100 caractères, sauf les transferts de fichiers.

| Méthode | Route | Fonction |
|---|---|---|
| GET/POST | `/categories` | Lire/créer une catégorie |
| GET/POST/PATCH | `/articles` | Lire/créer/modifier un article ; `stock_initial` exclu |
| GET/POST/PATCH | `/fournisseurs` | Gestion des fournisseurs |
| GET/POST/PATCH | `/biens` | Gestion des biens patrimoniaux |
| GET/POST/PATCH | `/incidents` | Gestion des incidents |
| GET/POST/PATCH | `/campagnes-inventaire` | Gestion des campagnes |
| GET/POST/PATCH | `/operations-maintenance` | Gestion des opérations |
| GET/POST/PATCH | `/demandes` | Demandes et corrections autorisées |
| POST | `/demandes/{id}/soumettre` | Démarrer le workflow de validation |
| GET | `/workflows/en-attente` | Circuits nécessitant une étape accessible |
| POST | `/workflows/{id}/actions` | Approuver, rejeter ou retourner |
| GET | `/workflows/{id}/historique` | Historique du circuit |
| GET/POST | `/administration/workflows` | Lister/créer les définitions |
| GET | `/administration/workflows/{id}` | Consulter les étapes |
| POST | `/administration/workflows/{id}/etapes` | Ajouter une étape inactive |
| POST | `/administration/workflows/{id}/activer` | Vérifier puis activer une version |
| GET/POST | `/approvisionnements` | Consulter/créer un approvisionnement |
| GET/POST | `/commandes` | Consulter/créer une commande et ses lignes |
| GET | `/commandes/{id}` | Détail de commande |
| GET/POST | `/receptions` | Consulter/créer une réception partielle |
| GET | `/receptions/{id}` | Détail de réception |
| POST | `/receptions/{id}/valider` | Valider une réception |
| GET | `/stocks` | Solde courant calculé depuis le journal |
| GET | `/stocks/mouvements` | Historique des mouvements |
| POST | `/stocks/mouvements` | Enregistrer un mouvement via le service sécurisé du socle |
| GET | `/affectations` | Consulter les affectations |
| POST | `/biens/{assetId}/affectations` | Affecter un bien |
| POST | `/affectations/{assignmentId}/restituer` | Clôturer une affectation |
| GET | `/biens/{assetId}/historique` | Historique des mouvements patrimoniaux |
| POST | `/campagnes-inventaire/{campaignId}/demarrer` | Démarrer une campagne |
| POST | `/campagnes-inventaire/{campaignId}/releves` | Enregistrer un relevé unitaire idempotent |
| GET | `/campagnes-inventaire/{campaignId}/resultats` | Consulter les relevés |
| POST | `/campagnes-inventaire/{campaignId}/cloturer` | Clôturer la campagne |
| GET/POST | `/prets` | Consulter/créer des prêts |
| POST | `/lignes-prets/{lineId}/restituer` | Enregistrer une restitution |
| GET/POST | `/documents` | Lister/déposer un document privé |
| GET | `/documents/{id}/telecharger` | Télécharger un document autorisé |
| GET/POST | `/conversations` | Lister/créer des conversations |
| GET/POST | `/conversations/{id}/messages` | Lire/envoyer des messages |
| GET | `/notifications` | Notifications personnelles |
| POST | `/notifications/{id}/lire` | Marquer comme lue |
| GET/POST/PATCH | `/administration/utilisateurs` | Administration des utilisateurs |
| GET | `/administration/roles` | Rôles et permissions disponibles |
| PUT | `/administration/roles/{roleId}/permissions` | Remplacer les permissions d'un rôle non personnel |
| GET | `/audit` | Consulter le journal d'audit |

## Format de réponse

Succès : `{"success":true,"data":...}`. Les listes ajoutent `meta.current_page`, `meta.last_page`, `meta.total`. Les erreurs sont normalisées par le gestionnaire d'exceptions du socle.

## Idempotence

Pour les requêtes POST/PUT/PATCH marquées `matigo.idempotent`, fournir un en-tête unique :

```http
Idempotency-Key: matigo-client-unique-key-0001
```

Une même clé ne peut pas être réutilisée pour un autre utilisateur, une autre route ou un corps différent. Les uploads documentaires ne passent pas par ce middleware.
