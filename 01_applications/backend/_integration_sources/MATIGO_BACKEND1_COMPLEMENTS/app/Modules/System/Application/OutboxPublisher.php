<?php

declare(strict_types=1);

namespace App\Modules\System\Application;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class OutboxPublisher
{
    /** @param list<int> $userIds */
    public function requestNotification(array $userIds, string $title, string $content, string $type): ?int
    {
        $recipients = array_values(array_unique(array_filter(array_map('intval', $userIds), static fn (int $id): bool => $id > 0)));
        if ($recipients === []) {
            return null;
        }
        $title = trim($title);
        $content = trim($content);
        $type = trim($type);
        if ($title === '' || mb_strlen($title) > 150 || $content === '' || mb_strlen($content) > 10000 || $type === '' || mb_strlen($type) > 50) {
            throw new InvalidArgumentException('Contenu de notification invalide.');
        }

        $payload = json_encode([
            'user_ids' => $recipients,
            'titre' => $title,
            'contenu' => $content,
            'type_notification' => $type,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return (int) DB::table('MATIGO_OUTBOX')->insertGetId([
            'event_type' => 'MATIGO.NOTIFICATION.REQUESTED',
            'payload' => $payload,
            'statut' => 'EN_ATTENTE',
            'tentatives' => 0,
            'disponible_le' => now(),
            'traite_le' => null,
            'erreur' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_event');
    }
}
