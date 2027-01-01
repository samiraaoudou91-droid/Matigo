<?php

declare(strict_types=1);

namespace App\Modules\Requests\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use App\Modules\Requests\Application\RequestService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class RequestController extends Controller
{
    public function __construct(private readonly RequestService $service, private readonly PermissionChecker $permissions) {}

    public function index(Request $request): JsonResponse
    {
        $actorId = (int) $request->user()->id_user;
        if (!$this->permissions->allows($actorId, 'request.read')) throw new AuthorizationException('Permission request.read requise.');
        $query = DB::table('DEMANDE');
        if (!$this->permissions->allows($actorId, 'request.read.all')) $query->where('id_user', $actorId);
        if ($request->filled('statut')) $query->where('statut', (string) $request->query('statut'));
        $page = $query->orderByDesc('date_demande')->paginate(max(1, min(100, (int) $request->query('per_page', 20))));
        return response()->json(['success' => true, 'data' => $page->items(), 'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()]]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $actorId = (int) $request->user()->id_user;
        if (!$this->permissions->allows($actorId, 'request.read')) throw new AuthorizationException('Permission request.read requise.');
        $query = DB::table('DEMANDE')->where('id_demande', $id);
        if (!$this->permissions->allows($actorId, 'request.read.all')) $query->where('id_user', $actorId);
        $demand = $query->first();
        if (!$demand) throw new NotFoundHttpException('Demande introuvable.');
        $demand->lignes = DB::table('LIGNE_DEMANDE')->where('id_demande', $id)->orderBy('id_ligne_demande')->get();
        return response()->json(['success' => true, 'data' => $demand]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), [
            'motif' => ['required','string','max:250'], 'priorite' => ['sometimes','in:BASSE,NORMALE,HAUTE,URGENTE'],
            'observation' => ['nullable','string'], 'lignes' => ['required','array','min:1','max:100'],
            'lignes.*.id_article' => ['required','integer','min:1'], 'lignes.*.quantite_demandee' => ['required'],
            'lignes.*.designation_demandee' => ['nullable','string','max:150'], 'lignes.*.description' => ['nullable','string','max:500'],
        ])->validate();
        $id = $this->service->create($data, (int) $request->user()->id_user, $request->ip());
        return response()->json(['success' => true, 'data' => ['id_demande' => $id]], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $data = Validator::make($request->all(), [
            'motif' => ['required','string','max:250'], 'priorite' => ['sometimes','in:BASSE,NORMALE,HAUTE,URGENTE'],
            'observation' => ['nullable','string'], 'lignes' => ['required','array','min:1','max:100'],
            'lignes.*.id_article' => ['required','integer','min:1'], 'lignes.*.quantite_demandee' => ['required'],
            'lignes.*.designation_demandee' => ['nullable','string','max:150'], 'lignes.*.description' => ['nullable','string','max:500'],
        ])->validate();
        $this->service->updateDraft($id,$data,(int)$request->user()->id_user,$request->ip());
        return response()->json(['success'=>true,'message'=>'Demande corrigée.']);
    }

    public function submit(Request $request, int $id): JsonResponse
    {
        $instanceId = $this->service->submit($id, (int) $request->user()->id_user, $request->ip());
        return response()->json(['success' => true, 'data' => ['id_instance' => $instanceId, 'statut' => 'EN_ATTENTE']], 202);
    }
}
