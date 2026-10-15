<?php 
namespace app\model;

use support\Model;

class DownloadCate extends Model {

    protected $table = 'download_cate';
    protected $primaryKey = 'id';
    protected $guarded = [];

    public $timestamps = false;

}
