<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application;

use App\Modules\Audit\Application\AuditLogger;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use App\Modules\Inventory\Domain\ValueObjects\DecimalAmount;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;

/**
 * Cas d'utilisation d'un mouvement de stock consommable.
 * PostgreSQL reste l'autorité finale via ses contraintes et triggers.
 */
final class RecordStockMovement
{
    public function __construct(
        private readonly PermissionChecker $permissions,
        private readonly AuditLogger $auditLogger,
    ) {
    }

    public function execute(array $input, int $actorId, ?string $ipAddress = null): int
    {
        $rawType = $input['type_mouvement'] ?? null;
        if (!is_string($rawType)) {
            throw ValidationException::withMessages(['type_mouvement' => 'Type de mouvement invalide.']);
        }
        $type = $rawType;
        $permission = match ($type) {
            'ENTREE_RECEPTION' => 'stock.entry',
            'SORTIE_DEMANDE' => 'stock.exit',
            'AJUSTEMENT_POSITIF', 'AJUSTEMENT_NEGATIF' => 'stock.adjust',
            default => null,
        };

        if ($permission === null) {
            throw ValidationException::withMessages(['type_mouvement' => 'Type de mouvement non autorisé.']);
        }
        if (!$this->permissions->allows($actorId, $permission)) {
            throw new AuthorizationException('Vous ne disposez pas de la permission nécessaire.');
        }

        $rawArticleId = $input['id_article'] ?? null;
        if (!is_int($rawArticleId) && !is_string($rawArticleId)) {
            throw ValidationException::withMessages(['id_article' => 'Identifiant d’article invalide.']);
        }
        $articleId = filter_var($rawArticleId, FILTER_VALIDATE_INT);
        if (!$articleId || $articleId <= 0) {
            throw ValidationException::withMessages(['id_article' => 'Identifiant d’article invalide.']);
        }

        $quantity = $this->parsePositiveQuantity($input['quantite'] ?? null);
        $receiptLineId = $this->optionalPositiveId($input['id_ligne_reception'] ?? null, 'id_ligne_reception');
        $requestLineId = $this->optionalPositiveId($input['id_ligne_demande'] ?? null, 'id_ligne_demande');
        $rawReason = $input['motif'] ?? '';
        if (!is_string($rawReason)) {
            throw ValidationException::withMessages(['motif' => 'Le motif doit être un texte.']);
        }
        $reason = trim($rawReason);
        if (mb_strlen($reason) > 250) {
            throw ValidationException::withMessages(['motif' => 'Le motif ne doit pas dépasser 250 caractères.']);
        }

        if ($type === 'ENTREE_RECEPTION' && (!$receiptLineId || $requestLineId !== null)) {
            throw ValidationException::withMessages(['source' => 'Une entrée doit être liée à une ligne de réception uniquement.']);
        }
        if ($type === 'SORTIE_DEMANDE' && (!$requestLineId || $receiptLineId !== null)) {
            throw ValidationException::withMessages(['source' => 'Une sortie doit être liée à une ligne de demande uniquement.']);
        }
        if (str_starts_with($type, 'AJUSTEMENT_') && ($receiptLineId !== null || $requestLineId !== null || $reason === '')) {
            throw ValidationException::withMessages(['motif' => 'Un ajustement exige un motif et ne peut pas avoir de ligne source.']);
        }

        return DB::transaction(function () use ($articleId, $type, $quantity, $receiptLineId, $requestLineId, $reason, $actorId, $ipAddress): int {
            // Ordre de verrouillage : article, parent métier, puis ligne source.
            $article = DB::table('ARTICLE')->where('id_article', $articleId)->lockForUpdate()->first();
            if (!$article || $article->statut !== 'ACTIF') {
                throw ValidationException::withMessages(['id_article' => 'Article absent ou inactif.']);
            }

            $category = DB::table('CATEGORIE')->where('id_categorie', $article->id_categorie)->first();
            if (!$category || $category->type_gestion !== 'CONSOMMABLE') {
                throw ValidationException::withMessages(['id_article' => 'Les mouvements de stock concernent uniquement les articles consommables.']);
            }

            if ($type === 'ENTREE_RECEPTION') {
                $this->validateReceiptSource($receiptLineId, $articleId, $quantity);
            } elseif ($type === 'SORTIE_DEMANDE') {
                $this->validateRequestSource($requestLineId, $articleId, $quantity);
            }

            $movementTotal = DB::table('MOUVEMENT_STOCK')
                ->where('id_article', $articleId)
                ->selectRaw("COALESCE(SUM(CASE WHEN type_mouvement IN ('ENTREE_RECEPTION', 'AJUSTEMENT_POSITIF') THEN quantite ELSE -quantite END), 0) AS total")
                ->value('total');

            try {
                $stockBefore = DecimalAmount::fromDatabase((string) $article->stock_initial)
                    ->plus(DecimalAmount::fromDatabase((string) $movementTotal));
            } catch (InvalidArgumentException $exception) {
                throw new RuntimeException('Le solde calculé dépasse la précision DECIMAL(15,2).', previous: $exception);
            }
            if ($stockBefore->isNegative()) {
                throw new RuntimeException('Le solde historique du stock est incohérent ; aucun mouvement ne peut être ajouté.');
            }

            $isAddition = in_array($type, ['ENTREE_RECEPTION', 'AJUSTEMENT_POSITIF'], true);
            $stockAfter = $isAddition ? $stockBefore->plus($quantity) : $stockBefore->minus($quantity);
            if ($stockAfter->isNegative()) {
                throw ValidationException::withMessages(['quantite' => 'Stock disponible insuffisant.']);
            }

            $id = DB::table('MOUVEMENT_STOCK')->insertGetId([
                'type_mouvement' => $type,
                'quantite' => $quantity->toDatabase(),
                'stock_avant' => $stockBefore->toDatabase(),
                'stock_apres' => $stockAfter->toDatabase(),
                'motif' => $reason !== '' ? $reason : null,
                'id_article' => $articleId,
                'id_user' => $actorId,
                'id_ligne_reception' => $receiptLineId,
                'id_ligne_demande' => $requestLineId,
            ], 'id_mouvement_stock');

            // Le trigger PostgreSQL de la migration 000003 met à jour quantite_servie.
            // L'audit est écrit dans la même transaction : une erreur d'audit annule l'opération.
            $this->auditLogger->record(
                action: 'STOCK_MOVEMENT_RECORDED',
                entity: 'MOUVEMENT_STOCK',
                recordId: (int) $id,
                userId: $actorId,
                ipAddress: $ipAddress,
                details: $reason !== '' ? $reason : null,
                before: ['stock' => $stockBefore->toDatabase()],
                after: ['stock' => $stockAfter->toDatabase(), 'type_mouvement' => $type, 'quantite' => $quantity->toDatabase(), 'id_article' => $articleId],
            );

            return (int) $id;
        }, 3);
    }

