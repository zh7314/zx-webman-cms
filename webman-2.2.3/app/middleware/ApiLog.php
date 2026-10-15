<?php

namespace app\middleware;

use app\model\RequestLog;
use Webman\Http\Request;
use Webman\Http\Response;
use Webman\MiddlewareInterface;

//请求日志
class ApiLog implements MiddlewareInterface
{
    public function process(Request $request, callable $next): Response
    {
        $log = new RequestLog();
        $log->method = $request->method();
        $log->ip = $request->getRealIp();
        $log->url = $request->path();
        $log->params = json_encode($request->all(), JSON_UNESCAPED_UNICODE);
        $header_array = array_intersect_key($request->header(), array_flip(['referer', 'authorization', 'x-real-ip', 'x-forwarded-for']));

        $log->header = json_encode($header_array, JSON_UNESCAPED_UNICODE);
        $log->save();

        $response = $next($request);

        // webman 2.x 已不再调用中间件的 terminate 方法，
        // 因此在 process 中拿到响应后直接回写日志（等价于旧版本的 terminate 逻辑）。
        // 注意：workerman 5 起 Response 的取内容方法由 getContent() 变为 rawBody()。
        $status_code = $response->getStatusCode();
        $data = $response->rawBody();

        if ($status_code == 200) {
            //开启debug的时候
            // webman 2.x 框架不再提供 env() 助手，统一使用 getenv() 读取环境变量
            if (getenv('DEBUG') !== 'need_debug') {
                if (!empty($data) && is_array($data)) {
                    if (isset($data['data'])) {
                        unset($data['data']);
                    }
                } elseif (!empty($data) && is_json($data)) {
                    $data = json_decode($data, true);

                    if (isset($data['data'])) {
                        unset($data['data']);
                    }
                }
            }
        }

        $data = is_array($data) ? json_encode($data, JSON_UNESCAPED_UNICODE) : $data;
        RequestLog::where('id', $log->id)->update(['data' => $data, 'return_at' => date('Y-m-d H:i:s')]);

        return $response;
    }
}
