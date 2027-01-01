<?php

declare(strict_types=1);

namespace App\Modules\Assets\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Assets\Application\AssetAssignmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class AssetAssignmentController extends Controller
{
    public function __construct(private readonly AssetAssignmentService $service) {}

    public function index(Request $request): JsonResponse
    {
        $actorId = (int)$request->user()->id_user;
        if (!app(\App\Modules\IdentityAccess\Application\PermissionChecker::class)->allows($actorId,'asset.read')) throw new \Illuminate\Auth\Access\AuthorizationException('Permission asset.read requise.');
        $query = DB::table('AFFECTATION as a')->join('BIEN as b','b.id_bien','=','a.id_bien')->join('UTILISATEUR as u','u.id_user','=','a.id_user')->join('UTILISATEUR as agent','agent.id_user','=','a.id_agent_enregistrement')->select('a.*','b.code_inventaire','b.designation','u.nom as beneficiaire_nom','u.prenom as beneficiaire_prenom','agent.nom as agent_nom','agent.prenom as agent_prenom');
        if ($request->filled('statut')) $query->where('a.statut',(string)$request->query('statut'));
        $page=$query->orderByDesc('a.date_affectation')->paginate(max(1,min(100,(int)$request->query('per_page',30))));
        return response()->json(['success'=>true,'data'=>$page->items(),'meta'=>['current_page'=>$page->currentPage(),'last_page'=>$page->lastPage(),'total'=>$page->total()]]);
    }

    public function assign(Request $request, int $assetId): JsonResponse
    {
        $data = Validator::make($request->all(), ['id_user'=>['required','integer','min:1'],'motif'=>['nullable','string','max:250'],'observation'=>['nullable','string']])->validate();
        $id = $this->service->assign($assetId,(int)$data['id_user'],$data,(int)$request->user()->id_user,$request->ip());
        return response()->json(['success'=>true,'data'=>['id_affectation'=>$id]],201);
    }

    public function release(Request $request, int $assignmentId): JsonResponse
    {
        $data = Validator::make($request->all(), ['motif'=>['nullable','string','max:250'],'observation'=>['nullable','string']])->validate();
        $this->service->release($assignmentId,$data,(int)$request->user()->id_user,$request->ip());
        return response()->json(['success'=>true,'message'=>'Affectation clôturée.']);
    }

    public function history(Request $request, int $assetId): JsonResponse
    {
        $allowed = app(\App\Modules\IdentityAccess\Application\PermissionChecker::class)->allows((int)$request->user()->id_user, 'asset.read');
        if (!$allowed) throw new \Illuminate\Auth\Access\AuthorizationException('Permission asset.read requise.');
        $rows = DB::table('MOUVEMENT_BIEN as m')->join('UTILISATEUR as u','u.id_user','=','m.id_user')->where('m.id_bien',$assetId)->orderByDesc('m.date_mouv')->select('m.*','u.nom','u.prenom')->paginate(max(1,min(100,(int)$request->query('per_page',30))));
        return response()->json(['success'=>true,'data'=>$rows->items(),'meta'=>['current_page'=>$rows->currentPage(),'last_page'=>$rows->lastPage(),'total'=>$rows->total()]]);
    }
}
