<?php

declare(strict_types=1);

namespace App\Modules\Communication\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Communication\Application\CommunicationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class CommunicationController extends Controller
{
    public function __construct(private readonly CommunicationService $service) {}

    public function conversations(Request $request): JsonResponse
    {
        if (!app(\App\Modules\IdentityAccess\Application\PermissionChecker::class)->allows((int)$request->user()->id_user,'communication.use')) throw new \Illuminate\Auth\Access\AuthorizationException('Permission communication.use requise.');
        $actorId = (int)$request->user()->id_user;
        $page = DB::table('CONVERSATION as c')->join('PARTICIPATION as p','p.id_conversation','=','c.id_conversation')->where('p.id_user',$actorId)->where('p.statut','ACTIF')->orderByDesc('c.date_creation')->select('c.*')->paginate(max(1,min(100,(int)$request->query('per_page',20))));
        return response()->json(['success'=>true,'data'=>$page->items(),'meta'=>['current_page'=>$page->currentPage(),'last_page'=>$page->lastPage(),'total'=>$page->total()]]);
    }

    public function createConversation(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), ['titre'=>['nullable','string','max:150'],'type_conversation'=>['required','in:PRIVEE,GROUPE'],'participants'=>['sometimes','array','max:49'],'participants.*'=>['integer','min:1']])->validate();
        $id = $this->service->createConversation($data,(int)$request->user()->id_user,$request->ip());
        return response()->json(['success'=>true,'data'=>['id_conversation'=>$id]],201);
    }

    public function messages(Request $request, int $id): JsonResponse
    {
        if (!app(\App\Modules\IdentityAccess\Application\PermissionChecker::class)->allows((int)$request->user()->id_user,'communication.use')) throw new \Illuminate\Auth\Access\AuthorizationException('Permission communication.use requise.');
        $actorId = (int)$request->user()->id_user;
        $member = DB::table('PARTICIPATION')->where('id_conversation',$id)->where('id_user',$actorId)->where('statut','ACTIF')->exists();
        if (!$member) throw new \Illuminate\Auth\Access\AuthorizationException('Accès à cette conversation refusé.');
        $page = DB::table('MESSAGE as m')->join('UTILISATEUR as u','u.id_user','=','m.id_user')->where('m.id_conversation',$id)->orderBy('m.date_envoi')->select('m.id_message','m.contenu','m.date_envoi','m.statut','m.id_user','u.nom','u.prenom')->paginate(max(1,min(100,(int)$request->query('per_page',50))));
        return response()->json(['success'=>true,'data'=>$page->items(),'meta'=>['current_page'=>$page->currentPage(),'last_page'=>$page->lastPage(),'total'=>$page->total()]]);
    }

    public function sendMessage(Request $request, int $id): JsonResponse
    {
        $data = Validator::make($request->all(), ['contenu'=>['required','string','max:10000']])->validate();
        $messageId = $this->service->sendMessage($id,$data['contenu'],(int)$request->user()->id_user,$request->ip());
        return response()->json(['success'=>true,'data'=>['id_message'=>$messageId]],201);
    }
}
