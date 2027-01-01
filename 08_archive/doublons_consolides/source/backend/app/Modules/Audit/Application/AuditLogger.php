<?php

declare(strict_types=1);

namespace App\Modules\Audit\Application;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Service central d'audit. À appeler dans la transaction du cas d'utilisation. */
final class AuditLogger
{

    public function record(
        string $action,
        string $entity,
        ?int $recordId,
        ?int $userId,
        ?string $ipAddress = null,
        ?string $details = null,
        array $before = [],
        array $after = [],
    ): int {
        if (trim($action) === '' || mb_strlen($action) > 80 || trim($entity) === '' || mb_strlen($entity) > 100) {
            throw new InvalidArgumentException('Action ou entité d’audit invalide.');
        }
        if ($recordId !== null && $recordId <= 0) {
            throw new InvalidArgumentException('Identifiant d’enregistrement invalide.');
        }
        if ($details !== null && mb_strlen($details) > 10000) {
            throw new InvalidArgumentException('Les détails d’audit sont trop volumineux.');
        }

        $id = DB::table('JOURNAL_AUDIT')->insertGetId([
            'date_action' => now(),
            'action' => $action,
            'entite_concernee' => $entity,
            'identifiant_enregistrement' => $recordId,
            'adresse_ip' => $this->validIpOrNull($ipAddress),
            'details' => $details,
            'valeur_avant' => $before === [] ? null : json_encode($this->redact($before), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
            'valeur_apres' => $after === [] ? null : json_encode($this->redact($after), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
            'id_user' => $userId,
        ], 'id_journal');

        return (int) $id;
    }

    private function redact(array $data): array
    {
        $safe = [];
        foreach ($data as $key => $value) {
            $normalizedKey = preg_replace('/[^a-z0-9]/', '', mb_strtolower((string) $key));
            $sensitiveKeys = ['password', 'motdepasse', 'token', 'accesstoken', 'refreshtoken', 'authorization', 'secret', 'apikey', 'contenufichier', 'filecontent'];
            if (in_array($normalizedKey, $sensitiveKeys, true)) {
                $safe[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $safe[$key] = $this->redact($value);
            } else {
                $safe[$key] = $value;
            }
        }
        return $safe;
    }

    private function validIpOrNull(?string $ip): ?string
    {
        if ($ip === null || $ip === '') {
            return null;
        }
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : null;
    }
}
