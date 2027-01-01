<?php
namespace App\Modules\Inventory\Infrastructure\Persistence;
use Illuminate\Database\Eloquent\Model;
class MouvementStockModel extends Model { protected $table='MOUVEMENT_STOCK'; protected $primaryKey='id_mouvement_stock'; public $timestamps=false; protected $guarded = ['*']; }
