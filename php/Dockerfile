# --- STAGE 1: BASE (Cài đặt chung cho cả 2 chiến tuyến) ---
FROM php:8.2-fpm-alpine AS base_stage

# Cài đặt các thư viện hệ thống cần thiết
RUN apk add --no-cache \
    libpng-dev libzip-dev zip unzip git \
    linux-headers # Cần thiết cho việc compile Redis extension

# 2. Cài đặt PHP extensions (Tuyệt chiêu Hợp thể)
# $PHPIZE_DEPS là biến môi trường có sẵn trong image PHP, chứa: autoconf, dpkg, file, g++, gcc, libc-dev, make, pkgconf, re2c
RUN apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
    && docker-php-ext-install pdo_mysql bcmath \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .build-deps 

WORKDIR /var/www

# --- STAGE 2: VALIDATOR (HOT PATH - PHP-FPM) ---
FROM base_stage AS validator
# Copy cấu hình Static Army (Tuning Phase 1)
COPY ./fpm-tuned.conf /usr/local/etc/php-fpm.d/zz-docker.conf
# Đảm bảo user www-data có quyền sở hữu thư mục socket
RUN mkdir -p /var/run/php && chown -R www-data:www-data /var/run/php
CMD ["php-fpm"]

# --- STAGE 3: WORKER (COLD PATH - PHP-CLI + SUPERVISOR) ---
FROM base_stage AS worker
# Cài đặt Supervisor để quản lý 2 ông "Lực điền"
RUN apk add --no-cache supervisor
COPY ./worker.conf /etc/supervisor/conf.d/worker.conf

# Khởi động Supervisor thay vì FPM
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/worker.conf"]