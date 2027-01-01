<?php

declare(strict_types=1);

namespace App\Modules\Loans\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Loans\Application\LoanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class LoanController extends Controller
{
    public function __construct(private readonly LoanService $service) {}

    public function index(Request $request): JsonResponse
    {
        $actorId = (int) $request->user()->id_user;
        $permissions = app(\App\Modules\IdentityAccess\Application\PermissionChecker::class);
        if (!$permissions->allows($actorId, 'loan.manage') && !$permissions->allows($actorId, 'loan.read')) {
            throw new \Illuminate\Auth\Access\AuthorizationException('Permission loan.read requise.');
        }
        $query = DB::table('PRET as p')->join('ORGANISME as o', 'o.id_organisme', '=', 'p.id_organisme')->join('UTILISATEUR as u', 'u.id_user', '=', 'p.id_user')->select('p.*', 'o.nom_organisme', 'u.nom', 'u.prenom');
        if (!$permissions->allows($actorId, 'loan.read.all')) {
            $query->where('p.id_user', $actorId);
        }
        $page = $query->orderByDesc('p.date_pret')->paginate(max(1,min(100,(int)$request->query('per_page',20))));
        return response()->json(['success'=>true,'data'=>$page->items(),'meta'=>['current_page'=>$page->currentPage(),'last_page'=>$page->lastPage(),'total'=>$page->total()]]);
    }

    public function show(Request $request,int $id):JsonResponse
    {
        $actorId=(int)$request->user()->id_user;
        $checker=app(\App\Modules\IdentityAccess\Application\PermissionChecker::class);
        if(!$checker->allows($actorId,'loan.manage')&&!$checker->allows($actorId,'loan.read'))throw new \Illuminate\Auth\Access\AuthorizationException('Permission loan.read requise.');
        $query=DB::table('PRET')->where('id_pret',$id);
        if(!$checker->allows($actorId,'loan.read.all'))$query->where('id_user',$actorId);
        $loan=$query->first();if(!$loan)throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException('Prêt introuvable.');
        $loan->lignes=DB::table('LIGNE_PRET as l')->join('BIEN as b','b.id_bien','=','l.id_bien')->where('l.id_pret',$id)->select('l.*','b.code_inventaire','b.designation','b.numero_serie')->get();
        return response()->json(['success'=>true,'data'=>$loan]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), ['date_pret'=>['required','date'],'date_retour_prevue'=>['required','date','after_or_equal:date_pret'],'motif'=>['nullable','string','max:250'],'observation'=>['nullable','string'],'id_organisme'=>['required','integer','exists:ORGANISME,id_organisme'],'biens'=>['required','array','min:1','max:50'],'biens.*.id_bien'=>['required','integer','min:1'],'biens.*.etat_depart'=>['nullable','string','max:50'],'biens.*.observation'=>['nullable','string']])->validate();
        $id = $this->service->create($data,(int)$request->user()->id_user,$request->ip());
        return response()->json(['success'=>true,'data'=>['id_pret'=>$id]],201);
    }

    public function returnAsset(Request $request, int $lineId): JsonResponse
    {
        $data = Validator::make($request->all(), ['etat_retour'=>['required','string','max:50'],'observation'=>['nullable','string']])->validate();
        $this->service->returnAsset($lineId,$data,(int)$request->user()->id_user,$request->ip());
        return response()->json(['success'=>true,'message'=>'Restitution enregistrée.']);
    }
}
