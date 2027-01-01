<?php
namespace App\Modules\Requests\Infrastructure\Persistence;
use Illuminate\Database\Eloquent\Model;
class LigneDemandeModel extends Model { protected $table='LIGNE_DEMANDE'; protected $primaryKey='id_ligne_demande'; public $timestamps=false; protected $guarded = ['*']; }
