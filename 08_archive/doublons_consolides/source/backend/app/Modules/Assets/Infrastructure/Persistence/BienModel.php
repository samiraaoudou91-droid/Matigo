<?php
namespace App\Modules\Assets\Infrastructure\Persistence;
use Illuminate\Database\Eloquent\Model;
class BienModel extends Model { protected $table='BIEN'; protected $primaryKey='id_bien'; public $timestamps=false; protected $guarded = ['*']; }
