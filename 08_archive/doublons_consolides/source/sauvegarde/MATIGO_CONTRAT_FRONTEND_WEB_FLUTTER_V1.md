# Contrat d'intégration MATIGO — Web et Flutter

**Version du contrat :** 1.0.0  
**Préfixe API :** `/api/v1`  
**Socle :** Laravel 12, Sanctum Bearer Token, PostgreSQL 16  
**Langue fonctionnelle :** français  

Ce document décrit les routes effectivement enregistrées, les principaux champs d'entrée contrôlés par les contrôleurs et les règles de sécurité observables dans le code livré. Il constitue la référence d'intégration du frontend. Il ne remplace pas les validations métier du serveur.

## 1. Connexion et cycle de session

| Méthode | Route | Accès | Objet |
|---|---|---|---|
| GET | `/health` | Public | État applicatif et disponibilité de la base |
| POST | `/auth/login` | Public, limitation anti-bruteforce | Créer un jeton Sanctum |
| POST | `/auth/logout` | Authentifié | Révoquer le jeton courant |
| GET | `/auth/me` | Authentifié | Lire l'identité et le rôle courants |
| PATCH | `/auth/profile` | `profile.update.self` | Modifier les champs personnels non sensibles |

### Connexion

`POST /api/v1/auth/login`

```json
{
  "email": "utilisateur@exemple.cm",
  "password": "mot-de-passe-saisi",
  "device_name": "MATIGO Web"
}
```

`device_name` est facultatif. Le succès retourne `data.token`, `data.token_type`, `data.expires_at` et `data.user`. Le frontend doit envoyer le jeton sur les appels authentifiés :

```http
Authorization: Bearer <token>
Accept: application/json
```

Le jeton est révocable par `/auth/logout`. Le serveur refuse les comptes dont le statut n'est pas `ACTIF`. Ne jamais stocker le mot de passe en clair dans le frontend, les journaux ou les messages d'erreur.

`GET /auth/me` retourne `id`, `nom`, `prenom`, `email`, `statut`, `id_role` et `id_service`. `PATCH /auth/profile` accepte uniquement `nom`, `prenom` et `telephone`. Les champs `email`, `mot_de_passe`, `id_role`, `id_service` et `statut` sont explicitement interdits dans cette route.

## 2. Conventions HTTP communes

### Enveloppes

Succès JSON :

```json
{"success": true, "data": {}}
```

Les réponses de listes ajoutent généralement :

```json
{"meta": {"current_page": 1, "last_page": 1, "total": 0}}
```

Certains contrôleurs exposent également `per_page`. Le frontend doit ignorer les propriétés supplémentaires et ne pas supposer que toutes les listes ont exactement les mêmes métadonnées.

Erreur JSON :

```json
{
  "success": false,
  "message": "Message explicatif",
  "errors": {"champ": ["Motif de validation"]},
  "meta": {"request_id": "identifiant-de-requête"}
}
```

| Code HTTP | Signification frontend |
|---|---|
| 400 | En-tête `Idempotency-Key` absent ou mal formé |
| 401 | Jeton absent/invalide, compte indisponible ou identifiants refusés |
| 403 | Permission insuffisante ou règle de séparation des tâches violée |
| 404 | Ressource ou document introuvable/non accessible |
| 409 | Réutilisation incompatible d'une clé d'idempotence ou opération concurrente |
| 415 | Un transfert de fichier a été envoyé sur une route JSON idempotente |
| 422 | Validation des champs ou transition métier refusée |
| 429 | Limitation de débit atteinte |
| 5xx | Erreur serveur ; afficher un message générique et conserver l'identifiant de requête |

### Pagination et filtres

Les listes acceptent généralement `page` et `per_page`. Le serveur borne `per_page` à 100. Selon la ressource, les filtres disponibles sont `q`, `statut`, `id_article`, `entite`, `action`, `id_user` ou `niveau_urgence`. N'envoyer que les filtres documentés dans les sections ci-dessous.

