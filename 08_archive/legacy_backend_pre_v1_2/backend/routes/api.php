<?php

use App\Modules\IdentityAccess\Presentation\Http\AuthController;
use App\Modules\System\Presentation\Http\HealthController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', HealthController::class)->name('api.v1.health');
    Route::prefix('auth')->group(function (): void {
        Route::post('/login', [AuthController::class, 'login'])->middleware('matigo.login')->name('api.v1.auth.login');
        Route::middleware(['auth:sanctum','active.user','throttle:matigo-api'])->group(function (): void {
            Route::post('/logout', [AuthController::class, 'logout'])->name('api.v1.auth.logout');
            Route::get('/me', [AuthController::class, 'me'])->name('api.v1.auth.me');
        });
    });
});
