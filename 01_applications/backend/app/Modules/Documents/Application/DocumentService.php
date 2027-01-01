<?php

declare(strict_types=1);

namespace App\Modules\Documents\Application;

use App\Modules\Audit\Application\AuditLogger;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class DocumentService
{
    private const ENTITY_TABLES = [
        'DEMANDE' => ['table' => 'DEMANDE', 'key' => 'id_demande'],
        'COMMANDE' => ['table' => 'COMMANDE', 'key' => 'id_commande'],
        'RECEPTION' => ['table' => 'RECEPTION', 'key' => 'id_reception'],
        'BIEN' => ['table' => 'BIEN', 'key' => 'id_bien'],
        'INCIDENT' => ['table' => 'INCIDENT', 'key' => 'id_incident'],
    ];

    public function __construct(private readonly PermissionChecker $permissions, private readonly AuditLogger $audit) {}

    public function store(UploadedFile $file, string $entityType, int $entityId, int $actorId, ?string $ip = null): int
    {
        if (!$this->permissions->allows($actorId, 'document.manage')) throw new AuthorizationException('Permission document.manage requise.');
        $entityType = strtoupper($entityType);
        $entity = self::ENTITY_TABLES[$entityType] ?? null;
        if (!$entity || $entityId < 1 || !DB::table($entity['table'])->where($entity['key'], $entityId)->exists()) {
            throw ValidationException::withMessages(['entite' => 'Entité cible invalide ou inexistante.']);
        }
        $maxKb = max(1, min(51200, (int) config('matigo.document_max_kb', 10240)));
        if (!$file->isValid() || $file->getSize() > $maxKb * 1024) throw ValidationException::withMessages(['fichier' => 'Fichier invalide ou trop volumineux.']);
        $mime = (string) $file->getMimeType();
        $allowed = ['application/pdf','image/jpeg','image/png'];
        if (!in_array($mime, $allowed, true)) throw ValidationException::withMessages(['fichier' => 'Type de fichier non autorisé.']);
        $hash = hash_file('sha256', $file->getRealPath());
        if (DB::table('MATIGO_DOCUMENT')->where('sha256', $hash)->exists()) throw ValidationException::withMessages(['fichier' => 'Ce fichier existe déjà dans le dépôt documentaire.']);

        $disk = (string) config('matigo.document_disk', 'local');
        if ($disk !== 'local') {
    throw new RuntimeException(
        'Le dépôt documentaire MATIGO doit utiliser '
        .'le disque privé local configuré.'
    );
}
        $extension = match ($mime) { 'application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', default => 'bin' };
        $path = 'matigo-documents/'.now()->format('Y/m').'/'.Str::uuid().'.'.$extension;
        if (!Storage::disk($disk)->putFileAs(dirname($path), $file, basename($path))) throw new RuntimeException('Impossible de stocker le document.');
        try {
            return DB::transaction(function () use ($file, $entityType, $entityId, $actorId, $ip, $mime, $hash, $disk, $path): int {
                $id = (int) DB::table('MATIGO_DOCUMENT')->insertGetId([
                    'type_entite' => $entityType, 'id_entite' => $entityId,
                    'nom_original' => mb_substr(basename(str_replace('\\', '/', $file->getClientOriginalName())), 0, 255),
                    'chemin_prive' => $disk.':'.$path, 'mime_type' => $mime,
                    'taille_octets' => $file->getSize(), 'sha256' => $hash,
                    'id_deposant' => $actorId, 'created_at' => now(),
                ], 'id_document');
                $this->audit->record('DOCUMENT_UPLOADED', 'MATIGO_DOCUMENT', $id, $actorId, $ip, null, [], ['type_entite' => $entityType, 'id_entite' => $entityId, 'sha256' => $hash, 'taille_octets' => $file->getSize()]);
                return $id;
            }, 3);
        } catch (\Throwable $exception) {
            Storage::disk($disk)->delete($path);
            throw $exception;
        }
    }

    public function getForDownload(int $documentId, int $actorId): array
    {
        $document = DB::table('MATIGO_DOCUMENT')->where('id_document', $documentId)->first();
        if (!$document) throw ValidationException::withMessages(['document' => 'Document introuvable.']);
        if ((int) $document->id_deposant !== $actorId && !$this->permissions->allows($actorId, 'document.read.all')) {
            throw new AuthorizationException('Accès au document refusé.');
        }
        [$disk, $path] = array_pad(explode(':', $document->chemin_prive, 2), 2, null);
        if (!$disk || $disk !== 'local' || !$path || str_contains($path, '..') || !Storage::disk($disk)->exists($path)) throw new RuntimeException('Fichier documentaire absent du stockage privé.');
        return [$document, Storage::disk($disk)->path($path)];
    }
}
