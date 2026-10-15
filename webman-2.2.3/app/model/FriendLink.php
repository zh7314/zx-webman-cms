<?php 
namespace app\model;

use support\Model;

class FriendLink extends Model {

    protected $table = 'friend_link';
    protected $primaryKey = 'id';
    protected $guarded = [];

    public $timestamps = false;

}
