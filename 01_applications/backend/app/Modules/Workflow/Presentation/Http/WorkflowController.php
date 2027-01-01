<?php

declare(strict_types=1);

namespace App\Modules\Workflow\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use App\Modules\Workflow\Application\WorkflowActionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class WorkflowController extends Controller
{
    public function __construct(private readonly WorkflowActionService $service, private readonly PermissionChecker $permissions) {}

    public function pending(Request $request): JsonResponse
    {
        $actorId = (int) $request->user()->id_user;
        $rows = DB::table('MATIGO_WORKFLOW_INSTANCE as i')
            ->join('MATIGO_WORKFLOW_STEP as s', function ($join) { $join->on('s.id_workflow', '=', 'i.id_workflow')->on('s.ordre', '=', 'i.etape_courante'); })
            ->where('i.statut', 'EN_COURS')->where('i.id_demandeur', '<>', $actorId)->where('s.permission_requise', '<>', '')
            ->whereExists(function ($q) use ($actorId, $request) {
                $q->selectRaw('1')->from('MATIGO_PERMISSION as p')->join('MATIGO_ROLE_PERMISSION as rp', 'rp.id_permission', '=', 'p.id_permission')
                    ->join('UTILISATEUR as u', 'u.id_role', '=', 'rp.id_role')->where('u.id_user', $actorId)->where('u.statut','ACTIF')->where('p.actif', true)
                    ->whereColumn('p.code_permission', 's.permission_requise');
            })->orderBy('i.demarre_le')->select('i.*','s.code_etape','s.libelle as etape_libelle')->paginate(max(1,min(100,(int)$request->query('per_page',20))));
        return response()->json(['success' => true, 'data' => $rows->items(), 'meta' => ['current_page' => $rows->currentPage(), 'last_page' => $rows->lastPage(), 'total' => $rows->total()]]);
    }

    public function actions(Request $request, int $id): JsonResponse
    {
        $data = Validator::make($request->all(), [
            'decision' => ['required','in:APPROUVER,REJETER,RETOUR'], 'commentaire' => ['nullable','string','max:5000'],
            'quantites_approuvees' => ['sometimes','array','min:1'],
            'quantites_approuvees.*.id_ligne_demande' => ['required','integer','min:1'],
            'quantites_approuvees.*.quantite_approuvee' => ['required'],
        ])->validate();
       $requestId = $request->attributes->get('request_id');

$requestId = is_string($requestId) && $requestId !== ''
    ? $requestId
    : null;

$actionId = $this->service->execute(
    $id,
    $data,
    (int) $request->user()->id_user,
    $request->ip(),
    $requestId
);
        return response()->json(['success' => true, 'data' => ['id_action' => $actionId]], 201);
    }

    public function history(Request $request, int $id): JsonResponse
    {
        $actorId = (int) $request->user()->id_user;
        $instance = DB::table('MATIGO_WORKFLOW_INSTANCE')->where('id_instance', $id)->first();
        if (!$instance) throw new NotFoundHttpException('Circuit introuvable.');
        $canRead = $this->permissions->allows($actorId, 'workflow.read.all') || (int) $instance->id_demandeur === $actorId;
        if (!$canRead && $instance->type_entite === 'DEMANDE') {
            $canRead = $this->permissions->allows($actorId, 'request.read.all') || DB::table('DEMANDE')->where('id_demande', $instance->id_entite)->where('id_user', $actorId)->exists();
        }
        if (!$canRead) throw new AuthorizationException('Accès au circuit refusé.');
        $actions = DB::table('MATIGO_WORKFLOW_ACTION as a')->join('MATIGO_WORKFLOW_STEP as s','s.id_step','=','a.id_step')->join('UTILISATEUR as u','u.id_user','=','a.id_acteur')->where('a.id_instance',$id)->orderBy('a.effectue_le')->select('a.*','s.libelle as etape','u.nom','u.prenom')->get();
        return response()->json(['success' => true, 'data' => ['instance' => $instance, 'actions' => $actions]]);
    }
}
