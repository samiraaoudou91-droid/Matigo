<?php

declare(strict_types=1);

namespace App\Modules\Maintenance\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use App\Modules\Maintenance\Application\MaintenanceLifecycleService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class MaintenanceController extends Controller
{
    public function __construct(
        private readonly MaintenanceLifecycleService $service,
        private readonly PermissionChecker $permissions,
    ) {
    }

    public function incidents(Request $request): JsonResponse
    {
        $actorId = (int) $request->user()->id_user;
        $this->authorizeRead($actorId);
        $query = DB::table('INCIDENT as i')
            ->leftJoin('BIEN as b', 'b.id_bien', '=', 'i.id_bien')
            ->join('UTILISATEUR as u', 'u.id_user', '=', 'i.id_user')
            ->select('i.*', 'b.code_inventaire', 'b.designation as bien_designation', 'u.nom', 'u.prenom');

        if (!$this->canReadAll($actorId)) {
            $query->where('i.id_user', $actorId);
        }
        if ($request->filled('statut')) {
            $query->where('i.statut', (string) $request->query('statut'));
        }
        if ($request->filled('niveau_urgence')) {
            $query->where('i.niveau_urgence', (string) $request->query('niveau_urgence'));
        }

        $page = $query->orderByDesc('i.date_signalement')->paginate(max(1, min(100, (int) $request->query('per_page', 25))));
        return response()->json(['success' => true, 'data' => $page->items(), 'meta' => [
            'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total(),
        ]]);
    }

    public function operations(Request $request): JsonResponse
    {
        $actorId = (int) $request->user()->id_user;
        $this->authorizeRead($actorId);
        $query = DB::table('OPERATION_MAINTENANCE as om')
            ->join('CATEGORIE as c', 'c.id_categorie', '=', 'om.id_categorie')
            ->leftJoin('INCIDENT as i', 'i.id_incident', '=', 'om.id_incident')
            ->select('om.*', 'c.nom_categorie', 'i.nature_incident', 'i.statut as statut_incident');

        if (!$this->canReadAll($actorId)) {
            $query->where('om.id_user', $actorId);
        }
        if ($request->filled('statut')) {
            $query->where('om.statut', (string) $request->query('statut'));
        }

        $page = $query->orderByDesc('om.date_planification')->paginate(max(1, min(100, (int) $request->query('per_page', 25))));
        return response()->json(['success' => true, 'data' => $page->items(), 'meta' => [
            'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total(),
        ]]);
    }

    public function schedule(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), [
            'date_planification' => ['required', 'date'],
            'cout_estime' => ['nullable'],
            'id_incident' => ['nullable', 'integer', 'min:1', 'exists:INCIDENT,id_incident'],
            'id_resultat' => ['nullable', 'integer', 'min:1', 'exists:RESULTAT_INVENTAIRE,id_resultat'],
            'id_categorie' => ['required', 'integer', 'min:1', 'exists:CATEGORIE,id_categorie'],
        ])->validate();

        $id = $this->service->schedule($data, (int) $request->user()->id_user, $request->ip());
        return response()->json(['success' => true, 'data' => ['id_operation' => $id], 'message' => 'Opération de maintenance planifiée.'], 201);
    }

    public function updateEstimate(Request $request, int $id): JsonResponse
    {
        $data = Validator::make($request->all(), ['cout_estime' => ['sometimes', 'nullable']])->validate();
        if (!array_key_exists('cout_estime', $data)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'cout_estime' => 'Le champ cout_estime doit être fourni (une valeur null permet de le réinitialiser).',
            ]);
        }
        if ($data['cout_estime'] !== null && !is_string($data['cout_estime']) && !is_int($data['cout_estime'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'cout_estime' => 'Le coût estimé doit être transmis comme chaîne décimale ou entier, sans flottant binaire.',
            ]);
        }
        $this->service->updateEstimate((int) $id, $data['cout_estime'], (int) $request->user()->id_user, $request->ip());
        return response()->json(['success' => true, 'message' => 'Coût estimé mis à jour.']);
    }

    public function start(Request $request, int $id): JsonResponse
    {
        $this->service->start($id, (int) $request->user()->id_user, $request->ip());
        return response()->json(['success' => true, 'message' => 'Opération de maintenance démarrée.']);
    }

    public function complete(Request $request, int $id): JsonResponse
    {
        $data = Validator::make($request->all(), ['cout_reel' => ['required']])->validate();
        if (!is_string($data['cout_reel']) && !is_int($data['cout_reel'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'cout_reel' => 'Le coût réel doit être transmis comme chaîne décimale ou entier, sans flottant binaire.',
            ]);
        }
        $this->service->complete((int) $id, $data['cout_reel'], (int) $request->user()->id_user, $request->ip());
        return response()->json(['success' => true, 'message' => 'Opération clôturée et incident associé résolu.']);
    }

    private function authorizeRead(int $actorId): void
    {
        if (!$this->permissions->allows($actorId, 'maintenance.read')
            && !$this->permissions->allows($actorId, 'maintenance.manage')) {
            throw new AuthorizationException('Permission maintenance.read requise.');
        }
    }

    private function canReadAll(int $actorId): bool
    {
        return $this->permissions->allows($actorId, 'maintenance.read.all')
            || $this->permissions->allows($actorId, 'maintenance.manage');
    }
}
