<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Modules\IdentityAccess\Application\Backend2PermissionMap;
use App\Modules\IdentityAccess\Application\BackendComplementPermissionMap;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Pare-feu RBAC commun aux routes Backend 2 et au lot complémentaire.
 * Chaque famille de routes est résolue par son allowlist dédiée ; tout inconnu est refusé.
 */
final class EnforceMatigoBackend2Access
{
    public function __construct(private readonly PermissionChecker $permissions) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user) {
            throw new AuthorizationException('Authentification requise.');
        }
        $actorId = (int) $user->id_user;
        $route = $request->route();
        if (!$route) {
            throw new AuthorizationException('Route API non résolue.');
        }

        $uri = Backend2PermissionMap::normalize($route->uri());
        $routeName = $route->getName();
        if (BackendComplementPermissionMap::owns($routeName)) {
            $permission = BackendComplementPermissionMap::resolve($routeName, $request->method());
            if ($permission === null) {
                throw new AuthorizationException('Aucune règle RBAC ne couvre cette route complémentaire.');
            }
        } else {
            $permission = Backend2PermissionMap::resolve($request->method(), $uri, $request->all(), $route->parameters());
        }
        if ($permission === null) {
            // null est accepté uniquement pour les deux actions personnelles listées explicitement.
            if (!$this->isExplicitSelfServiceRoute($request->method(), $uri)) {
                throw new AuthorizationException('Aucune règle RBAC ne couvre cette route.');
            }
        } elseif ($permission === '@workflow.pending') {
            if (!$this->permissions->allowsAny($actorId, [
                'workflow.demande.validation_service', 'workflow.demande.validation_patrimoine',
                'workflow.demande.validation_financiere', 'workflow.demande.validation_direction', 'workflow.read.all',
            ])) {
                throw new AuthorizationException('Aucune permission de consultation ou de validation de workflow.');
            }
        } elseif ($permission === '@workflow.action') {
            $this->authorizeWorkflowAction($actorId, (int) $route->parameter('id'));
        } elseif ($permission === '@workflow.history') {
            // WorkflowController::history vérifie la propriété de la demande ou workflow.read.all.
        } elseif ($permission === '@receiving.validate') {
            if (!$this->permissions->allows($actorId, 'receiving.validate')) {
                throw new AuthorizationException('Permission receiving.validate requise.');
            }
            $receiptId = (int) $route->parameter('id');
            $receipt = DB::table('RECEPTION')->where('id_reception', $receiptId)->first();
            if (!$receipt) {
                throw new NotFoundHttpException('Réception introuvable.');
            }
            if ((int) $receipt->id_user === $actorId) {
                throw new AuthorizationException('Un agent ne peut pas valider sa propre réception.');
            }
        } elseif ($permission === '@inventory.results') {
            $campaignId = (int) $route->parameter('campaignId');
            $campaign = DB::table('CAMPAGNE_INVENTAIRE')->where('id_campagne', $campaignId)->first();
            if (!$campaign) {
                throw new NotFoundHttpException('Campagne introuvable.');
            }
            if (!$this->permissions->allows($actorId, 'inventory.manage')
                && !$this->permissions->allows($actorId, 'inventory.read.all')
                && (int) $campaign->id_user !== $actorId) {
                throw new AuthorizationException('Accès aux résultats de cette campagne refusé.');
            }
            if (!$this->permissions->allows($actorId, 'inventory.read')
                && !$this->permissions->allows($actorId, 'inventory.manage')) {
                throw new AuthorizationException('Permission inventory.read requise.');
            }
        } elseif ($permission === '@document.download') {
            $this->authorizeDocumentDownload($actorId, (int) $route->parameter('id'));
        } elseif (is_array($permission)) {
            if (!$this->permissions->allowsAny($actorId, $permission)) {
                throw new AuthorizationException('Aucune des permissions requises n’est attribuée.');
            }
        } elseif (is_string($permission)) {
            if (!$this->permissions->allows($actorId, $permission)) {
                throw new AuthorizationException('Permission ' . $permission . ' requise.');
            }
        }

        $this->protectRoleAdministration($request, $uri, $actorId);
        return $next($request);
    }

    private function isExplicitSelfServiceRoute(string $method, string $uri): bool
    {
        return ($method === 'GET' && $uri === 'v1/notifications')
            || ($method === 'POST' && preg_match('#^v1/notifications/[^/]+/lire$#D', $uri) === 1);
    }

    private function authorizeWorkflowAction(int $actorId, int $instanceId): void
    {
        $instance = DB::table('MATIGO_WORKFLOW_INSTANCE')->where('id_instance', $instanceId)->first();
        if (!$instance) {
            throw new NotFoundHttpException('Circuit introuvable.');
        }
        if ((int) $instance->id_demandeur === $actorId) {
            throw new AuthorizationException('Un demandeur ne peut pas traiter son propre circuit.');
        }
        $step = DB::table('MATIGO_WORKFLOW_STEP')
            ->where('id_workflow', $instance->id_workflow)
            ->where('ordre', $instance->etape_courante)
            ->first();
        if (!$step || !$step->permission_requise || !$this->permissions->allows($actorId, (string) $step->permission_requise)) {
            throw new AuthorizationException('Permission requise par l’étape du workflow non attribuée.');
        }
    }

    private function authorizeDocumentDownload(int $actorId, int $documentId): void
    {
        $document = DB::table('MATIGO_DOCUMENT')->where('id_document', $documentId)->first();
        if (!$document) {
            throw new NotFoundHttpException('Document introuvable.');
        }
        if ((int) $document->id_deposant !== $actorId && !$this->permissions->allows($actorId, 'document.read.all')) {
            throw new AuthorizationException('Accès au document refusé.');
        }
    }

    private function protectRoleAdministration(Request $request, string $uri, int $actorId): void
    {
        if ($request->method() === 'POST' && $uri === 'v1/administration/utilisateurs') {
            $technicalRoleId = (int) DB::table('ROLE')->where('nom_role', 'Administrateur technique')->value('id_role');
            if ($technicalRoleId > 0 && (int) $request->input('id_role') === $technicalRoleId) {
                throw new AuthorizationException('La création d’un compte administrateur technique nécessite une procédure institutionnelle hors de cette API.');
            }
        }

        if ($request->method() === 'PATCH' && preg_match('#^v1/administration/utilisateurs/(\d+)$#D', $uri, $m) === 1) {
            if ((int) $m[1] === $actorId) {
                throw new AuthorizationException('Utilisez la modification du profil personnel ; un administrateur ne peut pas modifier son compte par cette route.');
            }
        }

        if ($request->method() === 'PUT' && preg_match('#^v1/administration/roles/(\d+)/permissions$#D', $uri, $m) === 1) {
            $actorRoleId = (int) DB::table('UTILISATEUR')->where('id_user', $actorId)->value('id_role');
            $targetRoleId = (int) $m[1];
            if ($targetRoleId === $actorRoleId) {
                throw new AuthorizationException('Modification de son propre rôle interdite.');
            }
            $privileged = ['user.manage', 'role.manage'];
            $submitted = (array) $request->input('permissions', []);
            if (array_intersect($privileged, $submitted) !== []) {
                throw new AuthorizationException('Les permissions d’administration technique ne peuvent pas être déléguées par cette route.');
            }
        }
    }
}
