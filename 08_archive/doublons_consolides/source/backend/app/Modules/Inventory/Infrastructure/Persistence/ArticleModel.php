<?php
namespace App\Modules\Inventory\Infrastructure\Persistence;
use Illuminate\Database\Eloquent\Model;
class ArticleModel extends Model { protected $table='ARTICLE'; protected $primaryKey='id_article'; public $timestamps=false; protected $guarded = ['*']; }
