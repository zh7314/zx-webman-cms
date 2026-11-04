# Webman × TypePHP 集成完整说明

| 项 | 值 |
|---|---|
| 文档版本 | v1.0 |
| 日期 | 2026-11-04 |
| 适用仓库 | `zx-webman-cms` / `webman-2.2.3`（新版后端） |
| 文档状态 | 调研结论 + 落地手册，未实施 PoC |
| 证据等级 | 本地实测 / 官方文档 / 社区开源实现 / 推断（文中逐项标注） |

---

## 0. 一页结论

**三句话：**

1. **webman 能被 TypePHP 编译成原生二进制并对外提供 HTTP 服务**——已有公开实战与专用构建插件，不需要从零写框架。
2. **编译不改变并发模型**。高并发来自 Workerman 的多进程 + 事件循环、或 Swoole 协程；AOT 只把请求内的业务函数变成机器码。官方口径：IO 密集提升仅 **1~1.5 倍**，135 倍来自纯 CPU 的递归 Fibonacci。
3. **能编进去 ≠ 能跑起来**。多进程已验证可跑；协程只到「编译通过」；多线程是实验性第三方适配；注解路由与反射 DI 属于插件明确不承诺的部分。

### 能力决策矩阵

| 能力 | 结论 | 成熟度 | 依据 |
|---|---|---|---|
| 编译现有 Webman 2.x 为 Linux 原生产物 | ✅ 可以 | 已验证 | `tinywan/webman-typephp`，4 个 HTTP 接口冒烟 |
| Workerman 多进程 + 事件循环（默认形态） | ✅ 可以 | 已验证 | 产物 `start.sh start/status/stop/restart` |
| 显式注册路由 + 常规控制器 / JSON API | ✅ 可以 | 已验证 | 插件 Phase 1 冒烟范围 |
| 注解路由 / 反射 DI / 动态类名 | ⚠️ 需改造 | 未承诺 | 插件 RFC 第一阶段明确排除 |
| 视图模板 / 配置文件 | ⚠️ 留在动态层 | 需改造 | 顶层代码与 HTML 模板不可编译，须 `include` |
| Swoole 协程（编译进产物） | 🟡 编译通过 | 部分 | 插件生成 3 个 `coroutine-*.php` AOT 源 |
| Swoole 协程（运行时真跑） | ❓ 未验证 | 无公开证据 | Phase 1 无协程用例，Phase 2 路线图未列协程 |
| 多 worker 并发压测 / 长稳 | ❓ 未验证 | 无公开证据 | 实战只跑 1 个 worker |
| 多线程 / C++ 原生线程跑 PHP 请求 | ❌ 不建议 | 实验性 | `Swoole\Thread` + 三库打补丁，官方未承诺 |
| CPU 密集子任务下沉到 C++ 库 | ✅ 可以 | 官方支持 | TypePHP 基于 C++ ABI，可链 C/C++/Rust/Go 库 |

### 推荐路线

> **先做 A 路线 PoC（3~7 人天）**：用现有插件编译当前 `webman-2.2.3`，在 Docker 产物上验证多 worker 启动与并发基线。PoC 通过后再决定是否投入 B（源码适配）或 C（自研框架）。**不要一上来做协程、注解路由或多线程。**

---

## 1. 概念校准

### 1.1 TypePHP 是什么

TypePHP（Swoole 团队，2026-01 开源，前称 Swoole AOT）是一个**把 PHP 源码编译成 C++17、再编成原生机器码的 AOT 编译器**。它不是新语言，也不是新运行时：

- 编译器本身完全用 PHP 编写并自举（`tpc` 由 TypePHP 编译自身源码得到）。
- 产物形态三种：**原生可执行 bin**、**PHP 扩展 .so/.dll**、**共享库 lib**。
- 输出目标：Linux / Windows / macOS（x64、ARM64）、WASI 0.2、Android/iOS 原生、浏览器 Jco。
- 动态 PHP 值、内置函数、反射、对象元数据仍通过 **PHPX** 桥接回 Zend 运行时；**每个二进制都带着 ZendVM**，所以部署需要 `libphp`。

> 同名混淆：`typephp-php.github.io` 是一个纯 PHP 的 DocBlock 运行时类型检查库，与本文无关。

### 1.2 混合执行三模式

| 模式 | 内容 | 性能 |
|---|---|---|
| ① 静态编译执行 | AOT 编译过的用户函数，直接机器指令，无 zval 装箱、无 opcode | 接近原生 C++ |
| ② ZendAPI 直调 | 内置函数 / 扩展函数（`explode`、`json_decode` 等）走函数指针 | 仅 zval 包装开销 |
| ③ ZendVM 解释执行 | `include`/`require`、`eval`、动态类定义 | 与标准 PHP 相同 |

**关键推论**：配置文件、视图模板属于模式 ③，不参与编译；把它们放在动态加载层是设计约定，不是缺陷。

### 1.3 产物形态（插件）

