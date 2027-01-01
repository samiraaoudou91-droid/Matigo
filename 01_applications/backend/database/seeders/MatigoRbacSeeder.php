<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\IdentityAccess\Application\MatigoRbacCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Initialise le catalogue RBAC de référence et ajoute les attributions validées.
 * Idempotent : n'efface aucun droit préexistant et ne change jamais le rôle des utilisateurs.
 */
final class MatigoRbacSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $now = now();
            $roleIds = [];

            foreach (MatigoRbacCatalog::roles() as $name => $description) {
                DB::table('ROLE')->insertOrIgnore([
                    'nom_role' => $name,
                    'description' => $description,
                ]);
                $roleId = DB::table('ROLE')->where('nom_role', $name)->value('id_role');
                if (!$roleId) {
                    throw new RuntimeException("Impossible de résoudre le rôle MATIGO : {$name}");
                }
                $roleIds[$name] = (int) $roleId;
            }

            foreach (MatigoRbacCatalog::permissions() as $code => $label) {
                DB::table('MATIGO_PERMISSION')->insertOrIgnore([
                    'code_permission' => $code,
                    'libelle' => $label,
                    'description' => 'Catalogue RBAC MATIGO V1.0.0',
                    'actif' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                if (!DB::table('MATIGO_PERMISSION')->where('code_permission', $code)->exists()) {
                    throw new RuntimeException("Permission non créée : {$code}");
                }
            }

            $catalog = MatigoRbacCatalog::permissions();
            foreach (MatigoRbacCatalog::grants() as $roleName => $codes) {
                if (!isset($roleIds[$roleName])) {
                    throw new RuntimeException("Rôle sans identifiant : {$roleName}");
                }
                foreach ($codes as $code) {
                    if (!isset($catalog[$code])) {
                        throw new RuntimeException("Permission inconnue dans la matrice : {$code}");
                    }
                    $permissionId = (int) DB::table('MATIGO_PERMISSION')->where('code_permission', $code)->value('id_permission');
                    DB::table('MATIGO_ROLE_PERMISSION')->insertOrIgnore([
                        'id_role' => $roleIds[$roleName],
                        'id_permission' => $permissionId,
                    ]);
                }
            }
        }, 3);
    }
}
