<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ApiRouteRegistrationTest extends TestCase
{
    private function routeSource(string $relativePath): string
    {
        $path = dirname(__DIR__, 2).'/routes/'.$relativePath;
        self::assertFileExists($path);
        $source = file_get_contents($path);
        self::assertIsString($source);

        return $source;
    }

    public function test_get_loans_is_declared_once_and_owned_by_the_complement_rbac_map(): void
    {
        $api = $this->routeSource('api.php');
        $business = $this->routeSource('api/v1.php');
        $complements = $this->routeSource('api/matigo_complements.php');

        self::assertSame(0, substr_count($api, "Route::get('/prets'"));
        self::assertSame(0, substr_count($business, "Route::get('/prets'"));
        self::assertSame(1, substr_count($complements, "Route::get('/prets', [LoanReadController::class, 'index'])"));
        self::assertStringContainsString("->name('api.v1.loans.index.compat')", $complements);
    }

    public function test_inventory_start_and_close_are_owned_only_by_snapshot_reconciliation(): void
    {
        $business = $this->routeSource('api/v1.php');
        $complements = $this->routeSource('api/matigo_complements.php');

        self::assertStringNotContainsString("Route::post('/campagnes-inventaire/{campaignId}/demarrer'", $business);
        self::assertStringNotContainsString("Route::post('/campagnes-inventaire/{campaignId}/cloturer'", $business);
        self::assertStringContainsString("[InventoryReconciliationController::class, 'start']", $complements);
        self::assertStringContainsString("[InventoryReconciliationController::class, 'close']", $complements);
    }

    public function test_maintenance_writes_are_not_exposed_by_the_generic_resource_loop(): void
    {
        $business = $this->routeSource('api/v1.php');
        $complements = $this->routeSource('api/matigo_complements.php');

        self::assertStringNotContainsString("'operations-maintenance'];", $business);
        self::assertStringContainsString("Route::get('/operations-maintenance'", $business);
        self::assertStringContainsString("Route::post('/operations-maintenance', [MaintenanceController::class, 'schedule'])", $complements);
        self::assertStringContainsString("Route::match(['put', 'patch'], '/operations-maintenance/{id}'", $complements);
    }
}
