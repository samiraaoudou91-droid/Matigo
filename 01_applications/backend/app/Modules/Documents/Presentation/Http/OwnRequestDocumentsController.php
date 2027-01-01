<?php

declare(strict_types=1);

namespace App\Modules\Documents\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class OwnRequestDocumentsController extends Controller
{
    public function __construct(private readonly PermissionChecker $permissions) {}

    public function index(Request $request, int $id): JsonResponse
    {
        $actorId = (int) $request->user()->id_user;
        if (!$this->permissions->allows($actorId, 'document.read.own.request')) {
            throw new AuthorizationException('Permission document.read.own.request requise.');
        }

        $ownsRequest = DB::table('DEMANDE')
            ->where('id_demande', $id)
            ->where('id_user', $actorId)
            ->exists();
        if (!$ownsRequest) {
            throw new NotFoundHttpException('Demande introuvable.');
        }

        $page = DB::table('MATIGO_DOCUMENT')
            ->where('type_entite', 'DEMANDE')
            ->where('id_entite', $id)
            ->where('id_deposant', $actorId)
            ->orderByDesc('created_at')
            ->select('id_document', 'nom_original', 'mime_type', 'taille_octets', 'created_at')
            ->paginate(max(1, min(100, (int) $request->query('per_page', 20))));

        return response()->json(['success' => true, 'data' => $page->items(), 'meta' => [
            'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total(),
        ]]);
    }
}
