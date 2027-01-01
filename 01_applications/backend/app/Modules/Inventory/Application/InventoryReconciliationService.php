<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application;

use App\Modules\Audit\Application\AuditLogger;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use App\Modules\System\Application\OutboxPublisher;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class InventoryReconciliationService
{
    public function __construct(
        private readonly PermissionChecker $permissions,
        private readonly AuditLogger $audit,
        private readonly OutboxPublisher $outbox,
    ) {
    }

    public function startCampaign(int $campaignId, int $actorId, ?string $ip = null): int
    {
        $this->authorizePermission($actorId, 'inventory.manage');

        return DB::transaction(function () use ($campaignId, $actorId, $ip): int {
            $campaign = DB::table('CAMPAGNE_INVENTAIRE')
                ->where('id_campagne', $campaignId)
                ->lockForUpdate()
                ->first();

            if (!$campaign || $campaign->statut !== 'EN_PREPARATION') {
                throw ValidationException::withMessages(['campagne' => 'La campagne doit être en préparation.']);
            }

            if ((string) $campaign->date_debut > now()->toDateString()) {
                throw ValidationException::withMessages(['date_debut' => 'La date de début est dans le futur.']);
            }

            if (DB::table('MATIGO_INVENTAIRE_CIBLE')->where('id_campagne', $campaignId)->exists()) {
                throw ValidationException::withMessages(['campagne' => 'Un snapshot existe déjà pour cette campagne.']);
            }

            DB::insert(<<<'SQL'
                INSERT INTO "MATIGO_INVENTAIRE_CIBLE"
                    ("id_campagne", "id_bien", "id_categorie", "code_inventaire", "designation", "etat_initial", "statut_initial", "snapshot_at")
                SELECT ?, b."id_bien", a."id_categorie", b."code_inventaire", b."designation", b."etat_actuel", b."statut", CURRENT_TIMESTAMP
                FROM "BIEN" b
                INNER JOIN "ARTICLE" a ON a."id_article" = b."id_article"
                ORDER BY b."id_bien"
            SQL, [$campaignId]);

            $targetCount = (int) DB::table('MATIGO_INVENTAIRE_CIBLE')->where('id_campagne', $campaignId)->count();
            if ($targetCount === 0) {
                throw ValidationException::withMessages(['campagne' => 'Aucun bien patrimonial à inventorier : la campagne ne peut pas démarrer.']);
            }

            DB::table('CAMPAGNE_INVENTAIRE')->where('id_campagne', $campaignId)->update(['statut' => 'EN_COURS']);

            $this->audit->record(
                'INVENTORY_CAMPAIGN_STARTED_WITH_SNAPSHOT',
                'CAMPAGNE_INVENTAIRE',
                $campaignId,
                $actorId,
                $ip,
                null,
                ['statut' => 'EN_PREPARATION'],
                ['statut' => 'EN_COURS', 'biens_cibles' => $targetCount],
            );

            if ((int) $campaign->id_user !== $actorId) {
                $this->outbox->requestNotification(
                    [(int) $campaign->id_user],
                    'Campagne d’inventaire démarrée',
                    "La campagne d’inventaire #{$campaignId} a démarré avec {$targetCount} bien(s) dans son périmètre.",
                    'INVENTAIRE',
                );
            }

            return $targetCount;
        }, 3);
    }

    public function closeCampaign(int $campaignId, int $actorId, ?string $ip = null): array
    {
        $this->authorizePermission($actorId, 'inventory.campaign.close');

        return DB::transaction(function () use ($campaignId, $actorId, $ip): array {
            $campaign = DB::table('CAMPAGNE_INVENTAIRE')
                ->where('id_campagne', $campaignId)
                ->lockForUpdate()
                ->first();

            if (!$campaign || $campaign->statut !== 'EN_COURS') {
                throw ValidationException::withMessages(['campagne' => 'La campagne doit être en cours pour être clôturée.']);
            }

            $targetCount = (int) DB::table('MATIGO_INVENTAIRE_CIBLE')->where('id_campagne', $campaignId)->count();
            if ($targetCount === 0) {
                throw ValidationException::withMessages(['campagne' => 'Snapshot absent. Cette campagne a probablement été démarrée avant l’activation du rapprochement. Ne pas produire de résultats incomplets.']);
            }

            $aggregates = $this->buildAggregates($campaignId);
            foreach ($aggregates as $row) {
                DB::table('RESULTAT_INVENTAIRE')->updateOrInsert(
                    [
                        'id_campagne' => $campaignId,
                        'id_categorie' => (int) $row->id_categorie,
                        'libelle_etat' => (string) $row->libelle_etat,
                    ],
                    [
                        'quantite_constatee' => (string) $row->quantite_constatee,
                        'observation' => 'Agrégation automatique du rapprochement de la campagne.',
                    ],
                );
            }

            DB::table('CAMPAGNE_INVENTAIRE')->where('id_campagne', $campaignId)->update([
                'statut' => 'TERMINEE',
                'date_fin' => now()->toDateString(),
            ]);

            $summary = $this->summary($campaignId);
            $this->audit->record(
                'INVENTORY_CAMPAIGN_RECONCILED_AND_CLOSED',
                'CAMPAGNE_INVENTAIRE',
                $campaignId,
                $actorId,
                $ip,
                null,
                ['statut' => 'EN_COURS'],
                ['statut' => 'TERMINEE', 'synthese' => $summary],
            );

            if ((int) $campaign->id_user !== $actorId) {
                $this->outbox->requestNotification(
                    [(int) $campaign->id_user],
                    'Campagne d’inventaire clôturée',
                    "La campagne #{$campaignId} est clôturée : {$summary['scannes']} bien(s) scanné(s), {$summary['non_scannes']} non scanné(s), {$summary['hors_perimetre']} hors périmètre.",
                    'INVENTAIRE',
                );
            }

            return ['summary' => $summary, 'aggregates' => $aggregates];
        }, 3);
    }

    public function report(int $campaignId, int $actorId, int $perPage = 25): array
    {
        $campaign = DB::table('CAMPAGNE_INVENTAIRE')->where('id_campagne', $campaignId)->first();
        if (!$campaign) {
            throw new NotFoundHttpException('Campagne d’inventaire introuvable.');
        }

        $this->authorizeRead($campaign, $actorId);

        if (!DB::table('MATIGO_INVENTAIRE_CIBLE')->where('id_campagne', $campaignId)->exists()) {
            throw ValidationException::withMessages(['campagne' => 'Aucun snapshot de référence n’existe pour cette campagne. Le rapprochement automatique est indisponible.']);
        }

        $perPage = max(1, min(100, $perPage));
        $summary = $this->summary($campaignId);
        $aggregates = $this->buildAggregates($campaignId);

        $missing = DB::table('MATIGO_INVENTAIRE_CIBLE as t')
            ->leftJoin('MATIGO_INVENTAIRE_BIEN as i', function ($join) use ($campaignId): void {
                $join->on('i.id_bien', '=', 't.id_bien')->where('i.id_campagne', '=', $campaignId);
            })
            ->join('CATEGORIE as c', 'c.id_categorie', '=', 't.id_categorie')
            ->where('t.id_campagne', $campaignId)
            ->whereNull('i.id_ligne_inventaire')
            ->orderBy('t.code_inventaire')
            ->select('t.id_bien', 't.code_inventaire', 't.designation', 't.etat_initial', 't.statut_initial', 'c.nom_categorie')
            ->paginate($perPage, ['*'], 'missing_page');

        $outside = DB::table('MATIGO_INVENTAIRE_BIEN as i')
            ->join('BIEN as b', 'b.id_bien', '=', 'i.id_bien')
            ->join('ARTICLE as a', 'a.id_article', '=', 'b.id_article')
            ->join('CATEGORIE as c', 'c.id_categorie', '=', 'a.id_categorie')
            ->leftJoin('MATIGO_INVENTAIRE_CIBLE as t', function ($join) use ($campaignId): void {
                $join->on('t.id_bien', '=', 'i.id_bien')->where('t.id_campagne', '=', $campaignId);
            })
            ->where('i.id_campagne', $campaignId)
            ->whereNull('t.id_cible')
            ->orderBy('b.code_inventaire')
            ->select('i.id_ligne_inventaire', 'i.id_bien', 'i.etat_constate', 'i.localisation_constatee', 'i.scanne_le', 'b.code_inventaire', 'b.designation', 'c.nom_categorie')
            ->paginate($perPage, ['*'], 'outside_page');

        return [
            'campaign' => $campaign,
            'summary' => $summary,
            'aggregates' => $aggregates,
            'missing_assets' => [
                'data' => $missing->items(),
                'meta' => ['current_page' => $missing->currentPage(), 'last_page' => $missing->lastPage(), 'total' => $missing->total()],
            ],
            'outside_scope_scans' => [
                'data' => $outside->items(),
                'meta' => ['current_page' => $outside->currentPage(), 'last_page' => $outside->lastPage(), 'total' => $outside->total()],
            ],
        ];
    }

    private function buildAggregates(int $campaignId): array
    {
        $expected = DB::select(<<<'SQL'
            SELECT t."id_categorie",
                   CASE WHEN i."id_ligne_inventaire" IS NULL
                        THEN 'NON_SCANNÉ'
                        ELSE 'ETAT:' || i."etat_constate"
                   END AS "libelle_etat",
                   COUNT(*)::numeric(15,2) AS "quantite_constatee"
            FROM "MATIGO_INVENTAIRE_CIBLE" t
            LEFT JOIN "MATIGO_INVENTAIRE_BIEN" i
                   ON i."id_campagne" = t."id_campagne"
                  AND i."id_bien" = t."id_bien"
            WHERE t."id_campagne" = ?
            GROUP BY t."id_categorie",
                     CASE WHEN i."id_ligne_inventaire" IS NULL
                          THEN 'NON_SCANNÉ'
                          ELSE 'ETAT:' || i."etat_constate"
                     END
            ORDER BY t."id_categorie", "libelle_etat"
        SQL, [$campaignId]);

        $outside = DB::select(<<<'SQL'
            SELECT a."id_categorie",
                   'HORS_PERIMETRE:' || i."etat_constate" AS "libelle_etat",
                   COUNT(*)::numeric(15,2) AS "quantite_constatee"
            FROM "MATIGO_INVENTAIRE_BIEN" i
            INNER JOIN "BIEN" b ON b."id_bien" = i."id_bien"
            INNER JOIN "ARTICLE" a ON a."id_article" = b."id_article"
            LEFT JOIN "MATIGO_INVENTAIRE_CIBLE" t
                   ON t."id_campagne" = i."id_campagne"
                  AND t."id_bien" = i."id_bien"
            WHERE i."id_campagne" = ?
              AND t."id_cible" IS NULL
            GROUP BY a."id_categorie", 'HORS_PERIMETRE:' || i."etat_constate"
            ORDER BY a."id_categorie", "libelle_etat"
        SQL, [$campaignId]);

        return array_merge($expected, $outside);
    }

    private function summary(int $campaignId): array
    {
        $target = DB::table('MATIGO_INVENTAIRE_CIBLE')->where('id_campagne', $campaignId)->count();
        $scanned = DB::table('MATIGO_INVENTAIRE_CIBLE as t')
            ->join('MATIGO_INVENTAIRE_BIEN as i', function ($join) use ($campaignId): void {
                $join->on('i.id_bien', '=', 't.id_bien')->where('i.id_campagne', '=', $campaignId);
            })
            ->where('t.id_campagne', $campaignId)
            ->count();
        $outside = DB::table('MATIGO_INVENTAIRE_BIEN as i')
            ->leftJoin('MATIGO_INVENTAIRE_CIBLE as t', function ($join) use ($campaignId): void {
                $join->on('t.id_bien', '=', 'i.id_bien')->where('t.id_campagne', '=', $campaignId);
            })
            ->where('i.id_campagne', $campaignId)
            ->whereNull('t.id_cible')
            ->count();
        $currentAssetsOutsideSnapshot = DB::table('BIEN as b')
            ->leftJoin('MATIGO_INVENTAIRE_CIBLE as t', function ($join) use ($campaignId): void {
                $join->on('t.id_bien', '=', 'b.id_bien')->where('t.id_campagne', '=', $campaignId);
            })
            ->whereNull('t.id_cible')
            ->count();

        return [
            'biens_cibles' => (int) $target,
            'scannes' => (int) $scanned,
            'non_scannes' => max(0, (int) $target - (int) $scanned),
            'hors_perimetre' => (int) $outside,
            'biens_actuellement_hors_snapshot' => (int) $currentAssetsOutsideSnapshot,
        ];
    }

    private function authorizePermission(
    int $actorId,
    string $permission
): void {
    if (!$this->permissions->allows($actorId, $permission)) {
        throw new AuthorizationException(
            'Permission '.$permission.' requise.'
        );
    }
}
    private function authorizeRead(object $campaign, int $actorId): void
    {
        $canManage = $this->permissions->allows($actorId, 'inventory.manage');
        $canRead = $this->permissions->allows($actorId, 'inventory.read');
        $canReadAll = $this->permissions->allows($actorId, 'inventory.read.all');

        if (!$canManage && !$canRead) {
            throw new AuthorizationException('Permission inventory.read requise.');
        }
        if (!$canManage && !$canReadAll && (int) $campaign->id_user !== $actorId) {
            throw new AuthorizationException('Accès à cette campagne refusé.');
        }
    }
}
