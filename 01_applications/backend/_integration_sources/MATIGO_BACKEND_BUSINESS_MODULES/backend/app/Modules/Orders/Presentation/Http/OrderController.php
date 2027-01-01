<?php

declare(strict_types=1);

namespace App\Modules\Orders\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use App\Modules\Orders\Application\OrderService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class OrderController extends Controller
{
    public function __construct(private readonly OrderService $service,private readonly PermissionChecker $permissions){}
    public function index(Request $request):JsonResponse
    {
        if(!$this->permissions->allows((int)$request->user()->id_user,'order.manage')&&!$this->permissions->allows((int)$request->user()->id_user,'order.read'))throw new AuthorizationException('Permission order.read requise.');
        $page=DB::table('COMMANDE as c')->join('FOURNISSEUR as f','f.id_fournisseur','=','c.id_fournisseur')->join('APPROVISIONNEMENT as a','a.id_approv','=','c.id_approv')->select('c.*','f.nom_entreprise','a.reference_approv')->orderByDesc('c.date_commande')->paginate(max(1,min(100,(int)$request->query('per_page',20))));
        return response()->json(['success'=>true,'data'=>$page->items(),'meta'=>['current_page'=>$page->currentPage(),'last_page'=>$page->lastPage(),'total'=>$page->total()]]);
    }
    public function show(Request $request,int $id):JsonResponse
    {
        if(!$this->permissions->allows((int)$request->user()->id_user,'order.manage')&&!$this->permissions->allows((int)$request->user()->id_user,'order.read'))throw new AuthorizationException('Permission order.read requise.');
        $order=DB::table('COMMANDE')->where('id_commande',$id)->first();if(!$order)throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException('Commande introuvable.');$order->lignes=DB::table('LIGNE_COMMANDE')->where('id_commande',$id)->get();return response()->json(['success'=>true,'data'=>$order]);
    }
    public function store(Request $request):JsonResponse
    {
        $data=Validator::make($request->all(),['id_fournisseur'=>['required','integer','exists:FOURNISSEUR,id_fournisseur'],'id_approv'=>['required','integer','exists:APPROVISIONNEMENT,id_approv'],'date_commande'=>['sometimes','date'],'observation'=>['nullable','string'],'lignes'=>['required','array','min:1','max:200'],'lignes.*.id_article'=>['required','integer','min:1'],'lignes.*.designation'=>['nullable','string','max:150'],'lignes.*.quantite'=>['required'],'lignes.*.prix_unitaire'=>['required']])->validate();
        $id=$this->service->create($data,(int)$request->user()->id_user,$request->ip());return response()->json(['success'=>true,'data'=>['id_commande'=>$id]],201);
    }
}
