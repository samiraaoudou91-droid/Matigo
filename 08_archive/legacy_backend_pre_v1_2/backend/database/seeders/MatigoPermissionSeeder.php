<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class MatigoPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['code_permission' => 'stock.read', 'libelle' => 'Consulter les stocks'],
            ['code_permission' => 'stock.entry', 'libelle' => 'Enregistrer une entrée de stock'],
            ['code_permission' => 'stock.exit', 'libelle' => 'Enregistrer une sortie de stock'],
            ['code_permission' => 'stock.adjust', 'libelle' => 'Effectuer un ajustement de stock'],
            ['code_permission' => 'request.create', 'libelle' => 'Créer une demande'],
            ['code_permission' => 'request.submit', 'libelle' => 'Soumettre une demande'],
            ['code_permission' => 'request.read', 'libelle' => 'Consulter les demandes autorisées'],
            ['code_permission' => 'request.approve', 'libelle' => 'Approuver une demande'],
            ['code_permission' => 'request.reject', 'libelle' => 'Rejeter une demande'],
            ['code_permission' => 'procurement.manage', 'libelle' => 'Gérer les approvisionnements'],
            ['code_permission' => 'order.manage', 'libelle' => 'Gérer les commandes'],
            ['code_permission' => 'receiving.manage', 'libelle' => 'Gérer les réceptions'],
            ['code_permission' => 'asset.read', 'libelle' => 'Consulter le patrimoine'],
            ['code_permission' => 'asset.manage', 'libelle' => 'Gérer les biens'],
            ['code_permission' => 'asset.assign', 'libelle' => 'Affecter un bien'],
            ['code_permission' => 'inventory.manage', 'libelle' => 'Gérer les inventaires'],
            ['code_permission' => 'maintenance.manage', 'libelle' => 'Gérer la maintenance'],
            ['code_permission' => 'loan.manage', 'libelle' => 'Gérer les prêts'],
            ['code_permission' => 'document.manage', 'libelle' => 'Gérer les documents'],
            ['code_permission' => 'user.manage', 'libelle' => 'Gérer les utilisateurs'],
            ['code_permission' => 'role.manage', 'libelle' => 'Gérer les rôles et permissions'],
            ['code_permission' => 'audit.read', 'libelle' => 'Consulter le journal d’audit'],
        ];

        $now = now();
        $rows = array_map(static fn (array $permission): array => [
            ...$permission,
            'description' => null,
            'actif' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ], $permissions);

        // insertOrIgnore conserve toute désactivation administrative déjà effectuée.
        DB::table('MATIGO_PERMISSION')->insertOrIgnore($rows);
    }
}
