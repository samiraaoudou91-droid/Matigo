<?php

declare(strict_types=1);

namespace App\Modules\Documents\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Documents\Application\DocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class DocumentController extends Controller
{
    public function __construct(private readonly DocumentService $service) {}

    public function index(Request $request): JsonResponse
    {
        $actorId = (int)$request->user()->id_user;
        $checker = app(\App\Modules\IdentityAccess\Application\PermissionChecker::class);
        if (!$checker->allows($actorId,'document.manage') && !$checker->allows($actorId,'document.read.all')) throw new \Illuminate\Auth\Access\AuthorizationException('Permission documentaire requise.');
        $query = DB::table('MATIGO_DOCUMENT')->orderByDesc('created_at');
        if (!app(\App\Modules\IdentityAccess\Application\PermissionChecker::class)->allows($actorId,'document.read.all')) $query->where('id_deposant',$actorId);
        $page = $query->paginate(max(1,min(100,(int)$request->query('per_page',20))));
        return response()->json(['success'=>true,'data'=>$page->items(),'meta'=>['current_page'=>$page->currentPage(),'last_page'=>$page->lastPage(),'total'=>$page->total()]]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), ['type_entite'=>['required','in:DEMANDE,COMMANDE,RECEPTION,BIEN,INCIDENT'],'id_entite'=>['required','integer','min:1'],'fichier'=>['required','file','max:51200']])->validate();
        $id = $this->service->store($data['fichier'],$data['type_entite'],(int)$data['id_entite'],(int)$request->user()->id_user,$request->ip());
        return response()->json(['success'=>true,'data'=>['id_document'=>$id]],201);
    }

    public function download(Request $request, int $id): BinaryFileResponse
    {
        [$document,$path] = $this->service->getForDownload($id,(int)$request->user()->id_user);
        return response()->download($path,$document->nom_original,['Content-Type'=>$document->mime_type,'X-Content-Type-Options'=>'nosniff']);
    }
}
