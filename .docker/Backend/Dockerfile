# Stage 1: Build wkhtmltopdf
FROM surnet/alpine-wkhtmltopdf:3.16.2-0.12.6-full as wkhtmltopdf

# Stage 2: Build dependencies
FROM php:8.3-fpm-alpine3.19 as builder

# Install build dependencies
RUN apk add --no-cache --virtual .build-deps \
    $PHPIZE_DEPS \
    autoconf \
    g++ \
    make \
    git

# Copy Microsoft ODBC files
COPY msodbcsql_17.apk msodbcsql_17.sig \
     mssql-tools_17.apk mssql-tools_17.sig /tmp/

# Install permanent dependencies and extensions
RUN apk add --no-cache \
        ca-certificates \
        curl-dev \
        freetype \
        freetype-dev \
        icu-libs \
        icu-dev \
        libjpeg-turbo-dev \
        libmcrypt-dev \
        libpng \
        libpng-dev \
        libwebp-dev \
        libxml2-dev \
        libzip \
        libzip-dev \
        p7zip \
        postgresql-dev \
        rabbitmq-c \
        rabbitmq-c-dev \
        tzdata \
        unixodbc \
        unixodbc-dev \
        nginx \
    # Install Microsoft drivers
    && apk add --no-cache gnupg \
    && curl -O https://packages.microsoft.com/keys/microsoft.asc \
    && gpg --import microsoft.asc \
    && gpg --verify /tmp/msodbcsql_17.sig /tmp/msodbcsql_17.apk \
    && gpg --verify /tmp/mssql-tools_17.sig /tmp/mssql-tools_17.apk \
    && apk add --allow-untrusted /tmp/msodbcsql_17.apk /tmp/mssql-tools_17.apk \
    # Install PHP extensions
    && docker-php-source extract \
    && pecl install sqlsrv pdo_sqlsrv redis amqp mcrypt \
    && docker-php-ext-enable sqlsrv pdo_sqlsrv redis amqp mcrypt \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
        bcmath \
        curl \
        dom \
        exif \
        gd \
        intl \
        mysqli \
        opcache \
        pcntl \
        pdo \
        pdo_mysql \
        pdo_pgsql \
        pgsql \
        soap \
        xml \
        zip \
    # Cleanup
    && docker-php-source delete \
    && rm -rf /tmp/* /var/cache/apk/*

# Stage 3: Final image
FROM php:8.3-fpm-alpine3.19

LABEL version="1.0" \
      maintainer="p_vidaurre@yahoo.es" \
      description="PHP FPM Optimized"

# Copy built extensions and configurations from builder
COPY --from=builder /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/
COPY --from=builder /usr/local/etc/php/conf.d/ /usr/local/etc/php/conf.d/
COPY --from=builder /usr/lib/ /usr/lib/
COPY --from=builder /usr/bin/ /usr/bin/
COPY --from=builder /etc/nginx/ /etc/nginx/
COPY --from=wkhtmltopdf /bin/wkhtmltopdf /bin/libwkhtmltox.so /bin/

# Install required runtime packages
RUN apk add --no-cache \
        nginx \
        icu-libs \
        libzip \
        freetype \
        libpng \
        libjpeg-turbo \
        libwebp \
        libxml2 \
        postgresql-libs \
        p7zip \
        rabbitmq-c \
        unixodbc \
    && mkdir -p /run/nginx \
    && mkdir -p /var/www/html

# Install Composer
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/bin/ --filename=composer

# Set working directory
WORKDIR /var/www/html

# Copy configuration files
COPY ./entrypoint.sh /
COPY conf/php.ini /usr/local/etc/php/conf.d/99-overrides.ini
COPY conf/mime.types /etc/nginx/mime.types
COPY conf/nginx.conf /etc/nginx/nginx.conf
COPY conf/site.conf /etc/nginx/conf.d/default.conf

# Set permissions
RUN chmod +x /entrypoint.sh && \
    chown -R www-data:www-data /var/www/html

# Configure PHP-FPM and Nginx for production
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" && \
    ln -sf /dev/stdout /var/log/nginx/access.log && \
    ln -sf /dev/stderr /var/log/nginx/error.log

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=3s \
    CMD curl -f http://localhost/ || exit 1

ENTRYPOINT ["sh", "/entrypoint.sh"]