<?php 
namespace app\model;

use support\Model;

class Platform extends Model {

    protected $table = 'platform';
    protected $primaryKey = 'id';
    protected $guarded = [];

    public $timestamps = false;

}
