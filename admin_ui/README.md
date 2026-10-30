
<div align="center">

![logo](https://lolicode.gitee.io/scui-doc/logo.png)

<p align="center">
	<img src="https://img.shields.io/badge/Node.js-%3E%3D22.12-green" alt="Node.js">
	<img src="https://img.shields.io/badge/Vue.js-3.5-green" alt="Vue">
	<img src="https://img.shields.io/badge/Vite-8-646CFF" alt="Vite">
	<img src="https://img.shields.io/badge/element--plus-2.14-blue" alt="element plus">
</p>

<h1>SCUI Admin</h1>

</div>

## 介绍
SCUI 是一个中后台前端解决方案，基于 Vue 3 和 Element Plus 实现。
使用最新的前端技术栈，提供各类实用的组件方便在业务开发时的调用，并且持续性的提供丰富的业务模板帮助你快速搭建企业级中后台前端任务。

SCUI的宗旨是 让一切复杂的东西傻瓜化。

![logo](https://lolicode.gitee.io/scui-doc/g_1.jpg)

## 演示和文档

| 类型 | 链接 |
| -------- | -------- |
| 文档地址 | https://lolicode.gitee.io/scui-doc/ |
| 演示地址  | https://lolicode.gitee.io/scui-doc/demo/#/login |

## 技术栈与版本

以下为 `package.json` 中锁定的精确版本（`^` 前缀表示允许小版本自动更新）：

| 类别 | 组件 | 版本 |
| -------- | -------- | -------- |
| 运行时 | Node.js | >= 22.12（推荐 pnpm） |
| 框架 | vue | 3.5.44 |
| 构建 | vite（rolldown 内核） | 8.3.4 |
| 路由 | vue-router | 4.6.4 |
| 状态 | pinia | 4.1.0 |
| 国际化 | vue-i18n | 11.4.14 |
| UI | element-plus | 2.14.7 |
| UI 图标 | @element-plus/icons-vue | 2.3.2 |
| HTTP | axios | 1.20.0 |
| 可视化 | echarts | 6.1.0 |
| 富文本 | tinymce / @tinymce/tinymce-vue | 6.3.2 / 5.0.0 |
| 工具 | @vueuse/core | ^15.0.0 |
| 拖拽 | sortablejs / vue-draggable-plus | 1.15.7 / ^0.6.1 |
| 播放器 | xgplayer / xgplayer-hls | 3.0.26 |
| 样式 | sass / sass-embedded | 1.105.1 |
| 规范 | eslint / prettier | 10.12.0 / ^3.9.10 |
| 自动导入 | unplugin-auto-import / unplugin-vue-components | ^21.1.0 / ^32.1.0 |

> 富文本 TinyMCE 6 为自托管运行时，由 `scripts/sync-tinymce.mjs` 从 node_modules 同步到 `public/tinymce`，不打进 JS 包；ECharts 6 走 `echarts/core` 按需注册（tree-shaking）。

### 后端对接

本前端与同仓库 `laravel-13.3/` 后端（Laravel 13 + Octane Swoole）配套使用：

| 环境 | 接口地址 | 配置文件 |
| -------- | -------- | -------- |
| 开发 | `http://127.0.0.1:8000`（Vite 代理转发 `/api`） | `.env.development` |
| 生产 | 按 `VUE_APP_API_BASEURL` 配置 | `.env.production` |

启动顺序：先起后端 `docker compose up -d`（laravel-13.3 目录），再 `pnpm dev`，浏览器访问 http://localhost:9000。

## 特点

- **组件** 多个独家组件、业务模板
- **权限** 完整的鉴权体系和高精度权限控制
- **布局** 提供多套布局模式，满足各种视觉需求
- **API** 完善的API管理，使用真实网络MOCK
- **配置** 统一的全局配置和组件配置，支持build后配置热更新
- **性能** 在减少带宽请求和前端算力上多次优化，并且持续着
- **其他** 多功能视图标签、动态权限菜单、控制台组态化、统一异常处理等等

## 部分截图

![logo](https://lolicode.gitee.io/scui-doc/g_2.jpg)

## 安装教程

环境要求：Node.js >= 22.12，推荐使用 pnpm 作为包管理器。

``` sh
# 克隆项目
git clone https://gitee.com/lolicode/scui.git

# 进入项目目录
cd scui

# 安装依赖
pnpm install

# 启动项目(开发模式)
pnpm dev
```
启动完成后浏览器访问 http://localhost:9000

> 说明：`dev`/`build` 前会自动执行 `scripts/sync-tinymce.mjs`，将 TinyMCE 运行时资源（核心、主题、图标、模型、插件，只含 min 产物）同步到 `public/tinymce`，无需手动操作。

## 常用命令

| 命令 | 说明 |
| -------- | -------- |
| `pnpm dev` / `pnpm serve` | 启动开发服务器（默认端口 9000） |
| `pnpm build` | 生产构建，输出到 `dist/` |
| `pnpm preview` | 本地预览生产构建产物 |
| `pnpm lint` | ESLint 检查 `src` |
| `pnpm lint:fix` | ESLint 检查并自动修复 |
| `pnpm format` | Prettier 格式化 `src` 下 js/vue/scss/css |
| `pnpm format:check` | Prettier 格式检查 |

## 测试

当前项目未配置单元测试（暂无测试框架），提交前请至少执行：

``` sh
pnpm lint
pnpm format:check
pnpm build
```

## 部署

``` sh
# 生产构建
pnpm build
```

1. 构建产物位于 `dist/` 目录，将整目录部署到任意静态资源服务器（Nginx / Apache / CDN 等）即可。
2. `public/` 下的静态资源（含 `tinymce` 运行时文件、`config.js` 等）会自动拷贝进 `dist/`，无需额外处理。
3. 生产环境接口地址等配置见 `.env.production`（`VUE_APP_API_BASEURL`）与 `src/config/index.js`；`APP_CONFIG` 支持构建后配置热更新，修改 `dist/config.js` 即可生效，无需重新打包。
4. 若部署在非根路径，请确保 `index.html` 与 `tinymce` 静态目录相对路径可访问（编辑器资源路径基于 `document.baseURI` 解析）。

## 鸣谢

<img src="https://www.fastmock.site/resource/images/logo.png" style="height:40px"/>

## 支持
如果觉得本项目还不错或在工作中有所启发，请在Gitee(码云)帮开发者点亮星星，这是对开发者最大的支持和鼓励！
