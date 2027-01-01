<?php

declare(strict_types=1);

use App\Modules\Shared\Application\BusinessResourceCatalog;

require dirname(__DIR__).'/app/Modules/Shared/Application/BusinessResourceCatalog.php';

$assert = static function (bool $condition, string $message): void {
    if (!$condition) {
        fwrite(STDERR, "[FAIL] {$message}".PHP_EOL);
        exit(1);
    }
    fwrite(STDOUT, "[OK] {$message}".PHP_EOL);
};

$assert(in_array('articles', BusinessResourceCatalog::names(), true), 'Catalogue articles présent');
$assert(in_array('fournisseurs', BusinessResourceCatalog::names(), true), 'Catalogue fournisseurs présent');
$assert(BusinessResourceCatalog::get('JOURNAL_AUDIT') === null, 'Journal d’audit non exposé en CRUD générique');
$assert(BusinessResourceCatalog::get('UTILISATEUR') === null, 'Utilisateurs non exposés en CRUD générique');
$articles = BusinessResourceCatalog::get('articles');
$assert($articles !== null && !in_array('stock_initial', $articles['fields'], true), 'Stock initial non modifiable via CRUD générique');
$biens = BusinessResourceCatalog::get('biens');
$assert($biens !== null && !in_array('id_bien', $biens['fields'], true), 'Clé primaire des biens non modifiable');
$campaign = BusinessResourceCatalog::get('campagnes-inventaire');
$assert($campaign !== null && !in_array('statut', $campaign['fields'], true), 'Statut de campagne non modifiable par CRUD générique');
$assert(!array_key_exists('id_categorie', $articles['update_rules']), 'Catégorie d’un article non réaffectable par CRUD générique');
$assert(is_file(dirname(__DIR__).'/routes/api/v1.php'), 'Fichier de routes v1 présent');
$assert(is_file(dirname(__DIR__).'/database/seeders/MatigoBusinessPermissionSeeder.php'), 'Seeder des permissions présent');

fwrite(STDOUT, 'Vérification statique autonome du paquet réussie.'.PHP_EOL);
