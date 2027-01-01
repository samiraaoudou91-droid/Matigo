<?php
namespace App\Modules\Assets\Infrastructure\Persistence;
use Illuminate\Database\Eloquent\Model;
class AffectationModel extends Model { protected $table='AFFECTATION'; protected $primaryKey='id_affectation'; public $timestamps=false; protected $guarded = ['*']; }
