<?php

declare(strict_types=1);

namespace App\Modules\Maintenance\Application;

use App\Modules\Audit\Application\AuditLogger;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use App\Modules\Inventory\Domain\ValueObjects\DecimalAmount;
use App\Modules\Maintenance\Domain\MaintenanceState;
use App\Modules\System\Application\OutboxPublisher;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class MaintenanceLifecycleService
{
    public function __construct(
        private readonly PermissionChecker $permissions,
        private readonly AuditLogger $audit,
        private readonly OutboxPublisher $outbox,
    ) {
    }

    public function schedule(array $input, int $actorId, ?string $ip = null): int
    {
        $this->authorizeManage($actorId);
        $incidentId = $this->optionalPositiveId($input['id_incident'] ?? null, 'id_incident');
        $resultId = $this->optionalPositiveId($input['id_resultat'] ?? null, 'id_resultat');
        $categoryId = $this->requiredPositiveId($input['id_categorie'] ?? null, 'id_categorie');

        if (($incidentId === null) === ($resultId === null)) {
            throw ValidationException::withMessages(['source' => 'Une opération doit être liée à un incident ou à un résultat d’inventaire, mais pas aux deux.']);
        }

        $estimatedCost = $this->optionalAmount($input['cout_estime'] ?? null, 'cout_estime');
        $plannedDate = (string) ($input['date_planification'] ?? '');
        if ($plannedDate === '') {
            throw ValidationException::withMessages(['date_planification' => 'Date de planification obligatoire.']);
        }

        return DB::transaction(function () use ($incidentId, $resultId, $categoryId, $estimatedCost, $plannedDate, $actorId, $ip): int {
            $category = DB::table('CATEGORIE')->where('id_categorie', $categoryId)->first();
            if (!$category || $category->statut !== 'ACTIF') {
                throw ValidationException::withMessages(['id_categorie' => 'Catégorie inexistante ou inactive.']);
            }

            $incident = null;
            if ($incidentId !== null) {
                $incident = DB::table('INCIDENT')->where('id_incident', $incidentId)->lockForUpdate()->first();
                if (!$incident) {
                    throw ValidationException::withMessages(['id_incident' => 'Incident introuvable.']);
                }
                if ($incident->statut !== MaintenanceState::INCIDENT_REPORTED) {
                    throw ValidationException::withMessages(['id_incident' => 'Seul un incident signalé peut recevoir une nouvelle opération de maintenance.']);
                }
                if ($incident->id_bien !== null) {
                    $assetCategory = DB::table('BIEN as b')
                        ->join('ARTICLE as a', 'a.id_article', '=', 'b.id_article')
                        ->where('b.id_bien', $incident->id_bien)
                        ->value('a.id_categorie');
                    if ((int) $assetCategory !== $categoryId) {
                        throw ValidationException::withMessages(['id_categorie' => 'La catégorie ne correspond pas au bien associé à l’incident.']);
                    }
                }
                if (DB::table('OPERATION_MAINTENANCE')->where('id_incident', $incidentId)->whereIn('statut', [MaintenanceState::OPERATION_PLANNED, MaintenanceState::OPERATION_IN_PROGRESS])->exists()) {
                    throw ValidationException::withMessages(['id_incident' => 'Une opération active existe déjà pour cet incident.']);
                }
            }

            if ($resultId !== null) {
                $result = DB::table('RESULTAT_INVENTAIRE as r')
                    ->join('CAMPAGNE_INVENTAIRE as c', 'c.id_campagne', '=', 'r.id_campagne')
                    ->where('r.id_resultat', $resultId)
                    ->select('r.id_categorie', 'c.statut as statut_campagne')
                    ->lockForUpdate()
                    ->first();
                if (!$result || (int) $result->id_categorie !== $categoryId) {
                    throw ValidationException::withMessages(['id_resultat' => 'Le résultat d’inventaire est introuvable ou appartient à une autre catégorie.']);
                }
                if ($result->statut_campagne !== 'TERMINEE') {
                    throw ValidationException::withMessages(['id_resultat' => 'La maintenance ne peut être planifiée qu’à partir d’un résultat d’inventaire clôturé.']);
                }
                if (DB::table('OPERATION_MAINTENANCE')->where('id_resultat', $resultId)->whereIn('statut', [MaintenanceState::OPERATION_PLANNED, MaintenanceState::OPERATION_IN_PROGRESS])->exists()) {
                    throw ValidationException::withMessages(['id_resultat' => 'Une opération active existe déjà pour ce résultat d’inventaire.']);
                }
            }

            $id = (int) DB::table('OPERATION_MAINTENANCE')->insertGetId([
                'date_planification' => $plannedDate,
                'date_realisation' => null,
                'cout_estime' => $estimatedCost?->toDatabase(),
                'cout_reel' => null,
                'statut' => MaintenanceState::OPERATION_PLANNED,
                'id_incident' => $incidentId,
                'id_resultat' => $resultId,
                'id_user' => $actorId,
                'id_categorie' => $categoryId,
            ], 'id_operation');

            $this->audit->record('MAINTENANCE_OPERATION_SCHEDULED', 'OPERATION_MAINTENANCE', $id, $actorId, $ip, null, [], [
                'id_incident' => $incidentId,
                'id_resultat' => $resultId,
                'id_categorie' => $categoryId,
                'statut' => MaintenanceState::OPERATION_PLANNED,
            ]);

            if ($incident !== null && (int) $incident->id_user !== $actorId) {
                $this->outbox->requestNotification([(int) $incident->id_user], 'Maintenance planifiée', "Une opération de maintenance #{$id} a été planifiée pour votre incident #{$incidentId}.", 'MAINTENANCE');
            }

            return $id;
        }, 3);
    }


    public function updateEstimate(int $operationId, mixed $estimatedCost, int $actorId, ?string $ip = null): void
    {
        $this->authorizeManage($actorId);
        $cost = $this->optionalAmount($estimatedCost, 'cout_estime');

        DB::transaction(function () use ($operationId, $cost, $actorId, $ip): void {
            $operation = DB::table('OPERATION_MAINTENANCE')
                ->where('id_operation', $operationId)
                ->lockForUpdate()
                ->first();
            if (!$operation) {
                throw new NotFoundHttpException('Opération de maintenance introuvable.');
            }
            if ((string) $operation->statut !== MaintenanceState::OPERATION_PLANNED) {
                throw ValidationException::withMessages(['statut' => 'Le coût estimé ne peut être modifié que tant que l’opération est planifiée.']);
            }

            $before = ['cout_estime' => $operation->cout_estime];
            $after = ['cout_estime' => $cost?->toDatabase()];
            DB::table('OPERATION_MAINTENANCE')->where('id_operation', $operationId)->update($after);
            $this->audit->record('MAINTENANCE_ESTIMATE_UPDATED', 'OPERATION_MAINTENANCE', $operationId, $actorId, $ip, null, $before, $after);
        }, 3);
    }

    public function start(int $operationId, int $actorId, ?string $ip = null): void
    {
        $this->authorizeManage($actorId);

        DB::transaction(function () use ($operationId, $actorId, $ip): void {
            $operation = DB::table('OPERATION_MAINTENANCE')->where('id_operation', $operationId)->lockForUpdate()->first();
            if (!$operation) {
                throw new NotFoundHttpException('Opération de maintenance introuvable.');
            }
            if (!MaintenanceState::canStartOperation((string) $operation->statut)) {
                throw ValidationException::withMessages(['statut' => 'Seule une opération planifiée peut être démarrée.']);
            }
            if ((string) $operation->date_planification > now()->toDateString()) {
                throw ValidationException::withMessages(['date_planification' => 'Une opération ne peut pas démarrer avant sa date de planification.']);
            }

            $incident = null;
            if ($operation->id_incident !== null) {
                $incident = DB::table('INCIDENT')->where('id_incident', $operation->id_incident)->lockForUpdate()->first();
                if (!$incident || $incident->statut !== MaintenanceState::INCIDENT_REPORTED) {
                    throw ValidationException::withMessages(['incident' => 'L’incident associé doit être au statut SIGNALE.']);
                }
                DB::table('INCIDENT')->where('id_incident', $incident->id_incident)->update(['statut' => MaintenanceState::INCIDENT_IN_PROGRESS]);
            }

            DB::table('OPERATION_MAINTENANCE')->where('id_operation', $operationId)->update(['statut' => MaintenanceState::OPERATION_IN_PROGRESS]);
            $this->audit->record('MAINTENANCE_OPERATION_STARTED', 'OPERATION_MAINTENANCE', $operationId, $actorId, $ip, null, ['statut' => MaintenanceState::OPERATION_PLANNED], ['statut' => MaintenanceState::OPERATION_IN_PROGRESS]);
            $this->notifyStakeholders($operation, $incident, $actorId, 'Maintenance démarrée', "L’opération de maintenance #{$operationId} a démarré.");
        }, 3);
    }

    public function complete(int $operationId, string|int $actualCost, int $actorId, ?string $ip = null): void
    {
        $this->authorizeManage($actorId);
        $cost = $this->optionalAmount($actualCost, 'cout_reel');
        if ($cost === null) {
            throw ValidationException::withMessages(['cout_reel' => 'Le coût réel est obligatoire à la clôture.']);
        }

        DB::transaction(function () use ($operationId, $cost, $actorId, $ip): void {
            $operation = DB::table('OPERATION_MAINTENANCE')->where('id_operation', $operationId)->lockForUpdate()->first();
            if (!$operation) {
                throw new NotFoundHttpException('Opération de maintenance introuvable.');
            }
            if (!MaintenanceState::canCompleteOperation((string) $operation->statut)) {
                throw ValidationException::withMessages(['statut' => 'Seule une opération en cours peut être clôturée.']);
            }
            $today = now()->toDateString();
            if ((string) $operation->date_planification > $today) {
                throw ValidationException::withMessages(['date_realisation' => 'Une opération ne peut pas être réalisée avant sa date de planification.']);
            }

            $incident = null;
            if ($operation->id_incident !== null) {
                $incident = DB::table('INCIDENT')->where('id_incident', $operation->id_incident)->lockForUpdate()->first();
                if (!$incident || $incident->statut !== MaintenanceState::INCIDENT_IN_PROGRESS) {
                    throw ValidationException::withMessages(['incident' => 'L’incident associé doit être en cours avant la clôture de la maintenance.']);
                }
                DB::table('INCIDENT')->where('id_incident', $incident->id_incident)->update([
                    'statut' => MaintenanceState::INCIDENT_RESOLVED,
                    'date_resolution' => now(),
                ]);
            }

            DB::table('OPERATION_MAINTENANCE')->where('id_operation', $operationId)->update([
                'date_realisation' => $today,
                'cout_reel' => $cost->toDatabase(),
                'statut' => MaintenanceState::OPERATION_COMPLETED,
            ]);
            $this->audit->record('MAINTENANCE_OPERATION_COMPLETED', 'OPERATION_MAINTENANCE', $operationId, $actorId, $ip, null, ['statut' => MaintenanceState::OPERATION_IN_PROGRESS], [
                'statut' => MaintenanceState::OPERATION_COMPLETED,
                'date_realisation' => $today,
                'cout_reel' => $cost->toDatabase(),
            ]);
            $this->notifyStakeholders($operation, $incident, $actorId, 'Maintenance terminée', "L’opération de maintenance #{$operationId} est terminée.");
        }, 3);
    }

    private function notifyStakeholders(object $operation, ?object $incident, int $actorId, string $title, string $content): void
    {
        $recipients = [(int) $operation->id_user];
        if ($incident !== null) {
            $recipients[] = (int) $incident->id_user;
        }
        $recipients = array_values(array_unique(array_filter($recipients, static fn (int $id): bool => $id > 0 && $id !== $actorId)));
        $this->outbox->requestNotification($recipients, $title, $content, 'MAINTENANCE');
    }

    private function authorizeManage(int $actorId): void
    {
        if (!$this->permissions->allows($actorId, 'maintenance.manage')) {
            throw new AuthorizationException('Permission maintenance.manage requise.');
        }
    }

    private function optionalPositiveId(mixed $value, string $field): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_int($value) && !is_string($value)) {
            throw ValidationException::withMessages([$field => 'Identifiant invalide.']);
        }
        $id = filter_var($value, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) {
            throw ValidationException::withMessages([$field => 'Identifiant invalide.']);
        }
        return (int) $id;
    }

    private function requiredPositiveId(mixed $value, string $field): int
    {
        $id = $this->optionalPositiveId($value, $field);
        if ($id === null) {
            throw ValidationException::withMessages([$field => 'Identifiant obligatoire.']);
        }
        return $id;
    }

    private function optionalAmount(mixed $value, string $field): ?DecimalAmount
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_string($value) && !is_int($value)) {
            throw ValidationException::withMessages([$field => 'Le montant doit être transmis sous forme de chaîne décimale ou d’entier.']);
        }
        try {
            $amount = DecimalAmount::fromInput($value);
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages([$field => 'Montant invalide (DECIMAL(15,2)).']);
        }
        if ($amount->isNegative()) {
            throw ValidationException::withMessages([$field => 'Le montant ne peut pas être négatif.']);
        }
        return $amount;
    }
}
