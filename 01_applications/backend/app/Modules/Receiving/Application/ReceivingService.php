<?php

declare(strict_types=1);

namespace App\Modules\Receiving\Application;

use App\Modules\Audit\Application\AuditLogger;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use App\Modules\Inventory\Domain\ValueObjects\DecimalAmount;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ReceivingService
{
    public function __construct(private readonly PermissionChecker $permissions, private readonly AuditLogger $audit) {}

    public function create(array $input, int $actorId, ?string $ip = null): int
    {
       if (!$this->permissions->allows($actorId, 'receiving.record')) {
    throw new AuthorizationException(
        'Permission receiving.record requise.'
    );
}
        if (!is_array($input['lignes'] ?? null) || count($input['lignes']) < 1 || count($input['lignes']) > 200) throw ValidationException::withMessages(['lignes'=>'Une réception doit contenir entre 1 et 200 lignes.']);
        return DB::transaction(function () use ($input,$actorId,$ip): int {
            $order = DB::table('COMMANDE')->where('id_commande',$input['id_commande'])->lockForUpdate()->first();
            if (!$order) throw ValidationException::withMessages(['id_commande'=>'Commande introuvable.']);
            $reference = 'REC-'.now()->format('Ymd').'-'.strtoupper(substr((string)Str::ulid(),-10));
            $id = (int) DB::table('RECEPTION')->insertGetId(['reference_reception'=>$reference,'date_reception'=>now(),'observation'=>$input['observation'] ?? null,'statut'=>'EN_CONTROLE','id_user'=>$actorId,'id_commande'=>$order->id_commande],'id_reception');
            $seenOrderLines = [];
            foreach ($input['lignes'] as $index=>$line) {
                if (!is_array($line)) throw ValidationException::withMessages(["lignes.{$index}"=>'Ligne invalide.']);
                $lineId = filter_var($line['id_ligne_commande'] ?? null,FILTER_VALIDATE_INT);
                $rawReceived = $line['quantite_recue'] ?? null;
                $rawConforming = $line['quantite_conforme'] ?? null;
                if ((!is_string($rawReceived) && !is_int($rawReceived)) || (!is_string($rawConforming) && !is_int($rawConforming))) throw ValidationException::withMessages(["lignes.{$index}"=>'Les quantités doivent être transmises sous forme de chaînes décimales ou d’entiers.']);
                try { $received = DecimalAmount::fromInput($rawReceived); $conforming = DecimalAmount::fromInput($rawConforming); }
                catch (\InvalidArgumentException) { throw ValidationException::withMessages(["lignes.{$index}"=>'Quantité reçue ou conforme invalide.']); }
                if (!$lineId || isset($seenOrderLines[$lineId]) || !$received->isPositive() || $conforming->isNegative() || $conforming->isGreaterThan($received)) throw ValidationException::withMessages(["lignes.{$index}"=>'Quantités de réception incohérentes ou ligne dupliquée.']);
                $seenOrderLines[$lineId] = true;
                $orderLine = DB::table('LIGNE_COMMANDE')->where('id_ligne_commande',$lineId)->where('id_commande',$order->id_commande)->lockForUpdate()->first();
                if (!$orderLine) throw ValidationException::withMessages(["lignes.{$index}.id_ligne_commande"=>'La ligne ne fait pas partie de cette commande.']);
                DB::table('LIGNE_RECEPTION')->insert([
                    'designation'=>$line['designation'] ?? $orderLine->designation,'type_element'=>$orderLine->type_element,
                    'quantite_recue'=>$received->toDatabase(),'quantite_conforme'=>$conforming->toDatabase(),
                    'observation'=>$line['observation'] ?? null,'id_ligne_commande'=>$lineId,'id_reception'=>$id,
                ]);
            }
            $this->audit->record('RECEIPT_CREATED','RECEPTION',$id,$actorId,$ip,null,[],['reference_reception'=>$reference,'id_commande'=>$order->id_commande,'nombre_lignes'=>count($input['lignes'])]);
            return $id;
        },3);
    }

    public function validate(int $receiptId, int $actorId, ?string $ip = null): void
    {
        if (!$this->permissions->allows($actorId, 'receiving.validate')) {
    throw new AuthorizationException(
        'Permission receiving.validate requise.'
    );
}
        DB::transaction(function () use ($receiptId,$actorId,$ip): void {
            $receipt = DB::table('RECEPTION')->where('id_reception',$receiptId)->lockForUpdate()->first();
            if (!$receipt || $receipt->statut !== 'EN_CONTROLE') {
    throw ValidationException::withMessages([
        'reception' => 'Réception inexistante ou déjà traitée.'
    ]);
}

if ((int) $receipt->id_user === $actorId) {
    throw new AuthorizationException(
        'Un agent ne peut pas valider sa propre réception.'
    );
}
            if (!DB::table('LIGNE_RECEPTION')->where('id_reception',$receiptId)->exists()) throw ValidationException::withMessages(['reception'=>'La réception ne contient aucune ligne.']);
            DB::table('RECEPTION')->where('id_reception',$receiptId)->update(['statut'=>'VALIDEE']);
            $this->audit->record('RECEIPT_VALIDATED','RECEPTION',$receiptId,$actorId,$ip,null,['statut'=>'EN_CONTROLE'],['statut'=>'VALIDEE']);
        },3);
    }
}
