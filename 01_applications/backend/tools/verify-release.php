<?php

declare(strict_types=1);

use App\Modules\IdentityAccess\Application\Backend2PermissionMap;
use App\Modules\IdentityAccess\Application\BackendComplementPermissionMap;
use App\Modules\IdentityAccess\Application\MatigoRbacCatalog;
use App\Modules\Inventory\Domain\ValueObjects\DecimalAmount;
use App\Modules\Shared\Application\BusinessResourceCatalog;

$root = dirname(__DIR__);
require $root.'/app/Modules/IdentityAccess/Application/Backend2PermissionMap.php';
require $root.'/app/Modules/IdentityAccess/Application/BackendComplementPermissionMap.php';
require $root.'/app/Modules/IdentityAccess/Application/MatigoRbacCatalog.php';
require $root.'/app/Modules/Inventory/Domain/ValueObjects/DecimalAmount.php';
require $root.'/app/Modules/Shared/Application/BusinessResourceCatalog.php';

$checks = 0;
$assert = static function (bool $condition, string $message) use (&$checks): void {
    $checks++;
    if (!$condition) {
        fwrite(STDERR, "[ECHEC] {$message}".PHP_EOL);
        exit(1);
    }
    fwrite(STDOUT, "[OK] {$message}".PHP_EOL);
};

$requiredFiles = [
    'routes/api.php',
    'routes/api/v1.php',
    'routes/api/matigo_complements.php',
    'config/cors.php',
    'config/sanctum.php',
    'database/seeders/MatigoBootstrapAdminSeeder.php',
    'database/seeders/MatigoWorkflowConfigurationSeeder.php',
    'tests/Unit/ApiRouteRegistrationTest.php',
];
foreach ($requiredFiles as $relative) {
    $assert(is_file($root.'/'.$relative), "Livrable présent : {$relative}");
}

$api = file_get_contents($root.'/routes/api.php');
$business = file_get_contents($root.'/routes/api/v1.php');
$complements = file_get_contents($root.'/routes/api/matigo_complements.php');
$assert(is_string($api) && is_string($business) && is_string($complements), 'Les trois fichiers de routes sont lisibles');
$sharedContract = dirname($root, 2).'/02_shared/api-contracts/CONTRAT_FRONTEND_WEB_FLUTTER_V1.md';
$assert(is_file($sharedContract), 'Contrat frontend partagé présent : 02_shared/api-contracts/CONTRAT_FRONTEND_WEB_FLUTTER_V1.md');
$assert(is_file(dirname($root, 2).'/02_shared/api-contracts/openapi.yaml'), 'Spécification OpenAPI partagée présente');
$assert(substr_count((string) $api, "Route::get('/prets'") + substr_count((string) $business, "Route::get('/prets'") + substr_count((string) $complements, "Route::get('/prets'") === 1, 'Un seul GET /prets est déclaré');
$assert(str_contains((string) $complements, "Route::get('/prets', [LoanReadController::class, 'index'])->name('api.v1.loans.index.compat')"), 'GET /prets utilise le contrôleur de lecture et le nom RBAC dédié');
$assert(!str_contains((string) $business, "Route::post('/campagnes-inventaire/{campaignId}/demarrer'"), 'Démarrage inventaire retiré de l’ancien contrôleur simplifié');
$assert(!str_contains((string) $business, "Route::post('/campagnes-inventaire/{campaignId}/cloturer'"), 'Clôture inventaire retirée de l’ancien contrôleur simplifié');
$assert(str_contains((string) $complements, "[InventoryReconciliationController::class, 'start']") && str_contains((string) $complements, "[InventoryReconciliationController::class, 'close']"), 'Démarrage et clôture utilisent le service de snapshot/rapprochement');
$assert(!str_contains((string) $business, "'operations-maintenance'];"), 'Le CRUD générique ne déclare plus les écritures de maintenance');

$permissions = MatigoRbacCatalog::permissions();
foreach (MatigoRbacCatalog::grants() as $role => $codes) {
    foreach ($codes as $code) {
        $assert(isset($permissions[$code]), "Permission RBAC {$code} définie pour {$role}");
    }
}
foreach (BackendComplementPermissionMap::routeNames() as $routeName) {
    $assert(BackendComplementPermissionMap::owns($routeName), "Route complémentaire couverte : {$routeName}");
    $methods = ['GET', 'POST', 'PUT', 'PATCH'];
    $hasPermission = false;
    foreach ($methods as $method) {
        $resolved = BackendComplementPermissionMap::resolve($routeName, $method);
        foreach (is_array($resolved) ? $resolved : [$resolved] as $permission) {
            if (is_string($permission) && isset($permissions[$permission])) {
                $hasPermission = true;
            }
        }
    }
    $assert($hasPermission, "Permission du catalogue disponible pour {$routeName}");
}

