<?php
namespace App\Modules\IdentityAccess\Infrastructure\Persistence;
use Illuminate\Database\Eloquent\Model;
class RoleModel extends Model { protected $table='ROLE'; protected $primaryKey='id_role'; public $timestamps=false; protected $guarded = ['*']; }
