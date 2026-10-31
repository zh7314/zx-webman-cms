<?php

namespace app\controller\Admin;

use app\middleware\AdminCheck;
use app\middleware\AdminLog;
use app\middleware\CrossDomain;
use app\service\Admin\MonitorService;
use app\util\ResponseTrait;
use support\annotation\Middleware;
use support\annotation\route\Post;
use support\annotation\route\RouteGroup;
use support\Request;
use Throwable;

#[RouteGroup('/api/admin/monitor')]
#[Middleware(CrossDomain::class, AdminCheck::class, AdminLog::class)]
class MonitorController
{

    use ResponseTrait;

    #[Post('/overview')]
    public function overview(Request $request)
    {
        try {
            return $this->success(MonitorService::overview());
        } catch (Throwable $e) {
            return $this->fail($e);
        }
    }

    #[Post('/tableStatus')]
    public function tableStatus(Request $request)
    {
        try {
            $limit = parameterCheck($request->input('limit'), 'int', 12);

            return $this->success(MonitorService::tableStatus($limit));
        } catch (Throwable $e) {
            return $this->fail($e);
        }
    }

    #[Post('/slowList')]
    public function slowList(Request $request)
    {
        try {
            $where = [];
            $page = parameterCheck($request->input('page'), 'int', 0);
            $pageSize = parameterCheck($request->input('pageSize'), 'int', 0);

            $where['keyword'] = parameterCheck($request->input('keyword'), 'string', '');
            $where['method'] = parameterCheck($request->input('method'), 'string', '');
            $where['min_ms'] = parameterCheck($request->input('min_ms'), 'int', 0);
            $where['start_time'] = parameterCheck($request->input('start_time'), 'string', '');
            $where['end_time'] = parameterCheck($request->input('end_time'), 'string', '');

            return $this->success(MonitorService::slowList($where, $page, $pageSize));
        } catch (Throwable $e) {
            return $this->fail($e);
        }
    }

    #[Post('/cleanSlow')]
    public function cleanSlow(Request $request)
    {
        try {
            $days = parameterCheck($request->input('days'), 'int', 7);
            $deleted = MonitorService::cleanSlow($days);

            return $this->success(['deleted' => $deleted], '清理完成');
        } catch (Throwable $e) {
            return $this->fail($e);
        }
    }
}
