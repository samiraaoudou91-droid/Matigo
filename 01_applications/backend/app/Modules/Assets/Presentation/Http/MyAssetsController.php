<?php

declare(strict_types=1);

namespace App\Modules\Assets\Presentation\Http;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class MyAssetsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $actorId = (int) $request->user()->id_user;
        $page = DB::table('AFFECTATION as a')
            ->join('BIEN as b', 'b.id_bien', '=', 'a.id_bien')
            ->where('a.id_user', $actorId)
            ->where('a.statut', 'ACTIVE')
            ->orderByDesc('a.date_affectation')
            ->select('a.id_affectation', 'a.date_affectation', 'a.motif', 'a.observation',
                'b.id_bien', 'b.code_inventaire', 'b.designation', 'b.marque', 'b.modele',
                'b.numero_serie', 'b.etat_actuel')
            ->paginate(max(1, min(100, (int) $request->query('per_page', 20))));

        return response()->json(['success' => true, 'data' => $page->items(), 'meta' => [
            'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total(),
        ]]);
    }
}
