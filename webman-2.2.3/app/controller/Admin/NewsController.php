<?php

namespace app\controller\Admin;

use support\annotation\Middleware;
use support\annotation\route\RouteGroup;
use support\annotation\route\Post;
use app\middleware\AdminCheck;
use app\middleware\AdminLog;
use app\middleware\CrossDomain;
use support\Request;
use app\service\Admin\NewsService;
use Throwable;
use app\util\ResponseTrait;
use support\Db;


#[RouteGroup('/api/admin/news')]
#[Middleware(CrossDomain::class, AdminCheck::class, AdminLog::class)]
class NewsController
{

    use ResponseTrait;

    #[Post('/getList')]
    public function getList(Request $request)
    {
        try {
            $where = [];
            $page = parameterCheck($request->input('page'), 'int', 0);
            $pageSize = parameterCheck($request->input('pageSize'), 'int', 0);

            $where['count'] = parameterCheck($request->input('count'), 'int', 0);
            $where['end_time'] = parameterCheck($request->input('end_time'), 'string', '');
            $where['is_show'] = parameterCheck($request->input('is_show'), 'int', 0);
            $where['lang'] = parameterCheck($request->input('lang'), 'string', '');
            $where['news_cate_id'] = parameterCheck($request->input('news_cate_id'), 'float', 0);
            $where['pic'] = parameterCheck($request->input('pic'), 'string', '');
            $where['pics'] = parameterCheck($request->input('pics'), 'string', '');
            $where['platform'] = parameterCheck($request->input('platform'), 'string', '');
            $where['seo_description'] = parameterCheck($request->input('seo_description'), 'string', '');
            $where['seo_keyword'] = parameterCheck($request->input('seo_keyword'), 'string', '');
            $where['seo_title'] = parameterCheck($request->input('seo_title'), 'string', '');
            $where['short_title'] = parameterCheck($request->input('short_title'), 'string', '');
            $where['sort'] = parameterCheck($request->input('sort'), 'int', 0);
            $where['start_time'] = parameterCheck($request->input('start_time'), 'string', '');
            $where['title'] = parameterCheck($request->input('title'), 'string', '');

            $data = NewsService::getList($where, $page, $pageSize);

            return $this->success($data);
        } catch (Throwable $e) {
            return $this->fail($e);
        }
    }

    #[Post('/getAll')]
    public function getAll(Request $request)
    {
        try {
            $where = [];

            $where['count'] = parameterCheck($request->input('count'), 'int', 0);
            $where['end_time'] = parameterCheck($request->input('end_time'), 'string', '');
            $where['is_show'] = parameterCheck($request->input('is_show'), 'int', 0);
            $where['lang'] = parameterCheck($request->input('lang'), 'string', '');
            $where['news_cate_id'] = parameterCheck($request->input('news_cate_id'), 'float', 0);
            $where['pic'] = parameterCheck($request->input('pic'), 'string', '');
            $where['pics'] = parameterCheck($request->input('pics'), 'string', '');
            $where['platform'] = parameterCheck($request->input('platform'), 'string', '');
            $where['seo_description'] = parameterCheck($request->input('seo_description'), 'string', '');
            $where['seo_keyword'] = parameterCheck($request->input('seo_keyword'), 'string', '');
            $where['seo_title'] = parameterCheck($request->input('seo_title'), 'string', '');
            $where['short_title'] = parameterCheck($request->input('short_title'), 'string', '');
            $where['sort'] = parameterCheck($request->input('sort'), 'int', 0);
            $where['start_time'] = parameterCheck($request->input('start_time'), 'string', '');
            $where['title'] = parameterCheck($request->input('title'), 'string', '');


            $data = NewsService::getAll($where);

            return $this->success($data);
        } catch (Throwable $e) {
            return $this->fail($e);
        }
    }

    #[Post('/getOne')]
    public function getOne(Request $request)
    {
        try {
            $where = [];

            $where['id'] = parameterCheck($request->input('id'), 'int', 0);

            $data = NewsService::getOne($where['id']);

            return $this->success($data);
        } catch (Throwable $e) {
            return $this->fail($e);
        }
    }

