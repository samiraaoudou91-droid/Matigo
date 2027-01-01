<?php
namespace App\Modules\Procurement\Infrastructure\Persistence;
use Illuminate\Database\Eloquent\Model;
class FournisseurModel extends Model { protected $table='FOURNISSEUR'; protected $primaryKey='id_fournisseur'; public $timestamps=false; protected $guarded = ['*']; }
