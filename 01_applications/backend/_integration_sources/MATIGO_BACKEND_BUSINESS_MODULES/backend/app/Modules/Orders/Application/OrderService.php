<?php

declare(strict_types=1);

namespace App\Modules\Orders\Application;

use App\Modules\Audit\Application\AuditLogger;
use App\Modules\IdentityAccess\Application\PermissionChecker;
use App\Modules\Inventory\Domain\ValueObjects\DecimalAmount;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class OrderService
{
    public function __construct(private readonly PermissionChecker $permissions, private readonly AuditLogger $audit) {}

    public function create(array $input, int $actorId, ?string $ip = null): int
    {
        if (!$this->permissions->allows($actorId, 'order.manage')) throw new AuthorizationException('Permission order.manage requise.');
        if (!is_array($input['lignes'] ?? null) || count($input['lignes']) < 1 || count($input['lignes']) > 200) throw ValidationException::withMessages(['lignes' => 'Une commande doit contenir entre 1 et 200 lignes.']);
        return DB::transaction(function () use ($input, $actorId, $ip): int {
            $supplier = DB::table('FOURNISSEUR')->where('id_fournisseur', $input['id_fournisseur'])->where('statut','ACTIF')->first();
            $supply = DB::table('APPROVISIONNEMENT')->where('id_approv', $input['id_approv'])->lockForUpdate()->first();
            if (!$supplier || !$supply || $supply->statut === 'ANNULE') throw ValidationException::withMessages(['commande' => 'Fournisseur actif ou approvisionnement utilisable introuvable.']);
            $reference = 'CMD-'.now()->format('Ymd').'-'.strtoupper(substr((string)Str::ulid(),-10));
            $id = (int) DB::table('COMMANDE')->insertGetId(['reference_commande'=>$reference,'date_commande'=>$input['date_commande'] ?? now()->toDateString(),'statut'=>'EN_ATTENTE','observation'=>$input['observation'] ?? null,'id_fournisseur'=>$input['id_fournisseur'],'id_approv'=>$input['id_approv']], 'id_commande');
            foreach ($input['lignes'] as $index => $line) {
                if (!is_array($line)) throw ValidationException::withMessages(["lignes.{$index}"=>'Ligne invalide.']);
                $articleId = filter_var($line['id_article'] ?? null,FILTER_VALIDATE_INT);
                $rawQuantity = $line['quantite'] ?? null;
                $rawPrice = $line['prix_unitaire'] ?? null;
                if ((!is_string($rawQuantity) && !is_int($rawQuantity)) || (!is_string($rawPrice) && !is_int($rawPrice))) throw ValidationException::withMessages(["lignes.{$index}"=>'Quantité et prix doivent être transmis sous forme de chaînes décimales ou d’entiers.']);
                try { $quantity = DecimalAmount::fromInput($rawQuantity); $price = DecimalAmount::fromInput($rawPrice); }
                catch (\InvalidArgumentException) { throw ValidationException::withMessages(["lignes.{$index}"=>'Quantité ou prix invalide (DECIMAL(15,2)).']); }
                if (!$articleId || !$quantity->isPositive() || $price->isNegative()) throw ValidationException::withMessages(["lignes.{$index}"=>'Article, quantité ou prix invalide.']);
                $article = DB::table('ARTICLE as a')->join('CATEGORIE as c','c.id_categorie','=','a.id_categorie')->where('a.id_article',$articleId)->select('a.designation','a.statut','c.type_gestion')->first();
                if (!$article || $article->statut !== 'ACTIF') throw ValidationException::withMessages(["lignes.{$index}.id_article"=>'Article inexistant ou inactif.']);
                $calculation = DB::selectOne('SELECT (CAST(? AS NUMERIC(15,2)) * CAST(? AS NUMERIC(15,2))) AS exact_amount, ROUND(CAST(? AS NUMERIC(15,2)) * CAST(? AS NUMERIC(15,2)), 2)::NUMERIC(15,2) AS rounded_amount, CASE WHEN (CAST(? AS NUMERIC(15,2)) * CAST(? AS NUMERIC(15,2))) = ROUND(CAST(? AS NUMERIC(15,2)) * CAST(? AS NUMERIC(15,2)), 2) THEN 1 ELSE 0 END AS fits_schema',[$quantity->toDatabase(),$price->toDatabase(),$quantity->toDatabase(),$price->toDatabase(),$quantity->toDatabase(),$price->toDatabase(),$quantity->toDatabase(),$price->toDatabase()]);
                if ((int)$calculation->fits_schema !== 1) throw ValidationException::withMessages(["lignes.{$index}.prix_unitaire"=>'Le produit quantité × prix comporte plus de deux décimales et ne peut pas être stocké conformément au MPD.']);
                $amount = $calculation->rounded_amount;
                DB::table('LIGNE_COMMANDE')->insert([
                    'designation'=>$line['designation'] ?? $article->designation,'type_element'=>$article->type_gestion,
                    'quantite'=>$quantity->toDatabase(),'prix_unitaire'=>$price->toDatabase(),'montant_ligne'=>(string)$amount,
                    'id_article'=>$articleId,'id_commande'=>$id,
                ]);
            }
            $this->audit->record('ORDER_CREATED','COMMANDE',$id,$actorId,$ip,null,[],['reference_commande'=>$reference,'nombre_lignes'=>count($input['lignes'])]);
            return $id;
        },3);
    }
}
