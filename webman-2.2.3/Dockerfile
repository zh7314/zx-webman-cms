# ---------------------------------------------------------------------------
# CMS（企业官网通用PHP后台管理系统） 运行镜像
# 基础镜像与官方 webman 2.x 骨架一致：php:8.3-cli-alpine
# ---------------------------------------------------------------------------
FROM composer:2 AS composer-bin

FROM php:8.3-cli-alpine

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
