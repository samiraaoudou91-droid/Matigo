<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('matigo:about', function (): void {
    $this->info('MATIGO Backend API v1.1 HARDENED');
})->purpose('Affiche les informations du backend MATIGO');

Artisan::command('matigo:idempotency-prune', function (): void {
    $deleted = DB::table('MATIGO_IDEMPOTENCY_KEY')->where('expire_le', '<=', now())->delete();
    $this->info("Clés d’idempotence expirées supprimées : {$deleted}");
})->purpose('Supprime les clés d’idempotence expirées');

Schedule::command('matigo:idempotency-prune')->daily();
