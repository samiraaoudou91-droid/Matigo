<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Presentation;

use App\Http\Controllers\Controller;
use App\Modules\Audit\Application\AuditLogger;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class UserAdministrationController extends Controller
{
    /**
     * Permissions sensibles qui ne peuvent pas être déléguées
     * par le mécanisme standard de synchronisation des rôles.
     */
    private const NON_DELEGABLE_PERMISSIONS = [
        'user.manage',
        'role.manage',
    ];

    /**
     * Rôle système protégé contre la modification de ses habilitations.
     */
    private const PROTECTED_ROLE_NAME = 'administrateur technique';

    public function __construct(
        private readonly PermissionChecker $permissions,
        private readonly AuditLogger $audit
    ) {}

    /**
     * Liste paginée des utilisateurs.
     */
    public function users(Request $request): JsonResponse
    {
        $this->require($request, 'user.manage');

        $query = DB::table('UTILISATEUR as u')
            ->leftJoin('ROLE as r', 'r.id_role', '=', 'u.id_role')
            ->leftJoin('SERVICE as s', 's.id_service', '=', 'u.id_service')
            ->select(
                'u.id_user',
                'u.nom',
                'u.prenom',
                'u.email',
                'u.date_creation',
                'u.telephone',
                'u.statut',
                'u.id_service',
                'u.id_role',
                'r.nom_role',
                's.nom_service'
            );

        if ($request->filled('q')) {
            $query->where(function ($builder) use ($request) {
                $term = '%' . trim((string) $request->query('q')) . '%';

                $builder
                    ->where('u.nom', 'ILIKE', $term)
                    ->orWhere('u.prenom', 'ILIKE', $term)
                    ->orWhere('u.email', 'ILIKE', $term);
            });
        }

        $page = $query
            ->orderBy('u.nom')
            ->paginate(
                max(1, min(100, (int) $request->query('per_page', 30)))
            );

        return response()->json([
            'success' => true,
            'data' => $page->items(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
            ],
        ]);
    }

    /**
     * Création d'un utilisateur.
     */
    public function createUser(Request $request): JsonResponse
    {
        $this->require($request, 'user.manage');

        if (is_string($request->input('email'))) {
            $request->merge([
                'email' => mb_strtolower(trim($request->input('email'))),
            ]);
        }

        $data = Validator::make($request->all(), [
            'nom' => ['required', 'string', 'max:80'],
            'prenom' => ['nullable', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:120'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:12', 'max:256'],
            'id_service' => [
                'nullable',
                'integer',
                'exists:SERVICE,id_service',
            ],
            'id_role' => [
                'required',
                'integer',
                'exists:ROLE,id_role',
            ],
        ])->validate();

        $email = mb_strtolower(trim($data['email']));

        if (
            DB::table('UTILISATEUR')
                ->whereRaw('LOWER("email") = ?', [$email])
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'email' => 'Cette adresse e-mail est déjà utilisée.',
            ]);
        }

        $userId = DB::transaction(function () use ($data, $request, $email) {
            $userId = (int) DB::table('UTILISATEUR')->insertGetId([
                'nom' => trim($data['nom']),
                'prenom' => $data['prenom'] ?? null,
                'email' => $email,
                'date_creation' => now(),
                'telephone' => $data['telephone'] ?? null,
                'mot_de_passe' => Hash::make($data['password']),
                'statut' => 'ACTIF',
                'id_service' => $data['id_service'] ?? null,
                'id_role' => $data['id_role'],
            ], 'id_user');

            $this->audit->record(
                'USER_CREATED',
                'UTILISATEUR',
                $userId,
                (int) $request->user()->id_user,
                $request->ip(),
                null,
                [],
                [
                    'email' => $email,
                    'id_role' => $data['id_role'],
                ]
            );

            return $userId;
        }, 3);

        return response()->json([
            'success' => true,
            'data' => [
                'id_user' => $userId,
            ],
        ], 201);
    }

    /**
     * Modification des informations d'un utilisateur.
     */
    public function updateUser(Request $request, int $id): JsonResponse
    {
        $this->require($request, 'user.manage');

        $data = Validator::make($request->all(), [
            'nom' => ['sometimes', 'required', 'string', 'max:80'],
            'prenom' => ['sometimes', 'nullable', 'string', 'max:80'],
            'telephone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'statut' => ['sometimes', 'in:ACTIF,SUSPENDU,INACTIF'],
            'id_service' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:SERVICE,id_service',
            ],
        ])->validate();

        if ($data === []) {
            return response()->json([
                'success' => false,
                'message' => 'Aucune donnée fournie.',
            ], 422);
        }

        $actorId = (int) $request->user()->id_user;

        if ($id === $actorId && isset($data['statut'])) {
            throw new AuthorizationException(
                'Vous ne pouvez pas modifier votre propre statut.'
            );
        }

        $before = DB::table('UTILISATEUR')
            ->where('id_user', $id)
            ->first();

        if (!$before) {
            throw new NotFoundHttpException('Utilisateur introuvable.');
        }

        DB::transaction(function () use (
            $id,
            $data,
            $request,
            $before,
            $actorId
        ) {
            DB::table('UTILISATEUR')
                ->where('id_user', $id)
                ->update($data);

            $after = DB::table('UTILISATEUR')
                ->where('id_user', $id)
                ->first();

            $this->audit->record(
                'USER_UPDATED',
                'UTILISATEUR',
                $id,
                $actorId,
                $request->ip(),
                null,
                (array) $before,
                (array) $after
            );
        }, 3);

        return response()->json([
            'success' => true,
            'message' => 'Utilisateur mis à jour.',
        ]);
    }

    /**
     * Consultation des rôles et permissions disponibles.
     */
    public function roles(Request $request): JsonResponse
    {
        $this->require($request, 'role.manage');

        $roles = DB::table('ROLE')
            ->orderBy('nom_role')
            ->get();

        $permissions = DB::table('MATIGO_PERMISSION')
            ->orderBy('code_permission')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'roles' => $roles,
                'permissions' => $permissions,
            ],
        ]);
    }

    /**
     * Synchronisation sécurisée des permissions d'un rôle.
     */
    public function syncRolePermissions(
        Request $request,
        int $roleId
    ): JsonResponse {
        $this->require($request, 'role.manage');

        $data = Validator::make($request->all(), [
            'permissions' => [
                'present',
                'array',
                'max:200',
            ],
            'permissions.*' => [
                'required',
                'string',
                'max:120',
                'distinct',
            ],
        ])->validate();

        $actorId = (int) $request->user()->id_user;
        $actorRoleId = (int) $request->user()->id_role;

        DB::transaction(function () use (
            $roleId,
            $data,
            $request,
            $actorId,
            $actorRoleId
        ) {
            /*
             * Empêcher la modification du rôle propre de l'acteur.
             */
            if ($actorRoleId === $roleId) {
                throw new AuthorizationException(
                    'Vous ne pouvez pas modifier les permissions de votre propre rôle.'
                );
            }

            /*
             * Verrouiller le rôle pendant l'opération.
             */
            $role = DB::table('ROLE')
                ->where('id_role', $roleId)
                ->lockForUpdate()
                ->first();

            if (!$role) {
                throw new NotFoundHttpException('Rôle introuvable.');
            }

            /*
             * Protéger le rôle système.
             */
            if (
                mb_strtolower(trim((string) $role->nom_role))
                === self::PROTECTED_ROLE_NAME
            ) {
                throw new AuthorizationException(
                    'Les permissions du rôle Administrateur technique sont protégées.'
                );
            }

            $requestedPermissions = array_values($data['permissions']);

            /*
             * Interdire la délégation des permissions sensibles.
             */
            $forbiddenPermissions = array_intersect(
                $requestedPermissions,
                self::NON_DELEGABLE_PERMISSIONS
            );

            if ($forbiddenPermissions !== []) {
                throw new AuthorizationException(
                    'Certaines permissions sensibles ne peuvent pas être déléguées par cette opération.'
                );
            }

            /*
             * Vérifier l'existence et l'activation de chaque permission.
             */
            $validPermissions = DB::table('MATIGO_PERMISSION')
                ->whereIn('code_permission', $requestedPermissions)
                ->where('actif', true)
                ->pluck('id_permission', 'code_permission');

            if ($validPermissions->count() !== count($requestedPermissions)) {
                throw ValidationException::withMessages([
                    'permissions' => 'Une permission est inconnue ou désactivée.',
                ]);
            }

            /*
             * Principe du moindre privilège :
             * l'acteur ne peut déléguer que les permissions
             * qu'il possède lui-même.
             */
            foreach ($requestedPermissions as $permissionCode) {
                if (!$this->permissions->allows($actorId, $permissionCode)) {
                    throw new AuthorizationException(
                        'Vous ne pouvez pas déléguer une permission que vous ne possédez pas : '
                        . $permissionCode
                    );
                }
            }

            /*
             * Remplacement atomique des habilitations du rôle.
             */
            DB::table('MATIGO_ROLE_PERMISSION')
                ->where('id_role', $roleId)
                ->delete();

            foreach ($validPermissions as $permissionId) {
                DB::table('MATIGO_ROLE_PERMISSION')->insert([
                    'id_role' => $roleId,
                    'id_permission' => $permissionId,
                ]);
            }

            /*
             * Traçabilité de l'opération.
             */
            $this->audit->record(
                'ROLE_PERMISSIONS_SYNCHRONIZED',
                'ROLE',
                $roleId,
                $actorId,
                $request->ip(),
                null,
                [],
                [
                    'permissions' => $requestedPermissions,
                ]
            );
        }, 3);

        return response()->json([
            'success' => true,
            'message' => 'Habilitations du rôle mises à jour.',
        ]);
    }

    /**
     * Contrôle centralisé des permissions.
     */
    private function require(
        Request $request,
        string $permission
    ): void {
        if (
            !$request->user()
            || !$this->permissions->allows(
                (int) $request->user()->id_user,
                $permission
            )
        ) {
            throw new AuthorizationException(
                'Permission ' . $permission . ' requise.'
            );
        }
    }
}
