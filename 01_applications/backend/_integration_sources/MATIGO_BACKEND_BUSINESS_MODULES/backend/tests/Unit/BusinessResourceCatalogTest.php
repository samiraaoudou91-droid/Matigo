<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\Shared\Application\BusinessResourceCatalog;
use PHPUnit\Framework\TestCase;

final class BusinessResourceCatalogTest extends TestCase
{
    public function test_only_explicit_business_resources_are_exposed(): void
    {
        self::assertContains('articles', BusinessResourceCatalog::names());
        self::assertContains('fournisseurs', BusinessResourceCatalog::names());
        self::assertNull(BusinessResourceCatalog::get('UTILISATEUR'));
        self::assertNull(BusinessResourceCatalog::get('JOURNAL_AUDIT'));
    }

    public function test_article_resource_does_not_expose_stock_initial_for_mass_update(): void
    {
        $definition = BusinessResourceCatalog::get('articles');
        self::assertNotNull($definition);
        self::assertNotContains('stock_initial', $definition['fields']);
        self::assertNotContains('stock_initial', array_keys($definition['update_rules']));
    }

    public function test_bien_resource_does_not_allow_client_to_set_identity_or_primary_key(): void
    {
        $definition = BusinessResourceCatalog::get('biens');
        self::assertNotNull($definition);
        self::assertNotContains('id_bien', $definition['fields']);
        self::assertNotContains('id_user', $definition['fields']);
    }
    public function test_campaign_status_is_changed_only_by_lifecycle_endpoints(): void
    {
        $definition = BusinessResourceCatalog::get('campagnes-inventaire');
        self::assertNotNull($definition);
        self::assertNotContains('statut', $definition['fields']);
        self::assertArrayNotHasKey('statut', $definition['create_rules']);
        self::assertArrayNotHasKey('statut', $definition['update_rules']);
    }

    public function test_article_category_is_not_reassigned_by_generic_update(): void
    {
        $definition = BusinessResourceCatalog::get('articles');
        self::assertNotNull($definition);
        self::assertArrayNotHasKey('id_categorie', $definition['update_rules']);
    }

}
