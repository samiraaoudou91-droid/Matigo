# Journal de réorganisation — MATIGO Monorepo V2

- Archive source : `MATIGO(1).zip`
- Date de génération : 2026-12-31 18:37:16 UTC
- Nombre de fichiers dans l’archive source : **231**
- Nombre de fichiers source conservés avec vérification SHA-256 : **231**
- Fichiers source manquants : **0**
- Fichiers PHP actifs contrôlés par `php -l` : **115**
- Erreurs `php -l` : **0**
- Fichiers ajoutés pour la structure monorepo (hors sources conservées) : **52**

## Principes appliqués

- Aucun fichier membre de l’archive source n’a été supprimé.
- Les fichiers sources d’origine sont conservés byte-for-byte et vérifiés par SHA-256 à leur nouvelle destination.
- Les anciennes versions du backend et les anciens squelettes Web/Mobile sont conservés dans `08_archive/`.
- Le backend actif est extrait de `MATIGO_BACKEND_FINAL_LOTS_2_3_V1_2_0.zip` et installé dans `01_applications/api/`.
- Les contrats API sont centralisés dans `02_shared/api-contracts/`.
- Les modèles et scripts SQL existants sont regroupés dans `03_database/`.
- Les applications Web et Mobile disposent de squelettes de départ. Les dépendances doivent être installées localement avant compilation.
- La base PostgreSQL externe n’a été ni modifiée ni migrée.

## Bilan comptable de conservation

| Mesure | Nombre |
|---|---:|
| Fichiers en entrée | 231 |
| Fichiers d’origine conservés | 231 |
| Fichiers d’origine perdus | 0 |
| Taux de conservation | 100 % |
| Fichiers PHP du backend actif testés | 115 |
| Fichiers PHP invalides | 0 |

## Détail exhaustif — origine vers destination

