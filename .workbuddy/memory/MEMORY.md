# zx-webman-cms 项目长期记忆

## 项目构成
- `webman/`：旧版后端（webman-framework **1.5.8**，PHP >= 8.0，illuminate ^9.52）。
- `webman-2.2.3/`：**迁移后的新版后端**（webman 2.2.3 骨架 / webman-framework 2.2.4）。
- `scui/`：前端（SCUI 1.6.9），后端接口前缀 `/api/admin`，鉴权头 `X-Token`。
- 默认账号 `admin/admin`（密码两次 md5 + salt）。

## 新版工程约定（webman 2.2）
- 路由写注解，不写 `config/route.php`：`#[RouteGroup('/api/admin/xxx')]` + `#[Post('/getList')]` + `#[Middleware(...)]`；
  `config/route.php` 只保留 `Route::disableDefaultRoute()`、`Route::fallback()`、首页。
- 注解中间件顺序规则：方法级 `#[Middleware(a,b,c)]` 按书写顺序执行；类级在方法级之前执行。
  `Admin\IndexController` 因同控制器内有两套中间件，全部用方法级注解。
- 模型继承 `support\Model`；DB 访问用 `support\Db`；不再往 `config/bootstrap.php` 加 `LaravelDb`。
- 配置读环境变量一律用 `getenv()`（框架已不提供 `env()`）。
- 中间件没有 `terminate()` 生命周期，后置逻辑写在 `process()` 里 `$next()` 之后。
- 取响应体用 `$response->rawBody()`。
- 监听端口 8787，`config/process.php` 的 `webman` 进程项。

## 环境
- 本机 PHP 8.5.6（D:\phpstudy_pro）、Composer 2.10.1、Docker 29.5.3 / Compose v5.1.4。
- 本机 MySQL 在 3306，库名 `web`（数据齐全），避免与容器端口冲突。
- Docker 镜像源：`docker.1ms.run` 可用且快（`docker.1ms.run/library/<name>:<tag>`）；docker.io 直连与 1panel 常超时/403。
- Docker 基础镜像：`php:8.4-cli-alpine3.20` 标签在可用源取不到，webman-2.2.3/.env 已用 `PHP_IMAGE=php:8.4-cli-alpine3.22` 覆盖（本地已缓存）。

## 运行状态（2026-10-16）
- Docker 编排已跑通：cms-webman(8787)/cms-mysql(33060)/cms-redis(63790)，SQL 备份首次启动自动导入（24 表）。
- webman-2.2.3 的 vendor 由宿主机 composer install 预生成（实测 PATH 为 PHP 8.4.21 / Composer 2.9.7），容器 entrypoint 检测到后跳过安装。
- scui 本地开发：`.env.development` 指向 `http://127.0.0.1:8787` 且 `VUE_APP_PROXY=true`（vite 代理 `/api` 规避跨域预检）；dev server 9000，可用 `scui/start-dev.bat` 在独立窗口常驻启动。登录接口参数为 `username`/`password`（admin/admin 可登录）。
- **Redis 客户端用 predis**：运行镜像无 ext-redis（容器内 pecl 编译超时），已 `composer require predis/predis` 且 config/redis.php 顶层 `'client' => getenv('REDIS_CLIENT') ?: 'predis'`。`support\Redis` 静态调用（setEx/get/del）。
- 登录图形验证码已实现：答案存 Redis（`app/util/Captcha.php`，前缀 `admin_captcha:`，TTL 300s，一次性），getCaptcha 只下发随机 key，LoginService 校验 code+captchaKey。

## 注意
- `zx/php-tools` 在 packagist 无 dist 包，只能从 gitee 克隆 → 任何干净环境（含 Docker）都需要能访问 gitee 且安装 git。
