<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Http\Request;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // La limite de connexion exacte (en secondes) est appliquée par LoginRateLimit.
        // Cette limite API générale protège les endpoints authentifiés.
        \Illuminate\Support\Facades\RateLimiter::for('matigo-api', fn (Request $request) =>
            \Illuminate\Cache\RateLimiting\Limit::perMinute(120)
                ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip()))
        );
    }
}
