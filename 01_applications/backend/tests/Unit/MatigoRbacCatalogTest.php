<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\IdentityAccess\Application\MatigoRbacCatalog;
use PHPUnit\Framework\TestCase;

final class MatigoRbacCatalogTest extends TestCase
{
    public function test_catalog_has_exactly_six_roles_and_all_grants_are_declared(): void
    {
        self::assertCount(6, MatigoRbacCatalog::roles());
        $permissions = MatigoRbacCatalog::permissions();
        foreach (MatigoRbacCatalog::grants() as $role => $grants) {
            self::assertArrayHasKey($role, MatigoRbacCatalog::roles());
            foreach ($grants as $grant) {
                self::assertArrayHasKey($grant, $permissions, "Permission non déclarée : {$grant}");
            }
        }
    }

    public function test_technical_administrator_has_no_business_privileges_by_default(): void
    {
        $grants = MatigoRbacCatalog::grants()['Administrateur technique'];
        self::assertSame(['user.manage', 'role.manage', 'profile.update.self'], $grants);
        self::assertNotContains('stock.adjust', $grants);
        self::assertNotContains('workflow.manage', $grants);
    }

    public function test_requester_has_only_personal_scope_and_no_global_admin_permissions(): void
    {
        $grants = MatigoRbacCatalog::grants()['Requérant'];
        self::assertContains('request.read', $grants);
        self::assertContains('asset.read.own', $grants);
        self::assertNotContains('request.read.all', $grants);
        self::assertNotContains('asset.read', $grants);
        self::assertNotContains('document.read.all', $grants);
        self::assertContains('document.read.own.request', $grants);
        self::assertContains('document.upload.own.request', $grants);
    }

    public function test_read_all_implies_only_corresponding_base_read_permission(): void
    {
        self::assertSame(['request.read', 'request.read.all'], MatigoRbacCatalog::permissionCandidates('request.read'));
        self::assertSame(['loan.read', 'loan.read.all'], MatigoRbacCatalog::permissionCandidates('loan.read'));
        self::assertSame(['stock.read'], MatigoRbacCatalog::permissionCandidates('stock.read'));
    }
}