### Idempotence des écritures

Sur les routes qui portent le middleware `matigo.idempotent`, ajouter un en-tête unique par opération logique :

```http
Idempotency-Key: web-commande-2026-00000001
```

Format accepté : 16 à 100 caractères parmi lettres, chiffres, point, underscore, deux-points et tiret. Une même clé ne doit jamais être réutilisée avec un autre utilisateur, une autre route ou un autre contenu. Pour une nouvelle tentative réseau de la même action, réutiliser exactement la même clé et le même corps. Pour une nouvelle action, générer une nouvelle clé.

Les routes de transfert de fichiers, la connexion, le signalement personnel d'incident et la modification du profil ne passent pas par ce middleware. Ne pas leur envoyer une clé en supposant qu'elle sera traitée.

### Nombres décimaux, montants et dates

Pour toutes les quantités et tous les montants traités par `DecimalAmount`, transmettre une **chaîne** avec un point comme séparateur décimal, par exemple `"12.50"`. Un entier JSON est aussi accepté. Ne jamais envoyer un nombre JSON flottant (`12.5`) pour une donnée décimale. La précision métier est limitée à deux décimales et la valeur doit respecter `DECIMAL(15,2)`.

Les coûts de maintenance, seuils d'alerte, quantités et prix unitaires doivent donc être transmis sous forme de chaînes décimales ou d'entiers. Les dates simples utilisent `YYYY-MM-DD`; les horodatages retournés sont des chaînes ISO 8601.

## 3. Catalogue des endpoints effectifs

Toutes les routes de cette section sont sous `/api/v1`. Sauf `/health` et `/auth/login`, elles exigent un jeton Sanctum, un compte actif et la limitation de débit générale.

### 3.1 Profil, patrimoine personnel et signalements

| Méthode | Route | Permission / portée |
|---|---|---|
| GET | `/mes-biens` | `asset.read.own`, biens affectés à l'utilisateur courant |
| POST | `/incidents/signaler` | `maintenance.report`, signalement personnel |
| GET | `/demandes/{id}/documents` | `document.read.own.request`, demande personnelle |
| POST | `/demandes/{id}/documents` | `document.upload.own.request`, demande personnelle, multipart |

Signalement : `nature_incident` (obligatoire, texte, 80 caractères max), `description` (facultatif), `niveau_urgence` (facultatif, 30 caractères max), `id_bien` (facultatif, entier). Si un bien est indiqué, il doit être affecté activement au déclarant.

Ajout d'un document à une demande : corps `multipart/form-data`, champ `fichier`. Seuls les PDF, JPEG et PNG sont autorisés. La taille est plafonnée par `MATIGO_DOCUMENT_MAX_KB` (10 240 Ko par défaut pour ce endpoint). Un fichier déjà présent dans le dépôt est refusé.

### 3.2 Référentiels et catalogue matériel

| Méthode | Route | Fonction / contrôle |
|---|---|---|
| GET, POST | `/categories` | Lire/créer une catégorie |
| GET | `/categories/{id}` | Consulter une catégorie |
| PUT, PATCH | `/categories/{id}` | Modifier nom, description ou type de gestion |
| GET, POST | `/articles` | Lire/créer un article |
| GET | `/articles/{id}` | Consulter un article |
| PUT, PATCH | `/articles/{id}` | Modifier désignation, description, unité ou seuil |
| GET, POST | `/fournisseurs` | Lire/créer un fournisseur |
| GET | `/fournisseurs/{id}` | Consulter un fournisseur |
| PUT, PATCH | `/fournisseurs/{id}` | Modifier les informations fournisseur |
| GET, POST | `/biens` | Lire/créer un bien patrimonial |
| GET | `/biens/{id}` | Consulter un bien |
| PUT, PATCH | `/biens/{id}` | Modifier les champs modifiables du bien |
| GET, POST | `/incidents` | Lire/créer un incident de gestion |
| GET | `/incidents/{id}` | Consulter un incident |
| PUT, PATCH | `/incidents/{id}` | Modifier description ou urgence |
| GET, POST | `/campagnes-inventaire` | Lire/créer une campagne |
| GET | `/campagnes-inventaire/{id}` | Consulter une campagne |
| PUT, PATCH | `/campagnes-inventaire/{id}` | Modifier objectif ou observation |
| GET | `/operations-maintenance` | Lire les opérations (catalogue générique) |
| GET | `/operations-maintenance/{id}` | Consulter une opération |