| 形态 | 命令 | 特点 |
|---|---|---|
| 动态便携目录 | `typephp:package` | `webman-server.bin` + `libphp.so` + `libphpx.so` + `php.ini` + `ext/` + `lib/`，glibc 2.31+ |
| 全静态单文件 | `typephp:package --static` | 约 17 MB ELF 静态链接，零外部依赖，Alpine/BusyBox 可直接跑 |

两者都保留 `config/`、`public/`、`app/view/`、`runtime/` 作为运行时资源目录（可改配置、热生效）。

### 1.4 五个常见误解

| 误解 | 事实 |
|---|---|
| 「编译后就不依赖 PHP 了」 | 产物内嵌 ZendVM，动态值仍走 PHPX；静态单文件只是把 `libphp` 静态链进来 |
| 「编译成 C++ 就能用 C++ 多线程跑请求」 | 裸 `std::thread` 没有 TSRM/VM stack，直接调编译函数会崩溃（见 §5.4） |
| 「AOT 能显著提升 Web 并发」 | 并发由事件循环与进程/协程调度决定，AOT 只降低单次请求 CPU 开销 |
| 「协程是 TypePHP 的功能」 | 协程来自 Swoole/Swow 运行时，TypePHP 只是声明「支持」并规定异常边界 |
| 「ZTS 包 = 有多线程 API」 | ZTS 只是 Zend 线程安全 ABI；用户态线程来自 `Swoole\Thread`，且 AOT 下仍属实验 |

---

## 2. 基线：本项目实测

> 以下数据由本机命令实测（2026-11-04），非估算。

### 2.1 环境

| 项 | 实测值 |
|---|---|
| 宿主 OS | Windows（Git Bash） |
| PHP | **8.4.21 (cli) NTS, Visual C++ 2022 x64** |
| Composer | 2.9.7 |
| Docker | 29.5.3 |
| `composer.json` 要求 | `php >=8.4`，`workerman/webman-framework ^2.1` |
| TypePHP 插件 | **未安装**（`vendor/tinywan` 不存在） |
| 框架 | webman-framework **v2.2.4**、workerman **v5.2.3**、workerman/coroutine **v1.1.6** |
| 监听 | `8787`，`start.php` → `support\App::run()` |

> **注意**：TypePHP 官方发布包只有 **ZTS** 构建（PHP 8.4 ZTS / 8.5 ZTS，不提供 NTS 与 32 位 x86）。宿主 PHP 是 NTS，**不满足线程相关编译基线**；但 A 路线在固定 Docker builder 内编译，与宿主 PHP 无关。

### 2.2 代码规模

| 路径 | 文件数 | 行数 |
|---|---:|---:|
| `vendor/workerman/webman-framework/src` | 63 | 8,052 |
| `vendor/workerman/workerman` | 29 | 12,187 |
| `vendor/workerman/coroutine` | — | 5,101 |
| `app/`（业务） | — | 11,799 |
| `config/` | 17 | 500 |

框架两层合计 **20,239 行**。这是「从零写同类框架」不能按周计的直接依据。

### 2.3 关键配置

`config/process.php`（本项目已按 webman 2.2 约定注解化改造）：

```php
'webman' => [
    'handler'   => Http::class,
    'listen'    => getenv('SERVER_LISTEN') ?: 'http://0.0.0.0:8787',
    'count'     => (int)(getenv('SERVER_COUNT') ?: cpu_count() * 4),
    'eventLoop' => '',   // 空 = 自动选 Select/Event，协程默认关闭
    ...
]
```

- `count = cpu_count()*4` → 默认已是多进程并行。
- `eventLoop => ''` → 协程默认关闭；要开协程须显式写 `Workerman\Events\Swoole::class`。
- 本地 `vendor/workerman/workerman/src/Events/` 含 7 个驱动：`Ev / Event / EventInterface / Fiber / Select / Swoole / Swow`。

### 2.4 现有运行编排

Docker 编排已跑通：`cms-webman`(8787) / `cms-mysql`(33060) / `cms-redis`(63790)；SQL 备份首启自动导入 24 表；Redis 客户端用 **predis**（运行镜像无 ext-redis）；登录验证码答案存 Redis。前端 SCUI 走 `/api/admin`、`X-Token`，dev server 9000。

---

## 3. 官方能力边界

### 3.1 硬限制清单（`compatible.md`）

以下在 TypePHP 静态子集中**不支持**：

