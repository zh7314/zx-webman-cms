<?php

namespace app\controller\Admin;

use support\annotation\Middleware;
use support\annotation\route\RouteGroup;
use support\annotation\route\Post;
use app\middleware\AdminCheck;
use app\middleware\AdminLog;
use app\middleware\CrossDomain;
use support\Request;
use app\service\Admin\RequestLogService;
use Throwable;
use app\util\ResponseTrait;
use support\Db;


#[RouteGroup('/api/admin/requestLog')]
#[Middleware(CrossDomain::class, AdminCheck::class, AdminLog::class)]
class RequestLogController
{

    use ResponseTrait;

    #[Post('/getList')]
    public function getList(Request $request)
    {
        try {
            $where = [];
            $page = parameterCheck($request->input('page'), 'int', 0);
            $pageSize = parameterCheck($request->input('pageSize'), 'int', 0);

            $where['method'] = parameterCheck($request->input('method'), 'string', '');
            $where['ip'] = parameterCheck($request->input('ip'), 'string', '');
            $where['url'] = parameterCheck($request->input('url'), 'string', '');
            $where['params'] = parameterCheck($request->input('params'), 'string', '');
            $where['header'] = parameterCheck($request->input('header'), 'string', '');
            $where['data'] = parameterCheck($request->input('data'), 'string', '');
            $where['return_at'] = parameterCheck($request->input('return_at'), 'string', '');
            $where['time'] = parameterCheck($request->input('time'), 'array', []);

            $data = RequestLogService::getList($where, $page, $pageSize);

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

            $where['method'] = parameterCheck($request->input('method'), 'string', '');
            $where['ip'] = parameterCheck($request->input('ip'), 'string', '');
            $where['url'] = parameterCheck($request->input('url'), 'string', '');
            $where['params'] = parameterCheck($request->input('params'), 'string', '');
            $where['header'] = parameterCheck($request->input('header'), 'string', '');
            $where['data'] = parameterCheck($request->input('data'), 'string', '');
            $where['return_at'] = parameterCheck($request->input('return_at'), 'string', '');


            $data = RequestLogService::getAll($where);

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

            $data = RequestLogService::getOne($where['id']);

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
            $where['method'] = parameterCheck($request->input('method'), 'string', '');
            $where['ip'] = parameterCheck($request->input('ip'), 'string', '');
            $where['url'] = parameterCheck($request->input('url'), 'string', '');
            $where['params'] = parameterCheck($request->input('params'), 'string', '');
            $where['header'] = parameterCheck($request->input('header'), 'string', '');
            $where['data'] = parameterCheck($request->input('data'), 'string', '');
            $where['return_at'] = parameterCheck($request->input('return_at'), 'string', '');

            $data = RequestLogService::add($where);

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
            $where['method'] = parameterCheck($request->input('method'), 'string', '');
            $where['ip'] = parameterCheck($request->input('ip'), 'string', '');
            $where['url'] = parameterCheck($request->input('url'), 'string', '');
            $where['params'] = parameterCheck($request->input('params'), 'string', '');
            $where['header'] = parameterCheck($request->input('header'), 'string', '');
            $where['data'] = parameterCheck($request->input('data'), 'string', '');
            $where['return_at'] = parameterCheck($request->input('return_at'), 'string', '');

            $data = RequestLogService::save($where);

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
            $data = RequestLogService::delete($where['id']);

            Db::commit();
            return $this->success($data);
        } catch (Throwable $e) {
            Db::rollBack();
            return $this->fail($e);
        }
    }

}
