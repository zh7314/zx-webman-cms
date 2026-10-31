<?php
/**
 * This file is part of webman.
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the MIT-LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @author    walkor<walkor@workerman.net>
 * @copyright walkor<walkor@workerman.net>
 * @link      http://www.workerman.net/
 * @license   http://www.opensource.org/licenses/mit-license.php MIT License
 */

use app\controller\Web\IndexController;
use app\controller\Web\TestController;
use app\middleware\ApiLog;
use app\middleware\CrossDomain;
use app\util\GlobalCode;
use support\Request;
use Webman\Route;

/*
 * webman 2.2 起，控制器上的路由推荐使用注解定义：
 *   #[RouteGroup('/api/admin/xxx')] + #[Post('/getList')] + #[Middleware(...)]
 * 详见 app/controller 目录。本文件只保留全局性配置。
 */

// 关闭默认路由（与旧版本 Route::disableDefaultRoute() 行为一致）
Route::disableDefaultRoute();

// 请求了不存在的 url
Route::fallback(function (Request $request) {
    $response = strtoupper($request->method()) === 'OPTIONS'
        ? response('', 204)
        : returnJson([
            GlobalCode::CODE => GlobalCode::NOT_FOUND,
            GlobalCode::MSG => '404 not found',
            GlobalCode::DATA => null,
        ]);
    $response->withHeaders([
        'Access-Control-Allow-Credentials' => 'true',
        'Access-Control-Allow-Origin' => "*",
        'Access-Control-Allow-Methods' => '*',
        'Access-Control-Allow-Headers' => '*',
    ]);
    return $response;
});

// 首页
Route::get('/', function (Request $request) {
    return view('index/view');
});

// 前台开放接口的根路径挂载（与 laravel 版一致），控制器注解里的 /open/* 路径继续保留，兼容旧调用方
$openMiddleware = [CrossDomain::class, ApiLog::class];
Route::get('/test', [TestController::class, 'index'])->middleware($openMiddleware);
Route::post('/uploadPic', [IndexController::class, 'uploadPic'])->middleware($openMiddleware);
Route::post('/uploadFile', [IndexController::class, 'uploadFile'])->middleware($openMiddleware);
Route::post('/messageUploadPic', [IndexController::class, 'messageUploadPic'])->middleware($openMiddleware);
