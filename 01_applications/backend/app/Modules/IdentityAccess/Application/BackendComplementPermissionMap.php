<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Application;

/**
 * Allowlist RBAC des routes propres au lot complémentaire MATIGO.
 * Le routage est fait par nom Laravel, pas seulement par URI, pour distinguer
 * les routes de remplacement des routes génériques du Backend 2.
 */
final class BackendComplementPermissionMap
{
    /** @var array<string, array<string, string|list<string>>> */
    private const ROUTES = [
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
            'PUT' => 'maintenance.manage',
            'PATCH' => 'maintenance.manage',
        ],

        'api.v1.referentials.index' => ['GET' => 'referential.read'],
        'api.v1.referentials.store' => ['POST' => 'referential.manage'],
        'api.v1.referentials.show' => ['GET' => 'referential.read'],
        'api.v1.referentials.update' => [
            'PUT' => 'referential.manage',
            'PATCH' => 'referential.manage',
        ],

        // Le contrôleur accepte loan.read ou loan.manage ; la portée globale
        // reste décidée par loan.read.all à l'intérieur du contrôleur.
        'api.v1.loans.index.compat' => ['GET' => ['loan.read', 'loan.manage']],
    ];

    private const OWNED_PREFIXES = [
        'api.v1.inventory.',
        'api.v1.maintenance.',
        'api.v1.referentials.',
    ];

    public static function owns(?string $routeName): bool
    {
        if ($routeName === null || $routeName === '') {
            return false;
        }

        if ($routeName === 'api.v1.loans.index.compat') {
            return true;
        }

        foreach (self::OWNED_PREFIXES as $prefix) {
            if (str_starts_with($routeName, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /** @return string|list<string>|null */
    public static function resolve(?string $routeName, string $method): string|array|null
    {
        if (!self::owns($routeName)) {
            return null;
        }

        return self::ROUTES[$routeName][strtoupper($method)] ?? null;
    }

    /** @return list<string> */
    public static function routeNames(): array
    {
        return array_keys(self::ROUTES);
    }
}
