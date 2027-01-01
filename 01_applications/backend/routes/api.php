<?php

declare(strict_types=1);

use App\Http\Middleware\EnforceMatigoBackend2Access;
use App\Modules\Assets\Presentation\Http\MyAssetsController;
use App\Modules\Documents\Presentation\Http\RequestDocumentUploadController;
use App\Modules\Documents\Presentation\Http\OwnRequestDocumentsController;
use App\Modules\IdentityAccess\Presentation\Http\AuthController;
use App\Modules\IdentityAccess\Presentation\Http\ProfileController;
use App\Modules\Maintenance\Presentation\Http\IncidentReportController;
use App\Modules\System\Presentation\Http\HealthController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', HealthController::class)->name('api.v1.health');
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('matigo.login')->name('api.v1.auth.login');

    Route::middleware(['auth:sanctum', 'active.user', 'throttle:matigo-api'])->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('api.v1.auth.logout');
        Route::get('/auth/me', [AuthController::class, 'me'])->name('api.v1.auth.me');
        Route::patch('/auth/profile', [ProfileController::class, 'update'])
            ->middleware('matigo.permission:profile.update.self')->name('api.v1.auth.profile.update');
        Route::get('/mes-biens', [MyAssetsController::class, 'index'])
            ->middleware('matigo.permission:asset.read.own')->name('api.v1.assets.own');
        Route::post('/incidents/signaler', [IncidentReportController::class, 'store'])
            ->middleware('matigo.permission:maintenance.report')->name('api.v1.incidents.report');
        Route::get('/demandes/{id}/documents', [OwnRequestDocumentsController::class, 'index'])
            ->whereNumber('id')->middleware('matigo.permission:document.read.own.request')->name('api.v1.requests.documents.index-own');
        Route::post('/demandes/{id}/documents', [RequestDocumentUploadController::class, 'store'])
            ->whereNumber('id')->middleware('matigo.permission:document.upload.own.request')->name('api.v1.requests.documents.upload-own');

        // Les routes métier passent toutes par le pare-feu RBAC central ; toute route non mappée est refusée.
        $businessRoutes = __DIR__ . '/api/v1.php';
        if (is_file($businessRoutes)) {
            Route::middleware([EnforceMatigoBackend2Access::class])->group(function () use ($businessRoutes): void {
                require $businessRoutes;
            });
        }

        // Les routes complémentaires disposent de noms et d’une allowlist RBAC dédiés.
        $complementRoutes = __DIR__ . '/api/matigo_complements.php';
        if (is_file($complementRoutes)) {
            Route::middleware([EnforceMatigoBackend2Access::class])->group(function () use ($complementRoutes): void {
                require $complementRoutes;
            });
        }
    });
});
