<?php

declare(strict_types=1);

use App\Modules\Assets\Presentation\Http\AssetAssignmentController;
use App\Modules\Audit\Presentation\Http\AuditController;
use App\Modules\Communication\Presentation\Http\CommunicationController;
use App\Modules\Documents\Presentation\Http\DocumentController;
use App\Modules\IdentityAccess\Presentation\Http\UserAdministrationController;
use App\Modules\Inventory\Presentation\Http\InventoryCountController;
use App\Modules\Inventory\Presentation\Http\StockController;
use App\Modules\Loans\Presentation\Http\LoanController;
use App\Modules\Notifications\Presentation\Http\NotificationController;
use App\Modules\Orders\Presentation\Http\OrderController;
use App\Modules\Procurement\Presentation\Http\ProcurementController;
use App\Modules\Receiving\Presentation\Http\ReceivingController;
use App\Modules\Requests\Presentation\Http\RequestController;
use App\Modules\Shared\Presentation\Http\BusinessResourceController;
use App\Modules\Workflow\Presentation\Http\WorkflowController;
use App\Modules\Workflow\Presentation\Http\WorkflowAdministrationController;
use Illuminate\Support\Facades\Route;

// Ce fichier doit être inclus dans le groupe /api/v1 déjà authentifié du routes/api.php existant.

// Ressources de référence — aucune suppression physique n'est exposée.
$resources = ['categories','articles','fournisseurs','biens','incidents','campagnes-inventaire','operations-maintenance'];
foreach ($resources as $resource) {
    Route::get('/'.$resource, [BusinessResourceController::class, 'index'])->defaults('resource', $resource);
    Route::post('/'.$resource, [BusinessResourceController::class, 'store'])->defaults('resource', $resource)->middleware('matigo.idempotent');
    Route::get('/'.$resource.'/{id}', [BusinessResourceController::class, 'show'])->whereNumber('id')->defaults('resource', $resource);
    Route::match(['put','patch'], '/'.$resource.'/{id}', [BusinessResourceController::class, 'update'])->whereNumber('id')->defaults('resource', $resource)->middleware('matigo.idempotent');
}

// Demandes et workflow de validation.
Route::get('/demandes', [RequestController::class, 'index']);
Route::post('/demandes', [RequestController::class, 'store'])->middleware('matigo.idempotent');
Route::get('/demandes/{id}', [RequestController::class, 'show'])->whereNumber('id');
Route::match(['put','patch'], '/demandes/{id}', [RequestController::class, 'update'])->whereNumber('id')->middleware('matigo.idempotent');
Route::post('/demandes/{id}/soumettre', [RequestController::class, 'submit'])->whereNumber('id')->middleware('matigo.idempotent');
Route::get('/administration/workflows', [WorkflowAdministrationController::class, 'index']);
Route::post('/administration/workflows', [WorkflowAdministrationController::class, 'store'])->middleware('matigo.idempotent');
Route::get('/administration/workflows/{id}', [WorkflowAdministrationController::class, 'show'])->whereNumber('id');
Route::post('/administration/workflows/{id}/etapes', [WorkflowAdministrationController::class, 'addStep'])->whereNumber('id')->middleware('matigo.idempotent');
Route::post('/administration/workflows/{id}/activer', [WorkflowAdministrationController::class, 'activate'])->whereNumber('id')->middleware('matigo.idempotent');
Route::get('/workflows/en-attente', [WorkflowController::class, 'pending']);
Route::post('/workflows/{id}/actions', [WorkflowController::class, 'actions'])->whereNumber('id')->middleware('matigo.idempotent');
Route::get('/workflows/{id}/historique', [WorkflowController::class, 'history'])->whereNumber('id');

