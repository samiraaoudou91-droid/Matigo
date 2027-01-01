<?php

declare(strict_types=1);

namespace App\Modules\Maintenance\Domain;

final class MaintenanceState
{
    public const OPERATION_PLANNED = 'PLANIFIEE';
    public const OPERATION_IN_PROGRESS = 'EN_COURS';
    public const OPERATION_COMPLETED = 'TERMINEE';
    public const INCIDENT_REPORTED = 'SIGNALE';
    public const INCIDENT_IN_PROGRESS = 'EN_COURS';
    public const INCIDENT_RESOLVED = 'RESOLU';

    public static function canStartOperation(string $status): bool
    {
        return $status === self::OPERATION_PLANNED;
    }

    public static function canCompleteOperation(string $status): bool
    {
        return $status === self::OPERATION_IN_PROGRESS;
    }
}
