<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use App\Modules\Inventory\Application\RecordStockMovement;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class StockController extends Controller
{
    public function __construct(private readonly RecordStockMovement $movements, private readonly PermissionChecker $permissions) {}

    public function index(Request $request): JsonResponse
    {
        $actorId = (int) $request->user()->id_user;
        if (!$this->permissions->allows($actorId, 'stock.read')) throw new AuthorizationException('Permission stock.read requise.');
        $rows = DB::table('ARTICLE as a')->leftJoin('CATEGORIE as c','c.id_categorie','=','a.id_categorie')
            ->leftJoin('MOUVEMENT_STOCK as m','m.id_article','=','a.id_article')
            ->selectRaw('a.id_article,a.reference_article,a.designation,a.unite_mesure,a.seuil_alert,a.stock_initial,a.statut,c.nom_categorie, a.stock_initial + COALESCE(SUM(CASE WHEN m.type_mouvement IN (\'ENTREE_RECEPTION\',\'AJUSTEMENT_POSITIF\') THEN m.quantite ELSE -m.quantite END),0) AS stock_disponible')
            ->groupBy('a.id_article','c.nom_categorie')->orderBy('a.designation')->paginate(max(1,min(100,(int)$request->query('per_page',30))));
        return response()->json(['success' => true, 'data' => $rows->items(), 'meta' => ['current_page'=>$rows->currentPage(),'last_page'=>$rows->lastPage(),'total'=>$rows->total()]]);
    }

    public function movements(Request $request): JsonResponse
    {
        $actorId = (int) $request->user()->id_user;
        if (!$this->permissions->allows($actorId, 'stock.read')) throw new AuthorizationException('Permission stock.read requise.');
        $query = DB::table('MOUVEMENT_STOCK as m')->join('ARTICLE as a','a.id_article','=','m.id_article')->join('UTILISATEUR as u','u.id_user','=','m.id_user')->select('m.*','a.reference_article','a.designation','u.nom','u.prenom');
        if ($request->filled('id_article')) $query->where('m.id_article',(int)$request->query('id_article'));
        $page = $query->orderByDesc('m.date_mouvement')->paginate(max(1,min(100,(int)$request->query('per_page',30))));
        return response()->json(['success'=>true,'data'=>$page->items(),'meta'=>['current_page'=>$page->currentPage(),'last_page'=>$page->lastPage(),'total'=>$page->total()]]);
    }

    public function storeMovement(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), ['type_mouvement'=>['required','in:ENTREE_RECEPTION,SORTIE_DEMANDE,AJUSTEMENT_POSITIF,AJUSTEMENT_NEGATIF'],'id_article'=>['required','integer','min:1'],'quantite'=>['required'],'id_ligne_reception'=>['nullable','integer','min:1'],'id_ligne_demande'=>['nullable','integer','min:1'],'motif'=>['nullable','string','max:250']])->validate();
        $id = $this->movements->execute($data, (int)$request->user()->id_user, $request->ip());
        return response()->json(['success'=>true,'data'=>['id_mouvement_stock'=>$id]],201);
    }
}
