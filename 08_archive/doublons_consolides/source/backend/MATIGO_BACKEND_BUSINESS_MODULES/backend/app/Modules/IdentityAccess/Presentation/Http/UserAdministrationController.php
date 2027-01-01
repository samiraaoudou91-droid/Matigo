<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Audit\Application\AuditLogger;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

final class UserAdministrationController extends Controller
{
    public function __construct(private readonly PermissionChecker $permissions, private readonly AuditLogger $audit) {}

    public function users(Request $request): JsonResponse
    {
        $this->require($request,'user.manage');
        $query = DB::table('UTILISATEUR as u')->leftJoin('ROLE as r','r.id_role','=','u.id_role')->leftJoin('SERVICE as s','s.id_service','=','u.id_service')
            ->select('u.id_user','u.nom','u.prenom','u.email','u.date_creation','u.telephone','u.statut','u.id_service','u.id_role','r.nom_role','s.nom_service');
        if ($request->filled('q')) $query->where(function($q)use($request){$term='%'.trim((string)$request->query('q')).'%';$q->where('u.nom','ILIKE',$term)->orWhere('u.prenom','ILIKE',$term)->orWhere('u.email','ILIKE',$term);});
        $page=$query->orderBy('u.nom')->paginate(max(1,min(100,(int)$request->query('per_page',30))));
        return response()->json(['success'=>true,'data'=>$page->items(),'meta'=>['current_page'=>$page->currentPage(),'last_page'=>$page->lastPage(),'total'=>$page->total()]]);
    }

    public function createUser(Request $request): JsonResponse
    {
        $this->require($request,'user.manage');
        if (is_string($request->input('email'))) $request->merge(['email' => mb_strtolower(trim($request->input('email')))]);
        $data=Validator::make($request->all(),['nom'=>['required','string','max:80'],'prenom'=>['nullable','string','max:80'],'email'=>['required','email','max:120'],'telephone'=>['nullable','string','max:30'],'password'=>['required','string','min:12','max:256'],'id_service'=>['nullable','integer','exists:SERVICE,id_service'],'id_role'=>['required','integer','exists:ROLE,id_role']])->validate();
        if (DB::table('UTILISATEUR')->whereRaw('LOWER("email") = ?', [mb_strtolower(trim($data['email']))])->exists()) throw \Illuminate\Validation\ValidationException::withMessages(['email'=>'Cette adresse e-mail est déjà utilisée.']);
        $id=DB::transaction(function()use($data,$request){$id=(int)DB::table('UTILISATEUR')->insertGetId(['nom'=>trim($data['nom']),'prenom'=>$data['prenom']??null,'email'=>mb_strtolower(trim($data['email'])),'date_creation'=>now(),'telephone'=>$data['telephone']??null,'mot_de_passe'=>Hash::make($data['password']),'statut'=>'ACTIF','id_service'=>$data['id_service']??null,'id_role'=>$data['id_role']],'id_user');$this->audit->record('USER_CREATED','UTILISATEUR',$id,(int)$request->user()->id_user,$request->ip(),null,[],['email'=>mb_strtolower($data['email']),'id_role'=>$data['id_role']]);return $id;},3);
        return response()->json(['success'=>true,'data'=>['id_user'=>$id]],201);
    }

    public function updateUser(Request $request,int $id):JsonResponse
    {
        $this->require($request,'user.manage');
        $data=Validator::make($request->all(),['nom'=>['sometimes','required','string','max:80'],'prenom'=>['sometimes','nullable','string','max:80'],'telephone'=>['sometimes','nullable','string','max:30'],'statut'=>['sometimes','in:ACTIF,SUSPENDU,INACTIF'],'id_service'=>['sometimes','nullable','integer','exists:SERVICE,id_service']])->validate();
        if($data===[])return response()->json(['success'=>false,'message'=>'Aucune donnée fournie.'],422);
        if($id===(int)$request->user()->id_user && isset($data['statut'])) throw new AuthorizationException('Vous ne pouvez pas modifier votre propre statut.');
        $before=DB::table('UTILISATEUR')->where('id_user',$id)->first();if(!$before)throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException('Utilisateur introuvable.');
        DB::transaction(function()use($id,$data,$request,$before){DB::table('UTILISATEUR')->where('id_user',$id)->update($data);$after=DB::table('UTILISATEUR')->where('id_user',$id)->first();$this->audit->record('USER_UPDATED','UTILISATEUR',$id,(int)$request->user()->id_user,$request->ip(),null,(array)$before,(array)$after);},3);
        return response()->json(['success'=>true,'message'=>'Utilisateur mis à jour.']);
    }

    public function roles(Request $request):JsonResponse
    {
        $this->require($request,'role.manage');
        $roles=DB::table('ROLE')->orderBy('nom_role')->get();$permissions=DB::table('MATIGO_PERMISSION')->orderBy('code_permission')->get();
        return response()->json(['success'=>true,'data'=>['roles'=>$roles,'permissions'=>$permissions]]);
    }

    public function syncRolePermissions(Request $request,int $roleId):JsonResponse
    {
        $this->require($request,'role.manage');
        $data=Validator::make($request->all(),['permissions'=>['present','array','max:200'],'permissions.*'=>['required','string','max:120','distinct']])->validate();
        DB::transaction(function()use($roleId,$data,$request){if((int)$request->user()->id_role===$roleId)throw new AuthorizationException('Un administrateur ne peut pas modifier les permissions de son propre rôle.');if(!DB::table('ROLE')->where('id_role',$roleId)->exists())throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException('Rôle introuvable.');$valid=DB::table('MATIGO_PERMISSION')->whereIn('code_permission',$data['permissions'])->where('actif',true)->pluck('id_permission','code_permission');if($valid->count()!==count($data['permissions']))throw \Illuminate\Validation\ValidationException::withMessages(['permissions'=>'Une permission est inconnue ou désactivée.']);DB::table('MATIGO_ROLE_PERMISSION')->where('id_role',$roleId)->delete();foreach($valid as $permissionId)DB::table('MATIGO_ROLE_PERMISSION')->insert(['id_role'=>$roleId,'id_permission'=>$permissionId]);$this->audit->record('ROLE_PERMISSIONS_SYNCHRONIZED','ROLE',$roleId,(int)$request->user()->id_user,$request->ip(),null,[],['permissions'=>$data['permissions']]);},3);
        return response()->json(['success'=>true,'message'=>'Habilitations du rôle mises à jour.']);
    }

    private function require(Request $request,string $permission):void
    {
        if(!$request->user()||!$this->permissions->allows((int)$request->user()->id_user,$permission))throw new AuthorizationException('Permission '.$permission.' requise.');
    }
}
