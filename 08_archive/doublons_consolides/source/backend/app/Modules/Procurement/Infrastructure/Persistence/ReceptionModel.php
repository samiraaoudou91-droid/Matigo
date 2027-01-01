<?php
namespace App\Modules\Procurement\Infrastructure\Persistence;
use Illuminate\Database\Eloquent\Model;
class ReceptionModel extends Model { protected $table='RECEPTION'; protected $primaryKey='id_reception'; public $timestamps=false; protected $guarded = ['*']; }
