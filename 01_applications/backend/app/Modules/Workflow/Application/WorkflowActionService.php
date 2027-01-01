<?php

declare(strict_types=1);

namespace App\Modules\Workflow\Application;

use App\Modules\Audit\Application\AuditLogger;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use App\Modules\Inventory\Domain\ValueObjects\DecimalAmount;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class WorkflowActionService
{
    public function __construct(private readonly PermissionChecker $permissions, private readonly AuditLogger $audit) {}

   public function execute(
    int $instanceId,
    array $input,
    int $actorId,
    ?string $ip = null,
    ?string $requestId = null
): int
    {
        $decision = strtoupper((string) ($input['decision'] ?? ''));
        if (!in_array($decision, ['APPROUVER','REJETER','RETOUR'], true)) {
            throw ValidationException::withMessages(['decision' => 'Décision autorisée : APPROUVER, REJETER ou RETOUR.']);
        }
        return DB::transaction(function () use (
    $instanceId,
    $input,
    $actorId,
    $ip,
    $decision,
    $requestId
): int {
            $instance = DB::table('MATIGO_WORKFLOW_INSTANCE')->where('id_instance', $instanceId)->lockForUpdate()->first();
            if (!$instance || $instance->statut !== 'EN_COURS') throw ValidationException::withMessages(['workflow' => 'Circuit inexistant ou non actif.']);
            if ((int) $instance->id_demandeur === $actorId) throw new AuthorizationException('Le demandeur ne peut pas valider son propre circuit.');
            if (DB::table('MATIGO_WORKFLOW_ACTION')->where('id_instance',$instanceId)->where('id_acteur',$actorId)->exists()) throw new AuthorizationException('Un même acteur ne peut pas traiter plusieurs étapes du même circuit.');
            $step = DB::table('MATIGO_WORKFLOW_STEP')->where('id_workflow', $instance->id_workflow)->where('ordre', $instance->etape_courante)->first();
            if (!$step) throw ValidationException::withMessages(['workflow' => 'Étape courante introuvable.']);
            if (!$this->permissions->allows($actorId, (string) $step->permission_requise)) throw new AuthorizationException('Vous n’êtes pas habilité à traiter cette étape.');
            $comment = isset($input['commentaire']) ? trim((string) $input['commentaire']) : null;
            if ($decision !== 'APPROUVER' && ($comment === null || $comment === '')) throw ValidationException::withMessages(['commentaire' => 'Un commentaire est obligatoire pour un rejet ou un retour.']);
            $actionId = (int) DB::table('MATIGO_WORKFLOW_ACTION')->insertGetId([
                'id_instance' => $instanceId, 'id_step' => $step->id_step, 'id_acteur' => $actorId,
                'decision' => $decision, 'commentaire' => $comment, 'effectue_le' => now(),
                'contexte' => json_encode(
    ['request_id' => $requestId],
    JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
),
            ], 'id_action');

            if ($decision === 'REJETER' || $decision === 'RETOUR') {
                $newStatus = $decision === 'REJETER' ? 'REJETE' : 'RETOUR';
                DB::table('MATIGO_WORKFLOW_INSTANCE')->where('id_instance', $instanceId)->update(['statut' => $newStatus, 'termine_le' => now(), 'updated_at' => now()]);
                if ($instance->type_entite === 'DEMANDE') {
                    DB::table('DEMANDE')->where('id_demande', $instance->id_entite)->update([
                        'statut' => $decision === 'REJETER' ? 'REJETEE' : 'A_CORRIGER',
                        'decision' => $decision === 'REJETER' ? 'REJETEE' : 'RETOUR',
                        'motif_decision' => mb_substr((string) $comment, 0, 250), 'date_decision' => now(), 'id_decideur' => $actorId,
                    ]);
                }
            } else {
                $next = DB::table('MATIGO_WORKFLOW_STEP')->where('id_workflow', $instance->id_workflow)->where('ordre', '>', $step->ordre)->orderBy('ordre')->first();
                if ($next) {
                    DB::table('MATIGO_WORKFLOW_INSTANCE')->where('id_instance', $instanceId)->update(['etape_courante' => $next->ordre, 'updated_at' => now()]);
                } else {
                    if ($instance->type_entite === 'DEMANDE') $this->approveDemand((int) $instance->id_entite, $input['quantites_approuvees'] ?? null, $actorId);
                    DB::table('MATIGO_WORKFLOW_INSTANCE')->where('id_instance', $instanceId)->update(['statut' => 'TERMINE', 'termine_le' => now(), 'updated_at' => now()]);
                }
            }
            $this->audit->record('WORKFLOW_ACTION_'.$decision, 'MATIGO_WORKFLOW_INSTANCE', $instanceId, $actorId, $ip, $comment, ['statut' => $instance->statut, 'etape' => $step->ordre], ['decision' => $decision, 'id_action' => $actionId]);
            return $actionId;
        }, 3);
    }

    private function approveDemand(int $demandId, mixed $approvedLines, int $actorId): void
    {
        if (!is_array($approvedLines) || $approvedLines === []) throw ValidationException::withMessages(['quantites_approuvees' => 'La validation finale exige les quantités approuvées pour chaque ligne.']);
        $lines = DB::table('LIGNE_DEMANDE')->where('id_demande', $demandId)->lockForUpdate()->get()->keyBy('id_ligne_demande');
        if (count($approvedLines) !== $lines->count()) throw ValidationException::withMessages(['quantites_approuvees' => 'Toutes les lignes de la demande doivent être traitées.']);
        $seenLineIds = [];
        $hasPositiveApproval = false;
        foreach ($approvedLines as $entry) {
            if (!is_array($entry)) throw ValidationException::withMessages(['quantites_approuvees' => 'Format de quantité approuvée invalide.']);
            $lineId = filter_var($entry['id_ligne_demande'] ?? null, FILTER_VALIDATE_INT);
            $quantity = $entry['quantite_approuvee'] ?? null;
            try { $approved = DecimalAmount::fromInput(is_string($quantity) || is_int($quantity) ? $quantity : ''); }
            catch (\InvalidArgumentException) { throw ValidationException::withMessages(['quantites_approuvees' => 'Ligne ou quantité approuvée invalide.']); }
            if (!$lineId || !$lines->has($lineId) || isset($seenLineIds[$lineId])) throw ValidationException::withMessages(['quantites_approuvees' => 'Ligne ou quantité approuvée invalide ou dupliquée.']);
            $seenLineIds[$lineId] = true;
            $hasPositiveApproval = $hasPositiveApproval || $approved->isPositive();
            $line = $lines->get($lineId);
            if ($approved->isGreaterThan(DecimalAmount::fromDatabase((string) $line->quantite_demandee))) throw ValidationException::withMessages(['quantites_approuvees' => 'Une quantité approuvée dépasse la quantité demandée.']);
            DB::table('LIGNE_DEMANDE')->where('id_ligne_demande', $lineId)->update(['quantite_approuvee' => $approved->toDatabase()]);
        }
        if (!$hasPositiveApproval) throw ValidationException::withMessages(['quantites_approuvees' => 'Une demande approuvée doit comporter au moins une quantité positive.']);
        DB::table('DEMANDE')->where('id_demande', $demandId)->update([
            'statut' => 'APPROUVEE', 'decision' => 'APPROUVEE', 'motif_decision' => null,
            'date_decision' => now(), 'id_decideur' => $actorId,
        ]);
    }
}
