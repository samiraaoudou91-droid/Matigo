<?php

declare(strict_types=1);

use App\Modules\System\Application\OutboxDispatcher;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('matigo:about', function (): void {
    $this->info('MATIGO Backend API v1.2 COMPLEMENTS');
})->purpose('Affiche les informations du backend MATIGO');

Artisan::command('matigo:idempotency-prune', function (): void {
    $deleted = DB::table('MATIGO_IDEMPOTENCY_KEY')->where('expire_le', '<=', now())->delete();
    $this->info("Clés d’idempotence expirées supprimées : {$deleted}");
})->purpose('Supprime les clés d’idempotence expirées');

Artisan::command('matigo:outbox:dispatch {--limit=50}', function (OutboxDispatcher $dispatcher): int {
    $limit = max(1, min(200, (int) $this->option('limit')));
    $result = $dispatcher->dispatchPending($limit);
    $this->info("Outbox : {$result['processed']} traité(s), {$result['failed']} en échec, {$result['skipped']} ignoré(s).");
    return $result['failed'] > 0
        ? \Symfony\Component\Console\Command\Command::FAILURE
        : \Symfony\Component\Console\Command\Command::SUCCESS;
})->purpose('Traite les événements Outbox MATIGO et génère les notifications internes');

Schedule::command('matigo:idempotency-prune')->daily();
Schedule::command('matigo:outbox:dispatch')->everyMinute()->withoutOverlapping();