    #[Post('/add')]
    public function add(Request $request)
    {

        Db::beginTransaction();
        try {
            $where = [];
            $where['admin_id'] = parameterCheck($request->input('admin_id'), 'int', 0);
            $where['content'] = parameterCheck($request->input('content'), 'string', '');
            $where['count'] = parameterCheck($request->input('count'), 'int', 0);
            $where['end_time'] = parameterCheck($request->input('end_time'), 'string', '');
            $where['is_show'] = parameterCheck($request->input('is_show'), 'int', 0);
            $where['lang'] = parameterCheck($request->input('lang'), 'string', '');
            $where['news_cate_id'] = parameterCheck($request->input('news_cate_id'), 'float', 0);
            $where['pic'] = parameterCheck($request->input('pic'), 'string', '');
            $where['pics'] = parameterCheck($request->input('pics'), 'string', '');
            $where['platform'] = parameterCheck($request->input('platform'), 'string', '');
            $where['seo_description'] = parameterCheck($request->input('seo_description'), 'string', '');
            $where['seo_keyword'] = parameterCheck($request->input('seo_keyword'), 'string', '');
            $where['seo_title'] = parameterCheck($request->input('seo_title'), 'string', '');
            $where['short_title'] = parameterCheck($request->input('short_title'), 'string', '');
            $where['sort'] = parameterCheck($request->input('sort'), 'int', 0);
            $where['start_time'] = parameterCheck($request->input('start_time'), 'string', '');
            $where['title'] = parameterCheck($request->input('title'), 'string', '');

            $data = NewsService::add($where);

            Db::commit();
            return $this->success($data);
        } catch (Throwable $e) {
            Db::rollBack();
            return $this->fail($e);
        }
    }

    #[Post('/save')]
    public function save(Request $request)
    {

        Db::beginTransaction();
        try {
            $where = [];
            $where['id'] = parameterCheck($request->input('id'), 'int', 0);
            $where['admin_id'] = parameterCheck($request->input('admin_id'), 'int', 0);
            $where['content'] = parameterCheck($request->input('content'), 'string', '');
            $where['count'] = parameterCheck($request->input('count'), 'int', 0);
            $where['end_time'] = parameterCheck($request->input('end_time'), 'string', '');
            $where['is_show'] = parameterCheck($request->input('is_show'), 'int', 0);
            $where['lang'] = parameterCheck($request->input('lang'), 'string', '');
            $where['news_cate_id'] = parameterCheck($request->input('news_cate_id'), 'float', 0);
            $where['pic'] = parameterCheck($request->input('pic'), 'string', '');
            $where['pics'] = parameterCheck($request->input('pics'), 'string', '');
            $where['platform'] = parameterCheck($request->input('platform'), 'string', '');
            $where['seo_description'] = parameterCheck($request->input('seo_description'), 'string', '');
            $where['seo_keyword'] = parameterCheck($request->input('seo_keyword'), 'string', '');
            $where['seo_title'] = parameterCheck($request->input('seo_title'), 'string', '');
            $where['short_title'] = parameterCheck($request->input('short_title'), 'string', '');
            $where['sort'] = parameterCheck($request->input('sort'), 'int', 0);
            $where['start_time'] = parameterCheck($request->input('start_time'), 'string', '');
            $where['title'] = parameterCheck($request->input('title'), 'string', '');

            $data = NewsService::save($where);

            Db::commit();
            return $this->success($data);
        } catch (Throwable $e) {
            Db::rollBack();
            return $this->fail($e);
        }
    }

    #[Post('/delete')]
    public function delete(Request $request)
    {

        Db::beginTransaction();
        try {
            $where = [];
            $where['id'] = parameterCheck($request->input('id'), 'int', 0);
            $data = NewsService::delete($where['id']);

            Db::commit();
            return $this->success($data);
        } catch (Throwable $e) {
            Db::rollBack();
            return $this->fail($e);
        }
    }

}
