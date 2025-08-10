FROM php:8.3-fpm

RUN apt-get update;  \
    apt-get -y upgrade; \
    apt-get install -y --no-install-recommends apt-utils apt-transport-https; \
    apt-get install -y wget; \
    apt-get install -y \
    curl \
    gnupg

RUN  apt-get install -y sudo\
     git \
     unzip \
     zlib1g-dev \
    libmcrypt-dev \
    libicu-dev \
    libzip-dev \
    libssl-dev \
    pkg-config \
    patch \
    libonig-dev \
    ca-certificates openssh-server sshpass;

# Устанавливаем расширения PHP, необходимые для Symfony
RUN docker-php-ext-install intl zip pdo pdo_mysql iconv mbstring sockets

# and more extensions;
RUN yes '' | pecl install igbinary apcu apcu_bc; \
    docker-php-ext-enable igbinary.so apcu.so;
#   echo "extension=apcu.so" >> /usr/local/etc/php/conf.d/docker-php-ext-apcu.ini; \
#    echo "zend_extension=/usr/local/lib/php/extensions/no-debug-non-zts-20230831/opcache.so" \
#        > /usr/local/etc/php/conf.d/docker-php-ext-opcache.ini;

RUN apt-get install -y \
    libmagickwand-dev \
    libpng-dev \
    libjpeg-dev \
    libgif-dev \
    libxml2-dev \
    imagemagick \
#    && pecl install imagick \
#    && docker-php-ext-enable imagick \
    && rm -rf /var/lib/apt/lists/*

## see the "other extensions" section: https://hub.docker.com/_/php
RUN set -ex \
    && curl -fsSL 'https://pecl.php.net/get/imagick-3.7.0.tgz' -o imagick.tar.gz \
    && mkdir -p imagick \
    && tar -xf imagick.tar.gz -C imagick --strip-components=1 \
    && rm imagick.tar.gz \
    && ( \
        cd imagick \
        && phpize \
        && ./configure \
        && make -j "$(nproc)" \
        && make install \
    ) \
    && rm -r imagick \
    && docker-php-ext-enable imagick

# RUN pecl channel-update pecl.php.net && pecl install xdebug && docker-php-ext-enable xdebug
RUN pecl install xdebug-3.3.0 \
        && docker-php-ext-enable xdebug

COPY ./config/docker/php-fpm/xdebug.ini /usr/local/etc/php/conf.d/xdebug.ini

# Создаем пользователя www-data и устанавливаем его UID и GID
#RUN groupadd -g 1000 www-data && useradd -u 1000 -g www-data -s /bin/bash -m www-data
#RUN chsh www-data -s /bin/bash
#RUN mkdir -p /home/www-data/bin
#RUN chown www-data:www-data -R /var/www;
#RUN chown www-data:www-data -R /home/www-data;

#RUN groupadd -r appuser -g 1000 && useradd -r -u 1000 -g appuser appuser

# Создание пользователя с UID=1000
RUN useradd -r -u 1000 -g www-data appuser

RUN mkdir -p /home/appuser/bin

RUN chown appuser:www-data -R /var/www;
RUN chown appuser:www-data -R /home/appuser;

RUN echo 'root:socialnetdev' | chpasswd; \
    echo 'appuser:socialnetdev' | chpasswd;

RUN echo "appuser ALL=(ALL) NOPASSWD: ALL" >> /etc/sudoers

COPY ./config/docker/php-fpm/www.conf /usr/local/etc/php-fpm.d/www.conf

RUN mkdir -p /var/log/symfony
RUN chmod a+rwx -R /var/log/symfony

RUN apt-get clean; rm -rf /var/lib/apt/lists/* /tmp/* /var/tmp/* /usr/share/doc/*;

# SSH interpreter shell for user `www-data` with password `socialnetdev`
#
# @NOTE: please add this lines to ~/.ssh/config:
#
# Host localhost
#     StrictHostKeyChecking no
#     UserKnownHostsFile=/dev/null
# SHH нужно для xDebug
COPY ./config/docker/php-fpm/entrypoint-append.sh /entrypoint-append.sh
ARG ENABLE_BUILTIN_SSH
ENV ENABLE_BUILTIN_SSH $ENABLE_BUILTIN_SSH
RUN mkdir /var/run/sshd; \
    sed -i 's/#PermitRootLogin prohibit-password/PermitRootLogin yes/' /etc/ssh/sshd_config; \
    bash -c "echo -e \"#!/bin/sh\nENABLE_BUILTIN_SSH=$ENABLE_BUILTIN_SSH\n\" > /entrypoint-prepend.sh"; \
    cat /entrypoint-prepend.sh /entrypoint-append.sh > /entrypoint.sh; \
    rm /entrypoint-prepend.sh /entrypoint-append.sh; \
    chmod +x /entrypoint.sh

ENTRYPOINT [ "/entrypoint.sh" ]

USER appuser

# Устанавливаем Composer
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/home/appuser/bin --filename=composer
ENV PATH="/home/appuser/bin:${PATH}"

WORKDIR /var/www/symfony

EXPOSE 9000

# The following runs FPM and removes all its extraneous log output on top of what your app outputs to stdout
#CMD php-fpm -F -O 2>&1 | sed -u 's,.*: \"\(.*\)$,\1,'| sed -u 's,\"$,,' 1>&1

CMD ["php-fpm"]