<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class MatigoComplementPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['code_permission' => 'referential.read', 'libelle' => 'Consulter les référentiels institutionnels'],
            ['code_permission' => 'referential.manage', 'libelle' => 'Gérer les services et organismes'],
        ];

        $now = now();
        foreach ($permissions as $permission) {
            DB::table('MATIGO_PERMISSION')->insertOrIgnore([
                ...$permission,
                'description' => null,
                'actif' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