| # | Chemin d’origine dans le ZIP | Destination dans le monorepo | SHA-256 (12 premiers caractères) | Traitement |
|---:|---|---|---|---|
| 1 | `MATIGO/.gitignore` | `08_archive/fichiers_sources_originaux/racine/.gitignore` | `e3b0c44298fc` | fichier racine original conservé; nouveau fichier racine créé séparément |
| 2 | `MATIGO/README.md` | `08_archive/fichiers_sources_originaux/racine/README.md` | `e3b0c44298fc` | fichier racine original conservé; nouveau fichier racine créé séparément |
| 3 | `MATIGO/backend/.env.example` | `08_archive/legacy_backend_pre_v1_2/backend/.env.example` | `062f757a5048` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 4 | `MATIGO/backend/.gitignore` | `08_archive/doublons_consolides/source/backend/.gitignore` | `f7c2b360484d` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 5 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/MATIGO_BACKEND1_COMPLEMENTS_V1_0_0.zip.sha256` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND1_COMPLEMENTS/MATIGO_BACKEND1_COMPLEMENTS_V1_0_0.zip.sha256` | `2d1c03570c39` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 6 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/SOURCE_BASELINES.sha256` | `08_archive/legacy_backend_pre_v1_2/backend/MATIGO_BACKEND1_COMPLEMENTS/SOURCE_BASELINES.sha256` | `326ed7b41af7` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 7 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/app/Modules/IdentityAccess/Presentation/Http/LoanReadController.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND1_COMPLEMENTS/app/Modules/IdentityAccess/Presentation/Http/LoanReadController.php` | `347f3666a802` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 8 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/app/Modules/Inventory/Application/InventoryReconciliationService.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND1_COMPLEMENTS/app/Modules/Inventory/Application/InventoryReconciliationService.php` | `11bcc6ad0f47` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 9 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/app/Modules/Inventory/Presentation/Http/InventoryReconciliationController.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND1_COMPLEMENTS/app/Modules/Inventory/Presentation/Http/InventoryReconciliationController.php` | `0ff7058a162b` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 10 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/app/Modules/Maintenance/Application/MaintenanceLifecycleService.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND1_COMPLEMENTS/app/Modules/Maintenance/Application/MaintenanceLifecycleService.php` | `f219b4fcebc8` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 11 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/app/Modules/Maintenance/Domain/MaintenanceState.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND1_COMPLEMENTS/app/Modules/Maintenance/Domain/MaintenanceState.php` | `0bdf292642ab` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 12 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/app/Modules/Maintenance/Presentation/Http/MaintenanceController.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND1_COMPLEMENTS/app/Modules/Maintenance/Presentation/Http/MaintenanceController.php` | `92fe5cd06172` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 13 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/app/Modules/Shared/Presentation/Http/ReferenceDataController.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND1_COMPLEMENTS/app/Modules/Shared/Presentation/Http/ReferenceDataController.php` | `f69484e08877` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 14 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/app/Modules/System/Application/OutboxDispatcher.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND1_COMPLEMENTS/app/Modules/System/Application/OutboxDispatcher.php` | `925398971e9c` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 15 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/app/Modules/System/Application/OutboxPublisher.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND1_COMPLEMENTS/app/Modules/System/Application/OutboxPublisher.php` | `e982cf3a4262` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 16 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/database/migrations/2026_12_27_000004_create_inventory_snapshot.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND1_COMPLEMENTS/database/migrations/2026_12_27_000004_create_inventory_snapshot.php` | `7cea35f3c4e3` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 17 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/database/seeders/MatigoComplementPermissionSeeder.php` | `08_archive/legacy_backend_pre_v1_2/backend/MATIGO_BACKEND1_COMPLEMENTS/database/seeders/MatigoComplementPermissionSeeder.php` | `89c5af19c051` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 18 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/API/API_CONTRACT.md` | `08_archive/legacy_backend_pre_v1_2/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/API/API_CONTRACT.md` | `08d5124631fe` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 19 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/AUDIT_FINAL_COMPLEMENTS.md` | `08_archive/legacy_backend_pre_v1_2/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/AUDIT_FINAL_COMPLEMENTS.md` | `31b365dd7ceb` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 20 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/PATCH_MANIFEST.md` | `08_archive/legacy_backend_pre_v1_2/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/PATCH_MANIFEST.md` | `c88453b28f23` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 21 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/README_COMPLEMENTS.md` | `08_archive/legacy_backend_pre_v1_2/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/README_COMPLEMENTS.md` | `2e394c4b1dd2` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 22 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/ROADMAP.md` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/ROADMAP.md` | `c01b5c1c13b6` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 23 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/ROUTES_AND_PERMISSIONS.md` | `08_archive/legacy_backend_pre_v1_2/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/ROUTES_AND_PERMISSIONS.md` | `26c34d7bcba5` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 24 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/architecture/ARCHITECTURE.md` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/architecture/ARCHITECTURE.md` | `cb4ebb94af78` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 25 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/audit/AUDIT_CORRECTIONS_V1.1.md` | `08_archive/legacy_backend_pre_v1_2/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/audit/AUDIT_CORRECTIONS_V1.1.md` | `dffda6d824b2` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 26 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/database/DIAGNOSTIC_PRE_MIGRATION_000003.sql` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/database/DIAGNOSTIC_PRE_MIGRATION_000003.sql` | `bbf28e683176` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 27 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/database/MPD_COMPATIBILITY.md` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/database/MPD_COMPATIBILITY.md` | `a54b0b1f2277` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 28 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/operations/ARCHITECTURE_INSERTION.md` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/operations/ARCHITECTURE_INSERTION.md` | `029ebdd45f9b` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 29 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/operations/CHANGELOG_V1.1.md` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/operations/CHANGELOG_V1.1.md` | `714759bb8d88` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 30 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/operations/DEPLOYMENT_NOTES.md` | `08_archive/legacy_backend_pre_v1_2/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/operations/DEPLOYMENT_NOTES.md` | `246a2d6ae0e6` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 31 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/operations/FINAL_VALIDATION.md` | `08_archive/legacy_backend_pre_v1_2/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/operations/FINAL_VALIDATION.md` | `fdce7f832cd7` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 32 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/operations/IDEMPOTENCY.md` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/operations/IDEMPOTENCY.md` | `81a82328f69f` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 33 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/operations/INSTALLATION.md` | `08_archive/legacy_backend_pre_v1_2/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/operations/INSTALLATION.md` | `34f30b008c4a` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 34 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/operations/QUALITY_GATES.md` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/operations/QUALITY_GATES.md` | `c5cfa3ff0816` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 35 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/operations/VERSION_SUPPORT.md` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/operations/VERSION_SUPPORT.md` | `651e4e605d4f` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 36 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/security/SECURITY_BASELINE.md` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND1_COMPLEMENTS/docs/security/SECURITY_BASELINE.md` | `984178986dbe` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 37 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/routes/api.php` | `08_archive/legacy_backend_pre_v1_2/backend/MATIGO_BACKEND1_COMPLEMENTS/routes/api.php` | `b61e3b552fb8` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 38 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/routes/api/matigo_complements.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND1_COMPLEMENTS/routes/api/matigo_complements.php` | `11ce00b4e701` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 39 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/routes/console.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND1_COMPLEMENTS/routes/console.php` | `355631a76611` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 40 | `MATIGO/backend/MATIGO_BACKEND1_COMPLEMENTS/tests/Unit/MaintenanceStateTest.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND1_COMPLEMENTS/tests/Unit/MaintenanceStateTest.php` | `71c2cf046a0b` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 41 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/MATIGO_BACKEND_BUSINESS_MODULES.sha256` | `08_archive/legacy_backend_pre_v1_2/backend/MATIGO_BACKEND_BUSINESS_MODULES/MATIGO_BACKEND_BUSINESS_MODULES.sha256` | `de80c307339c` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 42 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Assets/Application/AssetAssignmentService.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Assets/Application/AssetAssignmentService.php` | `3f49f22556f0` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 43 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Assets/Presentation/Http/AssetAssignmentController.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Assets/Presentation/Http/AssetAssignmentController.php` | `3e89a47dc877` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 44 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Audit/Presentation/Http/AuditController.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Audit/Presentation/Http/AuditController.php` | `1149f022a561` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 45 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Communication/Application/CommunicationService.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Communication/Application/CommunicationService.php` | `4f3d8e5e11f8` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 46 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Communication/Presentation/Http/CommunicationController.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Communication/Presentation/Http/CommunicationController.php` | `bcf824939a19` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 47 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Documents/Application/DocumentService.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Documents/Application/DocumentService.php` | `a50c506101cc` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 48 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Documents/Presentation/Http/DocumentController.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Documents/Presentation/Http/DocumentController.php` | `09d98ca8845f` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 49 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/IdentityAccess/Presentation/Http/UserAdministrationController.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/IdentityAccess/Presentation/Http/UserAdministrationController.php` | `886f51d7fb46` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 50 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Inventory/Application/InventoryCountService.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Inventory/Application/InventoryCountService.php` | `5cad28c33bbd` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 51 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Inventory/Presentation/Http/InventoryCountController.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Inventory/Presentation/Http/InventoryCountController.php` | `857e243e7289` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 52 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Inventory/Presentation/Http/StockController.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Inventory/Presentation/Http/StockController.php` | `46517d32ce45` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 53 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Loans/Application/LoanService.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Loans/Application/LoanService.php` | `abea5a945cd0` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 54 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Loans/Presentation/Http/LoanController.php` | `08_archive/legacy_backend_pre_v1_2/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Loans/Presentation/Http/LoanController.php` | `b0e024edbe3e` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 55 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Notifications/Presentation/Http/NotificationController.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Notifications/Presentation/Http/NotificationController.php` | `aa6e1aa30861` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 56 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Orders/Application/OrderService.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Orders/Application/OrderService.php` | `a5fd4d356dfd` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 57 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Orders/Presentation/Http/OrderController.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Orders/Presentation/Http/OrderController.php` | `54afb024f83d` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 58 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Procurement/Presentation/Http/ProcurementController.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Procurement/Presentation/Http/ProcurementController.php` | `b460b04f93f5` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 59 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Receiving/Application/ReceivingService.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Receiving/Application/ReceivingService.php` | `64e897926eb2` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 60 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Receiving/Presentation/Http/ReceivingController.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Receiving/Presentation/Http/ReceivingController.php` | `75e484f1f889` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 61 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Requests/Application/RequestService.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Requests/Application/RequestService.php` | `6db020efbbbc` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 62 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Requests/Presentation/Http/RequestController.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Requests/Presentation/Http/RequestController.php` | `a34c34dc301e` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 63 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Shared/Application/BusinessResourceCatalog.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Shared/Application/BusinessResourceCatalog.php` | `abc62cf3d0c2` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 64 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Shared/Presentation/Http/BusinessResourceController.php` | `08_archive/legacy_backend_pre_v1_2/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Shared/Presentation/Http/BusinessResourceController.php` | `7f0c2f6217dc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 65 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Workflow/Application/WorkflowActionService.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Workflow/Application/WorkflowActionService.php` | `baaf2240c064` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 66 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Workflow/Presentation/Http/WorkflowAdministrationController.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Workflow/Presentation/Http/WorkflowAdministrationController.php` | `b0478359ed8f` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 67 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Workflow/Presentation/Http/WorkflowController.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/app/Modules/Workflow/Presentation/Http/WorkflowController.php` | `ff529a38bc90` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 68 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/database/seeders/MatigoBusinessPermissionSeeder.php` | `08_archive/legacy_backend_pre_v1_2/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/database/seeders/MatigoBusinessPermissionSeeder.php` | `c6780a2c04aa` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 69 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/docs/API/ENDPOINTS.md` | `08_archive/legacy_backend_pre_v1_2/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/docs/API/ENDPOINTS.md` | `05d925687fdd` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 70 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/docs/API/openapi.yaml` | `08_archive/legacy_backend_pre_v1_2/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/docs/API/openapi.yaml` | `e016703c9d93` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 71 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/docs/ARCHITECTURE/MODULES.md` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/docs/ARCHITECTURE/MODULES.md` | `19fa88eddfd1` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 72 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/docs/INSTALLATION/INTEGRATION.md` | `08_archive/legacy_backend_pre_v1_2/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/docs/INSTALLATION/INTEGRATION.md` | `570a9ed3c74c` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 73 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/docs/INSTALLATION/VALIDATION_REPORT.md` | `08_archive/legacy_backend_pre_v1_2/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/docs/INSTALLATION/VALIDATION_REPORT.md` | `3b85d538771e` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 74 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/docs/SECURITY/SECURITY.md` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/docs/SECURITY/SECURITY.md` | `bc43635506e0` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 75 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/routes/api/v1.php` | `08_archive/legacy_backend_pre_v1_2/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/routes/api/v1.php` | `c0b20a2a2b0d` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 76 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/tests/Unit/BusinessResourceCatalogTest.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/tests/Unit/BusinessResourceCatalogTest.php` | `48c1616d5d6e` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 77 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/tools/verify-business-package.php` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND_BUSINESS_MODULES/backend/tools/verify-business-package.php` | `a2e8296cf025` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 78 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/docs/MATIGO_BACKEND2_VALIDATION_REPORT.md` | `08_archive/doublons_consolides/source/backend/MATIGO_BACKEND_BUSINESS_MODULES/docs/MATIGO_BACKEND2_VALIDATION_REPORT.md` | `3b85d538771e` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 79 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/docs/README.md` | `08_archive/legacy_backend_pre_v1_2/backend/MATIGO_BACKEND_BUSINESS_MODULES/docs/README.md` | `ec3e6f7fac65` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 80 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/docs/SOURCE_BASELINE_SHA256.txt` | `08_archive/legacy_backend_pre_v1_2/backend/MATIGO_BACKEND_BUSINESS_MODULES/docs/SOURCE_BASELINE_SHA256.txt` | `ec6769d2a98f` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 81 | `MATIGO/backend/MATIGO_BACKEND_BUSINESS_MODULES/integration/INSTALL.ps1` | `08_archive/legacy_backend_pre_v1_2/backend/MATIGO_BACKEND_BUSINESS_MODULES/integration/INSTALL.ps1` | `43a6851bdd19` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 82 | `MATIGO/backend/README.md` | `08_archive/legacy_backend_pre_v1_2/backend/README.md` | `6d144ca07669` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 83 | `MATIGO/backend/app/Http/Controllers/Controller.php` | `08_archive/doublons_consolides/source/backend/app/Http/Controllers/Controller.php` | `6779ad8b3914` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 84 | `MATIGO/backend/app/Http/Middleware/ForceJsonResponse.php` | `08_archive/doublons_consolides/source/backend/app/Http/Middleware/ForceJsonResponse.php` | `9ff3426bd65c` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 85 | `MATIGO/backend/app/Http/Middleware/IdempotencyMiddleware.php` | `08_archive/doublons_consolides/source/backend/app/Http/Middleware/IdempotencyMiddleware.php` | `a781723678d3` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 86 | `MATIGO/backend/app/Http/Middleware/LoginRateLimit.php` | `08_archive/doublons_consolides/source/backend/app/Http/Middleware/LoginRateLimit.php` | `e9b5d8016ba5` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 87 | `MATIGO/backend/app/Http/Middleware/RequestCorrelationId.php` | `08_archive/doublons_consolides/source/backend/app/Http/Middleware/RequestCorrelationId.php` | `e1bff23a3b65` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 88 | `MATIGO/backend/app/Http/Middleware/RequireActiveUser.php` | `08_archive/doublons_consolides/source/backend/app/Http/Middleware/RequireActiveUser.php` | `ed5477ecf7b0` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 89 | `MATIGO/backend/app/Http/Middleware/VerifyMatigoPermission.php` | `08_archive/doublons_consolides/source/backend/app/Http/Middleware/VerifyMatigoPermission.php` | `eda40091d574` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 90 | `MATIGO/backend/app/Modules/Assets/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/app/Modules/Assets/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 91 | `MATIGO/backend/app/Modules/Assets/Infrastructure/Persistence/AffectationModel.php` | `08_archive/doublons_consolides/source/backend/app/Modules/Assets/Infrastructure/Persistence/AffectationModel.php` | `cfe302a418b7` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 92 | `MATIGO/backend/app/Modules/Assets/Infrastructure/Persistence/BienModel.php` | `08_archive/doublons_consolides/source/backend/app/Modules/Assets/Infrastructure/Persistence/BienModel.php` | `550cd49fc89c` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 93 | `MATIGO/backend/app/Modules/Assignments/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/app/Modules/Assignments/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 94 | `MATIGO/backend/app/Modules/Audit/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/app/Modules/Audit/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 95 | `MATIGO/backend/app/Modules/Audit/Application/AuditLogger.php` | `08_archive/doublons_consolides/source/backend/app/Modules/Audit/Application/AuditLogger.php` | `6ed87ffd91b1` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 96 | `MATIGO/backend/app/Modules/Communication/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/app/Modules/Communication/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 97 | `MATIGO/backend/app/Modules/Documents/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/app/Modules/Documents/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 98 | `MATIGO/backend/app/Modules/IdentityAccess/Application/PermissionChecker.php` | `08_archive/legacy_backend_pre_v1_2/backend/app/Modules/IdentityAccess/Application/PermissionChecker.php` | `642f198d8e6b` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 99 | `MATIGO/backend/app/Modules/IdentityAccess/Infrastructure/Persistence/RoleModel.php` | `08_archive/doublons_consolides/source/backend/app/Modules/IdentityAccess/Infrastructure/Persistence/RoleModel.php` | `c3f0b2922a2a` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 100 | `MATIGO/backend/app/Modules/IdentityAccess/Infrastructure/Persistence/UserModel.php` | `08_archive/doublons_consolides/source/backend/app/Modules/IdentityAccess/Infrastructure/Persistence/UserModel.php` | `38d1d9d1f2ae` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 101 | `MATIGO/backend/app/Modules/IdentityAccess/Presentation/Http/AuthController.php` | `08_archive/doublons_consolides/source/backend/app/Modules/IdentityAccess/Presentation/Http/AuthController.php` | `8811071ec5a0` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 102 | `MATIGO/backend/app/Modules/Inventory/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/app/Modules/Inventory/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 103 | `MATIGO/backend/app/Modules/Inventory/Application/RecordStockMovement.php` | `08_archive/doublons_consolides/source/backend/app/Modules/Inventory/Application/RecordStockMovement.php` | `f43cec281064` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 104 | `MATIGO/backend/app/Modules/Inventory/Domain/ValueObjects/DecimalAmount.php` | `08_archive/doublons_consolides/source/backend/app/Modules/Inventory/Domain/ValueObjects/DecimalAmount.php` | `c48e7b87b0dd` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 105 | `MATIGO/backend/app/Modules/Inventory/Infrastructure/Persistence/ArticleModel.php` | `08_archive/doublons_consolides/source/backend/app/Modules/Inventory/Infrastructure/Persistence/ArticleModel.php` | `773a42bfefdf` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 106 | `MATIGO/backend/app/Modules/Inventory/Infrastructure/Persistence/CategorieModel.php` | `08_archive/doublons_consolides/source/backend/app/Modules/Inventory/Infrastructure/Persistence/CategorieModel.php` | `d29e9022f905` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 107 | `MATIGO/backend/app/Modules/Inventory/Infrastructure/Persistence/MouvementStockModel.php` | `08_archive/doublons_consolides/source/backend/app/Modules/Inventory/Infrastructure/Persistence/MouvementStockModel.php` | `3929b7284dcd` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 108 | `MATIGO/backend/app/Modules/Loans/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/app/Modules/Loans/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 109 | `MATIGO/backend/app/Modules/Maintenance/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/app/Modules/Maintenance/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 110 | `MATIGO/backend/app/Modules/Notifications/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/app/Modules/Notifications/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 111 | `MATIGO/backend/app/Modules/Orders/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/app/Modules/Orders/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 112 | `MATIGO/backend/app/Modules/Procurement/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/app/Modules/Procurement/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 113 | `MATIGO/backend/app/Modules/Procurement/Infrastructure/Persistence/CommandeModel.php` | `08_archive/doublons_consolides/source/backend/app/Modules/Procurement/Infrastructure/Persistence/CommandeModel.php` | `f85b117740b6` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 114 | `MATIGO/backend/app/Modules/Procurement/Infrastructure/Persistence/FournisseurModel.php` | `08_archive/doublons_consolides/source/backend/app/Modules/Procurement/Infrastructure/Persistence/FournisseurModel.php` | `3f79de2f4f36` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 115 | `MATIGO/backend/app/Modules/Procurement/Infrastructure/Persistence/ReceptionModel.php` | `08_archive/doublons_consolides/source/backend/app/Modules/Procurement/Infrastructure/Persistence/ReceptionModel.php` | `e48f1278e8db` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 116 | `MATIGO/backend/app/Modules/Receiving/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/app/Modules/Receiving/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 117 | `MATIGO/backend/app/Modules/Requests/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/app/Modules/Requests/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 118 | `MATIGO/backend/app/Modules/Requests/Infrastructure/Persistence/DemandeModel.php` | `08_archive/doublons_consolides/source/backend/app/Modules/Requests/Infrastructure/Persistence/DemandeModel.php` | `e1c676e15ca3` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 119 | `MATIGO/backend/app/Modules/Requests/Infrastructure/Persistence/LigneDemandeModel.php` | `08_archive/doublons_consolides/source/backend/app/Modules/Requests/Infrastructure/Persistence/LigneDemandeModel.php` | `493d78361968` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 120 | `MATIGO/backend/app/Modules/Shared/Application/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/app/Modules/Shared/Application/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 121 | `MATIGO/backend/app/Modules/Shared/Domain/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/app/Modules/Shared/Domain/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 122 | `MATIGO/backend/app/Modules/Shared/Infrastructure/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/app/Modules/Shared/Infrastructure/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 123 | `MATIGO/backend/app/Modules/Suppliers/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/app/Modules/Suppliers/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 124 | `MATIGO/backend/app/Modules/System/Presentation/Http/HealthController.php` | `08_archive/doublons_consolides/source/backend/app/Modules/System/Presentation/Http/HealthController.php` | `7b59b25a4f5b` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 125 | `MATIGO/backend/app/Modules/Users/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/app/Modules/Users/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 126 | `MATIGO/backend/app/Modules/Workflow/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/app/Modules/Workflow/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 127 | `MATIGO/backend/app/Providers/AppServiceProvider.php` | `08_archive/doublons_consolides/source/backend/app/Providers/AppServiceProvider.php` | `ad3ea6d4b9c8` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 128 | `MATIGO/backend/artisan` | `08_archive/doublons_consolides/source/backend/artisan` | `a82a72074feb` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 129 | `MATIGO/backend/bootstrap/app.php` | `08_archive/doublons_consolides/source/backend/bootstrap/app.php` | `d1674a9bca5d` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 130 | `MATIGO/backend/bootstrap/cache/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/bootstrap/cache/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 131 | `MATIGO/backend/bootstrap/providers.php` | `08_archive/doublons_consolides/source/backend/bootstrap/providers.php` | `77ad4ec54084` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 132 | `MATIGO/backend/composer.json` | `08_archive/doublons_consolides/source/backend/composer.json` | `0689242b10d8` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 133 | `MATIGO/backend/config/app.php` | `08_archive/doublons_consolides/source/backend/config/app.php` | `a5996a36629c` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 134 | `MATIGO/backend/config/auth.php` | `08_archive/doublons_consolides/source/backend/config/auth.php` | `a5a2a96398d0` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 135 | `MATIGO/backend/config/cache.php` | `08_archive/doublons_consolides/source/backend/config/cache.php` | `f6480f5fc8a4` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 136 | `MATIGO/backend/config/cors.php` | `08_archive/legacy_backend_pre_v1_2/backend/config/cors.php` | `fdbfa253817b` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 137 | `MATIGO/backend/config/database.php` | `08_archive/doublons_consolides/source/backend/config/database.php` | `9c10caa63219` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 138 | `MATIGO/backend/config/filesystems.php` | `08_archive/doublons_consolides/source/backend/config/filesystems.php` | `cbac4c599eb3` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 139 | `MATIGO/backend/config/hashing.php` | `08_archive/doublons_consolides/source/backend/config/hashing.php` | `3167dbbc9c57` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 140 | `MATIGO/backend/config/logging.php` | `08_archive/doublons_consolides/source/backend/config/logging.php` | `3528217d2d8e` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 141 | `MATIGO/backend/config/mail.php` | `08_archive/doublons_consolides/source/backend/config/mail.php` | `5b2de0944466` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 142 | `MATIGO/backend/config/matigo.php` | `08_archive/doublons_consolides/source/backend/config/matigo.php` | `d9243da3b814` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 143 | `MATIGO/backend/config/queue.php` | `08_archive/doublons_consolides/source/backend/config/queue.php` | `ba4632ecb59b` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 144 | `MATIGO/backend/config/sanctum.php` | `08_archive/legacy_backend_pre_v1_2/backend/config/sanctum.php` | `ae7c4c1e50f6` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 145 | `MATIGO/backend/config/session.php` | `08_archive/doublons_consolides/source/backend/config/session.php` | `e84c219ad747` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 146 | `MATIGO/backend/database/factories/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/database/factories/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 147 | `MATIGO/backend/database/migrations/2026_12_25_000001_create_matigo_extensions.php` | `08_archive/doublons_consolides/source/backend/database/migrations/2026_12_25_000001_create_matigo_extensions.php` | `522c668f5c0c` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 148 | `MATIGO/backend/database/migrations/2026_12_25_000002_create_sanctum_tokens.php` | `08_archive/doublons_consolides/source/backend/database/migrations/2026_12_25_000002_create_sanctum_tokens.php` | `c7333b4c81c8` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 149 | `MATIGO/backend/database/migrations/2026_12_25_000003_harden_stock_integrity.php` | `08_archive/doublons_consolides/source/backend/database/migrations/2026_12_25_000003_harden_stock_integrity.php` | `60b60ce38739` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 150 | `MATIGO/backend/database/seeders/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/database/seeders/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 151 | `MATIGO/backend/database/seeders/DatabaseSeeder.php` | `08_archive/legacy_backend_pre_v1_2/backend/database/seeders/DatabaseSeeder.php` | `a3758c884e85` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 152 | `MATIGO/backend/database/seeders/MatigoPermissionSeeder.php` | `08_archive/legacy_backend_pre_v1_2/backend/database/seeders/MatigoPermissionSeeder.php` | `d754d2960166` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 153 | `MATIGO/backend/phpunit.xml` | `08_archive/doublons_consolides/source/backend/phpunit.xml` | `9017e5422e93` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 154 | `MATIGO/backend/public/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/public/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 155 | `MATIGO/backend/public/index.php` | `08_archive/doublons_consolides/source/backend/public/index.php` | `f4235ef777bf` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 156 | `MATIGO/backend/reference/MATIGO_MPD_FINAL_POSTGRESQL.sql` | `08_archive/doublons_consolides/source/backend/reference/MATIGO_MPD_FINAL_POSTGRESQL.sql` | `e4ed3f3ab0a9` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 157 | `MATIGO/backend/routes/api.php` | `08_archive/legacy_backend_pre_v1_2/backend/routes/api.php` | `3a0d6dba955e` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 158 | `MATIGO/backend/routes/console.php` | `08_archive/legacy_backend_pre_v1_2/backend/routes/console.php` | `8651c531f555` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 159 | `MATIGO/backend/storage/app/public/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/storage/app/public/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 160 | `MATIGO/backend/storage/framework/cache/data/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/storage/framework/cache/data/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 161 | `MATIGO/backend/storage/framework/sessions/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/storage/framework/sessions/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 162 | `MATIGO/backend/storage/framework/views/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/storage/framework/views/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 163 | `MATIGO/backend/storage/logs/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/storage/logs/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 164 | `MATIGO/backend/tests/Architecture/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/tests/Architecture/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 165 | `MATIGO/backend/tests/Feature/HealthEndpointTest.php` | `08_archive/doublons_consolides/source/backend/tests/Feature/HealthEndpointTest.php` | `6365bfa3bcd6` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 166 | `MATIGO/backend/tests/Integration/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/tests/Integration/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 167 | `MATIGO/backend/tests/Security/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/tests/Security/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 168 | `MATIGO/backend/tests/TestCase.php` | `08_archive/doublons_consolides/source/backend/tests/TestCase.php` | `e9e12f2e28a1` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 169 | `MATIGO/backend/tests/Unit/.gitkeep` | `08_archive/legacy_backend_pre_v1_2/backend/tests/Unit/.gitkeep` | `e3b0c44298fc` | ancienne base backend conservée intégralement comme référence historique; API active extraite de la livraison V1.2.0 |
| 170 | `MATIGO/backend/tests/Unit/DecimalAmountTest.php` | `08_archive/doublons_consolides/source/backend/tests/Unit/DecimalAmountTest.php` | `c2475506a1e8` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 171 | `MATIGO/backend/tools/verify-decimal.php` | `08_archive/doublons_consolides/source/backend/tools/verify-decimal.php` | `ba24263d12ec` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 172 | `MATIGO/backend/tools/verify-static.ps1` | `08_archive/doublons_consolides/source/backend/tools/verify-static.ps1` | `41074695bd9f` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 173 | `MATIGO/conception/MATIGO_MPD_FINAL_POSTGRESQL.sql` | `03_database/scripts/MATIGO_MPD_FINAL_POSTGRESQL.sql` | `e4ed3f3ab0a9` | script ou sauvegarde SQL déplacé vers la centralisation base de données |
| 174 | `MATIGO/conception/MCD_FINAL_MATIGO.pdf` | `03_database/models/MCD_FINAL_MATIGO.pdf` | `97a8da7c6049` | modèle de données source déplacé sans modification |
| 175 | `MATIGO/conception/MCD_MATIGO.loo` | `03_database/models/MCD_MATIGO.loo` | `221363f909ba` | modèle de données source déplacé sans modification |
| 176 | `MATIGO/conception/MLD_FINAL_MATIGO.pdf` | `03_database/models/MLD_FINAL_MATIGO.pdf` | `6f72f2bcb1cc` | modèle de données source déplacé sans modification |
| 177 | `MATIGO/conception/MLD_TEXTUEL_MATIGO.dbml` | `03_database/models/MLD_TEXTUEL_MATIGO.dbml` | `10474cdecb95` | modèle de données source déplacé sans modification |
| 178 | `MATIGO/documentation/Etude_de_l_existant_comptabilite_matiere_IAI_v2.docx` | `05_documentation/fonctionnelle/etude_existant/Etude_de_l_existant_comptabilite_matiere_IAI_v2.docx` | `4849a12cd759` | étude métier classée dans la documentation fonctionnelle |
| 179 | `MATIGO/documentation/Etude_de_l_existant_comptabilite_matiere_IAI_v3.docx` | `05_documentation/fonctionnelle/etude_existant/Etude_de_l_existant_comptabilite_matiere_IAI_v3.docx` | `04ad1deaaaaf` | étude métier classée dans la documentation fonctionnelle |
| 180 | `MATIGO/documentation/Fiche Guide de collecte données.docx` | `05_documentation/fonctionnelle/Fiche Guide de collecte données.docx` | `b6af0538a0c0` | cadrage et collecte classés dans la documentation fonctionnelle |
| 181 | `MATIGO/documentation/MATIGO_cadrage_fonctionnel_et_technique.docx` | `05_documentation/fonctionnelle/MATIGO_cadrage_fonctionnel_et_technique.docx` | `de84ff788820` | cadrage et collecte classés dans la documentation fonctionnelle |
| 182 | `MATIGO/documentation/MCD_MATIGO.vpp` | `03_database/models/MCD_MATIGO.vpp` | `8b6053b1358d` | source de modélisation de données déplacée vers les modèles |
| 183 | `MATIGO/documentation/api/documentation-api.md` | `05_documentation/api/source/documentation-api.md` | `e3b0c44298fc` | fichier source API préexistant conservé dans la documentation API |
| 184 | `MATIGO/documentation/architecture/architecture-technique.md` | `05_documentation/technique/source/architecture-technique.md` | `e3b0c44298fc` | document architecture classé dans la documentation technique |
| 185 | `MATIGO/documentation/database/documentation-base.md` | `05_documentation/technique/database/source/documentation-base.md` | `e3b0c44298fc` | documentation de base classée dans la documentation technique |
| 186 | `MATIGO/documentation/deployment/guide-deploiement.md` | `05_documentation/technique/deploiement/source/guide-deploiement.md` | `e3b0c44298fc` | guide infrastructure classé dans la documentation technique |
| 187 | `MATIGO/documentation/inspiration_projet.pdf` | `05_documentation/fonctionnelle/references/inspiration_projet.pdf` | `4f8d8f04bdca` | document de référence métier classé dans la documentation fonctionnelle |
| 188 | `MATIGO/documentation/manuel_comptable.pdf` | `05_documentation/fonctionnelle/references/manuel_comptable.pdf` | `489327141c36` | document de référence métier classé dans la documentation fonctionnelle |
| 189 | `MATIGO/documentation/version_1_existant.pdf` | `05_documentation/fonctionnelle/historique/version_1_existant.pdf` | `f67378ddcf49` | document historique classé dans la documentation fonctionnelle |
| 190 | `MATIGO/frontend-mobile/analysis_options.yaml` | `08_archive/anciens_squelettes/frontend-mobile/analysis_options.yaml` | `e3b0c44298fc` | ancien squelette mobile source conservé; application Flutter initialisée séparément |
| 191 | `MATIGO/frontend-mobile/lib/main.dart` | `08_archive/anciens_squelettes/frontend-mobile/lib/main.dart` | `e3b0c44298fc` | ancien squelette mobile source conservé; application Flutter initialisée séparément |
| 192 | `MATIGO/frontend-mobile/pubspec.yaml` | `08_archive/anciens_squelettes/frontend-mobile/pubspec.yaml` | `e3b0c44298fc` | ancien squelette mobile source conservé; application Flutter initialisée séparément |
| 193 | `MATIGO/frontend-web/public/index.html` | `08_archive/anciens_squelettes/frontend-web/public/index.html` | `e3b0c44298fc` | ancien squelette web source conservé; application Vue 3 initialisée séparément |
| 194 | `MATIGO/frontend-web/public/manifest.webmanifest` | `08_archive/anciens_squelettes/frontend-web/public/manifest.webmanifest` | `e3b0c44298fc` | ancien squelette web source conservé; application Vue 3 initialisée séparément |
| 195 | `MATIGO/frontend-web/public/service-worker.js` | `08_archive/anciens_squelettes/frontend-web/public/service-worker.js` | `e3b0c44298fc` | ancien squelette web source conservé; application Vue 3 initialisée séparément |
| 196 | `MATIGO/frontend-web/src/services/api.js` | `08_archive/anciens_squelettes/frontend-web/src/services/api.js` | `e3b0c44298fc` | ancien squelette web source conservé; application Vue 3 initialisée séparément |
| 197 | `MATIGO/infrastructure/backups/backup.ps1` | `08_archive/anciens_squelettes/infrastructure/backups/backup.ps1` | `e3b0c44298fc` | fichier infrastructure source conservé; modèle opérationnel créé séparément sans écraser l’original |
| 198 | `MATIGO/infrastructure/nginx/matigo.conf` | `08_archive/anciens_squelettes/infrastructure/nginx/matigo.conf` | `e3b0c44298fc` | fichier infrastructure source conservé; modèle opérationnel créé séparément sans écraser l’original |
| 199 | `MATIGO/sauvegarde/04_RAPPORT_VALIDATION_STATIQUE.json` | `08_archive/contenus_hors_perimetre/04_RAPPORT_VALIDATION_STATIQUE_SENAH.json` | `92e29b997c60` | rapport identifié comme appartenant à SENAH et conservé hors du périmètre actif MATIGO |
| 200 | `MATIGO/sauvegarde/COLLISION_DECISIONS.csv` | `07_quality/rapports/COLLISION_DECISIONS.csv` | `d93c9fe69f0b` | rapport identifié comme appartenant à SENAH et conservé hors du périmètre actif MATIGO |
| 201 | `MATIGO/sauvegarde/MATIGO_AUDIT_TECHNIQUE_FINALISATION_V1_0_0.md` | `07_quality/rapports/MATIGO_AUDIT_TECHNIQUE_FINALISATION_V1_0_0.md` | `cc152e174370` | rapport identifié comme appartenant à SENAH et conservé hors du périmètre actif MATIGO |
| 202 | `MATIGO/sauvegarde/MATIGO_AUDIT_TRACABILITE_MPD_V1_0_0.md` | `07_quality/tracabilite/MATIGO_AUDIT_TRACABILITE_MPD_V1_0_0.md` | `170818ad6a5f` | matrice de traçabilité classée dans la qualité |
| 203 | `MATIGO/sauvegarde/MATIGO_BACKEND1_COMPLEMENTS_V1_0_0.zip.sha256` | `08_archive/anciennes_livraisons/MATIGO_BACKEND1_COMPLEMENTS_V1_0_0.zip.sha256` | `2d1c03570c39` | livraison ou manifeste historique conservé dans les archives |
| 204 | `MATIGO/sauvegarde/MATIGO_BACKEND_ASSEMBLED_PREINTEGRATION_V1_0_0.zip` | `08_archive/anciennes_livraisons/MATIGO_BACKEND_ASSEMBLED_PREINTEGRATION_V1_0_0.zip` | `1aee98159e29` | livraison ou manifeste historique conservé dans les archives |
| 205 | `MATIGO/sauvegarde/MATIGO_BACKEND_ASSEMBLED_PREINTEGRATION_V1_0_0.zip.sha256` | `08_archive/anciennes_livraisons/MATIGO_BACKEND_ASSEMBLED_PREINTEGRATION_V1_0_0.zip.sha256` | `60a6f6dab532` | livraison ou manifeste historique conservé dans les archives |
| 206 | `MATIGO/sauvegarde/MATIGO_BACKEND_FINAL_LOTS_2_3_V1_2_0.zip` | `08_archive/anciennes_livraisons/MATIGO_BACKEND_FINAL_LOTS_2_3_V1_2_0.zip` | `948b3eb5e54b` | livraison ou manifeste historique conservé dans les archives |
| 207 | `MATIGO/sauvegarde/MATIGO_CONTRAT_FRONTEND_WEB_FLUTTER_V1.md` | `08_archive/doublons_consolides/source/sauvegarde/MATIGO_CONTRAT_FRONTEND_WEB_FLUTTER_V1.md` | `00c3600900a7` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 208 | `MATIGO/sauvegarde/MATIGO_DECISION_ARBITRAGE_V1_0_0.md` | `05_documentation/technique/decisions/MATIGO_DECISION_ARBITRAGE_V1_0_0.md` | `183747b5eec6` | décision d’architecture classée dans la documentation technique |
| 209 | `MATIGO/sauvegarde/MATIGO_DEMARRAGE_RAPIDE.md` | `02_shared/api-contracts/MATIGO_DEMARRAGE_RAPIDE.md` | `c04d4cab0c6e` | contrat ou documentation API centralisé |
| 210 | `MATIGO/sauvegarde/MATIGO_FINAL_PACKAGE_INTEGRATION_COLLISIONS_V1_0_0.csv` | `07_quality/rapports/MATIGO_FINAL_PACKAGE_INTEGRATION_COLLISIONS_V1_0_0.csv` | `6494444e85b1` | rapport identifié comme appartenant à SENAH et conservé hors du périmètre actif MATIGO |
| 211 | `MATIGO/sauvegarde/MATIGO_LIVRAISON_ACCELEREE_V1_0_0.zip` | `08_archive/anciennes_livraisons/MATIGO_LIVRAISON_ACCELEREE_V1_0_0.zip` | `90db6a34d606` | livraison ou manifeste historique conservé dans les archives |
| 212 | `MATIGO/sauvegarde/MATIGO_LOT1_CONFIG_RBAC_WORKFLOW_V1_0_0.zip` | `08_archive/anciennes_livraisons/MATIGO_LOT1_CONFIG_RBAC_WORKFLOW_V1_0_0.zip` | `0e137dcab9cc` | livraison ou manifeste historique conservé dans les archives |
| 213 | `MATIGO/sauvegarde/MATIGO_MATRICE_RBAC_IMPLANTEE_V1_0_0.csv` | `07_quality/securite/MATIGO_MATRICE_RBAC_IMPLANTEE_V1_0_0.csv` | `2123ccfae9f3` | matrice RBAC classée dans les éléments qualité et sécurité |
| 214 | `MATIGO/sauvegarde/MATIGO_MATRICE_RBAC_IMPLANTEE_V1_0_0.md` | `07_quality/securite/MATIGO_MATRICE_RBAC_IMPLANTEE_V1_0_0.md` | `34a214a1f900` | matrice RBAC classée dans les éléments qualité et sécurité |
| 215 | `MATIGO/sauvegarde/MATIGO_MATRICE_RBAC_V1_0_0.csv` | `07_quality/securite/MATIGO_MATRICE_RBAC_V1_0_0.csv` | `f93d4cca576d` | matrice RBAC classée dans les éléments qualité et sécurité |
| 216 | `MATIGO/sauvegarde/MATIGO_MATRICE_RBAC_V1_0_0.md` | `07_quality/securite/MATIGO_MATRICE_RBAC_V1_0_0.md` | `fe1c151b0c24` | matrice RBAC classée dans les éléments qualité et sécurité |
| 217 | `MATIGO/sauvegarde/MATIGO_MATRICE_TRAÇABILITE_FONCTIONNELLE_V1_0_0.csv` | `07_quality/rapports/MATIGO_MATRICE_TRAÇABILITE_FONCTIONNELLE_V1_0_0.csv` | `55958efebc22` | tableau de contrôle classé dans la qualité |
| 218 | `MATIGO/sauvegarde/MATIGO_MISE_A_NIVEAU_BASE_V1_0_0.sql` | `03_database/scripts/MATIGO_MISE_A_NIVEAU_BASE_V1_0_0.sql` | `a227bbb37532` | script SQL historique conservé dans les scripts de base de données |
| 219 | `MATIGO/sauvegarde/MATIGO_RAPPORT_FINAL_LOTS_2_3_V1_2_0.md` | `08_archive/doublons_consolides/source/sauvegarde/MATIGO_RAPPORT_FINAL_LOTS_2_3_V1_2_0.md` | `e8f25acb80d2` | copie secondaire identique à une source canonique ou à la livraison active V1.2.0; copie conservée dans doublons_consolides |
| 220 | `MATIGO/sauvegarde/MATIGO_RBAC_BACKEND1_CORE_V1_0_0.zip` | `08_archive/anciennes_livraisons/MATIGO_RBAC_BACKEND1_CORE_V1_0_0.zip` | `f97b2a558f72` | livraison ou manifeste historique conservé dans les archives |
| 221 | `MATIGO/sauvegarde/MATIGO_RBAC_BACKEND2_ADAPTER_V1_0_0.zip` | `08_archive/anciennes_livraisons/MATIGO_RBAC_BACKEND2_ADAPTER_V1_0_0.zip` | `989da512ea0c` | livraison ou manifeste historique conservé dans les archives |
| 222 | `MATIGO/sauvegarde/MATIGO_RBAC_BACKEND_COMPLEMENT_V1_0_0.zip` | `08_archive/anciennes_livraisons/MATIGO_RBAC_BACKEND_COMPLEMENT_V1_0_0.zip` | `706cd9003c29` | livraison ou manifeste historique conservé dans les archives |
| 223 | `MATIGO/sauvegarde/MATIGO_RBAC_BACKEND_COMPLEMENT_V1_0_0.zip.sha256` | `08_archive/anciennes_livraisons/MATIGO_RBAC_BACKEND_COMPLEMENT_V1_0_0.zip.sha256` | `bca3830b73b1` | livraison ou manifeste historique conservé dans les archives |
| 224 | `MATIGO/sauvegarde/MATIGO_RBAC_DELIVERY_SHA256.txt` | `08_archive/anciennes_livraisons/MATIGO_RBAC_DELIVERY_SHA256.txt` | `3e8a094fdcbb` | livraison ou manifeste historique conservé dans les archives |
| 225 | `MATIGO/sauvegarde/MATIGO_RBAC_FINAL_CONSOLIDATION_V1_0_0.md` | `05_documentation/technique/historique/MATIGO_RBAC_FINAL_CONSOLIDATION_V1_0_0.md` | `ab78c63a49de` | documentation historique classée dans la documentation technique |
| 226 | `MATIGO/sauvegarde/MATIGO_RBAC_IMPLEMENTATION_REPORT_V1_0_0.md` | `05_documentation/technique/historique/MATIGO_RBAC_IMPLEMENTATION_REPORT_V1_0_0.md` | `26681e3950e3` | documentation historique classée dans la documentation technique |
| 227 | `MATIGO/sauvegarde/MATIGO_RBAC_INTEGRATION_GUIDE_V1_0_0.md` | `05_documentation/technique/historique/MATIGO_RBAC_INTEGRATION_GUIDE_V1_0_0.md` | `8d61523caadf` | documentation historique classée dans la documentation technique |
| 228 | `MATIGO/sauvegarde/MATIGO_SCENARIO_DEMONSTRATION.md` | `05_documentation/utilisateur/MATIGO_SCENARIO_DEMONSTRATION.md` | `adf9f644aea3` | guide ou scénario utilisateur classé dans la documentation utilisateur |
| 229 | `MATIGO/sauvegarde/PATCH_MANIFEST.md` | `08_archive/anciennes_livraisons/PATCH_MANIFEST.md` | `3a598052c8b3` | livraison ou manifeste historique conservé dans les archives |
| 230 | `MATIGO/sauvegarde/README.md` | `08_archive/anciennes_livraisons/README.md` | `b94620702e7e` | livraison ou manifeste historique conservé dans les archives |
| 231 | `MATIGO/sauvegarde/VALIDATION_REPORT.md` | `08_archive/anciennes_livraisons/VALIDATION_REPORT.md` | `f6eaf4415fce` | livraison ou manifeste historique conservé dans les archives |

## Vérification PHP

| Fichier | Résultat |
|---|---|
| `01_applications/api/app/Http/Controllers/Controller.php` | PASS |
| `01_applications/api/app/Http/Middleware/EnforceMatigoBackend2Access.php` | PASS |
| `01_applications/api/app/Http/Middleware/ForceJsonResponse.php` | PASS |
| `01_applications/api/app/Http/Middleware/IdempotencyMiddleware.php` | PASS |
| `01_applications/api/app/Http/Middleware/LoginRateLimit.php` | PASS |
| `01_applications/api/app/Http/Middleware/RequestCorrelationId.php` | PASS |
| `01_applications/api/app/Http/Middleware/RequireActiveUser.php` | PASS |
| `01_applications/api/app/Http/Middleware/VerifyMatigoPermission.php` | PASS |
| `01_applications/api/app/Modules/Assets/Application/AssetAssignmentService.php` | PASS |
| `01_applications/api/app/Modules/Assets/Infrastructure/Persistence/AffectationModel.php` | PASS |
| `01_applications/api/app/Modules/Assets/Infrastructure/Persistence/BienModel.php` | PASS |
| `01_applications/api/app/Modules/Assets/Presentation/Http/AssetAssignmentController.php` | PASS |
| `01_applications/api/app/Modules/Assets/Presentation/Http/MyAssetsController.php` | PASS |
| `01_applications/api/app/Modules/Audit/Application/AuditLogger.php` | PASS |
| `01_applications/api/app/Modules/Audit/Presentation/Http/AuditController.php` | PASS |
| `01_applications/api/app/Modules/Communication/Application/CommunicationService.php` | PASS |
| `01_applications/api/app/Modules/Communication/Presentation/Http/CommunicationController.php` | PASS |
| `01_applications/api/app/Modules/Documents/Application/DocumentService.php` | PASS |
| `01_applications/api/app/Modules/Documents/Presentation/Http/DocumentController.php` | PASS |
| `01_applications/api/app/Modules/Documents/Presentation/Http/OwnRequestDocumentsController.php` | PASS |
| `01_applications/api/app/Modules/Documents/Presentation/Http/RequestDocumentUploadController.php` | PASS |
| `01_applications/api/app/Modules/IdentityAccess/Application/Backend2PermissionMap.php` | PASS |
| `01_applications/api/app/Modules/IdentityAccess/Application/BackendComplementPermissionMap.php` | PASS |
| `01_applications/api/app/Modules/IdentityAccess/Application/MatigoRbacCatalog.php` | PASS |
| `01_applications/api/app/Modules/IdentityAccess/Application/PermissionChecker.php` | PASS |
| `01_applications/api/app/Modules/IdentityAccess/Infrastructure/Persistence/RoleModel.php` | PASS |
| `01_applications/api/app/Modules/IdentityAccess/Infrastructure/Persistence/UserModel.php` | PASS |
| `01_applications/api/app/Modules/IdentityAccess/Presentation/Http/AuthController.php` | PASS |
| `01_applications/api/app/Modules/IdentityAccess/Presentation/Http/LoanReadController.php` | PASS |
| `01_applications/api/app/Modules/IdentityAccess/Presentation/Http/ProfileController.php` | PASS |
| `01_applications/api/app/Modules/IdentityAccess/Presentation/Http/UserAdministrationController.php` | PASS |
| `01_applications/api/app/Modules/Inventory/Application/InventoryCountService.php` | PASS |
| `01_applications/api/app/Modules/Inventory/Application/InventoryReconciliationService.php` | PASS |
| `01_applications/api/app/Modules/Inventory/Application/RecordStockMovement.php` | PASS |
| `01_applications/api/app/Modules/Inventory/Domain/ValueObjects/DecimalAmount.php` | PASS |
| `01_applications/api/app/Modules/Inventory/Infrastructure/Persistence/ArticleModel.php` | PASS |
| `01_applications/api/app/Modules/Inventory/Infrastructure/Persistence/CategorieModel.php` | PASS |
| `01_applications/api/app/Modules/Inventory/Infrastructure/Persistence/MouvementStockModel.php` | PASS |
| `01_applications/api/app/Modules/Inventory/Presentation/Http/InventoryCountController.php` | PASS |
| `01_applications/api/app/Modules/Inventory/Presentation/Http/InventoryReconciliationController.php` | PASS |
| `01_applications/api/app/Modules/Inventory/Presentation/Http/StockController.php` | PASS |
| `01_applications/api/app/Modules/Loans/Application/LoanService.php` | PASS |
| `01_applications/api/app/Modules/Loans/Presentation/Http/LoanController.php` | PASS |
| `01_applications/api/app/Modules/Maintenance/Application/MaintenanceLifecycleService.php` | PASS |
| `01_applications/api/app/Modules/Maintenance/Domain/MaintenanceState.php` | PASS |
| `01_applications/api/app/Modules/Maintenance/Presentation/Http/IncidentReportController.php` | PASS |
| `01_applications/api/app/Modules/Maintenance/Presentation/Http/MaintenanceController.php` | PASS |
| `01_applications/api/app/Modules/Notifications/Presentation/Http/NotificationController.php` | PASS |
| `01_applications/api/app/Modules/Orders/Application/OrderService.php` | PASS |
| `01_applications/api/app/Modules/Orders/Presentation/Http/OrderController.php` | PASS |
| `01_applications/api/app/Modules/Procurement/Infrastructure/Persistence/CommandeModel.php` | PASS |
| `01_applications/api/app/Modules/Procurement/Infrastructure/Persistence/FournisseurModel.php` | PASS |
| `01_applications/api/app/Modules/Procurement/Infrastructure/Persistence/ReceptionModel.php` | PASS |
| `01_applications/api/app/Modules/Procurement/Presentation/Http/ProcurementController.php` | PASS |
| `01_applications/api/app/Modules/Receiving/Application/ReceivingService.php` | PASS |
| `01_applications/api/app/Modules/Receiving/Presentation/Http/ReceivingController.php` | PASS |
| `01_applications/api/app/Modules/Requests/Application/RequestService.php` | PASS |
| `01_applications/api/app/Modules/Requests/Infrastructure/Persistence/DemandeModel.php` | PASS |
| `01_applications/api/app/Modules/Requests/Infrastructure/Persistence/LigneDemandeModel.php` | PASS |
| `01_applications/api/app/Modules/Requests/Presentation/Http/RequestController.php` | PASS |
| `01_applications/api/app/Modules/Shared/Application/BusinessResourceCatalog.php` | PASS |
| `01_applications/api/app/Modules/Shared/Presentation/Http/BusinessResourceController.php` | PASS |
| `01_applications/api/app/Modules/Shared/Presentation/Http/ReferenceDataController.php` | PASS |
| `01_applications/api/app/Modules/System/Application/OutboxDispatcher.php` | PASS |
| `01_applications/api/app/Modules/System/Application/OutboxPublisher.php` | PASS |
| `01_applications/api/app/Modules/System/Presentation/Http/HealthController.php` | PASS |
| `01_applications/api/app/Modules/Workflow/Application/WorkflowActionService.php` | PASS |
| `01_applications/api/app/Modules/Workflow/Presentation/Http/WorkflowAdministrationController.php` | PASS |
| `01_applications/api/app/Modules/Workflow/Presentation/Http/WorkflowController.php` | PASS |
| `01_applications/api/app/Providers/AppServiceProvider.php` | PASS |
| `01_applications/api/bootstrap/app.php` | PASS |
| `01_applications/api/bootstrap/providers.php` | PASS |
| `01_applications/api/config/app.php` | PASS |
| `01_applications/api/config/auth.php` | PASS |
| `01_applications/api/config/cache.php` | PASS |
| `01_applications/api/config/cors.php` | PASS |
| `01_applications/api/config/database.php` | PASS |
| `01_applications/api/config/filesystems.php` | PASS |
| `01_applications/api/config/hashing.php` | PASS |
| `01_applications/api/config/logging.php` | PASS |
| `01_applications/api/config/mail.php` | PASS |
| `01_applications/api/config/matigo.php` | PASS |
| `01_applications/api/config/queue.php` | PASS |
| `01_applications/api/config/sanctum.php` | PASS |
| `01_applications/api/config/session.php` | PASS |
| `01_applications/api/database/migrations/2026_12_25_000001_create_matigo_extensions.php` | PASS |
| `01_applications/api/database/migrations/2026_12_25_000002_create_sanctum_tokens.php` | PASS |
| `01_applications/api/database/migrations/2026_12_25_000003_harden_stock_integrity.php` | PASS |
| `01_applications/api/database/migrations/2026_12_27_000004_create_inventory_snapshot.php` | PASS |
| `01_applications/api/database/seeders/DatabaseSeeder.php` | PASS |
| `01_applications/api/database/seeders/MatigoBootstrapAdminSeeder.php` | PASS |
| `01_applications/api/database/seeders/MatigoBusinessPermissionSeeder.php` | PASS |
| `01_applications/api/database/seeders/MatigoComplementPermissionSeeder.php` | PASS |
| `01_applications/api/database/seeders/MatigoPermissionSeeder.php` | PASS |
| `01_applications/api/database/seeders/MatigoRbacSeeder.php` | PASS |
| `01_applications/api/database/seeders/MatigoWorkflowConfigurationSeeder.php` | PASS |
| `01_applications/api/public/index.php` | PASS |
| `01_applications/api/routes/api/matigo_complements.php` | PASS |
| `01_applications/api/routes/api/v1.php` | PASS |
| `01_applications/api/routes/api.php` | PASS |
| `01_applications/api/routes/console.php` | PASS |
| `01_applications/api/tests/Feature/HealthEndpointTest.php` | PASS |
| `01_applications/api/tests/TestCase.php` | PASS |
| `01_applications/api/tests/Unit/ApiRouteRegistrationTest.php` | PASS |
| `01_applications/api/tests/Unit/Backend2PermissionMapComplementSeparationTest.php` | PASS |
| `01_applications/api/tests/Unit/Backend2PermissionMapTest.php` | PASS |
| `01_applications/api/tests/Unit/BackendComplementPermissionMapTest.php` | PASS |
| `01_applications/api/tests/Unit/BusinessResourceCatalogTest.php` | PASS |
| `01_applications/api/tests/Unit/DecimalAmountTest.php` | PASS |
| `01_applications/api/tests/Unit/MaintenanceStateTest.php` | PASS |
| `01_applications/api/tests/Unit/MatigoRbacCatalogTest.php` | PASS |
| `01_applications/api/tools/verify-business-package.php` | PASS |
| `01_applications/api/tools/verify-complement-rbac-map.php` | PASS |
| `01_applications/api/tools/verify-decimal.php` | PASS |
| `01_applications/api/tools/verify-release.php` | PASS |

## Limites de validation

- Le contrôle PHP a été effectué avec `php -l` sur les fichiers PHP du backend actif.
- Les tests Laravel/PHPUnit, l’exécution HTTP, les migrations et l’intégration PostgreSQL ne sont pas certifiés par cette opération.
- Flutter SDK n’est pas disponible dans l’environnement de fabrication : `flutter pub get`, analyse Dart et build Android/iOS ne sont pas exécutés.
- Les dépendances Vue ne sont pas installées durant la réorganisation : `npm install`, `vue-tsc` et `vite build` restent à exécuter localement.
- Le modèle Nginx et le script de sauvegarde sont des modèles opérationnels à adapter à l’environnement réel.

## Provenance du backend actif

- Archive intégrée : `08_archive/anciennes_livraisons/MATIGO_BACKEND_FINAL_LOTS_2_3_V1_2_0.zip` (source d’extraction conservée parmi les fichiers d’origine).
- SHA-256 de la livraison V1.2.0 : `948b3eb5e54b0ee3340830295b625b696005d2709109299f56aee59353126c7d`
- Fichiers extraits de la livraison : 176
- Fichiers PHP actifs contrôlés : 115

## Sauvegarde source

- La copie binaire intégrale de l’archive source reçue est conservée dans `08_archive/source_archive/MATIGO_SOURCE_ORIGINAL.zip`.


## Correctif de visibilité et de traçabilité du backend — V2.1

Après retour utilisateur, l'emplacement du backend et la conservation des deux paquets sources ont été rendus explicites.

- Backend Laravel 12 actif : `01_applications/api/`.
- Paquet source complet `MATIGO_BACKEND_BUSINESS_MODULES` : `01_applications/api/_integration_sources/MATIGO_BACKEND_BUSINESS_MODULES/` (41 fichiers copiés depuis l'archive initiale).
- Paquet source complet `MATIGO_BACKEND1_COMPLEMENTS` : `01_applications/api/_integration_sources/MATIGO_BACKEND1_COMPLEMENTS/` (36 fichiers copiés depuis l'archive initiale).
- Code opérationnel intégré : `01_applications/api/app/Modules/`, `01_applications/api/routes/`, `01_applications/api/database/`.
- Comparaison SHA-256 source/actif : `07_quality/rapports/backend/INTEGRATION_SOURCES_COMPARISON.csv`.
- Les deux paquets sont également conservés dans les archives historiques ; aucune source originale n'a été supprimée.

| Mesure | Valeur |
|---|---:|
| Fichiers source originaux annoncés dans l'archive | 231 |
| Fichiers d'origine déjà conservés dans V2 | 231 |
| Fichiers des deux paquets rendus à nouveau visibles dans le backend | 77 (copies de référence supplémentaires) |
| Fichiers source originaux manquants | 0 |

Les sources des paquets sont conservées comme références ; leurs variantes ne doivent pas être copiées par-dessus les fichiers actifs V1.2.0.
