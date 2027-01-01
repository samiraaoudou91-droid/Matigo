<?php

declare(strict_types=1);

use App\Modules\IdentityAccess\Application\BackendComplementPermissionMap;
use App\Modules\IdentityAccess\Application\MatigoRbacCatalog;

$root = dirname(__DIR__);
require $root . '/app/Modules/IdentityAccess/Application/BackendComplementPermissionMap.php';
require $root . '/app/Modules/IdentityAccess/Application/MatigoRbacCatalog.php';

$routeFile = __DIR__ . '/../routes/api/matigo_complements.php';
if (!is_file($routeFile)) {
    fwrite(STDERR, "Fichier de routes complémentaire introuvable : {$routeFile}\n");
    exit(2);
}

$routeSource = file_get_contents($routeFile);
if ($routeSource === false) {
    fwrite(STDERR, "Impossible de lire le fichier de routes complémentaire.\n");
    exit(2);
}

preg_match_all("/name\\('([^']+)'\\)/", $routeSource, $matches);
$declaredRoutes = array_values(array_unique($matches[1] ?? []));
$mappedRoutes = BackendComplementPermissionMap::routeNames();

$declaredSorted = $declaredRoutes;
$mappedSorted = $mappedRoutes;
sort($declaredSorted);
sort($mappedSorted);
if ($declaredSorted !== $mappedSorted) {
    fwrite(STDERR, "Échec : les noms de routes déclarés ne correspondent pas à l'allowlist RBAC.\n");
    fwrite(STDERR, 'Non mappées : ' . implode(', ', array_diff($declaredSorted, $mappedSorted)) . "\n");
    fwrite(STDERR, 'Sans route : ' . implode(', ', array_diff($mappedSorted, $declaredSorted)) . "\n");
    exit(1);
}

$catalog = MatigoRbacCatalog::permissions();
$grants = MatigoRbacCatalog::grants();
$required = [
    'inventory.manage',
    'inventory.campaign.close',
    'inventory.read',
    'maintenance.read',
    'maintenance.manage',
    'referential.read',
    'referential.manage',
    'loan.read',
    'loan.manage',
];
$unavailable = [];
$notGranted = [];
foreach ($required as $permission) {
    if (!array_key_exists($permission, $catalog)) {
        $unavailable[] = $permission;
        continue;
    }
    $assigned = false;
    foreach ($grants as $codes) {
        if (in_array($permission, $codes, true)) {
            $assigned = true;
            break;
        }
    }
    if (!$assigned) {
        $notGranted[] = $permission;
    }
}

if ($unavailable !== [] || $notGranted !== []) {
    fwrite(STDERR, 'Permissions absentes du catalogue : ' . implode(', ', $unavailable) . "\n");
    fwrite(STDERR, 'Permissions sans attribution initiale : ' . implode(', ', $notGranted) . "\n");
    exit(1);
}

echo 'OK — ' . count($mappedRoutes) . '/' . count($declaredRoutes) . " routes complémentaires protégées.\n";
echo 'OK — ' . count($required) . "/" . count($required) . " permissions présentes et attribuées dans le catalogue RBAC central.\n";
echo "Note — ce contrôle statique ne remplace pas les tests HTTP Laravel et PostgreSQL.\n";
