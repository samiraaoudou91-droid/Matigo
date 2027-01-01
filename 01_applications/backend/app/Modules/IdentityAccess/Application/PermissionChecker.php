<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Application;

use Illuminate\Support\Facades\DB;

/** Vérificateur RBAC unique utilisé par les contrôleurs Backend 1 et Backend 2. */
final class PermissionChecker
{
    public function allows(int $userId, string $permission): bool
    {
        if ($userId <= 0 || trim($permission) === '') {
            return false;
        }

        return DB::table('UTILISATEUR as u')
            ->join('MATIGO_ROLE_PERMISSION as rp', 'rp.id_role', '=', 'u.id_role')
            ->join('MATIGO_PERMISSION as p', 'p.id_permission', '=', 'rp.id_permission')
            ->where('u.id_user', $userId)
            ->where('u.statut', 'ACTIF')
            ->whereIn('p.code_permission', MatigoRbacCatalog::permissionCandidates($permission))
            ->where('p.actif', true)
            ->exists();
    }

    /** @param list<string> $permissions */
    public function allowsAny(int $userId, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (is_string($permission) && $this->allows($userId, $permission)) {
                return true;
            }
        }
        return false;
    }
}