Champs de création importants :

- **Catégorie** : `nom_categorie`, `type_gestion` (`BIEN_DURABLE` ou `CONSOMMABLE`), `description` facultative.
- **Article** : `reference_article`, `designation`, `unite_mesure`, `id_categorie`; `description` et `seuil_alert` facultatifs. `stock_initial` n'est pas modifiable par ce CRUD.
- **Fournisseur** : `nom_entreprise`; `raison_sociale`, `adresse`, `telephone`, `email` facultatifs.
- **Bien** : `code_inventaire`, `designation`, `id_article`; `marque`, `description`, `modele`, `numero_serie`, `date_acquisition`, `valeur_acquisition`, `etat_actuel`, `code_qr`, `date_mise_service` et `id_ligne_reception` facultatifs selon validation.
- **Incident générique** : `nature_incident`; `description`, `niveau_urgence` et `id_bien` facultatifs. Pour un usager, préférer `/incidents/signaler`, qui vérifie l'affectation du bien.
- **Campagne** : `date_debut`; `objectif` et `observation` facultatifs. Le statut est piloté par le cycle d'inventaire, pas par ce formulaire.

Le CRUD générique n'expose aucune suppression physique. Les clés primaires, les statuts pilotés par workflow et les champs métiers non autorisés sont filtrés ou refusés.

### 3.3 Demandes et workflow

| Méthode | Route | Fonction |
|---|---|---|
| GET, POST | `/demandes` | Lister les demandes autorisées / créer un brouillon |
| GET | `/demandes/{id}` | Détail et lignes |
| PUT, PATCH | `/demandes/{id}` | Corriger un brouillon ou une demande retournée |
| POST | `/demandes/{id}/soumettre` | Démarrer le circuit actif |
| GET | `/workflows/en-attente` | Circuits dont l'étape est accessible à l'acteur |
| POST | `/workflows/{id}/actions` | Approuver, rejeter ou retourner une étape |
| GET | `/workflows/{id}/historique` | Lire l'historique autorisé |
| GET, POST | `/administration/workflows` | Lister/créer des définitions |
| GET | `/administration/workflows/{id}` | Lire une définition et ses étapes |
| POST | `/administration/workflows/{id}/etapes` | Ajouter une étape à une définition inactive |
| POST | `/administration/workflows/{id}/activer` | Vérifier puis activer une définition |

Création/correction de demande :

```json
{
  "motif": "Motif de la demande",
  "priorite": "NORMALE",
  "observation": "Commentaire facultatif",
  "lignes": [
    {
      "id_article": 12,
      "quantite_demandee": "2.00",
      "designation_demandee": "Désignation facultative",
      "description": "Précision facultative"
    }
  ]
}
```

`priorite` accepte `BASSE`, `NORMALE`, `HAUTE` ou `URGENTE`. Une demande comporte de 1 à 100 lignes. Les quantités doivent être positives et respecter la précision décimale. Le service rejette les articles inactifs.

Action de workflow : `decision` obligatoire (`APPROUVER`, `REJETER` ou `RETOUR`), `commentaire` facultatif (5 000 caractères max), `quantites_approuvees` facultatif (tableau de `id_ligne_demande` et `quantite_approuvee`). Les droits sont calculés sur la permission requise par l'étape active. Un demandeur ne peut pas traiter son propre circuit.