// Approvisionnement, commandes et réceptions.
Route::get('/approvisionnements', [ProcurementController::class, 'index']);
Route::post('/approvisionnements', [ProcurementController::class, 'store'])->middleware('matigo.idempotent');
Route::get('/commandes', [OrderController::class, 'index']);
Route::post('/commandes', [OrderController::class, 'store'])->middleware('matigo.idempotent');
Route::get('/commandes/{id}', [OrderController::class, 'show'])->whereNumber('id');
Route::get('/receptions', [ReceivingController::class, 'index']);
Route::post('/receptions', [ReceivingController::class, 'store'])->middleware('matigo.idempotent');
Route::get('/receptions/{id}', [ReceivingController::class, 'show'])->whereNumber('id');
Route::post('/receptions/{id}/valider', [ReceivingController::class, 'validateReceipt'])->whereNumber('id')->middleware('matigo.idempotent');

// Stocks et mouvements de stock.
Route::get('/stocks', [StockController::class, 'index']);
Route::get('/stocks/mouvements', [StockController::class, 'movements']);
Route::post('/stocks/mouvements', [StockController::class, 'storeMovement'])->middleware('matigo.idempotent');

// Patrimoine, affectations et inventaires physiques unitaires.
Route::get('/affectations', [AssetAssignmentController::class, 'index']);
Route::post('/biens/{assetId}/affectations', [AssetAssignmentController::class, 'assign'])->whereNumber('assetId')->middleware('matigo.idempotent');
Route::post('/affectations/{assignmentId}/restituer', [AssetAssignmentController::class, 'release'])->whereNumber('assignmentId')->middleware('matigo.idempotent');
Route::get('/biens/{assetId}/historique', [AssetAssignmentController::class, 'history'])->whereNumber('assetId');
Route::post('/campagnes-inventaire/{campaignId}/demarrer', [InventoryCountController::class, 'start'])->whereNumber('campaignId')->middleware('matigo.idempotent');
Route::post('/campagnes-inventaire/{campaignId}/releves', [InventoryCountController::class, 'record'])->whereNumber('campaignId')->middleware('matigo.idempotent');
Route::get('/campagnes-inventaire/{campaignId}/resultats', [InventoryCountController::class, 'results'])->whereNumber('campaignId');
Route::post('/campagnes-inventaire/{campaignId}/cloturer', [InventoryCountController::class, 'close'])->whereNumber('campaignId')->middleware('matigo.idempotent');

// Prêts.
Route::get('/prets', [LoanController::class, 'index']);
Route::post('/prets', [LoanController::class, 'store'])->middleware('matigo.idempotent');
Route::get('/prets/{id}', [LoanController::class, 'show'])->whereNumber('id');
Route::post('/lignes-prets/{lineId}/restituer', [LoanController::class, 'returnAsset'])->whereNumber('lineId')->middleware('matigo.idempotent');

// Documents privés : le transfert de fichier n'utilise pas le middleware d'idempotence.
Route::get('/documents', [DocumentController::class, 'index']);
Route::post('/documents', [DocumentController::class, 'store']);
Route::get('/documents/{id}/telecharger', [DocumentController::class, 'download'])->whereNumber('id');

// Communication et notifications.
Route::get('/conversations', [CommunicationController::class, 'conversations']);
Route::post('/conversations', [CommunicationController::class, 'createConversation'])->middleware('matigo.idempotent');
Route::get('/conversations/{id}/messages', [CommunicationController::class, 'messages'])->whereNumber('id');
Route::post('/conversations/{id}/messages', [CommunicationController::class, 'sendMessage'])->whereNumber('id')->middleware('matigo.idempotent');
Route::get('/notifications', [NotificationController::class, 'index']);
Route::post('/notifications/{id}/lire', [NotificationController::class, 'markRead'])->whereNumber('id')->middleware('matigo.idempotent');

// Administration, habilitations et audit.
Route::get('/administration/utilisateurs', [UserAdministrationController::class, 'users']);
Route::post('/administration/utilisateurs', [UserAdministrationController::class, 'createUser'])->middleware('matigo.idempotent');
Route::patch('/administration/utilisateurs/{id}', [UserAdministrationController::class, 'updateUser'])->whereNumber('id')->middleware('matigo.idempotent');
Route::get('/administration/roles', [UserAdministrationController::class, 'roles']);
Route::put('/administration/roles/{roleId}/permissions', [UserAdministrationController::class, 'syncRolePermissions'])->whereNumber('roleId')->middleware('matigo.idempotent');
Route::get('/audit', [AuditController::class, 'index']);
