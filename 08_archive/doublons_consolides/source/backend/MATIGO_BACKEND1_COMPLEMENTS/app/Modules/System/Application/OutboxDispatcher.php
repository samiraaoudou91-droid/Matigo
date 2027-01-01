<?php

declare(strict_types=1);

namespace App\Modules\System\Application;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

final class OutboxDispatcher
{
    private const MAX_ATTEMPTS = 5;

    /** @return array{processed:int,failed:int,skipped:int} */
    public function dispatchPending(int $limit = 50): array
    {
        $limit = max(1, min(200, $limit));
        $ids = DB::table('MATIGO_OUTBOX')
            ->where('statut', 'EN_ATTENTE')
            ->where('disponible_le', '<=', now())
            ->orderBy('id_event')
            ->limit($limit)
            ->pluck('id_event')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $result = ['processed' => 0, 'failed' => 0, 'skipped' => 0];
        foreach ($ids as $id) {
            try {
                $didProcess = DB::transaction(function () use ($id): bool {
                    $event = DB::table('MATIGO_OUTBOX')->where('id_event', $id)->lockForUpdate()->first();
                    if (!$event || $event->statut !== 'EN_ATTENTE' || \Carbon\Carbon::parse($event->disponible_le)->isFuture()) {
                        return false;
                    }

                    if (is_array($event->payload)) {
                        $payload = $event->payload;
                    } elseif (is_object($event->payload)) {
                        $payload = (array) $event->payload;
                    } elseif (is_string($event->payload)) {
                        $payload = json_decode($event->payload, true, 512, JSON_THROW_ON_ERROR);
                    } else {
                        throw new RuntimeException('Payload Outbox invalide.');
                    }
                    if (!is_array($payload)) {
                        throw new RuntimeException('Payload Outbox invalide.');
                    }

                    $this->handle($event->event_type, $payload);
                    DB::table('MATIGO_OUTBOX')->where('id_event', $id)->update([
                        'statut' => 'TRAITE',
                        'tentatives' => (int) $event->tentatives + 1,
                        'traite_le' => now(),
                        'erreur' => null,
                        'updated_at' => now(),
                    ]);
                    return true;
                }, 3);

                $result[$didProcess ? 'processed' : 'skipped']++;
            } catch (Throwable $exception) {
                $this->registerFailure($id, $exception);
                $result['failed']++;
            }
        }

        return $result;
    }

    /** @param array<string,mixed> $payload */
    private function handle(string $eventType, array $payload): void
    {
        if ($eventType !== 'MATIGO.NOTIFICATION.REQUESTED') {
            throw new RuntimeException('Type d’événement Outbox non pris en charge : '.$eventType);
        }

        $userIds = array_values(array_unique(array_filter(array_map('intval', is_array($payload['user_ids'] ?? null) ? $payload['user_ids'] : []), static fn (int $id): bool => $id > 0)));
        $title = trim((string) ($payload['titre'] ?? ''));
        $content = trim((string) ($payload['contenu'] ?? ''));
        $type = trim((string) ($payload['type_notification'] ?? 'SYSTEME'));
        if ($userIds === [] || $title === '' || mb_strlen($title) > 150 || $content === '' || mb_strlen($content) > 10000 || mb_strlen($type) > 50) {
            throw new RuntimeException('Données de notification Outbox invalides.');
        }

        $activeUserIds = DB::table('UTILISATEUR')->whereIn('id_user', $userIds)->where('statut', 'ACTIF')->pluck('id_user')->map(static fn ($id): int => (int) $id)->all();
        if ($activeUserIds === []) {
            return;
        }

        $now = now();
        $rows = array_map(static fn (int $userId): array => [
            'titre' => $title,
            'contenu' => $content,
            'type_notification' => $type,
            'statut_lecture' => 'NON_LUE',
            'date_envoi' => $now,
            'id_user' => $userId,
        ], $activeUserIds);
        DB::table('NOTIFICATION')->insert($rows);
    }

    private function registerFailure(int $id, Throwable $exception): void
    {
        DB::transaction(function () use ($id, $exception): void {
            $event = DB::table('MATIGO_OUTBOX')->where('id_event', $id)->lockForUpdate()->first();
            if (!$event || $event->statut !== 'EN_ATTENTE') {
                return;
            }

            $attempts = (int) $event->tentatives + 1;
            $terminal = $attempts >= self::MAX_ATTEMPTS;
            $delaySeconds = min(3600, 15 * (2 ** min($attempts - 1, 8)));
            DB::table('MATIGO_OUTBOX')->where('id_event', $id)->update([
                'statut' => $terminal ? 'ECHEC' : 'EN_ATTENTE',
                'tentatives' => $attempts,
                'disponible_le' => now()->addSeconds($delaySeconds),
                'erreur' => Str::limit($exception->getMessage(), 2000),
                'updated_at' => now(),
            ]);
        }, 3);
    }
}