    private function validateReceiptSource(int $lineId, int $articleId, DecimalAmount $quantity): void
    {
        $reference = DB::table('LIGNE_RECEPTION')->where('id_ligne_reception', $lineId)->first();
        if (!$reference) {
            throw ValidationException::withMessages(['id_ligne_reception' => 'Ligne de réception introuvable.']);
        }

        // Même ordre que le trigger de réception : ligne de commande, réception, ligne de réception.
        $orderLine = DB::table('LIGNE_COMMANDE')
            ->where('id_ligne_commande', $reference->id_ligne_commande)
            ->lockForUpdate()
            ->first();
        $reception = DB::table('RECEPTION')
            ->where('id_reception', $reference->id_reception)
            ->lockForUpdate()
            ->first();
        $line = DB::table('LIGNE_RECEPTION')
            ->where('id_ligne_reception', $lineId)
            ->lockForUpdate()
            ->first();

        if (!$orderLine || !$reception || !$line
            || (int) $line->id_ligne_commande !== (int) $orderLine->id_ligne_commande
            || (int) $line->id_reception !== (int) $reception->id_reception
            || (int) $orderLine->id_article !== $articleId
            || $line->type_element !== 'CONSOMMABLE'
            || $orderLine->type_element !== 'CONSOMMABLE') {
            throw ValidationException::withMessages(['id_ligne_reception' => 'La ligne de réception ne correspond pas à cet article consommable.']);
        }

        $allowedStatuses = (array) config('matigo.stock_receipt_allowed_statuses', []);
        if ($allowedStatuses === [] || !in_array($reception->statut, $allowedStatuses, true)) {
            throw ValidationException::withMessages(['id_ligne_reception' => 'La réception n’est pas dans un état autorisant la mise en stock. Configurez les statuts institutionnels validés.']);
        }

        $alreadyEntered = DB::table('MOUVEMENT_STOCK')
            ->where('type_mouvement', 'ENTREE_RECEPTION')
            ->where('id_ligne_reception', $lineId)
            ->sum('quantite');
        $remaining = DecimalAmount::fromDatabase((string) $line->quantite_conforme)
            ->minus(DecimalAmount::fromDatabase((string) $alreadyEntered));

        if ($quantity->isGreaterThan($remaining)) {
            throw ValidationException::withMessages(['quantite' => 'La quantité dépasse le reliquat conforme de la réception.']);
        }
    }