Administration d'un workflow : création avec `code`, `libelle`, `type_entite` (`DEMANDE`). Ajout d'étape avec `ordre`, `code_etape`, `libelle`, `permission_requise`, `obligatoire` facultatif. Une définition est créée inactive. L'activation exige au moins une étape, des ordres consécutifs à partir de 1 et des permissions actives.

**Important :** aucun circuit IAI n'est pré-validé dans ce paquet. Une configuration de workflow doit provenir d'une décision institutionnelle explicite. En l'absence de workflow actif, la soumission d'une demande retourne une validation `422`.

### 3.4 Approvisionnement, commandes et réceptions

| Méthode | Route | Fonction |
|---|---|---|
| GET, POST | `/approvisionnements` | Lire/créer un approvisionnement |
| GET, POST | `/commandes` | Lire/créer une commande et ses lignes |
| GET | `/commandes/{id}` | Détail de commande et lignes |
| GET, POST | `/receptions` | Lire/créer une réception partielle |
| GET | `/receptions/{id}` | Détail de réception et lignes |
| POST | `/receptions/{id}/valider` | Valider une réception, séparation des tâches |

Approvisionnement : `date_approv` obligatoire, `id_demande` facultatif (si présent, la demande doit être approuvée), `motif` et `observation` facultatifs.

Commande : `id_fournisseur`, `id_approv`, `lignes` obligatoires. Chaque ligne contient `id_article`, `quantite`, `prix_unitaire`; `designation` est facultative. `date_commande` et `observation` sont facultatifs. Une commande contient de 1 à 200 lignes.

Réception : `id_commande` et `lignes` obligatoires. Chaque ligne fournit `id_ligne_commande`, `quantite_recue`, `quantite_conforme`; `designation` et `observation` sont facultatives. La réception est contrôlée avant validation. Les quantités cumulées reçues ne doivent pas dépasser les quantités commandées. La validation est interdite à l'agent qui a enregistré la réception.

La V1 ne crée pas de réception indépendante d'une commande : la réception est rattachée à une commande et à ses lignes.

### 3.5 Stocks

| Méthode | Route | Fonction |
|---|---|---|
| GET | `/stocks` | Solde calculé depuis le journal des mouvements |
| GET | `/stocks/mouvements` | Historique ; filtre `id_article` facultatif |
| POST | `/stocks/mouvements` | Enregistrer un mouvement contrôlé |

Corps POST :

```json
{
  "type_mouvement": "ENTREE_RECEPTION",
  "id_article": 12,
  "quantite": "4.00",
  "id_ligne_reception": 45,
  "motif": "Réception conforme"
}
```

`type_mouvement` vaut `ENTREE_RECEPTION`, `SORTIE_DEMANDE`, `AJUSTEMENT_POSITIF` ou `AJUSTEMENT_NEGATIF`. Une entrée doit référencer sa ligne de réception ; une sortie doit être cohérente avec une ligne de demande approuvée et servie. Les ajustements exigent les droits correspondants et un motif métier. Les statuts autorisés pour les opérations issues des réceptions/demandes sont configurables par environnement ; aucune valeur institutionnelle n'est présumée.

### 3.6 Patrimoine, affectations et prêts

| Méthode | Route | Fonction |
|---|---|---|
| GET | `/affectations` | Lister les affectations |
| POST | `/biens/{assetId}/affectations` | Affecter un bien |
| POST | `/affectations/{assignmentId}/restituer` | Clôturer une affectation |
| GET | `/biens/{assetId}/historique` | Historique du bien |
| GET, POST | `/prets` | Lire/créer des prêts |
| GET | `/prets/{id}` | Détail du prêt et des biens |
| POST | `/lignes-prets/{lineId}/restituer` | Enregistrer la restitution d'un bien prêté |

Affectation : `id_user` obligatoire, `motif` et `observation` facultatifs. Restitution d'affectation : `motif` et `observation` facultatifs.

