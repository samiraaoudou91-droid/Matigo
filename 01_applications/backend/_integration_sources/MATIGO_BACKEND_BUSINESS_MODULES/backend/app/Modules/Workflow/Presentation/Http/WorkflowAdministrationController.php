<?php

declare(strict_types=1);

namespace App\Modules\Workflow\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Audit\Application\AuditLogger;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class WorkflowAdministrationController extends Controller
{
    public function __construct(private readonly PermissionChecker $permissions, private readonly AuditLogger $audit) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize($request);
        $definitions = DB::table('MATIGO_WORKFLOW_DEFINITION')->orderBy('type_entite')->orderByDesc('version')->get();
        return response()->json(['success'=>true,'data'=>$definitions]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize($request);
        $data = Validator::make($request->all(), ['code'=>['required','string','max:80','regex:/^[A-Z0-9_]+$/','unique:MATIGO_WORKFLOW_DEFINITION,code'],'libelle'=>['required','string','max:160'],'type_entite'=>['required','in:DEMANDE']])->validate();
        $id = DB::transaction(function () use ($data,$request): int {
            $version = (int) DB::table('MATIGO_WORKFLOW_DEFINITION')->where('type_entite',$data['type_entite'])->max('version') + 1;
            $id = (int) DB::table('MATIGO_WORKFLOW_DEFINITION')->insertGetId(['code'=>$data['code'],'libelle'=>$data['libelle'],'type_entite'=>$data['type_entite'],'actif'=>false,'version'=>$version,'created_at'=>now(),'updated_at'=>now()],'id_workflow');
            $this->audit->record('WORKFLOW_DEFINITION_CREATED','MATIGO_WORKFLOW_DEFINITION',$id,(int)$request->user()->id_user,$request->ip(),null,[],['code'=>$data['code'],'type_entite'=>$data['type_entite'],'version'=>$version]);
            return $id;
        },3);
        return response()->json(['success'=>true,'data'=>['id_workflow'=>$id]],201);
    }

    public function show(Request $request,int $id): JsonResponse
    {
        $this->authorize($request);
        $definition=DB::table('MATIGO_WORKFLOW_DEFINITION')->where('id_workflow',$id)->first();
        if(!$definition)throw new NotFoundHttpException('Définition de workflow introuvable.');
        $definition->etapes=DB::table('MATIGO_WORKFLOW_STEP')->where('id_workflow',$id)->orderBy('ordre')->get();
        return response()->json(['success'=>true,'data'=>$definition]);
    }

    public function addStep(Request $request,int $id): JsonResponse
    {
        $this->authorize($request);
        $data=Validator::make($request->all(),['ordre'=>['required','integer','min:1'],'code_etape'=>['required','string','max:80','regex:/^[A-Z0-9_]+$/'],'libelle'=>['required','string','max:160'],'permission_requise'=>['required','string','max:120','exists:MATIGO_PERMISSION,code_permission'],'obligatoire'=>['sometimes','accepted']])->validate();
        $stepId=DB::transaction(function()use($id,$data,$request){$definition=DB::table('MATIGO_WORKFLOW_DEFINITION')->where('id_workflow',$id)->lockForUpdate()->first();if(!$definition)throw new NotFoundHttpException('Workflow introuvable.');if($definition->actif)throw ValidationException::withMessages(['workflow'=>'Désactivez la définition avant de modifier ses étapes.']);if(!DB::table('MATIGO_PERMISSION')->where('code_permission',$data['permission_requise'])->where('actif',true)->exists())throw ValidationException::withMessages(['permission_requise'=>'Permission inconnue ou désactivée.']);$stepId=(int)DB::table('MATIGO_WORKFLOW_STEP')->insertGetId(['id_workflow'=>$id,'ordre'=>$data['ordre'],'code_etape'=>$data['code_etape'],'libelle'=>$data['libelle'],'permission_requise'=>$data['permission_requise'],'obligatoire'=>$data['obligatoire']??true,'conditions'=>null],'id_step');$this->audit->record('WORKFLOW_STEP_CREATED','MATIGO_WORKFLOW_STEP',$stepId,(int)$request->user()->id_user,$request->ip(),null,[],['id_workflow'=>$id,'ordre'=>$data['ordre'],'permission_requise'=>$data['permission_requise']]);return $stepId;},3);
        return response()->json(['success'=>true,'data'=>['id_step'=>$stepId]],201);
    }

    public function activate(Request $request,int $id): JsonResponse
    {
        $this->authorize($request);
        DB::transaction(function()use($id,$request){$definition=DB::table('MATIGO_WORKFLOW_DEFINITION')->where('id_workflow',$id)->lockForUpdate()->first();if(!$definition)throw new NotFoundHttpException('Workflow introuvable.');$steps=DB::table('MATIGO_WORKFLOW_STEP')->where('id_workflow',$id)->orderBy('ordre')->get();if($steps->isEmpty())throw ValidationException::withMessages(['workflow'=>'Ajoutez au moins une étape avant activation.']);$expected=1;foreach($steps as $step){if((int)$step->ordre!==$expected++)throw ValidationException::withMessages(['workflow'=>'Les ordres des étapes doivent être consécutifs à partir de 1.']);if(!DB::table('MATIGO_PERMISSION')->where('code_permission',$step->permission_requise)->where('actif',true)->exists())throw ValidationException::withMessages(['workflow'=>'Une étape référence une permission inactive.']);}DB::table('MATIGO_WORKFLOW_DEFINITION')->where('type_entite',$definition->type_entite)->update(['actif'=>false,'updated_at'=>now()]);DB::table('MATIGO_WORKFLOW_DEFINITION')->where('id_workflow',$id)->update(['actif'=>true,'updated_at'=>now()]);$this->audit->record('WORKFLOW_ACTIVATED','MATIGO_WORKFLOW_DEFINITION',$id,(int)$request->user()->id_user,$request->ip(),null,['actif'=>false],['actif'=>true]);},3);
        return response()->json(['success'=>true,'message'=>'Workflow activé.']);
    }

    private function authorize(Request $request):void
    {
        if(!$this->permissions->allows((int)$request->user()->id_user,'workflow.manage'))throw new AuthorizationException('Permission workflow.manage requise.');
    }
}
