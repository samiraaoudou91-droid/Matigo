<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application;

use App\Modules\Audit\Application\AuditLogger;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class InventoryCountService
{
    public function __construct(private readonly PermissionChecker $permissions, private readonly AuditLogger $audit) {}

    public function record(int $campaignId, array $input, int $actorId, ?string $ip = null): int
    {
        if (!$this->permissions->allows($actorId, 'inventory.scan.record')) {
    throw new AuthorizationException(
        'Permission inventory.scan.record requise.'
    );
}
        return DB::transaction(function () use ($campaignId, $input, $actorId, $ip): int {
            $campaign = DB::table('CAMPAGNE_INVENTAIRE')->where('id_campagne', $campaignId)->lockForUpdate()->first();
            if (!$campaign || $campaign->statut !== 'EN_COURS') throw ValidationException::withMessages(['campagne' => 'La campagne doit être en cours.']);
            $asset = DB::table('BIEN')->where('id_bien', $input['id_bien'])->first();
            if (!$asset) throw ValidationException::withMessages(['id_bien' => 'Bien introuvable.']);
            $key = trim((string) $input['cle_operation']);
            if (DB::table('MATIGO_INVENTAIRE_BIEN')->where('cle_operation', $key)->exists()) throw ValidationException::withMessages(['cle_operation' => 'Cette opération a déjà été enregistrée.']);
            $id = (int) DB::table('MATIGO_INVENTAIRE_BIEN')->insertGetId([
                'id_campagne' => $campaignId, 'id_bien' => $input['id_bien'], 'etat_constate' => $input['etat_constate'],
                'localisation_constatee' => $input['localisation_constatee'] ?? null, 'observation' => $input['observation'] ?? null,
                'id_agent' => $actorId, 'scanne_le' => now(), 'cle_operation' => $key,
            ], 'id_ligne_inventaire');
            $this->audit->record('INVENTORY_ASSET_COUNTED', 'MATIGO_INVENTAIRE_BIEN', $id, $actorId, $ip, null, [], ['id_campagne' => $campaignId, 'id_bien' => $input['id_bien'], 'etat_constate' => $input['etat_constate']]);
            return $id;
        }, 3);
    }
}