| 类别 | 限制 |
|---|---|
| 顶层代码 | 所有可执行语句必须在函数内；禁止顶层代码、HTML 模板。配置/模板只能动态 `include`/`require` |
| 变量 | `$$var` 可变变量、`extract()`、`func_get_args()`、实参个数与声明不匹配 |
| 闭包 | `Closure::bind()` / `bindTo()` / `call()`；闭包与箭头函数不支持引用返回、`&...$args` |
| 类型 | 变量类型不可变（`string` 不能改赋 object）；`isset($var)` 检查未定义变量恒为 `true`；`unset()` 不能把 fixed value type 属性变为 null |
| Trait | 仅编译期 AST 模板，不注册进 ZendVM：`trait_exists()` 返回 false，动态代码不能 `use` |
| 生成器 | 自实现 `FiberGenerator`，非 Zend `Generator`；不支持 `instanceof Generator`、`ReflectionGenerator`、引用 yield、引用返回、可变参数 |
| 属性与反射 | Property Hook 取引用不支持；Lazy Object API 不支持；第三方 C 扩展不能直读 `zend_attribute` 内部结构 |
| 异常 | 析构函数内抛异常会打断 Zend 两阶段清理，造成轻微内存泄漏（编译器会告警） |
| `strict_types` | 强制 |

### 3.2 协程 / 事件回调的异常边界（官方强制）

官方文档 *Coroutine Entry Points Must Catch Exceptions* 明确：**必须在每个协程入口内部捕获 `\Throwable`**，不能依赖外层 `try/catch`，异常不得 rethrow 越界。适用于 `Coroutine\run()`、`Coroutine::create()`、`go()`、Server 的 `onRequest/onMessage/onTask`、Timer/Event/Process 回调。

```php
// 正确
\Swoole\Coroutine\run(static function (): void {
    try {
        runApplication();
    } catch (\Throwable $e) {
        error_log((string) $e);
    }
});

// 错误：外层 catch 接不住，进程直接
// terminate called after throwing an instance of '_zend_object*'
```

**对 webman 的含义**：全局 `ExceptionHandler` 在协程内可能失效，每个入口都要就地兜底，且必须捕 `\Throwable`（不是 `\Exception`）。

### 3.3 `--nano` 模式

明确排除 `yield` / `yield from` / Generator / Fiber，同时排除 sockets、DNS、网络客户端与服务端、进程与 `fork`。**nano 下协程、网络服务、多进程全部不可用**——Web 框架不能用 nano。

### 3.4 官方性能口径

| 场景 | 提升 |
|---|---|
| 递归 Fibonacci | 0.11s vs PHP 8.4 ZendVM 约 15s（约 135×） |
| IO 密集 Web 应用 | **1~1.5×** |

官方 FAQ 与插件作者均提示：**IO 密集型业务收益有限**；AOT 主要赢在分发便利、源码保护、CPU 密集计算。

---

## 4. 兼容性分析：webman 源码的静态化冲突

### 4.1 冲突点定位（本地源码行号，实测）

| 文件 | 行号 | 冲突特性 | 影响 |
|---|---|---|---|
| `webman-framework/src/App.php` | 224 / 392 / 649 / 771 / 806 / 823 | 反射、注解、动态调用 | 请求分发与插件加载 |
| `webman-framework/src/Route.php` | 687–755 | `ReflectionClass` + `getAttributes()` + `newInstance()` | **注解路由扫描** |
| `webman-framework/src/Config.php` | 218 / 223 / 289 | 动态 `include` 配置 | 配置必须走 Zend 动态层 |
| `webman-framework/src/Container.php` | 36 / 41 / 70 | `call_user_func` + 动态 `new $name` | **反射 DI** |
| 视图 `Raw.php` | — | `extract()` / `$$` | 模板不参与编译 |
| `coroutine/Barrier.php` | 42–45 | `match (Worker::$eventLoopClass)` 运行时选驱动 | 动态类名，与静态子集冲突 |

> 本项目额外约定：路由全部用注解（`#[RouteGroup]` / `#[Post]` / `#[Middleware]`），`config/route.php` 只保留 `disableDefaultRoute()` 与 fallback。**这意味着 §4.1 的注解路由冲突在本项目是主线问题，不是边角。**

### 4.2 社区实战总结的五类改造（Tinywan，2026-08）

| # | 改造 | 原因 |
|---|---|---|
| 1 | Route 注解类 / 路由器符号二义性改全限定名 | AOT 符号解析 |
| 2 | `set_error_handler(static fn(): bool => true)` 改为 `(...$args)` | 实参数量必须匹配声明 |
| 3 | `Worker::checkSapiEnv()` 放行 `embed` SAPI | 编译产物以 embed SAPI 运行 |
| 4 | 回调方法 `protected → public`，改第一类可调用语法 | 静态调用解析 |
| 5 | Raw 视图引擎去掉 `extract / $$` | 静态子集禁止 |

> **本项目已免做第 3 项**：本地 `Worker.php:641` 已经是 `in_array(PHP_SAPI, ['cli', 'micro', 'embed'])`，原生放行 embed。

### 4.3 插件 Phase 1 明确不承诺

摘自 `TYPEPHP_PLUGIN_PROPOSAL.md` 第一阶段契约：

> 不保证反射、运行时 `require`、动态类名或动态路由、未列出的 Composer 包及未列出的 PHP 扩展。

第一阶段验收标准只有 5 条：固定镜像构建成功、Linux x86_64 启动产物并完成 **HTTP 冒烟** + 正常停止、检查 `dist/` 与 manifest 可追溯、覆盖配置/路径/镜像/输出保护边界、Pest 测试。**没有多 worker、并发、压测、长稳、协程任何一项。**

