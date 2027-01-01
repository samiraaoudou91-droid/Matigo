<?php

declare(strict_types=1);

namespace App\Modules\Documents\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Audit\Application\AuditLogger;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class RequestDocumentUploadController extends Controller
{
    public function __construct(
        private readonly PermissionChecker $permissions,
        private readonly AuditLogger $audit,
    ) {}

    public function store(Request $request, int $id): JsonResponse
    {
        $actorId = (int) $request->user()->id_user;
        if (!$this->permissions->allows($actorId, 'document.upload.own.request')) {
            throw new AuthorizationException('Permission document.upload.own.request requise.');
        }
        $demand = DB::table('DEMANDE')->where('id_demande', $id)->where('id_user', $actorId)->first();
        if (!$demand) {
            throw new AuthorizationException('Vous ne pouvez joindre un document qu’à votre propre demande.');
        }

        $data = Validator::make($request->all(), [
            'fichier' => ['required', 'file', 'max:' . max(1, min(51200, (int) config('matigo.document_max_kb', 10240)))],
        ])->validate();
        $file = $data['fichier'];
        if (!$file->isValid()) {
            throw ValidationException::withMessages(['fichier' => 'Fichier invalide.']);
        }
        $mime = (string) $file->getMimeType();
        $extensions = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
        if (!isset($extensions[$mime])) {
            throw ValidationException::withMessages(['fichier' => 'Seuls les PDF, JPEG et PNG sont autorisés.']);
        }
        $hash = hash_file('sha256', $file->getRealPath());
        if (DB::table('MATIGO_DOCUMENT')->where('sha256', $hash)->exists()) {
            throw ValidationException::withMessages(['fichier' => 'Ce fichier existe déjà dans le dépôt documentaire.']);
        }

        $disk = (string) config('matigo.document_disk', 'local');
        if ($disk !== 'local') {
            throw new RuntimeException('Le dépôt documentaire MATIGO doit utiliser le disque privé local configuré.');
        }
        $path = 'matigo-documents/' . now()->format('Y/m') . '/' . Str::uuid() . '.' . $extensions[$mime];
        if (!Storage::disk($disk)->putFileAs(dirname($path), $file, basename($path))) {
            throw new RuntimeException('Impossible de stocker le document.');
        }

        try {
            $documentId = DB::transaction(function () use ($request, $actorId, $id, $file, $mime, $hash, $disk, $path): int {
                $documentId = (int) DB::table('MATIGO_DOCUMENT')->insertGetId([
                    'type_entite' => 'DEMANDE', 'id_entite' => $id,
                    'nom_original' => mb_substr(basename(str_replace('\\', '/', $file->getClientOriginalName())), 0, 255),
                    'chemin_prive' => $disk . ':' . $path, 'mime_type' => $mime,
                    'taille_octets' => $file->getSize(), 'sha256' => $hash,
                    'id_deposant' => $actorId, 'created_at' => now(),
                ], 'id_document');
                $this->audit->record('REQUEST_DOCUMENT_UPLOADED', 'MATIGO_DOCUMENT', $documentId, $actorId, $request->ip(), null, [], [
                    'type_entite' => 'DEMANDE', 'id_entite' => $id, 'sha256' => $hash, 'taille_octets' => $file->getSize(),
                ]);
                return $documentId;
            }, 3);
        } catch (\Throwable $exception) {
            Storage::disk($disk)->delete($path);
            throw $exception;
        }

        return response()->json(['success' => true, 'data' => ['id_document' => $documentId]], 201);
    }
}
