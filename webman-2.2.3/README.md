# CMS · 企业官网通用 PHP 后台管理系统（webman 2.2.3）

当前目录是原 `webman/`（webman-framework **1.5.8**）业务逻辑迁移到 **webman 2.2.3**（webman-framework **2.2.4**）后的新工程，
写法以官方 webman 2.2 骨架为准。

- 后端框架：[webman](https://github.com/walkor/webman) 2.2.3 / webman-framework 2.2.4
- 运行环境：PHP >= 8.4（`composer.lock` 中 `symfony/* v8.1` 要求 `php >= 8.4.1`；骨架自身仅需 8.1）
- 数据库：MySQL 8.0（`doc/sql_bak/web-2023-07-29.sql`）
- 缓存/会话：文件会话（`config/session.php`）+ Redis（`webman/redis`）
- 前端：同级目录 `../scui`（SCUI 1.6.9）
- 默认账号：`admin` / `admin`

---

## 1. 目录结构

```
webman-2.2.3/
├── app/
│   ├── controller/
│   │   ├── Admin/          # 后台接口（注解路由 + 注解中间件）
│   │   ├── Open/           # 第三方开放接口（占位）
│   │   └── Web/            # 前台接口（/open）
│   ├── middleware/         # CrossDomain / AdminCheck / AdminLog / ApiLog / StaticFile / UserCheck
│   ├── model/              # Eloquent 模型（继承 support\Model）
│   ├── process/            # Http 进程 + 文件监控进程
│   ├── service/Admin/      # 业务服务层
│   ├── util/               # GlobalCode / GlobalMsg / Http / RedisCode / ResponseTrait
│   ├── view/index/         # 首页视图
│   └── functions.php       # 全局助手函数
├── config/                 # 全部配置（含 database.php / redis.php，由插件生成后改造）
├── doc/sql_bak/            # 数据库备份
├── docker/                 # php.ini、entrypoint.sh
├── public/                 # 静态资源与上传目录（upload/）
├── support/                # Request / Response / bootstrap / Setup
├── tests/smoke_test.py     # 端到端接口冒烟测试（零依赖，47 项断言）
├── Dockerfile
├── docker-compose.yml
├── start.php               # Linux/macOS 入口
└── windows.php             # Windows 入口
```

---

## 2. 快速开始

### 2.1 Docker（推荐）

```bash
cd webman-2.2.3

# 可选：自定义端口与数据库口令
cp .env.example .env

docker compose up -d --build
docker compose logs -f webman
```

启动后：

| 服务 | 地址 |
| --- | --- |
| 应用 | http://localhost:8787 |
| 接口 | http://localhost:8787/api/admin/... |
| MySQL | 127.0.0.1:33060（root/root，库名 `web`） |
| Redis | 127.0.0.1:63790 |

- MySQL **首次**初始化时会自动导入 `doc/sql_bak/web-2023-07-29.sql`。
- `vendor/` 直接复用宿主机已安装的依赖（`./:/app` 挂载带进去），容器首启**不需要联网**。
  全新克隆、宿主机还没有 `vendor/` 时，entrypoint 会自动执行 `composer install` 兜底。
- 想重置数据：`docker compose down -v`（会删除数据库数据卷）。

#### Docker 常见问题

| 现象 | 原因与处理 |
| --- | --- |
| 拉 `php:8.3-cli-alpine` 一直卡在 `Pulling fs layer` | 该浮动 tag 在部分网络下取不到 manifest/层。已默认固定为 `php:8.4-cli-alpine3.20`；卡住时先重试，多数情况重试即可 |
| 容器报 `Your lock file does not contain a compatible set of packages` | 基础镜像 PHP 版本低于 lock 要求。本工程 lock 是按 PHP 8.5 解析的，`symfony/* v8.1` 要求 **>= 8.4.1**，必须用 PHP 8.4+ 镜像 |
| 容器报 `could not read Username for 'https://gitee.com'` | `zx/php-tools` 只有 gitee 源，容器直连会被鉴权拦截。复用宿主机 `vendor/` 即可规避；若必须容器内安装，给容器配代理 |
| 构建时 `apk add` 慢 | 已把 apk 源换成阿里云镜像，国内直连可用，不需要代理 |
| `33060` 端口被占用 | 用 `MYSQL_PORT=33061 docker compose up -d` 换端口；同理 `APP_PORT` / `REDIS_PORT` 均可覆盖 |

### 2.2 本机运行

```bash
cd webman-2.2.3
composer install

# 按需修改 config/database.php，或用环境变量覆盖
# DB_HOST / DB_PORT / DB_DATABASE / DB_USERNAME / DB_PASSWORD

# Linux / macOS
php start.php start

# Windows
php windows.php        # 或双击 windows.bat
```

> Windows 下必须使用 `php windows.php`，`php start.php start` 会提示切换。

---

## 3. 路由：webman 2.2 注解路由

webman 2.2 起支持在控制器上直接用 PHP 注解声明路由，本工程已全部改为该写法，
`config/route.php` 只保留全局项（关闭默认路由、404 兜底、首页）。

`config/route.php`

```php
Route::disableDefaultRoute();      // 与旧版本行为一致，关闭 /{控制器}/{动作} 默认路由
Route::fallback(fn (Request $r) => ...);   // 404 兜底
Route::get('/', fn (Request $r) => view('index/view'));
```

`app/controller/Admin/NewsController.php`

```php
#[RouteGroup('/api/admin/news')]
#[Middleware(CrossDomain::class, AdminCheck::class, AdminLog::class)]
class NewsController
{
    #[Post('/getList')]
    public function getList(Request $request) { ... }
}
```

`app/controller/Admin/IndexController.php`（同一控制器内两套中间件，用方法级注解区分）

```php
#[RouteGroup('/api/admin')]
class IndexController
{
    #[Get('/getCaptcha')]
    #[Middleware(CrossDomain::class, AdminLog::class)]        // 免登录
    public function getCaptcha(Request $request) { ... }

    #[Post('/getMenu', '获取菜单信息')]
    #[Middleware(CrossDomain::class, AdminCheck::class, AdminLog::class)]   // 需登录
    public function getMenu(Request $request) { ... }
}
```

路由总数 164 条，与旧版 `config/route.php` 完全一致（路径、请求方法、路由名均保留）。

查看全部路由：

```bash
php -r '$argv=[]; require "vendor/autoload.php"; require "support/bootstrap.php";
foreach (\Webman\Route::getRoutes() as $r) foreach ($r->getMethods() as $m) echo "$m ".$r->getPath()."\n";'
```

---

## 4. 相比旧版本（webman 1.5）的写法变更

| 项目 | 旧（1.5.8） | 新（2.2.3 / framework 2.2.4） |
| --- | --- | --- |
| 路由定义 | 全部写在 `config/route.php` | 控制器注解 `#[RouteGroup]` + `#[Post]`/`#[Get]` |
| 路由中间件 | `Route::group(...)->middleware([...])` | `#[Middleware(...)]`（类级/方法级） |
| 默认路由 | `Route::disableDefaultRoute()` | 同（保留在 `config/route.php`） |
| 数据库 | `illuminate/database ^9.52` 直连 | 官方插件 `webman/database ^2.1`（illuminate 13） |
| DB 引导 | `config/bootstrap.php` 里的 `support\bootstrap\LaravelDb` | 已移除（插件自动初始化，`Install` 会主动删除该行） |
| DB 访问类 | `support\Db`、`Illuminate\...\Model` | `support\Db`、`support\Model` |
| Redis | 未装插件 | 官方插件 `webman/redis ^2.1`（`support\Redis`） |
| 验证码 | `app('captcha')`（无对应包，实际不可用） | 官方插件 `webman/captcha`，`Webman\Captcha\CaptchaBuilder` |
| 进程配置 | HTTP 服务在 `config/server.php`（`listen`/`count`） | 移到 `config/process.php` 的 `webman` 进程项 |
| 监控进程 | `process/Monitor.php` | `app/process/Monitor.php` |
| 中间件后置 | `MiddlewareInterface::terminate()` | **框架已不再调用**（原 `ApiLog::terminate` 从未生效）；改在 `process()` 中拿到响应后回写 |
| 响应内容 | `$response->getContent()` | `$response->rawBody()`（workerman 5 改名） |
| `env()` 助手 | 框架提供 | 框架已移除；改用 `getenv()` |
| 启动文件 | 直接 `run()` | `start.php` 增加 `chdir(__DIR__)` |

修复的隐性问题：

1. `CommonService::treeMenu(array $menu = null …)` → `?array $menu = null`（PHP 8.4 起隐式可空参数为弃用级错误，框架的 error handler 会把弃用抛成异常）。
2. `ApiLog` 的响应日志此前依赖 `terminate()`，实际从未写入 `request_log.data` / `return_at`；现已在 `process()` 内回写，日志真正落库。
3. `app/functions.php` 中对 `substr()` / `strlen()` / `intval()` 的"重定义"受 `function_exists()` 保护，永远不会生效，属死代码，已删除；`checkPassword()` 的错误守卫（误写为 `getRandom` 相关判断）已修正。
4. `Webman\Http\UploadFile` 命名空间大小写规范化。

---

## 5. 数据库与配置

`config/database.php`、`config/redis.php`、`config/process.php` 均支持环境变量覆盖：

| 变量 | 说明 | 默认 |
| --- | --- | --- |
| `DB_HOST` / `DB_PORT` | 数据库地址端口 | `127.0.0.1` / `3306` |
| `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | 库名与账号 | `web` / `root` / `root` |
| `REDIS_HOST` / `REDIS_PORT` / `REDIS_PASSWORD` | redis 连接 | `127.0.0.1` / `6379` / 空 |
| `SERVER_LISTEN` | workerman 监听地址 | `http://0.0.0.0:8787` |
| `SERVER_COUNT` | 进程数 | `cpu_count() * 4` |

上传限制：`docker/php.ini` 中 `upload_max_filesize=8M` / `post_max_size=10M`，
需与 `config/server.php` 的 `max_package_size`（10M）保持兼容。

---

## 6. 常用命令

```bash
# 依赖
composer install

# 本地启动 / 停止 / 平滑重启（Linux、macOS）
php start.php start
php start.php stop
php start.php reload
php start.php status

# Windows
php windows.php

# Docker
docker compose up -d --build
docker compose logs -f webman
docker compose restart webman
docker compose down          # 保留数据
docker compose down -v       # 连数据库一起删除
```

---

## 7. 冒烟测试

`tests/smoke_test.py` 是一个零依赖（仅标准库）的端到端接口冒烟脚本，覆盖 8 组共 47 项断言：

| 分组 | 覆盖内容 |
| --- | --- |
| 1 | 首页、404 JSON 兜底、OPTIONS 预检与 CORS 头 |
| 2 | 登录（正确/错误密码/缺参）、无 token / 错误 token 鉴权 |
| 3 | 9 个后台公共接口 + `getVersion` + `getCaptcha`（base64 图片） |
| 4 | 24 个资源控制器的 `getList` 分页结构（`count` / `list`） |
| 5 | `getOne` 富文本解码、不存在 id 报错、`getAll` 数组字段（`permission_ids`）转换 |
| 6 | `feedback` 写入全链路：`add → getAll → save → getOne → delete`（含自动清理） |
| 7 | `/open` 开放接口与 `ApiLog` 中间件 |
| 8 | `request_log` / `admin_log` 落库校验（按基线 id 只校验本轮新增记录） |

```bash
# 默认 http://127.0.0.1:8787
python tests/smoke_test.py

# 指定地址（Docker 映射端口或远程环境）
python tests/smoke_test.py http://127.0.0.1:8080
SMOKE_BASE=http://127.0.0.1:8080 python tests/smoke_test.py
```

> 脚本会自动把服务地址、数据库连接关闭代理（`ProxyHandler({})`）直连 127.0.0.1，
> 无需 `requests` 等第三方库。第 6 组写入的测试数据（`nick_name = smoke_test_2026`）
> 会在用例结束时删除，空数据插入产生的空记录也会即时清理。

**当前状态：47/47 全部通过**（本机 PHP 8.5 + phpstudy MySQL 8.0.12 `web` 库）。

---

## 8. 配套前端

前端 `SCUI` 位于仓库上级目录 `../scui`，代理到本服务的 `8787` 端口即可；
后台登录接口为 `POST /api/admin/login`，鉴权头 `X-Token`。