Prêt : `date_pret`, `date_retour_prevue`, `id_organisme`, `biens` obligatoires; `motif` et `observation` facultatifs. Chaque élément de `biens` contient `id_bien`, et peut contenir `etat_depart` et `observation`. La date de retour prévue ne peut pas précéder la date du prêt. La restitution d'une ligne exige `etat_retour`; `observation` est facultative.

La portée de lecture des prêts dépend de `loan.read.all`. Sans ce droit, l'utilisateur ne lit que ses propres prêts.

### 3.7 Inventaire physique et rapprochement

| Méthode | Route | Fonction |
|---|---|---|
| POST | `/campagnes-inventaire/{campaignId}/demarrer` | Figer le périmètre par snapshot et démarrer |
| POST | `/campagnes-inventaire/{campaignId}/releves` | Enregistrer un scan/relevé unitaire |
| GET | `/campagnes-inventaire/{campaignId}/resultats` | Lire les relevés |
| GET | `/campagnes-inventaire/{campaignId}/rapprochement` | Consulter le rapprochement de référence |
| POST | `/campagnes-inventaire/{campaignId}/cloturer` | Calculer les agrégats et clôturer |

Relevé : `id_bien`, `etat_constate`, `cle_operation` obligatoires; `localisation_constatee` et `observation` facultatifs. `cle_operation` rend le relevé idempotent au niveau métier. Le démarrage crée un snapshot des biens du périmètre. La clôture utilise ce snapshot et produit les agrégats par catégorie et état. Un rapprochement est refusé si le snapshot est absent.

Les routes de démarrage et de clôture pointent vers le service de rapprochement (snapshot), et non vers l'ancien cycle simplifié. Le frontend ne doit pas calculer les résultats à la place du serveur.

### 3.8 Maintenance

| Méthode | Route | Fonction |
|---|---|---|
| GET | `/maintenance/incidents` | Incidents avec filtres `statut`, `niveau_urgence` |
| GET | `/maintenance/operations` | Opérations de maintenance |
| POST | `/maintenance/operations` | Planifier une opération |
| POST | `/maintenance/operations/{id}/demarrer` | Démarrer une opération planifiée |
| POST | `/maintenance/operations/{id}/terminer` | Clôturer une opération et résoudre l'incident lié |
| POST | `/operations-maintenance` | Alias de planification du catalogue historique |
| PUT, PATCH | `/operations-maintenance/{id}` | Modifier le coût estimé |

Planification : `date_planification`, `id_categorie` obligatoires; fournir `id_incident` ou `id_resultat` selon le cas; `cout_estime` facultatif. Mise à jour : `cout_estime` doit être présent (`null` pour réinitialiser). Clôture : `cout_reel` obligatoire. Les coûts sont des chaînes décimales ou des entiers, sans float JSON. Les transitions d'état sont contrôlées côté serveur.

### 3.9 Référentiels institutionnels

| Méthode | Route | Fonction |
|---|---|---|
| GET, POST | `/referentiels/services` | Lire/créer un service |
| GET | `/referentiels/services/{id}` | Consulter un service |
| PUT, PATCH | `/referentiels/services/{id}` | Modifier un service |
| GET, POST | `/referentiels/organismes` | Lire/créer un organisme |
| GET | `/referentiels/organismes/{id}` | Consulter un organisme |
| PUT, PATCH | `/referentiels/organismes/{id}` | Modifier un organisme |

Service : `nom_service` obligatoire, `description` facultative, `statut` facultatif à la création. Organisme : `nom_organisme` obligatoire; `type_organisme`, `adresse`, `email`, `telephone` facultatifs. Filtre `q`; filtre `statut` pour les services.

### 3.10 Documents, messagerie, notifications et administration

