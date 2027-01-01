<?php

declare(strict_types=1);

use App\Modules\IdentityAccess\Presentation\Http\AuthController;
use App\Modules\System\Presentation\Http\HealthController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', HealthController::class)->name('api.v1.health');

    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('matigo.login')
        ->name('api.v1.auth.login');

    Route::middleware(['auth:sanctum', 'active.user', 'throttle:matigo-api'])->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('api.v1.auth.logout');
        Route::get('/auth/me', [AuthController::class, 'me'])->name('api.v1.auth.me');

        // Le paquet Backend 2 est intégré ici, dans le périmètre authentifié /api/v1.
        // Son fichier reste strictement inchangé.
        $businessRoutes = __DIR__.'/api/v1.php';
        if (is_file($businessRoutes)) {
            require $businessRoutes;
        }

        // Les compléments Backend 1 sont chargés après Backend 2 afin de surcharger
        // explicitement GET /prets et les transitions de campagne d’inventaire.
        require __DIR__.'/api/matigo_complements.php';
    });
});
