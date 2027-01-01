<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\Maintenance\Domain\MaintenanceState;
use PHPUnit\Framework\TestCase;

final class MaintenanceStateTest extends TestCase
{
    public function test_only_a_planned_operation_can_start(): void
    {
        self::assertTrue(MaintenanceState::canStartOperation(MaintenanceState::OPERATION_PLANNED));
        self::assertFalse(MaintenanceState::canStartOperation(MaintenanceState::OPERATION_IN_PROGRESS));
        self::assertFalse(MaintenanceState::canStartOperation(MaintenanceState::OPERATION_COMPLETED));
    }

    public function test_only_an_operation_in_progress_can_be_completed(): void
    {
        self::assertTrue(MaintenanceState::canCompleteOperation(MaintenanceState::OPERATION_IN_PROGRESS));
        self::assertFalse(MaintenanceState::canCompleteOperation(MaintenanceState::OPERATION_PLANNED));
        self::assertFalse(MaintenanceState::canCompleteOperation(MaintenanceState::OPERATION_COMPLETED));
    }
}
