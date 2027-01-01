<?php
namespace App\Modules\IdentityAccess\Infrastructure\Persistence;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
class UserModel extends Authenticatable
{
    use HasApiTokens;
    protected $table='UTILISATEUR'; protected $primaryKey='id_user'; public $timestamps=false;
    protected $fillable=[]; protected $hidden=['mot_de_passe'];
    protected $casts=['date_creation'=>'datetime'];
    public function getAuthPasswordName(): string { return 'mot_de_passe'; }
    public function getAuthPassword(): string { return (string)$this->mot_de_passe; }
    public function getEmailForPasswordReset(): string { return (string)$this->email; }
    public function role(){ return $this->belongsTo(RoleModel::class,'id_role','id_role'); }
}
