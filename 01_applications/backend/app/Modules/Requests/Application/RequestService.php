<?php

declare(strict_types=1);

namespace App\Modules\Requests\Application;

use App\Modules\Audit\Application\AuditLogger;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use App\Modules\Inventory\Domain\ValueObjects\DecimalAmount;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class RequestService
{
    public function __construct(private readonly PermissionChecker $permissions, private readonly AuditLogger $audit) {}

    public function create(array $input, int $actorId, ?string $ip = null): int
    {
        $this->requirePermission($actorId, 'request.create');
        if (!isset($input['lignes']) || !is_array($input['lignes']) || count($input['lignes']) < 1 || count($input['lignes']) > 100) {
            throw ValidationException::withMessages(['lignes' => 'Une demande doit contenir entre 1 et 100 lignes.']);
        }
        return DB::transaction(function () use ($input, $actorId, $ip): int {
            $reference = 'DEM-'.now()->format('Ymd').'-'.strtoupper(substr((string) Str::ulid(), -10));
            $id = (int) DB::table('DEMANDE')->insertGetId([
                'reference_demande' => $reference, 'date_demande' => now(),
                'motif' => trim((string) $input['motif']), 'priorite' => $input['priorite'] ?? 'NORMALE',
                'statut' => 'BROUILLON', 'observation' => $input['observation'] ?? null,
                'id_user' => $actorId,
            ], 'id_demande');

            foreach ($input['lignes'] as $index => $line) {
                if (!is_array($line)) throw ValidationException::withMessages(["lignes.{$index}" => 'Ligne invalide.']);
                $articleId = filter_var($line['id_article'] ?? null, FILTER_VALIDATE_INT);
                $quantity = $line['quantite_demandee'] ?? null;
                try {
                    $parsedQuantity = DecimalAmount::fromInput(is_string($quantity) || is_int($quantity) ? $quantity : '');
                } catch (\InvalidArgumentException) {
                    throw ValidationException::withMessages(["lignes.{$index}" => 'Article ou quantité invalide (DECIMAL(15,2)).']);
                }
                if (!$articleId || $articleId < 1 || !$parsedQuantity->isPositive()) {
                    throw ValidationException::withMessages(["lignes.{$index}" => 'Article ou quantité invalide.']);
                }
                $article = DB::table('ARTICLE')->where('id_article', $articleId)->where('statut', 'ACTIF')->first();
                if (!$article) throw ValidationException::withMessages(["lignes.{$index}.id_article" => 'Article inexistant ou inactif.']);
                DB::table('LIGNE_DEMANDE')->insert([
                    'quantite_demandee' => $parsedQuantity->toDatabase(), 'quantite_approuvee' => '0.00', 'quantite_servie' => '0.00',
                    'designation_demandee' => $line['designation_demandee'] ?? $article->designation,
                    'description' => $line['description'] ?? null, 'id_article' => $articleId, 'id_demande' => $id,
                ]);
            }
            $this->audit->record('REQUEST_CREATED', 'DEMANDE', $id, $actorId, $ip, null, [], ['reference_demande' => $reference, 'nombre_lignes' => count($input['lignes'])]);
            return $id;
        }, 3);
    }

    public function updateDraft(int $requestId, array $input, int $actorId, ?string $ip = null): void
    {
        if (!$this->permissions->allows($actorId, 'request.update') && !$this->permissions->allows($actorId, 'request.update.any')) throw new AuthorizationException('Permission request.update requise.');
        if (!isset($input['lignes']) || !is_array($input['lignes']) || count($input['lignes']) < 1 || count($input['lignes']) > 100) throw ValidationException::withMessages(['lignes' => 'Une demande doit contenir entre 1 et 100 lignes.']);
        DB::transaction(function () use ($requestId, $input, $actorId, $ip): void {
            $demand = DB::table('DEMANDE')->where('id_demande', $requestId)->lockForUpdate()->first();
            if (!$demand) throw ValidationException::withMessages(['demande' => 'Demande introuvable.']);
            if ((int)$demand->id_user !== $actorId && !$this->permissions->allows($actorId, 'request.update.any')) throw new AuthorizationException('Vous ne pouvez modifier que vos demandes.');
            if (!in_array($demand->statut, ['BROUILLON','A_CORRIGER'], true)) throw ValidationException::withMessages(['statut' => 'Seules les demandes en brouillon ou retournées peuvent être modifiées.']);
            $lineIds = DB::table('LIGNE_DEMANDE')->where('id_demande',$requestId)->pluck('id_ligne_demande');
            if ($lineIds->isNotEmpty() && DB::table('MOUVEMENT_STOCK')->whereIn('id_ligne_demande',$lineIds)->exists()) throw ValidationException::withMessages(['demande' => 'Une demande ayant déjà des mouvements de stock ne peut être réécrite.']);
            DB::table('DEMANDE')->where('id_demande',$requestId)->update(['motif'=>trim((string)$input['motif']),'priorite'=>$input['priorite']??$demand->priorite,'observation'=>$input['observation']??null]);
            DB::table('LIGNE_DEMANDE')->where('id_demande',$requestId)->delete();
            foreach ($input['lignes'] as $index=>$line) {
                if (!is_array($line)) throw ValidationException::withMessages(["lignes.{$index}"=>'Ligne invalide.']);
                $articleId=filter_var($line['id_article']??null,FILTER_VALIDATE_INT);$raw=$line['quantite_demandee']??null;
                try{$quantity=DecimalAmount::fromInput(is_string($raw)||is_int($raw)?$raw:'');}catch(\InvalidArgumentException){throw ValidationException::withMessages(["lignes.{$index}"=>'Quantité invalide.']);}
                if(!$articleId||!$quantity->isPositive())throw ValidationException::withMessages(["lignes.{$index}"=>'Article ou quantité invalide.']);
                $article=DB::table('ARTICLE')->where('id_article',$articleId)->where('statut','ACTIF')->first();if(!$article)throw ValidationException::withMessages(["lignes.{$index}.id_article"=>'Article inexistant ou inactif.']);
                DB::table('LIGNE_DEMANDE')->insert(['quantite_demandee'=>$quantity->toDatabase(),'quantite_approuvee'=>'0.00','quantite_servie'=>'0.00','designation_demandee'=>$line['designation_demandee']??$article->designation,'description'=>$line['description']??null,'id_article'=>$articleId,'id_demande'=>$requestId]);
            }
            $this->audit->record('REQUEST_CORRECTED','DEMANDE',$requestId,$actorId,$ip,null,['statut'=>$demand->statut],['nombre_lignes'=>count($input['lignes'])]);
        },3);
    }

    public function submit(int $requestId, int $actorId, ?string $ip = null): int
    {
        if (!$this->permissions->allows($actorId, 'request.submit') && !$this->permissions->allows($actorId, 'request.submit.any')) throw new AuthorizationException('Permission insuffisante.');
        return DB::transaction(function () use ($requestId, $actorId, $ip): int {
            $demand = DB::table('DEMANDE')->where('id_demande', $requestId)->lockForUpdate()->first();
            if (!$demand) throw ValidationException::withMessages(['demande' => 'Demande introuvable.']);
            if ((int) $demand->id_user !== $actorId && !$this->permissions->allows($actorId, 'request.submit.any')) throw new AuthorizationException('Vous ne pouvez soumettre que vos demandes.');
            if (!in_array($demand->statut, ['BROUILLON', 'A_CORRIGER'], true)) throw ValidationException::withMessages(['statut' => 'Seule une demande en brouillon ou retournée pour correction peut être soumise.']);
            if (!DB::table('LIGNE_DEMANDE')->where('id_demande', $requestId)->exists()) throw ValidationException::withMessages(['lignes' => 'La demande ne contient aucune ligne.']);
            $workflow = DB::table('MATIGO_WORKFLOW_DEFINITION')->where('type_entite', 'DEMANDE')->where('actif', true)->orderByDesc('version')->first();
            if (!$workflow || !DB::table('MATIGO_WORKFLOW_STEP')->where('id_workflow', $workflow->id_workflow)->exists()) {
                throw ValidationException::withMessages(['workflow' => 'Aucun circuit de validation actif et configuré pour les demandes.']);
            }
            if (DB::table('MATIGO_WORKFLOW_INSTANCE')->where('type_entite', 'DEMANDE')->where('id_entite', $requestId)->whereIn('statut', ['EN_COURS'])->exists()) {
                throw ValidationException::withMessages(['workflow' => 'Un circuit de validation est déjà actif pour cette demande.']);
            }
            $firstStep = DB::table('MATIGO_WORKFLOW_STEP')->where('id_workflow', $workflow->id_workflow)->orderBy('ordre')->first();
            $instanceId = (int) DB::table('MATIGO_WORKFLOW_INSTANCE')->insertGetId([
                'id_workflow' => $workflow->id_workflow, 'type_entite' => 'DEMANDE', 'id_entite' => $requestId,
                'statut' => 'EN_COURS', 'etape_courante' => $firstStep->ordre, 'id_demandeur' => $actorId,
                'demarre_le' => now(), 'created_at' => now(), 'updated_at' => now(),
            ], 'id_instance');
            DB::table('DEMANDE')->where('id_demande', $requestId)->update(['statut' => 'EN_ATTENTE', 'decision' => null, 'motif_decision' => null, 'date_decision' => null, 'id_decideur' => null]);
            $this->audit->record('REQUEST_SUBMITTED', 'DEMANDE', $requestId, $actorId, $ip, null, ['statut' => $demand->statut], ['statut' => 'EN_ATTENTE', 'id_instance' => $instanceId]);
            return $instanceId;
        }, 3);
    }

    private function requirePermission(int $actorId, string $permission): void
    {
        if (!$this->permissions->allows($actorId, $permission)) throw new AuthorizationException('Permission insuffisante.');
    }
}
