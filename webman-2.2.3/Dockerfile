# ---------------------------------------------------------------------------
# CMS（企业官网通用PHP后台管理系统） 运行镜像
# 基础镜像：php 8.3 CLI（Alpine）
#
# 关于 tag 的说明：
#   原先用浮动 tag `php:8.3-cli-alpine`，但在部分网络环境下该 tag 的
#   manifest/层会一直卡在 "Pulling fs layer" 无法完成，故固定到小版本 tag。
#   版本选 8.4 而非 8.3：composer.lock 是按 PHP 8.5 解析的，其中 symfony/* v8.1
#   要求 php >= 8.4.1，PHP 8.3 会导致 composer install 失败。
#   如需调整，可改下面的 ARG 或构建时传入：
#     docker compose build --build-arg PHP_IMAGE=php:8.4-cli-alpine3.20
# ---------------------------------------------------------------------------
ARG PHP_IMAGE=php:8.4-cli-alpine3.20
ARG COMPOSER_IMAGE=composer:2

FROM ${COMPOSER_IMAGE} AS composer-bin

FROM ${PHP_IMAGE}

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# 国内加速（如不需要可删除本行）
RUN sed -i 's/dl-cdn.alpinelinux.org/mirrors.aliyun.com/g' /etc/apk/repositories

# 编译期依赖（gd / zip 需要）
RUN apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        libpng-dev \
        libjpeg-turbo-dev \
        freetype-dev \
        libzip-dev \
        oniguruma-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        pcntl \
        gd \
        mbstring \
        zip \
        bcmath \
        opcache \
    && docker-php-ext-enable opcache pcntl \
    && apk del .build-deps \
    && rm -rf /var/cache/apk/* /tmp/pear

# 运行时依赖（gd 动态库）+ composer 拉取依赖所需工具
# git：zx/php-tools 在 packagist 上没有 dist 包，只能从 gitee 克隆源码
RUN apk add --no-cache libpng libjpeg-turbo freetype libzip git unzip

COPY --from=composer-bin /usr/bin/composer /usr/bin/composer

# PHP 配置 + 启动脚本
COPY docker/php.ini "$PHP_INI_DIR/conf.d/zz-cms.ini"
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

WORKDIR /app

EXPOSE 8787

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php", "start.php", "start"]
