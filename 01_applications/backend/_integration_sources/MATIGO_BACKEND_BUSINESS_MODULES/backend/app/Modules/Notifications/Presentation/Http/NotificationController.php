<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Presentation\Http;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class NotificationController extends Controller
{
    public function index(Request $request):JsonResponse
    {
        $page=DB::table('NOTIFICATION')->where('id_user',(int)$request->user()->id_user)->orderByDesc('date_envoi')->paginate(max(1,min(100,(int)$request->query('per_page',30))));
        return response()->json(['success'=>true,'data'=>$page->items(),'meta'=>['current_page'=>$page->currentPage(),'last_page'=>$page->lastPage(),'total'=>$page->total()]]);
    }
    public function markRead(Request $request,int $id):JsonResponse
    {
        $query=DB::table('NOTIFICATION')->where('id_notification',$id)->where('id_user',(int)$request->user()->id_user);
        if(!$query->exists())throw new NotFoundHttpException('Notification introuvable.');
        $query->update(['statut_lecture'=>'LUE']);
        return response()->json(['success'=>true,'message'=>'Notification marquée comme lue.']);
    }
}
