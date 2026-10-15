<?php

namespace app\controller\Admin;

use support\annotation\Middleware;
use support\annotation\route\RouteGroup;
use support\annotation\route\Post;
use app\middleware\AdminCheck;
use app\middleware\AdminLog;
use app\middleware\CrossDomain;
use support\Request;
use app\service\Admin\MessageService;
use Throwable;
use app\util\ResponseTrait;
use support\Db;


#[RouteGroup('/api/admin/message')]
#[Middleware(CrossDomain::class, AdminCheck::class, AdminLog::class)]
class MessageController
{

    use ResponseTrait;

    #[Post('/getList')]
    public function getList(Request $request)
    {
        try {
            $where = [];
            $page = parameterCheck($request->input('page'), 'int', 0);
            $pageSize = parameterCheck($request->input('pageSize'), 'int', 0);

            $where['content'] = parameterCheck($request->input('content'), 'string', '');
            $where['email'] = parameterCheck($request->input('email'), 'string', '');
            $where['ip'] = parameterCheck($request->input('ip'), 'string', '');
            $where['is_sent'] = parameterCheck($request->input('is_sent'), 'int', 0);
            $where['mobile'] = parameterCheck($request->input('mobile'), 'string', '');
            $where['pics'] = parameterCheck($request->input('pics'), 'string', '');
            $where['real_name'] = parameterCheck($request->input('real_name'), 'string', '');
            $where['remark'] = parameterCheck($request->input('remark'), 'string', '');
            $where['status'] = parameterCheck($request->input('status'), 'int', 0);
            $where['title'] = parameterCheck($request->input('title'), 'string', '');
            $where['type'] = parameterCheck($request->input('type'), 'int', 0);

            $data = MessageService::getList($where, $page, $pageSize);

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

            $where['content'] = parameterCheck($request->input('content'), 'string', '');
            $where['email'] = parameterCheck($request->input('email'), 'string', '');
            $where['ip'] = parameterCheck($request->input('ip'), 'string', '');
            $where['is_sent'] = parameterCheck($request->input('is_sent'), 'int', 0);
            $where['mobile'] = parameterCheck($request->input('mobile'), 'string', '');
            $where['pics'] = parameterCheck($request->input('pics'), 'string', '');
            $where['real_name'] = parameterCheck($request->input('real_name'), 'string', '');
            $where['remark'] = parameterCheck($request->input('remark'), 'string', '');
            $where['status'] = parameterCheck($request->input('status'), 'int', 0);
            $where['title'] = parameterCheck($request->input('title'), 'string', '');
            $where['type'] = parameterCheck($request->input('type'), 'int', 0);


            $data = MessageService::getAll($where);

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

            $data = MessageService::getOne($where['id']);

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
            $where['content'] = parameterCheck($request->input('content'), 'string', '');
            $where['email'] = parameterCheck($request->input('email'), 'string', '');
            $where['ip'] = parameterCheck($request->input('ip'), 'string', '');
            $where['is_sent'] = parameterCheck($request->input('is_sent'), 'int', 10);
            $where['mobile'] = parameterCheck($request->input('mobile'), 'string', '');
            $where['pics'] = parameterCheck($request->input('pics'), 'string', '');
            $where['real_name'] = parameterCheck($request->input('real_name'), 'string', '');
            $where['remark'] = parameterCheck($request->input('remark'), 'string', '');
            $where['status'] = parameterCheck($request->input('status'), 'int', 10);
            $where['title'] = parameterCheck($request->input('title'), 'string', '');
            $where['type'] = parameterCheck($request->input('type'), 'int', 0);

            $data = MessageService::add($where);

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
            $where['content'] = parameterCheck($request->input('content'), 'string', '');
            $where['email'] = parameterCheck($request->input('email'), 'string', '');
            $where['ip'] = parameterCheck($request->input('ip'), 'string', '');
            $where['is_sent'] = parameterCheck($request->input('is_sent'), 'int', 10);
            $where['mobile'] = parameterCheck($request->input('mobile'), 'string', '');
            $where['pics'] = parameterCheck($request->input('pics'), 'string', '');
            $where['real_name'] = parameterCheck($request->input('real_name'), 'string', '');
            $where['remark'] = parameterCheck($request->input('remark'), 'string', '');
            $where['status'] = parameterCheck($request->input('status'), 'int', 10);
            $where['title'] = parameterCheck($request->input('title'), 'string', '');
            $where['type'] = parameterCheck($request->input('type'), 'int', 0);

            $data = MessageService::save($where);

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
            $data = MessageService::delete($where['id']);

            Db::commit();
            return $this->success($data);
        } catch (Throwable $e) {
            Db::rollBack();
            return $this->fail($e);
        }
    }

}
