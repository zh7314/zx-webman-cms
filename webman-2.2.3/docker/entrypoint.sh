#!/bin/sh
# ---------------------------------------------------------------------------
# 容器入口：首次启动自动安装依赖，然后启动 webman
# ---------------------------------------------------------------------------
set -e

cd /app

if [ ! -f vendor/autoload.php ]; then
    echo "[entrypoint] 未检测到 vendor/autoload.php，执行 composer install ..."
    composer install --no-interaction --no-progress --prefer-dist
fi

mkdir -p runtime/logs runtime/views runtime/sessions runtime/windows

echo "[entrypoint] 启动 webman：$*"
exec "$@"
