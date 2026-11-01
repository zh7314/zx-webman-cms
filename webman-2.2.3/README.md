# CMS · 企业官网通用 PHP 后台管理系统（webman 2.2.3）

当前目录是原 `webman/`（webman-framework **1.5.8**）业务逻辑迁移到 **webman 2.2.3**（webman-framework **2.2.4**）后的新工程，
写法以官方 webman 2.2 骨架为准。

- 后端框架：[webman](https://github.com/walkor/webman) 2.2.3 / webman-framework 2.2.4
- 运行环境：PHP >= 8.4（容器实测 **PHP 8.4.22**；`composer.lock` 中 `symfony/* v8.1` 要求 `php >= 8.4.1`，骨架自身仅需 8.1）
- 数据库：MySQL 8.0（`doc/sql_bak/web_20261031_0205.sql`，与 zx-laravel-cms 共用同一份数据）
- 缓存/会话：文件会话（`config/session.php`）+ Redis（`webman/redis`）
- 前端：同级目录 `../scui`（SCUI 1.6.9）
- 默认账号：`admin` / `admin`

> 完整的组件版本清单（框架 / 插件 / illuminate / symfony）与 PHP 扩展、`php.ini` 说明见下方「技术栈与组件版本」。

---

## 技术栈与组件版本

> 版本取自当前 `composer.lock` 与运行中的容器（`docker compose` 实测），基准时间：2026-10-16。

### 0.1 运行环境（PHP）

| 项目 | 值 |
| --- | --- |
| PHP 要求 | `composer.json` 声明 `>= 8.4`；实际下限为 **8.4.1**——`symfony/* v8.1` 要求 `php >= 8.4.1`，而 webman 骨架自身仅需 8.1 |
| 容器实际版本 | **PHP 8.4.22 (cli) (NTS)**，基础镜像 `php:8.4-cli-alpine3.22` |
| SAPI | CLI（workerman 常驻进程，无 nginx/php-fpm） |
| 时区 | `Asia/Shanghai`（`docker/php.ini` + 容器环境变量 `TZ`） |
| Composer | 构建期用 `composer:2` 镜像内的 composer；宿主机为 Composer 2.10.1 |
| `composer.lock` 解析基准 | 宿主机 PHP 8.5.x（**用 PHP 8.3 及以下执行 `composer install` 会直接失败**） |

**PHP 扩展**（容器内 `php -m` 实测）：

- 镜像自带（未做处理即可用）：`Core ctype curl date dom fileinfo filter hash iconv json libxml mysqlnd openssl pcntl pcre PDO pdo_sqlite Phar posix random readline Reflection session SimpleXML sodium SPL sqlite3 standard tokenizer xml xmlreader xmlwriter zlib`
- `Dockerfile` 编译安装：`pdo_mysql`、`gd`、`mbstring`、`zip`、`bcmath`、`opcache`（gd 依赖 `libpng` / `libjpeg-turbo` / `freetype`，zip 依赖 `libzip`；`pcntl` 镜像已自带，Dockerfile 中仍显式声明）
- 数据库驱动汇总：`mysqlnd`（内置）、`pdo_sqlite`（内置）、`pdo_mysql`（编译安装）
- **未安装 `ext-redis`（phpredis）**：此时 `support\Redis` 会直接抛 `Class "Redis" not found`。本工程改用纯 PHP 客户端 **`predis/predis`**（`config/redis.php` 顶层 `'client' => getenv('REDIS_CLIENT') ?: 'predis'`，可用环境变量 `REDIS_CLIENT` 覆盖），无需编译扩展、无需重建镜像。若要换回 phpredis：在 `Dockerfile` 中 `pecl install redis && docker-php-ext-enable redis`，并设置 `REDIS_CLIENT=phpredis`。
- 可选：`ext-event`（`composer.json` 的 suggest，可提升 workerman 事件循环性能，当前未安装）

**`docker/php.ini` 关键项**：

| 配置 | 值 |
| --- | --- |
| `memory_limit` / `max_execution_time` | 512M / 300 |
| `upload_max_filesize` / `post_max_size` | 8M / 10M（必须 <= `config/server.php` 的 `max_package_size`） |
| `max_file_uploads` | 20 |
| `opcache.enable` / `opcache.enable_cli` | 1 / 0 |
| `opcache.memory_consumption` / `max_accelerated_files` | 128M / 20000 |
| `opcache.validate_timestamps` / `revalidate_freq` | 1 / 2（开发态改代码即生效；生产可设 0 配合 `php start.php reload`） |
| `display_errors` / `log_errors` | Off / On |
| `date.timezone` | Asia/Shanghai |

### 0.2 框架与官方插件

| 组件 | 版本 | 说明 |
| --- | --- | --- |
| `workerman/workerman` | **v5.2.3** | 常驻进程内核；`$response->rawBody()` 等 API 变更的来源 |
| `workerman/webman-framework` | **v2.2.4** | 骨架版本号 webman 2.2.3，框架包实际为 2.2.4 |
| `workerman/coroutine` | v1.1.6 | 框架依赖 |
| `webman/database` | **v2.1.10** | 官方 DB 插件，替代旧版 `illuminate/database` 直连 |
| `webman/redis` | **v2.1.5** | 官方 Redis 插件（`support\Redis`） |
| `webman/captcha` | **v1.0.5** | 官方验证码插件（`Webman\Captcha\CaptchaBuilder`） |
| `monolog/monolog` | **2.11.1** | 日志 |

### 0.3 数据库 / ORM（illuminate 13）

| 组件 | 版本 |
| --- | --- |
| `illuminate/database` | v13.36.0 |
| `illuminate/pagination` | v13.36.0 |
| `illuminate/events` | v13.36.0 |
| `illuminate/redis` | v13.36.0 |
| `illuminate/session` | v13.36.0 |
| `illuminate/bus` / `collections` / `conditionable` / `container` / `contracts` / `filesystem` / `http` / `macroable` / `pipeline` / `reflection` / `support` | v13.36.0 |

### 0.4 其他关键依赖

| 组件 | 版本 |
| --- | --- |
| `symfony/var-dumper` | v8.1.9 |
| `symfony/http-foundation` / `http-kernel` | v8.1.9 |
| `symfony/error-handler` / `finder` | v8.1.8 |
| `symfony/mime` | v8.1.7 |
| `symfony/event-dispatcher` / `translation` / `clock` | v8.1.5 / v8.1.5 / v8.1.9 |
| `nesbot/carbon` | 3.14.2 |
| `fruitcake/php-cors` | v1.4.0 |
| `guzzlehttp/guzzle` | 8.2.0 |
| `nikic/fast-route` | 1.3.1 |
| `predis/predis` | v3.7.0 |
| `zx/php-tools` | v0.0.1（仅 gitee 源，packagist 无 dist 包） |
| `psr/log` | 3.0.2 |
| `laravel/serializable-closure` | v2.1.0 |
| `voku/portable-ascii` | 2.1.1 |

### 0.5 服务镜像与端口

| 服务 | 镜像 | 容器名 | 宿主端口 → 容器端口 |
| --- | --- | --- | --- |
| 应用 | `php:8.4-cli-alpine3.22`（构建期再用 `composer:2` 取 composer 二进制） | `zx-webman-cms-webman` | 8790 → 8787 |
| MySQL | `mysql:8.0`（`utf8mb4` / `utf8mb4_general_ci`） | `zx-webman-cms-mysql` | 33062 → 3306 |
| Redis | `redis:7-alpine`（`--appendonly yes`） | `zx-webman-cms-redis` | 63792 → 6379 |

> 基础镜像 tag 由 `.env` 的 `PHP_IMAGE` 覆盖（`Dockerfile` 中默认 `php:8.4-cli-alpine3.20`）。
> 该小版本 tag 在部分镜像源上不可用，可换成同系列的 `php:8.4-cli-alpine3.22`——扩展编译方式一致，仅基础系统小版本不同。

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
| 应用 | http://localhost:8790 |
| 接口 | http://localhost:8790/api/admin/... |
| MySQL | 127.0.0.1:33062（root/root，库名 `web`） |
| Redis | 127.0.0.1:63792 |

- MySQL **首次**初始化时会自动导入 `doc/sql_bak/web_20261031_0205.sql`（与 zx-laravel-cms 同一份数据）。
- `vendor/` 直接复用宿主机已安装的依赖（`./:/app` 挂载带进去），容器首启**不需要联网**。
  全新克隆、宿主机还没有 `vendor/` 时，entrypoint 会自动执行 `composer install` 兜底。
- 想重置数据：`docker compose down -v`（会删除数据库数据卷）。

#### Docker 常见问题

| 现象 | 原因与处理 |
| --- | --- |
| 拉 `php:8.3-cli-alpine` 一直卡在 `Pulling fs layer` | 该浮动 tag 在部分网络下取不到 manifest/层。已改为固定小版本 tag（`.env` 的 `PHP_IMAGE`，本项目实际用 `php:8.4-cli-alpine3.22`）；卡住时先重试，多数情况重试即可 |
| `php:8.4-cli-alpine3.20` 报 `403` / 超时 / manifest unknown | 部分镜像源没有该小版本 tag，改用同系列 `php:8.4-cli-alpine3.22` 即可（扩展编译方式一致），改 `.env` 的 `PHP_IMAGE` 后重新 `docker compose up -d --build` |
| 容器报 `Your lock file does not contain a compatible set of packages` | 基础镜像 PHP 版本低于 lock 要求。本工程 lock 是按 PHP 8.5 解析的，`symfony/* v8.1` 要求 **>= 8.4.1**，必须用 PHP 8.4+ 镜像 |
| 容器报 `could not read Username for 'https://gitee.com'` | `zx/php-tools` 只有 gitee 源，容器直连会被鉴权拦截。复用宿主机 `vendor/` 即可规避；若必须容器内安装，给容器配代理 |
| 构建时 `apk add` 慢 | 已把 apk 源换成阿里云镜像，国内直连可用，不需要代理 |
|  `33062` 端口被占用 | 用 `MYSQL_PORT=33061 docker compose up -d` 换端口；同理 `APP_PORT` / `REDIS_PORT` 均可覆盖 |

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
| `REDIS_CLIENT` | Redis 客户端驱动（`predis` / `phpredis`），见「技术栈与组件版本 0.1」 | `predis` |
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

`tests/smoke_test.py` 是一个端到端接口冒烟脚本（仅用 Python 标准库），覆盖 8 组共 56 项断言：

| 分组 | 覆盖内容 |
| --- | --- |
| 1 | 首页、404 JSON 兜底、OPTIONS 预检与 CORS 头 |
| 2 | 验证码（下发 key 不泄漏答案、空/错/重放/大小写不敏感）+ 登录（正确/错误密码/缺参）、无 token / 错误 token 鉴权 |
| 3 | 9 个后台公共接口 + `getVersion` + `getCaptcha`（base64 图片与随机 key） |
| 4 | 24 个资源控制器的 `getList` 分页结构（`count` / `list`） |
| 5 | `getOne` 富文本解码、不存在 id 报错、`getAll` 数组字段（`permission_ids`）转换 |
| 6 | `feedback` 写入全链路：`add → getAll → save → getOne → delete`（含自动清理） |
| 7 | `/open` 开放接口与 `ApiLog` 中间件 |
| 8 | `request_log` / `admin_log` 落库校验（按基线 id 只校验本轮新增记录） |

```bash
# 默认 http://127.0.0.1:8790
python tests/smoke_test.py

# 指定地址（Docker 映射端口或远程环境）
python tests/smoke_test.py http://127.0.0.1:8080
SMOKE_BASE=http://127.0.0.1:8080 python tests/smoke_test.py
```

> 登录接口已启用图形验证码（答案只存服务端 Redis，接口不下发），
> 因此第 2 组用例通过 `docker exec zx-webman-cms-redis redis-cli GET admin_captcha:<key>` 读取答案。
> Redis 不在本机 docker 编排时，用环境变量覆盖读取命令：
> `SMOKE_REDIS_CMD="docker exec <容器名> redis-cli GET" python tests/smoke_test.py`。
> 第 6 组写入的测试数据（`nick_name = smoke_test_2026`）会在用例结束时删除。

**当前状态：56/56 全部通过**（Docker 编排：PHP 8.4.22 + MySQL 8.0 + Redis 7）。

---

## 8. 配套前端

前端位于本仓库 `admin_ui/`，直连本服务的 `8790` 端口即可；
后台登录接口为 `POST /api/admin/login`，鉴权头 `X-Token`。

### 菜单数据契约（重要）

SCUI 前端在**三条互不相干的链路**上消费菜单数据，`getMenu` 返回的**每个节点必须带 `meta`**：

| 前端消费方 | 读取的 meta 字段 |
| --- | --- |
| `layout/index.vue` → `NavMenu.vue`（侧边菜单） | `title` / `icon` / `tag` / `hidden` / `type` |
| `layout/components/tags.vue`（多标签页） | `fullpage` / `affix` / `title` |
| `search.vue` / `myapp.vue`（全局搜索、我的应用） | `hidden` / `type` / `title` / `breadcrumb` |

`filterAsyncRouter` 的输出**只用于 `router.addRoute()`**，与上面这些消费方无关——
所以菜单缺 `meta` 导致的 `Cannot read properties of undefined (reading 'fullpage')` 等报错，
**改前端转换函数是修不掉的**，必须在数据源头补齐。

本工程由 `CommonService::orderedArray`（递归实现，不限层级）统一补全：
`meta.title`（取 `name`）、`meta.icon`、`meta.hidden`（`hidden=10` 为显示）、
`meta.type`（`http(s)://` 开头 → `link`，`is_menu=10` → `menu`，否则 `button`）、`meta.tag`（如有）。
后端菜单表若新增 `tag` / `fullpage` / `affix` 字段，只需在 `buildMenuMeta` 里透传即可。