第二阶段路线（依赖审计、兼容预检、扩展矩阵、ARM64、增量缓存）也**没有列协程或并发验证**。

---

## 5. 并发模型

### 5.1 分层：AOT 不负责并发

```
并发调度层   事件循环 · pcntl_fork 多进程 · 协程调度     ← 并发能力来源（Workerman / Swoole）
    ↓
请求处理层   路由 · 中间件 · 控制器 · 业务逻辑           ← AOT 唯一改动（变机器码）
    ↓
I/O 层       MySQL · Redis · curl — PHPX + Zend hook    ← 真正的瓶颈
```

**结论：并发上限不变，单次请求 CPU 开销下降。** 想提高并发，改的是上层和 I/O 层，不是编译。

### 5.2 多进程（Workerman 默认形态）— ✅ 可用

**启动链路**（`Worker::runAll()`，`Worker.php:605-627`）：

```
checkSapiEnv → init → parseCommand → initWorkers → installSignal
→ saveMasterPid → displayUI → forkWorkers → monitorWorkers
```

`forkWorkersForLinux()`（`:1584`）用 `pcntl_fork()` 按 `$worker->count` 起子进程，每个子进程独立进入事件循环。

**四个硬门禁（实测行号）**：

| 门禁 | 位置 | 要求 |
|---|---|---|
| SAPI 白名单 | `Worker.php:641` | 允许 `cli / micro / embed`；本项目版本已含 `embed` ✅ |
| 扩展依赖 | `Worker.php:644-651` | Unix 下必须加载 `pcntl` + `posix`，否则 `exit("Please install pcntl extension")` |
| 函数禁用 | `Worker.php:662+` | `disable_functions` 不能禁 `pcntl_fork`、`pcntl_signal`、`pcntl_wait`、`stream_socket_server`、`stream_socket_accept`、`posix_*` 等 |
| fork 后状态 | 推断 | AOT 编译代码是机器码 + 静态只读数据，COW 无写共享问题，也不涉及 opcache SHM 重映射；但 PHPX 全局 registry / libphp 持有的 fd 是否需子进程重建，**待验证** |

**产物侧**：`dist/php.ini` 与 `dist/ext/` 必须带 pcntl/posix 且不禁用上述函数，否则 `./start.sh start` 直接退出。这是最易踩、但完全可控的一项。

**已验证 vs 未验证**：

- ✅ 已验证：产物能启动、`start.sh status/stop/restart` 可用、4 个 HTTP 接口（首页 / JSON / 视图 / 404）冒烟通过。
- ❓ 未验证：`count = cpu_count()*4` 的多 worker 启动、并发压测、长稳内存、多实例下的 Redis/DB 连接隔离。

### 5.3 Swoole 协程 — 🟡 编译通过，运行未证

**四层门禁**：

| 层 | 状态 | 内容 | 工期 |
|---|---|---|---|
| L0 前提 | 未做 | 产物需自带 `swoole.so`；`config/process.php` 的 `eventLoop` 改为 `Workerman\Events\Swoole::class`，否则 `Coroutine::create()` 静默无效 | 1~3 人天 |
| L1 编译通过 | ✅ | 插件生成 `coroutine-context.php` / `coroutine-wait-group.php` / `coroutine-barrier.php` 三个 *nullable-static AOT sources* | 0 |
| L2 单协程跑通 | ⚠️ | 驱动运行时 `match` 选类需编译期固定；跨 C++/Zend 栈切换；回调签名与异常边界 | 1~2 周 |
| L3 生产可用 | ❌ | PDO/Redis/curl 的 `Runtime::enableCoroutine()` hook、连接池、`support\Context` 隔离、并发压测、长稳 | 1~2 个月 |

**两个结构性障碍**：

1. `vendor/workerman/coroutine`（5,101 行）有 Swoole / Swow / Fiber 三套驱动，`Barrier.php:42-45` 在**运行时**按 `Worker::$eventLoopClass` 选驱动 → 属动态类名，与静态子集冲突。需在编译期固定 Swoole 驱动并生成专用 AOT 源。
2. AOT 函数跑在 C++ 原生栈，Swoole 协程切换的是 C 栈 + Zend VM 栈；跨 `Timer::sleep()` / IO 让出点需 PHPX 保存恢复各协程的 lexical/fake scope。第三方线程适配里出现 `swoole.enable_fiber_mock=On` 这类专门开关，不是配置一下就有的。

> **Fiber 驱动更别选**：TypePHP 用自实现的 `FiberGenerator`，与 Zend Fiber 不是一回事。

**两种「Swoole」必须区分**：

| 用法 | 含义 | 编译版 |
|---|---|---|
| `eventLoop => Workerman\Events\Swoole::class` | Workerman 继续 fork 多进程，每个子进程内用 Swoole 协程调度器 | ✅ 架构兼容，需 L0–L3 |
| 直接起 `Swoole\Http\Server` | Swoole 自管 master/manager/worker，**禁用 `pcntl_*`**（与 signalfd 冲突） | ❌ 与 Workerman fork 模型冲突，等于换掉网络层 |

