<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class LoanReadController extends Controller
{
    public function __construct(private readonly PermissionChecker $permissions)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $actorId = (int) $request->user()->id_user;
        if (!$this->permissions->allows($actorId, 'loan.manage') && !$this->permissions->allows($actorId, 'loan.read')) {
            throw new AuthorizationException('Permission loan.read requise.');
        }

        $query = DB::table('PRET as p')
            ->join('ORGANISME as o', 'o.id_organisme', '=', 'p.id_organisme')
            ->join('UTILISATEUR as u', 'u.id_user', '=', 'p.id_user')
            ->select('p.*', 'o.nom_organisme', 'u.nom', 'u.prenom');

        if (!$this->permissions->allows($actorId, 'loan.read.all')) {
            $query->where('p.id_user', $actorId);
        }

        if ($request->filled('statut')) {
            $query->where('p.statut', (string) $request->query('statut'));
        }

        $page = $query->orderByDesc('p.date_pret')->paginate(max(1, min(100, (int) $request->query('per_page', 20))));

        return response()->json(['success' => true, 'data' => $page->items(), 'meta' => [
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'per_page' => $page->perPage(),
            'total' => $page->total(),
        ]]);
    }
}