$assert(Backend2PermissionMap::resolve('POST', 'api/v1/stocks/mouvements', ['type_mouvement' => 'ENTREE_RECEPTION']) === 'stock.entry', 'Entrée de stock protégée par stock.entry');
$assert(Backend2PermissionMap::resolve('POST', 'api/v1/stocks/mouvements', ['type_mouvement' => 'SORTIE_DEMANDE']) === 'stock.exit', 'Sortie de stock protégée par stock.exit');
$assert(Backend2PermissionMap::resolve('POST', 'api/v1/stocks/mouvements', ['type_mouvement' => 'AJUSTEMENT_POSITIF']) === 'stock.adjust', 'Ajustement de stock protégé par stock.adjust');
$assert(Backend2PermissionMap::resolve('GET', 'api/v1/prets/{id}') === ['loan.read', 'loan.manage'], 'Détail d’un prêt lisible par loan.read ou loan.manage');
$assert(Backend2PermissionMap::resolve('DELETE', 'api/v1/demandes/10') === null, 'Suppression non autorisée par l’allowlist API');
$assert(BusinessResourceCatalog::get('UTILISATEUR') === null, 'UTILISATEUR absent du CRUD générique');
$assert(BusinessResourceCatalog::get('JOURNAL_AUDIT') === null, 'JOURNAL_AUDIT absent du CRUD générique');
$assert(!in_array('stock_initial', BusinessResourceCatalog::get('articles')['fields'], true), 'Stock initial non modifiable par CRUD article');
$resourceController = file_get_contents($root.'/app/Modules/Shared/Presentation/Http/BusinessResourceController.php');
$assert(is_string($resourceController) && str_contains($resourceController, 'normalizeExactDecimals') && str_contains($resourceController, 'nombre JSON flottant'), 'Le CRUD générique normalise les décimaux et refuse les floats JSON');
$loanController = file_get_contents($root.'/app/Modules/Loans/Presentation/Http/LoanController.php');
$assert(is_string($loanController) && str_contains($loanController, 'PermissionChecker::class') && !str_contains($loanController, '$this->permissions'), 'Le contrôleur des prêts ne référence plus une propriété PermissionChecker inexistante');

$assert(DecimalAmount::fromInput('0.10')->plus(DecimalAmount::fromInput('0.20'))->toDatabase() === '0.30', 'Calcul décimal exact');
$assert(DecimalAmount::fromInput('9999999999999.99')->toDatabase() === '9999999999999.99', 'Limite DECIMAL(15,2) acceptée');
try {
    DecimalAmount::fromInput('1.234');
    $assert(false, 'Trois décimales refusées');
} catch (InvalidArgumentException) {
    $assert(true, 'Trois décimales refusées');
}
try {
    DecimalAmount::fromInput(1.25);
    $assert(false, 'Float JSON non accepté par le value object');
} catch (TypeError) {
    $assert(true, 'Float JSON non accepté par le value object');
}

$adminSeeder = file_get_contents($root.'/database/seeders/MatigoBootstrapAdminSeeder.php');
$workflowSeeder = file_get_contents($root.'/database/seeders/MatigoWorkflowConfigurationSeeder.php');
$assert(is_string($adminSeeder) && str_contains($adminSeeder, 'Aucun rôle, statut ou mot de passe n’a été modifié'), 'Le bootstrap admin refuse de promouvoir un compte existant');
$assert(is_string($adminSeeder) && str_contains($adminSeeder, "\$roleName = 'Administrateur technique'"), 'Le compte initial utilise le rôle technique prévu par la matrice RBAC');
$assert(is_string($adminSeeder) && !str_contains($adminSeeder, "DB::table('UTILISATEUR')->where('id_user', ".'$'."existing->id_user)->update"), 'Le bootstrap admin ne modifie pas un compte préexistant');
$assert(is_string($workflowSeeder) && str_contains($workflowSeeder, "'actif' => false"), 'Le workflow initialisé par configuration reste inactif');
$assert(is_string($workflowSeeder) && str_contains($workflowSeeder, 'MATIGO_WORKFLOW_DEMANDE_STEPS'), 'Le workflow dépend d’une configuration explicite');
foreach (['MatigoPermissionSeeder.php', 'MatigoBusinessPermissionSeeder.php', 'MatigoComplementPermissionSeeder.php'] as $legacySeeder) {
    $legacySource = file_get_contents($root.'/database/seeders/'.$legacySeeder);
    $assert(is_string($legacySource) && str_contains($legacySource, 'MatigoRbacSeeder::class'), "Le seeder historique {$legacySeeder} délègue au catalogue RBAC central");
}

$phpDirs = ['app', 'bootstrap', 'config', 'database', 'routes', 'tests', 'tools', 'public'];
$phpFiles = [];
foreach ($phpDirs as $directory) {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$directory, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $phpFiles[] = $file->getPathname();
        }
    }
}
$assert(count($phpFiles) >= 100, 'Le paquet PHP contient au moins 100 fichiers source et test');

fwrite(STDOUT, PHP_EOL."Validation de version MATIGO : {$checks} contrôles réussis.".PHP_EOL);
fwrite(STDOUT, "Ce contrôle est statique ; il ne remplace pas les tests HTTP, migrations et transactions sur PostgreSQL/WAMP.".PHP_EOL);