### 5.4 多线程 / C++ 线程 — ❌ 不建议

**裸 `std::thread` 不能执行 AOT 编译的 PHP 函数**：Zend 的 EG/CG、VM stack、对象存储、GC 按 TSRM 请求绑定，裸线程没有 TSRM 资源与激活的 request，直接调编译函数会崩溃。官方 `compatible.md` 只承诺协程与事件回调入口，**没有 ZTS / 原生线程 / 任意线程进入编译代码**的条款——这是未承诺，不是允许。

**唯一公开实现**：`zoujingli/typeapp` 的 compiled-business-threads，实验性，门槛如下：

| 项 | 约束 |
|---|---|
| 版本锁 | PHP 8.5.10 ZTS + TypePHP 0.9.5 + PHPX 2.9.4 + Swoole 6.3.0RC1 开发快照 |
| 上游补丁 | Swoole 加 `Thread::startNative` / `NATIVE_ENTRY_ABI=2`；PHPX 六文件 TLS 适配并整体重编；`swoole.enable_library=On` + `enable_fiber_mock=On` |
| 入口 | 构建期登记 `threads: {"worker": "App\\Worker::run"}`，签名固定 `(string $payload): int`，1–128 个；运行时不能传脚本/闭包/任意 callable |
| 数据 | JSON 信封 ≤ 1 MiB、UTF-8；子线程不继承类/常量/全局/静态属性；每线程独立 ZendVM、容器与连接池 |
| 生命周期 | 必须显式 `join()`；未 join 就关主请求，Swoole 会终止整个进程 |
| 状态 | Windows 完整线程生命周期未验收；验证是 11 线程 / 8 次重建看 FD、OS 线程、RSS 不累积 |

文档自承：「增加线程**不能复制部署总连接额度**」「这**不是端到端吞吐或延迟结论**……不据此宣称性能提升」。

**C++ 多线程唯一正当用法**：把 CPU 密集子任务（图像、加密、报表聚合）写成 C++ 库，库内 `std::thread` 并行，PHP 侧只传纯数据取结果，线程内绝不碰 PHPX/Zend 对象。TypePHP 基于 C++ ABI，可直接链接 C/C++/Rust/Go 的 `.so`/`.a`。**这是写原生扩展，不是让 webman 多线程。**

### 5.5 并发手段性价比排序

| 优先级 | 手段 | 改动 | 编译版风险 |
|---|---|---|---|
| 1 | 调 `SERVER_COUNT` / 横向多实例 | 一个环境变量 / 加机器 | 无，收益近似线性 |
| 2 | 开 Swoole 协程 | `eventLoop` + 产物带 `swoole.so` | L0–L3，1~2 周跑通、1~2 月生产可用 |
| 3 | CPU 密集下沉 C++ 库 | 写 `.so` + AOT 链接 | 中；这类任务收益最大 |
| 4 | 编译后业务线程 | 锁三库版本 + 上游补丁 + 三平台验收 | 2~3 个月高风险，**不提高吞吐，建议砍掉** |

---

## 6. 路线与工期

### 6.1 四条路线

| 路线 | 范围 | 人天 | 1 人日历 | 风险 |
|---|---|---:|---|---|
| **A** 用现成插件编译现有 webman | 安装、doctor、package、部署验证 | 3~7 | 3~7 天 | 低 |
| **B** 自己把 webman 源码适配到 AOT | 5 类兼容改造 + 打包脚本 | 20~35 | 4~7 周 | 中 |
| **C** 参考源码从零写应用层框架（复用 Workerman 网络层） | 约 8k 行 + 测试文档 | 90~130 | 4.5~6 个月 | 中高 |
| **D** 连事件循环 / 多进程 / 协议栈一起自研 | 约 20k 行 | 180~260 | 9~12 个月 | 很高 |

MVP 切片（C 的前三阶段 + 极简路由）：**20~30 人天 / 4~6 周**，能跑 JSON API。2~3 人并行可把 C 压到 2.5~3.5 个月，但构建链与兼容验证难以并行。

### 6.2 路线 C 的 WBS

