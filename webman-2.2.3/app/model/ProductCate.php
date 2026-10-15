<?php 
namespace app\model;

use support\Model;

class ProductCate extends Model {

    protected $table = 'product_cate';
    protected $primaryKey = 'id';
    protected $guarded = [];

    public $timestamps = false;

}
