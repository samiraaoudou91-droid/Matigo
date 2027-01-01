<?php

declare(strict_types=1);

namespace App\Modules\Assets\Application;

use App\Modules\Audit\Application\AuditLogger;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AssetAssignmentService
{
    public function __construct(private readonly PermissionChecker $permissions, private readonly AuditLogger $audit) {}

    public function assign(int $assetId, int $targetUserId, array $input, int $actorId, ?string $ip = null): int
    {
        $this->authorize($actorId);
        return DB::transaction(function () use ($assetId, $targetUserId, $input, $actorId, $ip): int {
            $asset = DB::table('BIEN')->where('id_bien', $assetId)->lockForUpdate()->first();
            $target = DB::table('UTILISATEUR')->where('id_user', $targetUserId)->where('statut', 'ACTIF')->first();
            if (!$asset || !$target) throw ValidationException::withMessages(['affectation' => 'Bien ou utilisateur introuvable/inactif.']);
            if (DB::table('AFFECTATION')->where('id_bien', $assetId)->where('statut', 'ACTIVE')->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['affectation' => 'Ce bien possède déjà une affectation active.']);
            }
            if (!in_array($asset->statut, ['EN_SERVICE','ACTIF'], true)) throw ValidationException::withMessages(['bien' => 'Ce bien n’est pas dans un état autorisant une affectation.']);
            $assignmentId = (int) DB::table('AFFECTATION')->insertGetId([
                'date_affectation' => now(), 'motif' => $input['motif'] ?? null,
                'observation' => $input['observation'] ?? null, 'statut' => 'ACTIVE',
                'id_user' => $targetUserId, 'id_agent_enregistrement' => $actorId, 'id_bien' => $assetId,
            ], 'id_affectation');
            DB::table('MOUVEMENT_BIEN')->insert([
                'date_mouv' => now(), 'type_mouv' => 'AFFECTATION', 'origine' => null,
                'destination' => $target->prenom.' '.$target->nom, 'motif' => $input['motif'] ?? 'Affectation initiale',
                'observation' => $input['observation'] ?? null, 'id_affectation' => $assignmentId,
                'id_bien' => $assetId, 'id_user' => $actorId,
            ]);
            $this->audit->record('ASSET_ASSIGNED', 'AFFECTATION', $assignmentId, $actorId, $ip, null, [], ['id_bien' => $assetId, 'id_user' => $targetUserId]);
            return $assignmentId;
        }, 3);
    }

    public function release(int $assignmentId, array $input, int $actorId, ?string $ip = null): void
    {
        $this->authorize($actorId);
        DB::transaction(function () use ($assignmentId, $input, $actorId, $ip): void {
            $assignment = DB::table('AFFECTATION')->where('id_affectation', $assignmentId)->lockForUpdate()->first();
            if (!$assignment || $assignment->statut !== 'ACTIVE') throw ValidationException::withMessages(['affectation' => 'Affectation active introuvable.']);
            DB::table('AFFECTATION')->where('id_affectation', $assignmentId)->update(['statut' => 'RESTITUEE']);
            DB::table('MOUVEMENT_BIEN')->insert([
                'date_mouv' => now(), 'type_mouv' => 'RESTITUTION', 'origine' => null,
                'destination' => 'MAGASIN / SERVICE PATRIMOINE', 'motif' => $input['motif'] ?? 'Restitution',
                'observation' => $input['observation'] ?? null, 'id_affectation' => $assignmentId,
                'id_bien' => $assignment->id_bien, 'id_user' => $actorId,
            ]);
            $this->audit->record('ASSET_RELEASED', 'AFFECTATION', $assignmentId, $actorId, $ip, $input['motif'] ?? null, ['statut' => 'ACTIVE'], ['statut' => 'RESTITUEE']);
        }, 3);
    }

    private function authorize(int $actorId): void
    {
        if (!$this->permissions->allows($actorId, 'asset.assign')) throw new AuthorizationException('Permission asset.assign requise.');
    }
}