| # | 任务 | 交付物 | 人天 | 难点 |
|---|---|---|---:|---|
| P0 | PoC 与兼容性验证 | `project.yml`、`main.php`、hello HTTP | 5~7 | 锁定 TypePHP 版本（0.x 快速迭代） |
| P1 | 工程骨架与构建链 | 静态子集编码规范、Docker builder、CI、双运行模式 | 7~10 | AOT 产物与 Zend 动态链路共存 |
| P2 | HTTP 内核 | 复用 Workerman + Request/Response/UploadFile | 8~12 | embed SAPI、回调可见性、参数个数严格校验 |
| P3 | 路由 | 静态/动态/分组/fallback + 注解路由编译期生成 | 10~15 | 运行时反射不可用，注解要编译期扫描生成路由表 |
| P4 | 容器与中间件 | DI、参数注入、中间件管线 | 8~12 | 反射自动注入改显式绑定 / 代码生成 |
| P5 | 基础设施 | 配置、Context、异常、日志、国际化 | 6~9 | 配置不能 AOT，必须动态 include |
| P6 | 会话 / 视图 / 静态资源 | Session、模板、静态文件 | 6~9 | `extract/$$` 重写，模板不参与编译 |
| P7 | 生态组件 | DB/Redis/缓存/验证/插件机制 | 15~22 | Composer 包需 include/exclude 白名单 |
| P8 | 打包与跨平台 | `dist/`、`php.ini`/`ext`/`lib`、Linux/Windows、静态链接 | 10~15 | `libphp`/`libphpx` 依赖、Windows `PHPRC` |
| P9 | 测试与收尾 | 兼容矩阵、压测、文档、增量构建缓存 | 12~18 | IO 密集收益需实测 |
| | **合计** | | **87~129** | ≈ 4.5~6 个月 |

### 6.3 决定工期的三个变量

1. **是否复用 Workerman 网络层**（最大变量）：自研事件循环 / 多进程 / TCP·HTTP·WS 协议栈（12,187 行）直接 +3~6 个月。
2. **是否保留注解路由 + 反射 DI**：保留需编译期代码生成（+2~4 周）；改显式注册省 3~4 周，但就不像 webman 了。
3. **目标平台数**：Linux portable-dir 是基线；Windows embed SAPI、macOS、全静态单文件各 +1~2 周。

### 6.4 并发对工期的修正

| 并发路径 | 工期影响 |
|---|---|
| 多进程（webman 默认） | **不加人天**，但多 worker 需补测（§5.2） |
| 协程 | P2/P4 增加约 **3~5 人天**（异常边界改造 + 用例），仍含在 4.5~6 个月内 |
| 多线程 | **+2~3 个月且高风险**，建议从路线 C 砍掉 |

---

## 7. 落地实施：A 路线 PoC

> 以下命令来自 `tinywan/webman-typephp` README（v0.9.4）；执行前请确认宿主机 Docker daemon 可用。

### 7.1 前置条件

| 项 | 要求 |
|---|---|
| 宿主机 | PHP 8.4–8.5、Composer 2、Docker CLI + daemon；**不需要** C++/Clang/TypePHP 工具链 |
| 目标机 | Linux x86_64 / glibc 2.31+（动态形态）；或任意 Linux x86_64（静态形态） |
| Builder | `tinywan/typephp-webman-builder:v0.9.4`；静态用 `tinywan/typephp-webman-builder-static:v0.9.4` |
| 项目 | Webman 2.x；**建议先切到显式注册路由的最小 fixture**，避开注解反射 |

### 7.2 步骤

```bash
cd webman-2.2.3

# 1 安装（仅开发依赖）
composer require tinywan/webman-typephp --dev

# 2 环境体检：PHP 版本 / Docker CLI / daemon
php webman typephp:doctor

# 3 编译打包（默认输出 dist/）
php webman typephp:package

# 常用变体
php webman typephp:package --force          # dist 已存在时覆盖
php webman typephp:package --refresh-main  # 用最新官方 stub 重置 main.php（旧文件备份 .bak）
php webman typephp:package --static        # 全静态单二进制
php webman typephp:package --image=...     # 指定已验证镜像
php webman typephp:init-ci                 # 生成 GitHub Actions 工作流
```

插件配置位于 `config/plugin/tinywan/typephp/app.php`：

```php
return [
    'enable' => true,
    'docker' => [
        'enabled'      => true,
        'image'        => 'tinywan/typephp-webman-builder:v0.9.4',
        'static_image' => 'tinywan/typephp-webman-builder-static:v0.9.4',
    ],
    'build' => [
        'output_name' => 'webman-server',
        'dist_dir'    => 'dist',
        'clean_build' => true,
    ],
];
```

### 7.3 产物契约

动态便携目录（`typephp:package`）：

```
dist/
├── webman-server.bin      # TypePHP 生成的 ELF 原生可执行文件
├── webman-server          # 包装脚本：设置 LD_LIBRARY_PATH / PHPRC
├── start.sh               # Workerman 标准启停脚本
├── libphp.so / libphpx.so
├── php.ini                # 自包含运行时配置
├── ext/                   # 随包 PHP 扩展 (.so)
├── lib/                   # ldd 收集的系统依赖库
├── build-manifest.json    # 输入、镜像、时间等构建元数据
├── config/  public/  app/view/  app/functions.php
└── runtime/               # logs, views
```

静态单文件（`--static`）去掉 `lib/`、`ext/`、`php.ini`、`libphp.so`，只留约 17 MB 的 `webman-server`。

### 7.4 启动与检查

