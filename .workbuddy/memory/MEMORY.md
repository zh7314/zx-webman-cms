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
- Docker 基础镜像 php:8.3-cli-alpine 未缓存；Docker Desktop 走系统代理 127.0.0.1:10808，代理未开时拉镜像会失败。

## 注意
- `zx/php-tools` 在 packagist 无 dist 包，只能从 gitee 克隆 → 任何干净环境（含 Docker）都需要能访问 gitee 且安装 git。
