# syntax=docker/dockerfile:1
FROM php:8.4-apache

# Match www-data to the host user, so generated files stay editable on the host
ARG UID=1000
ARG GID=1000
RUN groupmod -o -g ${GID} www-data && usermod -o -u ${UID} -g ${GID} www-data

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libzip-dev libicu-dev \
    && docker-php-ext-install pdo_mysql bcmath zip pcntl intl \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
ENV COMPOSER_HOME=/tmp/composer COMPOSER_ALLOW_SUPERUSER=1

# Run a command as the owner of the project files. Docker Engine shows them as the
# host user (www-data here); Docker Desktop on Linux shows them as root.
COPY --chmod=755 <<'EOF' /usr/local/bin/as-app
#!/bin/bash
if [ "$(stat -c %u /var/www/html)" = 0 ]; then
    exec "$@"
fi
exec runuser -u www-data -- "$@"
EOF

# Serve Laravel's public/ directory and allow its .htaccess
COPY <<'EOF' /etc/apache2/sites-available/000-default.conf
<VirtualHost *:80>
    DocumentRoot /var/www/html/public
    <Directory /var/www/html/public>
        AllowOverride All
        Require all granted
    </Directory>
    ErrorLog ${APACHE_LOG_DIR}/error.log
    CustomLog ${APACHE_LOG_DIR}/access.log combined
</VirtualHost>
EOF

# On first start: install Laravel 13 without overwriting files already in the project
COPY --chmod=755 <<'EOF' /usr/local/bin/laravel-entrypoint
#!/bin/bash
set -euo pipefail

APP=/var/www/html
as_app() { as-app "$@"; }

configure_env() {
    as_app cp .env.example .env
    as_app sed -i -E \
        -e "s|^APP_URL=.*|APP_URL=${SETUP_APP_URL}|" \
        -e "s|^DB_CONNECTION=.*|DB_CONNECTION=mysql|" \
        -e "s|^#? ?DB_HOST=.*|DB_HOST=${SETUP_DB_HOST}|" \
        -e "s|^#? ?DB_PORT=.*|DB_PORT=3306|" \
        -e "s|^#? ?DB_DATABASE=.*|DB_DATABASE=${SETUP_DB_DATABASE}|" \
        -e "s|^#? ?DB_USERNAME=.*|DB_USERNAME=${SETUP_DB_USERNAME}|" \
        -e "s|^#? ?DB_PASSWORD=.*|DB_PASSWORD=${SETUP_DB_PASSWORD}|" \
        .env
    # If setup fails, drop the new .env so the next start tries again
    if ! as_app php artisan key:generate --force || ! as_app php artisan migrate --force; then
        rm -f .env
        exit 1
    fi
}

if [ ! -f "$APP/artisan" ]; then
    echo "==> Installing Laravel 13 (first start only)..."
    # Prepare everything in a temp folder, so a failed install never leaves a half-built project
    BUILD=/tmp/laravel
    rm -rf "$BUILD"
    as_app composer create-project "laravel/laravel:^13.0" "$BUILD" --prefer-dist --no-interaction --no-scripts
    cd "$BUILD"
    configure_env
    # artisan goes last: it marks the install as complete
    tar -C "$BUILD" --exclude=./artisan -cf - . | as_app tar -C "$APP" --skip-old-files -xf -
    as_app cp -p "$BUILD/artisan" "$APP/artisan"
    cd "$APP"
    rm -rf "$BUILD"
fi

cd "$APP"
[ -f vendor/autoload.php ] || as_app composer install --no-interaction --no-scripts
[ -f .env ] || configure_env
# Uploaded logos are served through this link
[ -L public/storage ] || as_app php artisan storage:link

echo "==> Laravel is ready: ${SETUP_APP_URL}"

# Apache refuses to run as root, so on Docker Desktop use Laravel's own server.
if [ "$(stat -c %u "$APP")" = 0 ] && [ "${1:-}" = apache2-foreground ]; then
    export PHP_CLI_SERVER_WORKERS=4
    exec php artisan serve --host=0.0.0.0 --port=80 --no-reload
fi

exec docker-php-entrypoint "$@"
EOF

ENTRYPOINT ["laravel-entrypoint"]
CMD ["apache2-foreground"]
