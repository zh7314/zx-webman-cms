<?php 
namespace app\model;

use support\Model;

class AdminPermission extends Model {

    protected $table = 'admin_permission';
    protected $primaryKey = 'id';
    protected $guarded = [];

    public $timestamps = false;

}
