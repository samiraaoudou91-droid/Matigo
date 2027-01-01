<?php
namespace App\Modules\Requests\Infrastructure\Persistence;
use Illuminate\Database\Eloquent\Model;
class DemandeModel extends Model { protected $table='DEMANDE'; protected $primaryKey='id_demande'; public $timestamps=false; protected $guarded = ['*']; }
