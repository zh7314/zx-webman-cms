<?php

namespace app\controller\Web;

use app\middleware\ApiLog;
use app\middleware\CrossDomain;
use app\service\Web\MessageService;
use app\util\ResponseTrait;
use support\annotation\Middleware;
use support\annotation\route\Post;
use support\annotation\route\RouteGroup;
use support\Db;
use support\Request;
use Throwable;

#[RouteGroup('/message')]
#[Middleware(CrossDomain::class, ApiLog::class)]
class MessageController
{
    use ResponseTrait;

    #[Post('/feedback')]
    public function feedback(Request $request)
    {
        Db::beginTransaction();
        try {
            $where = [];
            $data = [];

            $data['real_name'] = parameterCheck($request->input('real_name'), 'string', '');
            $data['mobile'] = parameterCheck($request->input('mobile'), 'string', '');
            $data['email'] = parameterCheck($request->input('email'), 'string', '');
            $data['title'] = parameterCheck($request->input('title'), 'string', '');
            $data['content'] = parameterCheck($request->input('content'), 'string', '');
            $data['pics'] = parameterCheck($request->input('pics'), 'array', []);

            $data['ip'] = $request->getRealIp();

            $res = MessageService::saveData($where, $data);

            Db::commit();
            return $this->success($res, '反馈成功！');
        } catch (Throwable $e) {
            Db::rollBack();
            return $this->fail($e);
        }
    }
}