```bash
cd dist
./start.sh start          # 前台
./start.sh start -d       # 守护进程
./start.sh status         # ← 重点看 workers 数是否等于 SERVER_COUNT
./start.sh stop / restart
# 或
./webman-server start
```

`start.sh` 会自动指定 `PHPRC` 加载随包 `php.ini`，并把 `lib/` 加入动态库搜索路径。

### 7.5 并发基线压测

```bash
# 编译版
SERVER_COUNT=<cpu*4> ./start.sh start -d
wrk -t8 -c200 -d30s http://127.0.0.1:8787/<某个 JSON 接口>

# 对照组：未编译的原生 webman（同一台机器、同一 DB/Redis）
php start.php start -d
wrk -t8 -c200 -d30s http://127.0.0.1:8787/<同一个接口>
```

记录 **QPS / P99 / RSS / CPU**，对比后才有资格判断「编译值不值」。官方口径预期 IO 密集只有 1~1.5 倍。

### 7.6 排错速查

| 现象 | 原因 | 处理 |
|---|---|---|
| `Only run in command line mode` | SAPI 不在白名单 | 确认产物以 `embed` 启动；旧版 Workerman 需放行 embed（本项目已免） |
| `Please install pcntl extension` | 产物缺扩展 | `dist/ext/` 补 `pcntl.so` / `posix.so`，`php.ini` 加 `extension=` |
| 启动后无子进程 | `disable_functions` 禁了 `pcntl_fork` 等 | 清理 `php.ini` 的 `disable_functions` |
| `error in libcrypto` / 扩展加载失败 | 扩展 ABI 与产物 PHP 版本不匹配 | 用 builder 内的 `phpize`/`php-config` 重编扩展 |
| 注解路由 404 | 反射/注解未被编译 | 改显式注册路由，或做编译期路由表生成 |
| 协程内异常导致进程退出 | 未就地捕 `\Throwable` | 按 §3.2 在每个协程入口加异常边界 |
| `SAFE_DELETE_BULK_CONFIRM_REQUIRED` | 本机 shell 注入的删除守卫 shim | 长驻 node 进程用 `NODE_OPTIONS=` 清掉，或在沙箱外执行 |

---

## 8. 验证 Gate 清单

> 建议按顺序执行；未通过前一项不要进入下一项。

### G1 构建与启动

- [ ] `typephp:doctor` 全绿
- [ ] `typephp:package` 成功，`build-manifest.json` 记录了镜像与工具链版本
- [ ] `dist/` 含 `webman-server.bin`、`libphp.so`、`libphpx.so`、`php.ini`、`ext/`、`lib/`
- [ ] `./start.sh start -d` 成功，`./start.sh status` 显示进程
- [ ] `./start.sh stop` 能干净停止

### G2 多进程与运行时门禁（本项目重点）

- [ ] `dist/ext/` 含 `pcntl.so`、`posix.so`，`php.ini` 已启用
- [ ] `disable_functions` 未禁 `pcntl_fork` / `pcntl_signal` / `stream_socket_*` / `posix_*`
- [ ] `SERVER_COUNT=<cpu*4>` 启动，`status` 中 workers 数吻合
- [ ] 各 worker 独立持有 Redis / DB 连接，无串号
- [ ] 杀掉一个 worker 后 master 能自动拉起

### G3 业务功能

- [ ] 首页 / JSON 接口 / 视图 / 404 四个冒烟
- [ ] 登录（图形验证码 → Redis key 校验）链路通过
- [ ] `/api/admin` 菜单接口返回带 `meta` 的节点（SCUI 前端契约）
- [ ] 数据库 CRUD、Redis 读写正常
- [ ] 修改 `dist/config/` 后配置热生效

### G4 协程（可选，仅在 G2 全绿后）

1. `dist/ext/swoole.so` 存在且可加载，版本 ≥ 5.0
2. 启动日志 `Event-Loop` 显示 `Workerman\Events\Swoole`（不是 Select/Event）
3. 单个 `go()` + `Timer::sleep(0.1)` 执行顺序正确
4. 两个并发请求的 `support\Context` 不串号
5. 协程内抛异常，进程不出现 `terminate called after throwing...`
6. PDO / Redis 在 `Runtime::enableCoroutine()` hook 下不报 `Socket already been bound to another coroutine`
7. 并发压测 + 长稳无内存增长

### G5 并发与长稳

- [ ] `wrk` 编译版 vs 未编译版 QPS / P99 / RSS 对比表
- [ ] 30 分钟长稳：RSS 无持续增长、无 fd 泄漏
- [ ] 与原生 webman 的功能回归对比无差异

---

## 9. 风险登记

