<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Application;

/** Résolution fermée des permissions HTTP de tous les endpoints Backend 2. */
final class Backend2PermissionMap
{
    /** @return string|list<string>|null */
    public static function resolve(string $method, string $uri, array $input = [], array $routeParameters = []): string|array|null
    {
        $method = strtoupper($method);
        $uri = self::normalize($uri);

        if ($method === 'POST' && $uri === 'v1/stocks/mouvements') {
            return match ((string) ($input['type_mouvement'] ?? '')) {
                'ENTREE_RECEPTION' => 'stock.entry',
                'SORTIE_DEMANDE' => 'stock.exit',
                'AJUSTEMENT_POSITIF', 'AJUSTEMENT_NEGATIF' => 'stock.adjust',
                default => 'stock.adjust', // Le contrôleur renverra ensuite 422 si le type est invalide.
            };
        }

        if ($method === 'POST' && preg_match('#^v1/workflows/[^/]+/actions$#D', $uri)) {
            return '@workflow.action';
        }
        if ($method === 'GET' && $uri === 'v1/workflows/en-attente') {
            return '@workflow.pending';
        }
        if ($method === 'GET' && preg_match('#^v1/workflows/[^/]+/historique$#D', $uri)) {
            return '@workflow.history'; // Le contrôleur contrôle propriétaire ou lecture globale.
        }
        if ($method === 'POST' && preg_match('#^v1/receptions/[^/]+/valider$#D', $uri)) {
            return '@receiving.validate';
        }
        if ($method === 'GET' && preg_match('#^v1/campagnes-inventaire/[^/]+/resultats$#D', $uri)) {
            return '@inventory.results';
        }
        if ($method === 'GET' && preg_match('#^v1/documents/[^/]+/telecharger$#D', $uri)) {
            return '@document.download'; // Déposant ou permission document.read.all.
        }
        if ($method === 'GET' && $uri === 'v1/documents') {
            return ['document.manage', 'document.read.all'];
        }

        $exact = [
            'GET' => [
                'v1/demandes' => 'request.read',
                'v1/workflows/en-attente' => '@workflow.pending',
                'v1/approvisionnements' => 'procurement.read',
                'v1/commandes' => 'order.read',
                'v1/receptions' => 'receiving.read',
                'v1/stocks' => 'stock.read',
                'v1/stocks/mouvements' => 'stock.read',
                'v1/affectations' => 'asset.read',
                'v1/conversations' => 'communication.use',
                'v1/notifications' => null, // La requête est strictement limitée à l'utilisateur connecté.
                'v1/audit' => 'audit.read',
                'v1/administration/utilisateurs' => 'user.manage',
                'v1/administration/roles' => 'role.manage',
                'v1/administration/workflows' => 'workflow.manage',
                'v1/campagnes-inventaire' => 'inventory.read',
            ],
            'POST' => [
                'v1/demandes' => 'request.create',
                'v1/approvisionnements' => 'procurement.manage',
                'v1/commandes' => 'order.manage',
                'v1/receptions' => 'receiving.record',
                'v1/stocks/mouvements' => 'stock.adjust',
                'v1/conversations' => 'communication.use',
                'v1/documents' => 'document.manage',
                'v1/prets' => 'loan.manage',
                'v1/campagnes-inventaire' => 'inventory.manage',
                'v1/categories' => 'inventory.manage',
                'v1/articles' => 'inventory.manage',
                'v1/fournisseurs' => 'supplier.manage',
                'v1/biens' => 'asset.manage',
                'v1/incidents' => 'maintenance.manage',
            ],
            'PUT' => [
                'v1/administration/roles/*/permissions' => 'role.manage',
            ],
            'PATCH' => [
                'v1/administration/utilisateurs/*' => 'user.manage',
            ],
            'DELETE' => [],
        ];

        foreach (($exact[$method] ?? []) as $pattern => $permission) {
            if (self::matches($pattern, $uri)) {
                return $permission;
            }
        }

        $patterns = [
            'GET' => [
                'v1/demandes/*' => 'request.read',
                'v1/commandes/*' => 'order.read',
                'v1/receptions/*' => 'receiving.read',
                'v1/biens/*/historique' => 'asset.read',
                'v1/campagnes-inventaire/*/resultats' => 'inventory.read',
                'v1/prets/*' => ['loan.read', 'loan.manage'],
                'v1/conversations/*/messages' => 'communication.use',
                'v1/categories' => 'inventory.read',
                'v1/categories/*' => 'inventory.read',
                'v1/articles' => 'inventory.read',
                'v1/articles/*' => 'inventory.read',
                'v1/fournisseurs' => 'supplier.read',
                'v1/fournisseurs/*' => 'supplier.read',
                'v1/biens' => 'asset.read',
                'v1/biens/*' => 'asset.read',
                'v1/incidents' => 'maintenance.read',
                'v1/incidents/*' => 'maintenance.read',
                'v1/campagnes-inventaire/*' => 'inventory.read',
                'v1/operations-maintenance' => 'maintenance.read',
                'v1/operations-maintenance/*' => 'maintenance.read',
                'v1/administration/workflows/*' => 'workflow.manage',
            ],
            'POST' => [
                'v1/demandes/*/soumettre' => 'request.submit',
                'v1/receptions/*/valider' => 'receiving.validate',
                'v1/biens/*/affectations' => 'asset.assign',
                'v1/affectations/*/restituer' => 'asset.assign',
                'v1/lignes-prets/*/restituer' => 'loan.manage',
                'v1/notifications/*/lire' => null, // Le contrôleur limite à l'utilisateur connecté.
                'v1/administration/utilisateurs' => 'user.manage',
                'v1/administration/workflows' => 'workflow.manage',
                'v1/administration/workflows/*/etapes' => 'workflow.manage',
                'v1/administration/workflows/*/activer' => 'workflow.manage',
                'v1/campagnes-inventaire/*/releves' => 'inventory.scan.record',
                'v1/conversations/*/messages' => 'communication.use',
                'v1/workflows/*/actions' => '@workflow.action',
            ],
            'PUT' => [
                'v1/demandes/*' => 'request.update',
                'v1/categories/*' => 'inventory.manage',
                'v1/articles/*' => 'inventory.manage',
                'v1/fournisseurs/*' => 'supplier.manage',
                'v1/biens/*' => 'asset.manage',
                'v1/incidents/*' => 'maintenance.manage',
                'v1/campagnes-inventaire/*' => 'inventory.manage',
            ],
            'PATCH' => [
                'v1/demandes/*' => 'request.update',
                'v1/categories/*' => 'inventory.manage',
                'v1/articles/*' => 'inventory.manage',
                'v1/fournisseurs/*' => 'supplier.manage',
                'v1/biens/*' => 'asset.manage',
                'v1/incidents/*' => 'maintenance.manage',
                'v1/campagnes-inventaire/*' => 'inventory.manage',
                'v1/administration/roles/*/permissions' => 'role.manage',
            ],
        ];

        foreach (($patterns[$method] ?? []) as $pattern => $permission) {
            if (self::matches($pattern, $uri)) {
                return $permission;
            }
        }

        return null;
    }

    public static function normalize(string $uri): string
    {
        $uri = trim($uri, '/');
        if (str_starts_with($uri, 'api/')) {
            $uri = substr($uri, 4);
        }
        return $uri;
    }

    private static function matches(string $pattern, string $uri): bool
    {
        $quoted = preg_quote($pattern, '#');
        $regex = '#^' . str_replace('\\*', '[^/]+', $quoted) . '$#D';
        return preg_match($regex, $uri) === 1;
    }
}
