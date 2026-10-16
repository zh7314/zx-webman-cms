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

## SCUI 前端关键约定（1.6.9）
- **菜单数据契约：`localStorage.MENU` 里每个节点必须带 `meta`**（登录后由 `passwordForm.vue` 写入）。
  消费方有两条独立链路：① `router.sc_getMenu()` → `layout/index.vue` 侧边菜单（`NavMenu.vue` 读 `meta.title/icon/tag/hidden`）、`layout/components/tags.vue`（读 `route.meta.fullpage`）；
  ② 直接读 `tool.data.get("MENU")` 的 `search.vue`（`:48` 读 `meta.hidden`）、`myapp.vue`（同样读 `meta.hidden/type`）。
- `filterAsyncRouter`（`src/router/index.js`）的输出**只喂给 `router.addRoute()`**，与上面两条链路无关；
  在它里面拼 meta **不能**修掉 tags.vue 的 `TypeError: Cannot read properties of undefined (reading 'fullpage')`——该报错的唯一条件是 `MENU` 节点缺 meta。
- `tool.data.get()` 每次 `JSON.parse` 出新对象、不共享引用（`utils/tool.js:54-73`），官方 `filterAsyncRouter` 首行的
  `item.meta = item.meta ? item.meta : {}` 就地副作用因此**救不了** `sc_getMenu()` 读到的对象。
- 本项目的 webman 后端已实施「方案 A」：`CommonService::orderedArray` 递归补全 meta（`buildMenuMeta`/`menuType`，不限层级），输出 `meta:{title,icon,hidden,type,tag?}`，type 规则：`http(s)://` 开头→link，`is_menu=10`→menu，否则 button。字段映射入口在 `buildMenuMeta`，表加 tag/fullpage/affix 字段后在此透传。
- `src/config/route.js` 静态路由默认 `[]`；`DASHBOARD_URL` 默认 `/home/dashboard`，只有它命中某条菜单时才走到崩点。
- 若以后需要前端侧兜底，规范化菜单的正确单点是 `router.sc_getMenu()`（补 meta 并写回 `tool.data.set("MENU", …)`），可一次覆盖所有消费方。

## Git 分支与发布
- 远端是 gitee `open-php/zx-webman-cms`（**仓库为 public**）；**`new_test` = 开发分支，`master` = 发布分支**，常态保持两者内容一致。
- 2026-10-16 起 master 已追平 new_test（两者都含 `webman-2.2.3/`），`git checkout master` 不再有目录删除风险；但跨分支合并仍优先用 `git fetch . <src>:<dst>` 做快进（默认拒绝非快进，安全且不打扰工作区）。
- `.env` 已纳入版本管理（`webman-2.2.3/.env`）。**两处 gitignore 都要改**：根 `.gitignore` 与 `webman-2.2.3/.gitignore` **各有一条 `.env`**，只删一处仍会被拦（`git add` 报 "paths are ignored by one of your .gitignore files"）；用 `git check-ignore -v <path>` 定位生效规则。该文件仅含开发态编排变量，勿放生产密钥。
- 提交前用 `git status --short --untracked-files=all` 逐项核对；`vendor/`、`node_modules/`、`runtime/` 仍忽略，但 `tmp-repro/` 等验证脚本不会自动忽略，需手动排除。

## 注意
- `zx/php-tools` 在 packagist 无 dist 包，只能从 gitee 克隆 → 任何干净环境（含 Docker）都需要能访问 gitee 且安装 git。
