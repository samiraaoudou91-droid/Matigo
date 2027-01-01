<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Application\InventoryCountService;
use App\Modules\Audit\Application\AuditLogger;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class InventoryCountController extends Controller
{
    public function __construct(private readonly InventoryCountService $service, private readonly AuditLogger $audit, private readonly PermissionChecker $permissions) {}

    public function record(Request $request, int $campaignId): JsonResponse
    {
        $data = Validator::make($request->all(), ['id_bien'=>['required','integer','min:1'],'etat_constate'=>['required','string','max:60'],'localisation_constatee'=>['nullable','string','max:180'],'observation'=>['nullable','string'],'cle_operation'=>['required','string','max:100']])->validate();
        $id = $this->service->record($campaignId,$data,(int)$request->user()->id_user,$request->ip());
        return response()->json(['success'=>true,'data'=>['id_ligne_inventaire'=>$id]],201);
    }

    public function results(Request $request, int $campaignId): JsonResponse
    {
        $actorId = (int)$request->user()->id_user;
        if (!$this->permissions->allows($actorId,'inventory.read') && !$this->permissions->allows($actorId,'inventory.manage')) throw new \Illuminate\Auth\Access\AuthorizationException('Permission inventory.read requise.');
        if (!DB::table('CAMPAGNE_INVENTAIRE')->where('id_campagne',$campaignId)->exists()) throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException('Campagne introuvable.');
        $rows = DB::table('MATIGO_INVENTAIRE_BIEN as i')->join('BIEN as b','b.id_bien','=','i.id_bien')->join('UTILISATEUR as u','u.id_user','=','i.id_agent')->where('i.id_campagne',$campaignId)->orderBy('b.code_inventaire')->select('i.*','b.code_inventaire','b.designation','u.nom','u.prenom')->paginate(max(1,min(100,(int)$request->query('per_page',50))));
        return response()->json(['success'=>true,'data'=>$rows->items(),'meta'=>['current_page'=>$rows->currentPage(),'last_page'=>$rows->lastPage(),'total'=>$rows->total()]]);
    }


    public function start(Request $request, int $campaignId): JsonResponse
    {
        $actorId = (int) $request->user()->id_user;
        if (!app(\App\Modules\IdentityAccess\Application\PermissionChecker::class)->allows($actorId, 'inventory.manage')) throw new \Illuminate\Auth\Access\AuthorizationException('Permission inventory.manage requise.');
        DB::transaction(function () use ($campaignId, $actorId, $request): void {
            $campaign = DB::table('CAMPAGNE_INVENTAIRE')->where('id_campagne', $campaignId)->lockForUpdate()->first();
            if (!$campaign || $campaign->statut !== 'EN_PREPARATION') throw \Illuminate\Validation\ValidationException::withMessages(['campagne' => 'La campagne doit être en préparation.']);
            if ($campaign->date_debut > now()->toDateString()) throw \Illuminate\Validation\ValidationException::withMessages(['date_debut' => 'La date de début de la campagne est dans le futur.']);
            DB::table('CAMPAGNE_INVENTAIRE')->where('id_campagne', $campaignId)->update(['statut' => 'EN_COURS']);
            $this->audit->record('INVENTORY_CAMPAIGN_STARTED','CAMPAGNE_INVENTAIRE',$campaignId,$actorId,$request->ip(),null,['statut'=>'EN_PREPARATION'],['statut'=>'EN_COURS']);
        }, 3);
        return response()->json(['success' => true, 'message' => 'Campagne démarrée.']);
    }

    public function close(Request $request, int $campaignId): JsonResponse
    {
        $actorId = (int)$request->user()->id_user;
        $allowed = app(\App\Modules\IdentityAccess\Application\PermissionChecker::class)->allows($actorId,'inventory.manage');
        if (!$allowed) throw new \Illuminate\Auth\Access\AuthorizationException('Permission inventory.manage requise.');
        DB::transaction(function () use ($campaignId, $actorId, $request): void {
            $campaign = DB::table('CAMPAGNE_INVENTAIRE')->where('id_campagne',$campaignId)->lockForUpdate()->first();
            if (!$campaign || $campaign->statut !== 'EN_COURS') throw \Illuminate\Validation\ValidationException::withMessages(['campagne'=>'Campagne introuvable ou non active.']);
            DB::table('CAMPAGNE_INVENTAIRE')->where('id_campagne',$campaignId)->update(['statut'=>'TERMINEE','date_fin'=>now()->toDateString()]);
            $this->audit->record('INVENTORY_CAMPAIGN_CLOSED','CAMPAGNE_INVENTAIRE',$campaignId,$actorId,$request->ip(),null,['statut'=>'EN_COURS'],['statut'=>'TERMINEE']);
        },3);
        return response()->json(['success'=>true,'message'=>'Campagne clôturée.']);
    }
}
