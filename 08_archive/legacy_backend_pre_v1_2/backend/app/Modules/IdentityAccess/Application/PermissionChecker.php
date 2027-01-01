<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Application;

use Illuminate\Support\Facades\DB;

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
            ->where('p.code_permission', $permission)
            ->where('p.actif', true)
            ->exists();
    }
}
