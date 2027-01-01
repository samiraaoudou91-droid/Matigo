<?php

declare(strict_types=1);

use App\Modules\IdentityAccess\Presentation\Http\LoanReadController;
use App\Modules\Inventory\Presentation\Http\InventoryReconciliationController;
use App\Modules\Maintenance\Presentation\Http\MaintenanceController;
use App\Modules\Shared\Presentation\Http\ReferenceDataController;
use Illuminate\Support\Facades\Route;

// Correction additive : remplace la route GET /prets du Backend 2,
// dont LoanController::index() utilise une propriété $permissions non déclarée.
Route::get('/prets', [LoanReadController::class, 'index'])->name('api.v1.loans.index.compat');

// Le démarrage et la clôture passent par le snapshot et le rapprochement complet.
Route::post('/campagnes-inventaire/{campaignId}/demarrer', [InventoryReconciliationController::class, 'start'])
    ->whereNumber('campaignId')->middleware('matigo.idempotent')->name('api.v1.inventory.start');
Route::post('/campagnes-inventaire/{campaignId}/cloturer', [InventoryReconciliationController::class, 'close'])
    ->whereNumber('campaignId')->middleware('matigo.idempotent')->name('api.v1.inventory.close');
Route::get('/campagnes-inventaire/{campaignId}/rapprochement', [InventoryReconciliationController::class, 'report'])
    ->whereNumber('campaignId')->name('api.v1.inventory.reconciliation');

// Le catalogue générique Backend 2 permet de créer une opération sans appliquer
// toutes les règles du cycle métier. Ces routes tardives remplacent POST/PUT/PATCH.
Route::post('/operations-maintenance', [MaintenanceController::class, 'schedule'])
    ->middleware('matigo.idempotent')->name('api.v1.maintenance.schedule.catalog-compat');
Route::match(['put', 'patch'], '/operations-maintenance/{id}', [MaintenanceController::class, 'updateEstimate'])
    ->whereNumber('id')->middleware('matigo.idempotent')->name('api.v1.maintenance.estimate.catalog-compat');

// Cycle de vie des opérations de maintenance.
Route::get('/maintenance/incidents', [MaintenanceController::class, 'incidents'])->name('api.v1.maintenance.incidents');
Route::get('/maintenance/operations', [MaintenanceController::class, 'operations'])->name('api.v1.maintenance.operations');
Route::post('/maintenance/operations', [MaintenanceController::class, 'schedule'])
    ->middleware('matigo.idempotent')->name('api.v1.maintenance.schedule');
Route::post('/maintenance/operations/{id}/demarrer', [MaintenanceController::class, 'start'])
    ->whereNumber('id')->middleware('matigo.idempotent')->name('api.v1.maintenance.start');
Route::post('/maintenance/operations/{id}/terminer', [MaintenanceController::class, 'complete'])
    ->whereNumber('id')->middleware('matigo.idempotent')->name('api.v1.maintenance.complete');

// Administration des deux référentiels absents du catalogue générique Backend 2.
// Le segment {resource} explicite évite toute ambiguïté d'ordre des paramètres.
Route::get('/referentiels/{resource}', [ReferenceDataController::class, 'index'])
    ->where('resource', 'services|organismes')->name('api.v1.referentials.index');
Route::post('/referentiels/{resource}', [ReferenceDataController::class, 'store'])
    ->where('resource', 'services|organismes')->middleware('matigo.idempotent')->name('api.v1.referentials.store');
Route::get('/referentiels/{resource}/{id}', [ReferenceDataController::class, 'show'])
    ->where(['resource' => 'services|organismes', 'id' => '[0-9]+'])->name('api.v1.referentials.show');
Route::match(['put', 'patch'], '/referentiels/{resource}/{id}', [ReferenceDataController::class, 'update'])
    ->where(['resource' => 'services|organismes', 'id' => '[0-9]+'])
    ->middleware('matigo.idempotent')->name('api.v1.referentials.update');
