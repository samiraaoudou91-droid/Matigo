<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\IdentityAccess\Application\MatigoRbacCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/** Crée le premier compte technique sans lui attribuer de permissions métier. */
final class MatigoBootstrapAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = mb_strtolower(trim((string) env('MATIGO_BOOTSTRAP_ADMIN_EMAIL', '')));
        $name = trim((string) env('MATIGO_BOOTSTRAP_ADMIN_NAME', 'Administrateur technique MATIGO'));
        $password = (string) env('MATIGO_BOOTSTRAP_ADMIN_PASSWORD', '');

        if ($email === '' && $password === '') {
            $this->command?->warn('Compte initial non créé : renseigner MATIGO_BOOTSTRAP_ADMIN_EMAIL et MATIGO_BOOTSTRAP_ADMIN_PASSWORD dans .env puis relancer db:seed.');
            return;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('MATIGO_BOOTSTRAP_ADMIN_EMAIL doit contenir une adresse valide.');
        }
        if (mb_strlen($password) < 12 || mb_strlen($password) > 256) {
            throw new RuntimeException('MATIGO_BOOTSTRAP_ADMIN_PASSWORD doit contenir entre 12 et 256 caractères.');
        }
        if ($name === '') {
            throw new RuntimeException('MATIGO_BOOTSTRAP_ADMIN_NAME ne peut pas être vide.');
        }

        DB::transaction(function () use ($email, $name, $password): void {
            $roleName = 'Administrateur technique';
            $roleId = (int) DB::table('ROLE')->where('nom_role', $roleName)->value('id_role');
            if ($roleId <= 0) {
                throw new RuntimeException('Le rôle Administrateur technique est absent. Exécuter le seeder RBAC en premier.');
            }

            $allowedCodes = MatigoRbacCatalog::grants()[$roleName] ?? [];
            if ($allowedCodes === []) {
                throw new RuntimeException('La matrice RBAC ne définit aucun droit pour Administrateur technique.');
            }
            $permissions = DB::table('MATIGO_PERMISSION')
                ->whereIn('code_permission', $allowedCodes)
                ->where('actif', true)
                ->pluck('id_permission', 'code_permission');
            if ($permissions->count() !== count($allowedCodes)) {
                throw new RuntimeException('Une permission technique nécessaire est absente ou désactivée. Vérifier le catalogue RBAC.');
            }
            foreach ($permissions as $permissionId) {
                DB::table('MATIGO_ROLE_PERMISSION')->insertOrIgnore([
                    'id_role' => $roleId,
                    'id_permission' => (int) $permissionId,
                ]);
            }

            $existing = DB::table('UTILISATEUR')->whereRaw('LOWER("email") = ?', [$email])->first();
            if ($existing !== null) {
                if ((int) $existing->id_role !== $roleId || $existing->statut !== 'ACTIF') {
                    throw new RuntimeException('Un compte existe déjà avec cet e-mail. Aucun rôle, statut ou mot de passe n’a été modifié ; choisissez une adresse de bootstrap dédiée.');
                }
                $this->command?->info('Le compte Administrateur technique MATIGO existe déjà ; aucune modification du compte n’a été appliquée.');
                return;
            }

            DB::table('UTILISATEUR')->insert([
                'nom' => mb_substr($name, 0, 80),
                'prenom' => null,
                'email' => $email,
                'date_creation' => now(),
                'telephone' => null,
                'mot_de_passe' => Hash::make($password),
                'statut' => 'ACTIF',
                'id_service' => null,
                'id_role' => $roleId,
            ]);
        }, 3);
    }
}