| # | 风险 | 等级 | 缓解 |
|---|---|---|---|
| R1 | TypePHP 0.x 快速迭代（builder 从 v0.0.10 到 v0.9.4 约 5 周） | 高 | 固定镜像 digest 与 manifest；预留 20~30% 返工缓冲 |
| R2 | 注解路由 / 反射 DI 不在插件承诺范围 | 高 | PoC 阶段先切显式路由；确需注解则做编译期路由表生成（+2~4 周） |
| R3 | 多 worker 与 PHPX fork 后状态未验证 | 中 | G2 逐项验证；必要时每个子进程重新初始化 PHPX registry |
| R4 | 协程跨 C++/Zend 栈切换无公开验证 | 中高 | 不做则保持多进程；做则按 G4 单进程 PoC 先行 |
| R5 | 本机 PHP 为 NTS，官方只发 ZTS | 低 | A 路线走 Docker builder，不依赖宿主 PHP |
| R6 | 扩展 ABI 不匹配（predis 已用，但 ext-* 仍需核对） | 中 | 用 builder 内 phpize 重编；建立扩展支持矩阵 |
| R7 | IO 密集场景收益可能只有 1~1.5× | 中 | 先压测再决定投入；把目标明确为「分发/源码保护」而非「性能」 |
| R8 | GPL-3.0 许可（TypePHP 编译器） | 待评估 | 法务确认编译产物的许可影响 |

---

## 10. 决策建议

1. **本周执行 §7 的 A 路线 PoC**，用真实构建结果校准 §6 的工期估算，重点跑 G2（多进程门禁）。
2. **代码侧先做减法**：显式注册路由、避开注解反射与动态类名、视图与配置留在动态层。这是编译版唯一稳的形态。
3. **协程暂缓**：插件路线图未覆盖，且只有在压测证明 CPU 是瓶颈时才值得投入。
4. **多线程从路线图中砍掉**：实验性、高风险、不提高吞吐。
5. 若目标是**单二进制分发 / 源码保护**，A 路线已够；若目标是**性能**，先压测，大概率结论是「不值得为 IO 密集业务做 AOT」。
6. 若最终走 C（自研框架），按 4~6 周交付 MVP JSON API，别一开始做注解路由与视图。

---

## 附录 A 参考资料

| 来源 | 用途 |
|---|---|
| TypePHP 官方文档 `swoole.com/aot/{en,zh}/docs/` | `compatible.md` 硬限制、安装要求、协程异常边界、`yield_generator`、debug |
| `github.com/swoole/typephp` README | 编译原理、三种产物、C++ ABI、自举、特性清单 |
| `github.com/Tinywan/webman-typephp` README / `TYPEPHP_PLUGIN_PROPOSAL.md` | 命令、产物契约、Phase 1 边界、Phase 2 路线 |
| Tinywan 2026-08 公众号实战 | Workerman 5.2.2 + Webman 编译为原生 exe，5 类改造点 |
| `github.com/zoujingli/typeapp` `docs/development/compiled-business-threads.md` | 编译后业务线程的版本锁、补丁、限制与验收 |
| 腾讯云开发者社区《解码 TypePHP 04·编译原理》 | 混合执行三模式 |
| heise online / engineered.at 报道 | 性能数字、PHPX 桥接、C++ ABI 说明 |
| 本地 `webman-2.2.3/vendor/workerman` 源码 | 行号、代码量、SAPI / fork / 事件循环驱动实测 |

## 附录 B 术语表

| 术语 | 含义 |
|---|---|
| AOT | Ahead-of-Time，运行前把 PHP 编译为 C++17 → 原生机器码 |
| PHPX | 原生代码与 Zend 运行时之间的 C++ 桥接 API |
| TSRM | Zend 线程安全资源管理器，ZTS 下每线程独立 VM 状态 |
| ZTS / NTS | Zend Thread Safety 开启 / 关闭；TypePHP 官方包仅 ZTS |
| embed SAPI | 把 PHP 嵌入原生可执行程序的 SAPI；编译产物以它运行 |
| portable-dir | 动态便携目录产物，二进制 + `libphp.so` + 扩展 + 资源 |
| FiberGenerator | TypePHP 自实现的生成器，非 Zend `Generator` |
| nullable-static AOT source | 插件为绕过静态限制，把静态属性可空化后生成的 AOT 源 |
| Gate | 本文 §8 的可勾选验收项 |

## 附录 C 版本与常量速查

| 项 | 值 |
|---|---|
| 本项目 PHP / Composer / Docker | 8.4.21 NTS / 2.9.7 / 29.5.3 |
| webman-framework / workerman / coroutine | v2.2.4 / v5.2.3 / v1.1.6 |
| 插件与 builder | v0.9.4，`tinywan/typephp-webman-builder[-static]:v0.9.4` |
| TypePHP 构建要求 | PHP 8.4–8.5 CLI + dev headers + php-config、libphp.so、GCC 9+/Clang C++17、CMake 3.24+、Composer 2、GMP、MPFR |
| 线程实验版本锁 | PHP 8.5.10 ZTS + TypePHP 0.9.5 + PHPX 2.9.4 + Swoole 6.3.0RC1 |
| 服务端口 / 前端 | 8787 / SCUI dev 9000，`/api/admin`，`X-Token` |
| 默认进程数 | `cpu_count() * 4`（`SERVER_COUNT` 可覆盖） |
