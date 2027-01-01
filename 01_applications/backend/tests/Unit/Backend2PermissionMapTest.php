<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\IdentityAccess\Application\Backend2PermissionMap;
use PHPUnit\Framework\TestCase;

final class Backend2PermissionMapTest extends TestCase
{
    public function test_request_routes_are_mapped_to_distinct_permissions(): void
    {
        self::assertSame('request.create', Backend2PermissionMap::resolve('POST', 'api/v1/demandes'));
        self::assertSame('request.read', Backend2PermissionMap::resolve('GET', 'api/v1/demandes'));
        self::assertSame('request.read', Backend2PermissionMap::resolve('GET', 'api/v1/demandes/{id}'));
        self::assertSame('request.update', Backend2PermissionMap::resolve('PATCH', 'api/v1/demandes/{id}'));
        self::assertSame('request.update', Backend2PermissionMap::resolve('PUT', 'api/v1/demandes/{id}'));
        self::assertSame('request.submit', Backend2PermissionMap::resolve('POST', 'api/v1/demandes/{id}/soumettre'));
    }

    public function test_all_generic_resource_routes_have_read_create_and_update_rules(): void
    {
        $resources = [
            'categories' => ['inventory.read', 'inventory.manage'],
            'articles' => ['inventory.read', 'inventory.manage'],
            'fournisseurs' => ['supplier.read', 'supplier.manage'],
            'biens' => ['asset.read', 'asset.manage'],
            'incidents' => ['maintenance.read', 'maintenance.manage'],
            'campagnes-inventaire' => ['inventory.read', 'inventory.manage'],
        ];
        foreach ($resources as $path => [$read, $write]) {
            self::assertSame($read, Backend2PermissionMap::resolve('GET', "api/v1/{$path}"), "GET {$path}");
            self::assertSame($read, Backend2PermissionMap::resolve('GET', "api/v1/{$path}/{id}"), "GET {$path}/id");
            self::assertSame($write, Backend2PermissionMap::resolve('POST', "api/v1/{$path}"), "POST {$path}");
            self::assertSame($write, Backend2PermissionMap::resolve('PATCH', "api/v1/{$path}/{id}"), "PATCH {$path}/id");
            self::assertSame($write, Backend2PermissionMap::resolve('PUT', "api/v1/{$path}/{id}"), "PUT {$path}/id");
        }
        // /operations-maintenance remains a Backend 2 generic read resource;
        // writes are owned by the dedicated complement route names.
        self::assertSame('maintenance.read', Backend2PermissionMap::resolve('GET', 'api/v1/operations-maintenance'));
        self::assertSame('maintenance.read', Backend2PermissionMap::resolve('GET', 'api/v1/operations-maintenance/{id}'));
        self::assertNull(Backend2PermissionMap::resolve('POST', 'api/v1/operations-maintenance'));
        self::assertNull(Backend2PermissionMap::resolve('PATCH', 'api/v1/operations-maintenance/{id}'));
    }

    public function test_stock_movement_permission_depends_on_movement_type(): void
    {
        self::assertSame('stock.read', Backend2PermissionMap::resolve('GET', 'api/v1/stocks'));
        self::assertSame('stock.read', Backend2PermissionMap::resolve('GET', 'api/v1/stocks/mouvements'));
        self::assertSame('stock.entry', Backend2PermissionMap::resolve('POST', 'api/v1/stocks/mouvements', ['type_mouvement' => 'ENTREE_RECEPTION']));
        self::assertSame('stock.exit', Backend2PermissionMap::resolve('POST', 'api/v1/stocks/mouvements', ['type_mouvement' => 'SORTIE_DEMANDE']));
        self::assertSame('stock.adjust', Backend2PermissionMap::resolve('POST', 'api/v1/stocks/mouvements', ['type_mouvement' => 'AJUSTEMENT_NEGATIF']));
    }

    public function test_receiving_and_inventory_actions_are_separated(): void
    {
        self::assertSame('receiving.read', Backend2PermissionMap::resolve('GET', 'api/v1/receptions'));
        self::assertSame('receiving.record', Backend2PermissionMap::resolve('POST', 'api/v1/receptions'));
        self::assertSame('receiving.read', Backend2PermissionMap::resolve('GET', 'api/v1/receptions/{id}'));
        self::assertSame('@receiving.validate', Backend2PermissionMap::resolve('POST', 'api/v1/receptions/{id}/valider'));
        self::assertSame('inventory.scan.record', Backend2PermissionMap::resolve('POST', 'api/v1/campagnes-inventaire/{campaignId}/releves'));
        self::assertSame('@inventory.results', Backend2PermissionMap::resolve('GET', 'api/v1/campagnes-inventaire/{campaignId}/resultats'));
    }

