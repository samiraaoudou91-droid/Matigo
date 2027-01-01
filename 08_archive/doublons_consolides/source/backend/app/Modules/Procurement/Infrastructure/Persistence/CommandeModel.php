<?php
namespace App\Modules\Procurement\Infrastructure\Persistence;
use Illuminate\Database\Eloquent\Model;
class CommandeModel extends Model { protected $table='COMMANDE'; protected $primaryKey='id_commande'; public $timestamps=false; protected $guarded = ['*']; }
