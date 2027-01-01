<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\IdentityAccess\Application\BackendComplementPermissionMap;
use PHPUnit\Framework\TestCase;

final class BackendComplementPermissionMapTest extends TestCase
{
    public function test_every_complement_route_has_an_explicit_method_permission(): void
    {
        $expected = [
            'api.v1.inventory.start' => ['POST' => 'inventory.manage'],
            'api.v1.inventory.close' => ['POST' => 'inventory.campaign.close'],
            'api.v1.inventory.reconciliation' => ['GET' => 'inventory.read'],
            'api.v1.maintenance.incidents' => ['GET' => 'maintenance.read'],
            'api.v1.maintenance.operations' => ['GET' => 'maintenance.read'],
            'api.v1.maintenance.schedule' => ['POST' => 'maintenance.manage'],
            'api.v1.maintenance.start' => ['POST' => 'maintenance.manage'],
            'api.v1.maintenance.complete' => ['POST' => 'maintenance.manage'],
            'api.v1.maintenance.schedule.catalog-compat' => ['POST' => 'maintenance.manage'],
            'api.v1.maintenance.estimate.catalog-compat' => [
                'PUT' => 'maintenance.manage', 'PATCH' => 'maintenance.manage',
            ],
            'api.v1.referentials.index' => ['GET' => 'referential.read'],
            'api.v1.referentials.store' => ['POST' => 'referential.manage'],
            'api.v1.referentials.show' => ['GET' => 'referential.read'],
            'api.v1.referentials.update' => [
                'PUT' => 'referential.manage', 'PATCH' => 'referential.manage',
            ],
            'api.v1.loans.index.compat' => ['GET' => ['loan.read', 'loan.manage']],
        ];

        self::assertSame(array_keys($expected), BackendComplementPermissionMap::routeNames());
        foreach ($expected as $routeName => $methods) {
            self::assertTrue(BackendComplementPermissionMap::owns($routeName));
            foreach ($methods as $method => $permission) {
                self::assertSame($permission, BackendComplementPermissionMap::resolve($routeName, $method), "{$method} {$routeName}");
            }
        }
    }

    public function test_unknown_routes_in_complement_namespaces_are_owned_but_denied(): void
    {
        foreach ([
            'api.v1.inventory.unknown',
            'api.v1.maintenance.destroy',
            'api.v1.referentials.delete',
        ] as $routeName) {
            self::assertTrue(BackendComplementPermissionMap::owns($routeName));
            self::assertNull(BackendComplementPermissionMap::resolve($routeName, 'DELETE'));
        }
    }

    public function test_unknown_method_on_known_route_is_denied(): void
    {
        self::assertNull(BackendComplementPermissionMap::resolve('api.v1.inventory.close', 'GET'));
        self::assertNull(BackendComplementPermissionMap::resolve('api.v1.referentials.store', 'DELETE'));
    }

    public function test_backend2_route_names_are_not_claimed_by_complement_map(): void
    {
        self::assertFalse(BackendComplementPermissionMap::owns('api.v1.requests.index'));
        self::assertFalse(BackendComplementPermissionMap::owns(null));
    }
}
