# CMS，企业官网通用PHP后台管理系统

[English doc](./README.en.md)  


## 框架介绍
[Webman](https://github.com/walkor/webman)   
[SCUI](https://gitee.com/lolicode/scui)


### 后端开发组件

#### 旧版 `webman/`（webman 1.5.8）

php 8.0
webmen 1.5.0
composer 2

#### 新版 `webman-2.2.3/`（webman 2.2.3）—— 当前使用

php >= 8.4（容器实测 **PHP 8.4.22 (cli, NTS)**，基础镜像 `php:8.4-cli-alpine3.22`）
webman 2.2.3 / webman-framework 2.2.4 / workerman 5.2.3
composer 2（宿主机 2.10.1）
mysql 8.0 / redis 7-alpine

| 组件 | 版本 |
| --- | --- |
| workerman/workerman | v5.2.3 |
| workerman/webman-framework | v2.2.4 |
| workerman/coroutine | v1.1.6 |
| webman/database | v2.1.10 |
| webman/redis | v2.1.5 |
| webman/captcha | v1.0.5 |
| illuminate/*（database / pagination / events / redis / session …） | v13.36.0 |
| symfony/*（var-dumper / http-foundation / http-kernel / mime …） | v8.1.5 ~ v8.1.9 |
| monolog/monolog | 2.11.1 |
| nesbot/carbon | 3.14.2 |
| nikic/fast-route | 1.3.1 |
| guzzlehttp/guzzle | 8.2.0 |
| predis/predis | v3.7.0 |
| zx/php-tools | v0.0.1 |

PHP 相关说明：

- 版本下限实际是 **PHP 8.4.1**（`symfony/* v8.1` 要求），用 PHP 8.3 及以下执行 `composer install` 会直接失败。
- 容器内可用扩展（编译安装 + 镜像自带）：`pdo_mysql`、`gd`、`mbstring`、`zip`、`bcmath`、`opcache`、`pcntl`、`curl`、`openssl`、`sodium`、`sqlite3` 等。
- **镜像未装 `ext-redis`（phpredis）**，Redis 走纯 PHP 客户端 `predis/predis`（`webman-2.2.3/config/redis.php` 顶层 `'client' => getenv('REDIS_CLIENT') ?: 'predis'`），因此容器无需编译扩展。
- 常用参数见 `webman-2.2.3/docker/php.ini`（`memory_limit 512M`、`upload_max_filesize 8M`、`post_max_size 10M`、`opcache` 已启用）。
- 完整版本清单、扩展明细、镜像与端口见 [`webman-2.2.3/README.md`](./webman-2.2.3/README.md) 的「技术栈与组件版本」。

### 数据库 sql(使用最新日期文件)
`webman\doc\sql_bak`（新版为 `webman-2.2.3\doc\sql_bak`）
mysql 8.0
系统默认账号密码： admin/admin

### 前端开发组件
scui 1.6.9      
node v14.21.3       

### curd 工具
https://gitee.com/open-php/php-code-generator  
https://github.com/zh7314/php-code-generator

### 效果图
![1.png](./images/1.png)
![2.png](./images/2.png)
![3.png](./images/3.png)
![4.png](./images/4.png)
![5.png](./images/5.png)
![6.png](./images/6.png)
![7.png](./images/7.png)
![8.png](./images/8.png)
