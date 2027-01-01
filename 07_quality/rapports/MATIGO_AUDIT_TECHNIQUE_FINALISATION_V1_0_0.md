# MATIGO — Audit technique de finalisation du backend

Candidat audité : `MATIGO_BACKEND_ASSEMBLED_PREINTEGRATION_V1_0_0.zip`.
Périmètre : code statique de l'archive, hors exécution Laravel/HTTP/PostgreSQL.

## 1. Socle et configuration

- `.env.example` existe et contient PostgreSQL, paramètres MATIGO, CORS et statuts de stock. Il manque les variables de bootstrap Super Administrateur et la configuration JSON de workflow.
- `config/sanctum.php` existe mais sa configuration est compacte et `expiration` est `null`, alors que `MATIGO_TOKEN_EXPIRATION_MINUTES` est défini dans `config/matigo.php`. Le patch l'aligne.
- `config/cors.php` existe, mais les origines autorisées sont vides par défaut. Un navigateur frontal local sera bloqué tant que `MATIGO_CORS_ORIGINS` n'est pas défini. Le patch fournit les origines de développement usuelles et conserve `supports_credentials=false` pour l'authentification par Bearer token.
- `bootstrap/providers.php` ne déclare que `AppServiceProvider`. Aucun provider métier par module n'est déclaré ; ce n'est pas bloquant si les routes/services sont montés explicitement, mais cela ne satisfait pas l'objectif d'autonomie complète de 12 providers.
- `bootstrap/app.php` force le JSON sur `/api/*` et fournit un renderer global. Il mappe les erreurs Auth, Authorization, Validation et HttpException, mais toutes les exceptions non classées deviennent 500. Les erreurs métier spécifiques ne sont pas normalisées par un contrat commun documenté.
- `ForceJsonResponse`, `RequestCorrelationId`, `LoginRateLimit`, `IdempotencyMiddleware` et `RequireActiveUser` existent.

## 2. RBAC et bootstrap

- `MatigoRbacCatalog` contient 6 rôles, 56 permissions et une matrice de grants ; `MatigoRbacSeeder` est transactionnel et idempotent par `insertOrIgnore`.
- `DatabaseSeeder` appelle uniquement `MatigoRbacSeeder` dans la source actuelle.
- Aucun seeder de Super Administrateur n'est orchestré dans la source actuelle.
- Les seeders `MatigoPermissionSeeder`, `MatigoBusinessPermissionSeeder` et `MatigoComplementPermissionSeeder` sont historiques/complémentaires et ne doivent pas être chaînés sans revue, car ils créent des catalogues qui peuvent diverger.
- Le lot 1 ajoute un rôle Super Administrateur distinct, lui attribue toutes les permissions actives et crée/promouvoit un compte à partir de variables `.env`. Aucun mot de passe par défaut n'est codé en dur.

## 3. Workflow

- Les quatre tables et les services/contrôleurs de workflow existent.
- `WorkflowActionService` applique `APPROUVER`, `REJETER`, `RETOUR`, interdit l'auto-validation et utilise une transaction avec verrouillage de l'instance.
- L'approbation finale d'une demande exige les quantités approuvées de toutes les lignes.
- Aucun circuit institutionnel initial n'est fourni par `DatabaseSeeder`.
- Le circuit exact de l'IAI-Cameroun n'étant pas confirmé dans les décisions disponibles, le lot 1 n'active aucun circuit inventé. Il fournit un seeder configurable qui ne crée un circuit que depuis un JSON explicitement renseigné et le laisse inactif.
- À contrôler ensuite : événement/notification après chaque transition, cohérence des statuts DEMANDE, unicité d'une action par acteur, versionnement du workflow et règles d'activation.

## 4. Règles métier et ponts intermodules

- Stock : `RecordStockMovement`, `DecimalAmount` et les triggers PostgreSQL existent. Les statuts autorisés restent vides dans l'exemple d'environnement ; ne pas les deviner.
- Approvisionnement/commandes : contrôleurs et services présents. Contrôler les transitions et les droits au niveau de chaque écriture.
- Réception : `ReceivingService` existe ; contrôler les réceptions partielles, cumulées et la génération d'entrées de stock.
- Patrimoine : modèles et services d'affectation présents ; contrôler les règles de disponibilité et l'historique.
- Inventaire : comptage individuel, snapshot et rapprochement présents ; contrôler la clôture et les écarts.
- Maintenance : service de cycle de vie et enum d'état présents ; contrôler les notifications et transitions invalides.
- Finance, Production et Commercialization : aucun pont intermodule complet et vérifiable n'a été identifié dans l'archive. Ne pas inventer de tables ou de flux sans besoin métier validé. Prévoir des contrats/events si ces domaines deviennent nécessaires.
- Audit : `AuditLogger` et `AuditController` existent ; la couverture de chaque mutation doit être vérifiée par tests HTTP.
- Outbox : dispatcher/publisher présents ; vérifier la gestion des erreurs et les retries avec un worker réel.

## 5. Contrats API

- Routes chargées : `routes/api.php`, `routes/api/v1.php`, `routes/api/matigo_complements.php`.
- Trois déclarations `GET /prets` sont visibles (route métier, route compatibilité dans api.php, route complémentaire). Elles doivent être réduites à une définition canonique.
- `docs/API/openapi.yaml` contient seulement 9 chemins de premier niveau et ne documente pas toute l'API.
- Aucun `FormRequest` Laravel dédié ni `JsonResource` n'a été trouvé dans `app/`; la validation/serialization est principalement portée par les contrôleurs et services.
- La documentation de routes existe mais ne suffit pas à garantir les payloads et réponses de toutes les opérations.

## 6. Lots de finalisation

- Lot 1 : configuration CORS/Sanctum, bootstrap Super Administrateur, seeder workflow paramétrable (fourni).
- Lot 2 : nettoyage routes, validation `FormRequest`, ressources JSON et contrat OpenAPI complet.
- Lot 3 : durcissement des services métier et ponts intermodules (stock, approvisionnement, réception, patrimoine, inventaire, maintenance, audit, Outbox).
- Lot 4 : documentation d'installation, commandes de seed sûres et matrice de recette API (exécution des tests laissée à l'utilisateur).

## Limites

Cet audit est statique. Il ne certifie ni le démarrage Laravel, ni l'intégration HTTP, ni le comportement réel PostgreSQL. Il n'affirme pas que le backend est terminé avant l'exécution des tests.
