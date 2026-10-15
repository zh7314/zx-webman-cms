<?php 
namespace app\model;

use support\Model;

class VideoCate extends Model {

    protected $table = 'video_cate';
    protected $primaryKey = 'id';
    protected $guarded = [];

    public $timestamps = false;

}
