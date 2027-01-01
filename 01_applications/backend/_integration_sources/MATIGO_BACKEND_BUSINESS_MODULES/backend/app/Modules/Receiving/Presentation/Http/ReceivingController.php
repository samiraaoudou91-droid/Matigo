<?php

declare(strict_types=1);

namespace App\Modules\Receiving\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use App\Modules\Receiving\Application\ReceivingService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class ReceivingController extends Controller
{
    public function __construct(private readonly ReceivingService $service,private readonly PermissionChecker $permissions){}
    public function index(Request $request):JsonResponse
    {
        if(!$this->permissions->allows((int)$request->user()->id_user,'receiving.manage')&&!$this->permissions->allows((int)$request->user()->id_user,'receiving.read'))throw new AuthorizationException('Permission receiving.read requise.');
        $page=DB::table('RECEPTION as r')->join('COMMANDE as c','c.id_commande','=','r.id_commande')->join('UTILISATEUR as u','u.id_user','=','r.id_user')->select('r.*','c.reference_commande','u.nom','u.prenom')->orderByDesc('r.date_reception')->paginate(max(1,min(100,(int)$request->query('per_page',20))));
        return response()->json(['success'=>true,'data'=>$page->items(),'meta'=>['current_page'=>$page->currentPage(),'last_page'=>$page->lastPage(),'total'=>$page->total()]]);
    }
    public function show(Request $request,int $id):JsonResponse
    {
        if(!$this->permissions->allows((int)$request->user()->id_user,'receiving.manage')&&!$this->permissions->allows((int)$request->user()->id_user,'receiving.read'))throw new AuthorizationException('Permission receiving.read requise.');
        $receipt=DB::table('RECEPTION')->where('id_reception',$id)->first();if(!$receipt)throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException('Réception introuvable.');$receipt->lignes=DB::table('LIGNE_RECEPTION')->where('id_reception',$id)->get();return response()->json(['success'=>true,'data'=>$receipt]);
    }
    public function store(Request $request):JsonResponse
    {
        $data=Validator::make($request->all(),['id_commande'=>['required','integer','exists:COMMANDE,id_commande'],'observation'=>['nullable','string'],'lignes'=>['required','array','min:1','max:200'],'lignes.*.id_ligne_commande'=>['required','integer','min:1'],'lignes.*.quantite_recue'=>['required'],'lignes.*.quantite_conforme'=>['required'],'lignes.*.designation'=>['nullable','string','max:150'],'lignes.*.observation'=>['nullable','string']])->validate();
        $id=$this->service->create($data,(int)$request->user()->id_user,$request->ip());return response()->json(['success'=>true,'data'=>['id_reception'=>$id]],201);
    }
    public function validateReceipt(Request $request,int $id):JsonResponse
    {
        $this->service->validate($id,(int)$request->user()->id_user,$request->ip());return response()->json(['success'=>true,'message'=>'Réception validée.']);
    }
}
