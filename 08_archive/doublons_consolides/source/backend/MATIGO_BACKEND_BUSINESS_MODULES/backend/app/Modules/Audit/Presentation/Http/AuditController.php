<?php

declare(strict_types=1);

namespace App\Modules\Audit\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class AuditController extends Controller
{
    public function __construct(private readonly PermissionChecker $permissions) {}
    public function index(Request $request):JsonResponse
    {
        $actorId=(int)$request->user()->id_user;if(!$this->permissions->allows($actorId,'audit.read'))throw new AuthorizationException('Permission audit.read requise.');
        $query=DB::table('JOURNAL_AUDIT as a')->leftJoin('UTILISATEUR as u','u.id_user','=','a.id_user')->select('a.*','u.nom','u.prenom');
        if($request->filled('entite'))$query->where('a.entite_concernee',(string)$request->query('entite'));
        if($request->filled('action'))$query->where('a.action',(string)$request->query('action'));
        if($request->filled('id_user'))$query->where('a.id_user',(int)$request->query('id_user'));
        $page=$query->orderByDesc('a.date_action')->paginate(max(1,min(100,(int)$request->query('per_page',50))));
        return response()->json(['success'=>true,'data'=>$page->items(),'meta'=>['current_page'=>$page->currentPage(),'last_page'=>$page->lastPage(),'total'=>$page->total()]]);
    }
}
