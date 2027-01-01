<?php
namespace App\Modules\Inventory\Infrastructure\Persistence;
use Illuminate\Database\Eloquent\Model;
class CategorieModel extends Model { protected $table='CATEGORIE'; protected $primaryKey='id_categorie'; public $timestamps=false; protected $guarded = ['*']; }