    private function validateRequestSource(int $lineId, int $articleId, DecimalAmount $quantity): void
    {
        $reference = DB::table('LIGNE_DEMANDE')->where('id_ligne_demande', $lineId)->first();
        if (!$reference) {
            throw ValidationException::withMessages(['id_ligne_demande' => 'Ligne de demande introuvable.']);
        }

        // Le parent est verrouillé avant la ligne pour limiter les interblocages avec le workflow.
        $demand = DB::table('DEMANDE')->where('id_demande', $reference->id_demande)->lockForUpdate()->first();
        $line = DB::table('LIGNE_DEMANDE')->where('id_ligne_demande', $lineId)->lockForUpdate()->first();
        if (!$line || !$demand || (int) $line->id_demande !== (int) $demand->id_demande || (int) $line->id_article !== $articleId) {
            throw ValidationException::withMessages(['id_ligne_demande' => 'La ligne de demande ne correspond pas à cet article ou à sa demande.']);
        }

        $allowedStatuses = (array) config('matigo.stock_demand_allowed_statuses', []);
        if ($allowedStatuses === [] || !in_array($demand->statut, $allowedStatuses, true)) {
            throw ValidationException::withMessages(['id_ligne_demande' => 'La demande n’est pas dans un état autorisant la sortie de stock. Configurez les statuts institutionnels validés.']);
        }

        $ledgerServed = DB::table('MOUVEMENT_STOCK')
            ->where('type_mouvement', 'SORTIE_DEMANDE')
            ->where('id_ligne_demande', $lineId)
            ->sum('quantite');
        $recordedServed = DecimalAmount::fromDatabase((string) $line->quantite_servie);
        if (!$recordedServed->equals(DecimalAmount::fromDatabase((string) $ledgerServed))) {
            throw ValidationException::withMessages(['id_ligne_demande' => 'Incohérence entre quantite_servie et le journal des mouvements. Une réconciliation est nécessaire.']);
        }

        $approved = DecimalAmount::fromDatabase((string) $line->quantite_approuvee);
        $remaining = $approved->minus($recordedServed);
        if ($quantity->isGreaterThan($remaining)) {
            throw ValidationException::withMessages(['quantite' => 'La quantité dépasse le reliquat approuvé de la demande.']);
        }
    }

    private function parsePositiveQuantity(mixed $value): DecimalAmount
    {
        if (!is_string($value) && !is_int($value)) {
            throw ValidationException::withMessages(['quantite' => 'La quantité doit être transmise sous forme décimale textuelle, par exemple "12.50".']);
        }

        try {
            $quantity = DecimalAmount::fromInput($value);
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages(['quantite' => 'Format de quantité invalide (maximum 13 chiffres entiers et 2 décimales).']);
        }

        if (!$quantity->isPositive()) {
            throw ValidationException::withMessages(['quantite' => 'La quantité doit être strictement positive.']);
        }

        return $quantity;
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
        if (!$id || $id <= 0) {
            throw ValidationException::withMessages([$field => 'Identifiant invalide.']);
        }

        return (int) $id;
    }
}
