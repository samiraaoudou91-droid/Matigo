<?php

declare(strict_types=1);

namespace App\Modules\Loans\Application;

use App\Modules\Audit\Application\AuditLogger;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class LoanService
{
    public function __construct(private readonly PermissionChecker $permissions, private readonly AuditLogger $audit) {}

    public function create(array $input, int $actorId, ?string $ip = null): int
    {
        $this->authorize($actorId);
        if (!is_array($input['biens'] ?? null) || count($input['biens']) < 1 || count($input['biens']) > 50) throw ValidationException::withMessages(['biens' => 'Sélectionnez entre 1 et 50 biens.']);
        return DB::transaction(function () use ($input, $actorId, $ip): int {
            $loanDate = (string) $input['date_pret']; $dueDate = (string) $input['date_retour_prevue'];
            if ($dueDate < $loanDate) throw ValidationException::withMessages(['date_retour_prevue' => 'La date de retour doit être postérieure ou égale à la date du prêt.']);
            $organism = DB::table('ORGANISME')->where('id_organisme', $input['id_organisme'])->first();
            if (!$organism) throw ValidationException::withMessages(['id_organisme' => 'Organisme introuvable.']);
            $loanId = (int) DB::table('PRET')->insertGetId([
                'date_pret' => $loanDate, 'date_retour_prevue' => $dueDate, 'motif' => $input['motif'] ?? null,
                'statut' => 'EN_COURS', 'observation' => $input['observation'] ?? null,
                'id_user' => $actorId, 'id_organisme' => $input['id_organisme'],
            ], 'id_pret');
            $seen = [];
            foreach ($input['biens'] as $index => $line) {
                $assetId = is_array($line) ? filter_var($line['id_bien'] ?? null, FILTER_VALIDATE_INT) : false;
                if (!$assetId || isset($seen[$assetId])) throw ValidationException::withMessages(["biens.{$index}" => 'Identifiant de bien invalide ou dupliqué.']);
                $seen[$assetId] = true;
                $asset = DB::table('BIEN')->where('id_bien', $assetId)->lockForUpdate()->first();
                if (!$asset || !in_array($asset->statut, ['EN_SERVICE','ACTIF'], true)) throw ValidationException::withMessages(["biens.{$index}" => 'Bien indisponible.']);
                if (DB::table('AFFECTATION')->where('id_bien',$assetId)->where('statut','ACTIVE')->exists()) throw ValidationException::withMessages(["biens.{$index}" => 'Un bien affecté doit être restitué avant sa mise en prêt.']);
                if (DB::table('LIGNE_PRET')->join('PRET','PRET.id_pret','=','LIGNE_PRET.id_pret')->where('LIGNE_PRET.id_bien',$assetId)->whereNull('LIGNE_PRET.date_retour_effective')->where('PRET.statut','EN_COURS')->exists()) {
                    throw ValidationException::withMessages(["biens.{$index}" => 'Ce bien fait déjà l’objet d’un prêt non restitué.']);
                }
                DB::table('LIGNE_PRET')->insert(['date_retour_effective' => null, 'etat_depart' => $line['etat_depart'] ?? $asset->etat_actuel, 'etat_retour' => null, 'observation' => $line['observation'] ?? null, 'id_bien' => $assetId, 'id_pret' => $loanId]);
            }
            $this->audit->record('LOAN_CREATED', 'PRET', $loanId, $actorId, $ip, null, [], ['nombre_biens' => count($seen), 'id_organisme' => $input['id_organisme']]);
            return $loanId;
        }, 3);
    }

    public function returnAsset(int $loanLineId, array $input, int $actorId, ?string $ip = null): void
    {
        $this->authorize($actorId);
        DB::transaction(function () use ($loanLineId, $input, $actorId, $ip): void {
            $line = DB::table('LIGNE_PRET')->where('id_ligne_pret', $loanLineId)->lockForUpdate()->first();
            if (!$line || $line->date_retour_effective !== null) throw ValidationException::withMessages(['pret' => 'Ligne de prêt introuvable ou déjà restituée.']);
            $today = now()->toDateString();
            DB::table('LIGNE_PRET')->where('id_ligne_pret', $loanLineId)->update(['date_retour_effective' => $today, 'etat_retour' => $input['etat_retour'], 'observation' => $input['observation'] ?? $line->observation]);
            $open = DB::table('LIGNE_PRET')->where('id_pret', $line->id_pret)->whereNull('date_retour_effective')->exists();
            if (!$open) DB::table('PRET')->where('id_pret', $line->id_pret)->update(['statut' => 'TERMINE']);
            $this->audit->record('LOAN_ASSET_RETURNED', 'LIGNE_PRET', $loanLineId, $actorId, $ip, null, ['date_retour_effective' => null], ['date_retour_effective' => $today, 'etat_retour' => $input['etat_retour']]);
        }, 3);
    }

    private function authorize(int $actorId): void
    {
        if (!$this->permissions->allows($actorId, 'loan.manage')) throw new AuthorizationException('Permission loan.manage requise.');
    }
}
