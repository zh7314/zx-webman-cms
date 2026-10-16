# CMS, enterprise official website general PHP management system

[中文文档](./README.md)


## Framework introduction
[Webman](https://github.com/walkor/webman)    
[SCUI](https://gitee.com/lolicode/scui)


### Back-end development component

#### Legacy `webman/` (webman 1.5.8)

php 8.0
webmen 1.5.0
composer 2

#### New `webman-2.2.3/` (webman 2.2.3) — currently in use

php >= 8.4 (verified in container: **PHP 8.4.22 (cli, NTS)**, base image `php:8.4-cli-alpine3.22`)
webman 2.2.3 / webman-framework 2.2.4 / workerman 5.2.3
composer 2 (host: 2.10.1)
mysql 8.0 / redis 7-alpine

| Component | Version |
| --- | --- |
| workerman/workerman | v5.2.3 |
| workerman/webman-framework | v2.2.4 |
| workerman/coroutine | v1.1.6 |
| webman/database | v2.1.10 |
| webman/redis | v2.1.5 |
| webman/captcha | v1.0.5 |
| illuminate/* (database / pagination / events / redis / session …) | v13.36.0 |
| symfony/* (var-dumper / http-foundation / http-kernel / mime …) | v8.1.5 – v8.1.9 |
| monolog/monolog | 2.11.1 |
| nesbot/carbon | 3.14.2 |
| nikic/fast-route | 1.3.1 |
| guzzlehttp/guzzle | 8.2.0 |
| predis/predis | v3.7.0 |
| zx/php-tools | v0.0.1 |

PHP notes:

- The effective minimum is **PHP 8.4.1** (required by `symfony/* v8.1`); `composer install` fails outright on PHP 8.3 or lower.
- Extensions compiled in the image: `pdo_mysql`, `pcntl`, `gd`, `mbstring`, `zip`, `bcmath`, `opcache` (plus `curl`, `openssl`, `sodium`, `sqlite3`, etc. shipped with PHP).
- **`ext-redis` (phpredis) is not installed.** Redis uses the pure-PHP `predis/predis` client instead (`webman-2.2.3/config/redis.php`, top-level `'client' => getenv('REDIS_CLIENT') ?: 'predis'`), so no extension has to be compiled.
- Runtime settings live in `webman-2.2.3/docker/php.ini` (`memory_limit 512M`, `upload_max_filesize 8M`, `post_max_size 10M`, opcache enabled).
- Full version list, extensions, images and ports: see the "技术栈与组件版本" chapter in [`webman-2.2.3/README.md`](./webman-2.2.3/README.md).

### database sql(use the latest date file)
`webman\doc\sql_bak` (new project: `webman-2.2.3\doc\sql_bak`)
mysql 8.0
Default system account password: admin/admin

### Front-end development component
scui 1.6.9      
node v14.21.3       

### curd tools
https://gitee.com/open-php/php-code-generator  
https://github.com/zh7314/php-code-generator

### effect picture
![1.png](./images/1.png)
![2.png](./images/2.png)
![3.png](./images/3.png)
![4.png](./images/4.png)
![5.png](./images/5.png)
![6.png](./images/6.png)
![7.png](./images/7.png)
![8.png](./images/8.png)
