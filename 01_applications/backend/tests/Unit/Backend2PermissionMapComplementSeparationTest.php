<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\IdentityAccess\Application\Backend2PermissionMap;
use PHPUnit\Framework\TestCase;

final class Backend2PermissionMapComplementSeparationTest extends TestCase
{
    public function test_complement_only_endpoints_are_not_duplicated_in_backend2_map(): void
    {
        self::assertNull(Backend2PermissionMap::resolve('GET', 'api/v1/referentiels/{resource}', [], ['resource' => 'services']));
        self::assertNull(Backend2PermissionMap::resolve('POST', 'api/v1/referentiels/{resource}', [], ['resource' => 'services']));
        self::assertNull(Backend2PermissionMap::resolve('GET', 'api/v1/maintenance/incidents'));
        self::assertNull(Backend2PermissionMap::resolve('GET', 'api/v1/maintenance/operations'));
        self::assertNull(Backend2PermissionMap::resolve('POST', 'api/v1/campagnes-inventaire/{campaignId}/demarrer'));
        self::assertNull(Backend2PermissionMap::resolve('POST', 'api/v1/campagnes-inventaire/{campaignId}/cloturer'));
        self::assertNull(Backend2PermissionMap::resolve('GET', 'api/v1/campagnes-inventaire/{campaignId}/rapprochement'));
    }

    public function test_backend2_base_resource_routes_remain_mapped(): void
    {
        self::assertSame('inventory.read', Backend2PermissionMap::resolve('GET', 'api/v1/campagnes-inventaire'));
        self::assertSame('inventory.manage', Backend2PermissionMap::resolve('POST', 'api/v1/campagnes-inventaire'));
        self::assertSame('maintenance.read', Backend2PermissionMap::resolve('GET', 'api/v1/operations-maintenance'));
        self::assertSame('maintenance.read', Backend2PermissionMap::resolve('GET', 'api/v1/operations-maintenance/{id}'));
        self::assertSame('loan.read', Backend2PermissionMap::resolve('GET', 'api/v1/prets/{id}'));
    }
}