    public function test_workflow_routes_use_dynamic_step_authorization(): void
    {
        self::assertSame('@workflow.pending', Backend2PermissionMap::resolve('GET', 'api/v1/workflows/en-attente'));
        self::assertSame('@workflow.action', Backend2PermissionMap::resolve('POST', 'api/v1/workflows/{id}/actions'));
        self::assertSame('@workflow.history', Backend2PermissionMap::resolve('GET', 'api/v1/workflows/{id}/historique'));
        self::assertSame('workflow.manage', Backend2PermissionMap::resolve('GET', 'api/v1/administration/workflows'));
        self::assertSame('workflow.manage', Backend2PermissionMap::resolve('POST', 'api/v1/administration/workflows/{id}/etapes'));
    }

    public function test_documents_users_referentials_and_administration_are_mapped(): void
    {
        self::assertSame(['document.manage', 'document.read.all'], Backend2PermissionMap::resolve('GET', 'api/v1/documents'));
        self::assertSame('document.manage', Backend2PermissionMap::resolve('POST', 'api/v1/documents'));
        self::assertSame('@document.download', Backend2PermissionMap::resolve('GET', 'api/v1/documents/{id}/telecharger'));
        self::assertSame('user.manage', Backend2PermissionMap::resolve('GET', 'api/v1/administration/utilisateurs'));
        self::assertSame('user.manage', Backend2PermissionMap::resolve('POST', 'api/v1/administration/utilisateurs'));
        self::assertSame('user.manage', Backend2PermissionMap::resolve('PATCH', 'api/v1/administration/utilisateurs/{id}'));
        self::assertSame('role.manage', Backend2PermissionMap::resolve('GET', 'api/v1/administration/roles'));
        self::assertSame('role.manage', Backend2PermissionMap::resolve('PUT', 'api/v1/administration/roles/{roleId}/permissions'));
        self::assertNull(Backend2PermissionMap::resolve('GET', 'api/v1/referentiels/{resource}/{id}', [], ['resource' => 'services']));
        self::assertNull(Backend2PermissionMap::resolve('PATCH', 'api/v1/referentiels/{resource}/{id}', [], ['resource' => 'organismes']));
    }

    public function test_remaining_modules_and_explicit_self_services_are_covered(): void
    {
        self::assertSame('procurement.read', Backend2PermissionMap::resolve('GET', 'api/v1/approvisionnements'));
        self::assertSame('procurement.manage', Backend2PermissionMap::resolve('POST', 'api/v1/approvisionnements'));
        self::assertSame('order.read', Backend2PermissionMap::resolve('GET', 'api/v1/commandes/{id}'));
        self::assertSame('order.manage', Backend2PermissionMap::resolve('POST', 'api/v1/commandes'));
        self::assertSame('asset.assign', Backend2PermissionMap::resolve('POST', 'api/v1/biens/{assetId}/affectations'));
        self::assertSame('asset.assign', Backend2PermissionMap::resolve('POST', 'api/v1/affectations/{assignmentId}/restituer'));
        self::assertSame(['loan.read', 'loan.manage'], Backend2PermissionMap::resolve('GET', 'api/v1/prets/{id}'));
        self::assertSame('loan.manage', Backend2PermissionMap::resolve('POST', 'api/v1/lignes-prets/{lineId}/restituer'));
        self::assertSame('communication.use', Backend2PermissionMap::resolve('POST', 'api/v1/conversations/{id}/messages'));
        self::assertNull(Backend2PermissionMap::resolve('GET', 'api/v1/notifications'));
        self::assertNull(Backend2PermissionMap::resolve('POST', 'api/v1/notifications/{id}/lire'));
        self::assertSame('audit.read', Backend2PermissionMap::resolve('GET', 'api/v1/audit'));
        self::assertNull(Backend2PermissionMap::resolve('DELETE', 'api/v1/demandes/{id}'));
        self::assertNull(Backend2PermissionMap::resolve('GET', 'api/v1/unknown'));
    }
}