| Méthode | Route | Fonction / portée |
|---|---|---|
| GET, POST | `/documents` | Liste des documents autorisés / dépôt documentaire global |
| GET | `/documents/{id}/telecharger` | Téléchargement si déposant ou `document.read.all` |
| GET, POST | `/conversations` | Lire ses conversations / en créer une |
| GET, POST | `/conversations/{id}/messages` | Lire/envoyer les messages d'une conversation membre |
| GET | `/notifications` | Notifications personnelles |
| POST | `/notifications/{id}/lire` | Marquer une notification personnelle comme lue |
| GET, POST | `/administration/utilisateurs` | Lister/créer les utilisateurs |
| PATCH | `/administration/utilisateurs/{id}` | Modifier un compte, hors son propre compte |
| GET | `/administration/roles` | Lire rôles et permissions |
| PUT | `/administration/roles/{roleId}/permissions` | Remplacer les permissions d'un rôle non personnel |
| GET | `/audit` | Lire le journal d'audit |

Dépôt documentaire global : `type_entite` (`DEMANDE`, `COMMANDE`, `RECEPTION`, `BIEN`, `INCIDENT`), `id_entite`, `fichier`, en `multipart/form-data`. Formats acceptés : PDF, JPEG, PNG. Taille maximale : `MATIGO_DOCUMENT_MAX_KB` (10 240 Ko par défaut, plafonnée à 51 200 Ko). Les uploads ne sont pas idempotents.

Création de conversation : `type_conversation` (`PRIVEE` ou `GROUPE`) obligatoire; `titre` et `participants` facultatifs. Envoi de message : `contenu` obligatoire (10 000 caractères max). Le serveur exige que l'émetteur soit membre actif de la conversation.

Création d'utilisateur : `nom`, `email`, `password` (12 à 256 caractères), `id_role` obligatoires; `prenom`, `telephone`, `id_service` facultatifs. Modification : `nom`, `prenom`, `telephone`, `statut` (`ACTIF`, `SUSPENDU`, `INACTIF`) et `id_service` selon les règles du contrôleur. Le changement de rôle passe par l'endpoint d'habilitation et ne peut pas cibler le rôle de l'acteur.

Remplacement des permissions d'un rôle : `{"permissions":["asset.read","stock.read"]}`. Les codes doivent exister et être actifs. La route interdit la modification de son propre rôle et empêche la délégation de certaines permissions privilégiées par ce mécanisme.

## 4. Règles d'autorisation à refléter dans l'interface

- Le menu et les actions sont des aides ergonomiques ; l'API reste l'autorité finale et peut répondre `403` même si un bouton était visible.
- Un requérant consulte ses propres demandes, ses propres biens affectés, ses documents de demande et ses notifications ; il ne choisit pas librement l'identité du déposant.
- Les étapes du workflow sont autorisées selon `permission_requise` sur l'étape active, et non selon un simple rôle codé en dur dans le frontend.
- Un acteur ne valide pas sa propre réception et ne traite pas le workflow de sa propre demande.
- Le démarrage/clôture d'une campagne est une transition serveur, protégée par permission et état courant.
- La suppression physique n'est pas exposée dans le CRUD générique. Prévoir des états, archives ou clôtures métier lorsqu'ils existent.
- Ne pas fabriquer de statuts de réception/demande pour les mouvements de stock : les listes autorisées sont configurées côté serveur après validation institutionnelle.

## 5. Ordre conseillé d'intégration frontend

1. Client HTTP commun : base URL, Bearer Token, `Accept: application/json`, correlation id et gestion centralisée des erreurs.
2. Authentification, profil, chargement des rôles/permissions via `/auth/me` et `/administration/roles` selon habilitation.
3. Référentiels, catégories, articles, fournisseurs et biens.
4. Demandes et workflow ; afficher les étapes selon les données et les permissions retournées.
5. Approvisionnement, commandes, réceptions et mouvements de stock.
6. Affectations, prêts, inventaire, maintenance et documents.
7. Messagerie, notifications, audit et administration.

**Point d'intégration à conserver :** le Web et Flutter utilisent le même contrat `/api/v1`. Ne pas créer des endpoints spécifiques au client ni dupliquer les règles métier dans les interfaces.
