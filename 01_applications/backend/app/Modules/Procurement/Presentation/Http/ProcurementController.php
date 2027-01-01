<?php

declare(strict_types=1);

namespace App\Modules\Procurement\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Audit\Application\AuditLogger;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

final class ProcurementController extends Controller
{
    public function __construct(private readonly PermissionChecker $permissions, private readonly AuditLogger $audit) {}

    public function index(Request $request):JsonResponse
    {
        if(!$this->permissions->allows((int)$request->user()->id_user,'procurement.read')&&!$this->permissions->allows((int)$request->user()->id_user,'procurement.manage'))throw new AuthorizationException('Permission procurement.read requise.');$page=DB::table('APPROVISIONNEMENT as a')->leftJoin('DEMANDE as d','d.id_demande','=','a.id_demande')->join('UTILISATEUR as u','u.id_user','=','a.id_user')->select('a.*','d.reference_demande','u.nom','u.prenom')->orderByDesc('a.date_approv')->paginate(max(1,min(100,(int)$request->query('per_page',20))));
        return response()->json(['success'=>true,'data'=>$page->items(),'meta'=>['current_page'=>$page->currentPage(),'last_page'=>$page->lastPage(),'total'=>$page->total()]]);
    }

    public function store(Request $request):JsonResponse
    {
        $this->authorize($request);$data=Validator::make($request->all(),['id_demande'=>['nullable','integer','exists:DEMANDE,id_demande'],'date_approv'=>['required','date'],'motif'=>['nullable','string','max:250'],'observation'=>['nullable','string']])->validate();
        $id=DB::transaction(function()use($data,$request){if(!empty($data['id_demande'])){$d=DB::table('DEMANDE')->where('id_demande',$data['id_demande'])->lockForUpdate()->first();if(!$d||$d->statut!=='APPROUVEE')throw \Illuminate\Validation\ValidationException::withMessages(['id_demande'=>'Seule une demande approuvée peut être approvisionnée.']);if(DB::table('APPROVISIONNEMENT')->where('id_demande',$data['id_demande'])->whereNotIn('statut',['ANNULE'])->exists())throw \Illuminate\Validation\ValidationException::withMessages(['id_demande'=>'Un approvisionnement existe déjà pour cette demande.']);}$reference='APP-'.now()->format('Ymd').'-'.strtoupper(substr((string)Str::ulid(),-10));$id=(int)DB::table('APPROVISIONNEMENT')->insertGetId(['reference_approv'=>$reference,'date_approv'=>$data['date_approv'],'motif'=>$data['motif']??null,'statut'=>'EN_PREPARATION','observation'=>$data['observation']??null,'id_user'=>(int)$request->user()->id_user,'id_demande'=>$data['id_demande']??null],'id_approv');$this->audit->record('PROCUREMENT_CREATED','APPROVISIONNEMENT',$id,(int)$request->user()->id_user,$request->ip(),null,[],['reference_approv'=>$reference,'id_demande'=>$data['id_demande']??null]);return $id;},3);
        return response()->json(['success'=>true,'data'=>['id_approv'=>$id]],201);
    }

    private function authorize(Request $request):void{if(!$this->permissions->allows((int)$request->user()->id_user,'procurement.manage'))throw new AuthorizationException('Permission procurement.manage requise.');}
}
