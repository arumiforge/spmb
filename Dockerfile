# syntax=docker/dockerfile:1@sha256:572cebbc2b15e6f84c077742952674889cb63cd5e9b80abdffcbe587b6f19183
#
# SPMB application image: FrankenPHP + Laravel Octane (worker mode), built in CI and pulled by the servers (D-172).
# Versions come from stack.env (D-173): CI passes them with --build-arg; the defaults below mirror stack.env and are
# kept in step by Renovate (`# renovate:` comments, renovate.json).
#
#   docker buildx build \
#     --build-arg PHP_VERSION=8.5 --build-arg NODE_VERSION=26 --build-arg FRANKENPHP_VERSION=1.14.1 -t spmb .
#
# Runtime: `docker run -e APP_KEY=… -p 8000:8000 spmb` serves HTTP on :8000 (Cloudflare Tunnel terminates TLS, so
# Caddy's automatic HTTPS stays off). The role is the command: web (default), horizon, scheduler, migrate
# (docker/entrypoint.sh, D-200). On the servers it runs read-only with tmpfs for caches and logs.

# renovate: datasource=docker depName=php versioning=docker
ARG PHP_VERSION=8.5
# renovate: datasource=node-version depName=node versioning=node
ARG NODE_VERSION=26
# renovate: datasource=github-releases depName=php/frankenphp extractVersion=^v(?<version>.*)$
ARG FRANKENPHP_VERSION=1.14.1

# ---------------------------------------------------------------------------------------------------------------
# base: FrankenPHP with the PHP extensions the app needs (shared by the vendor and the final stage).
# ---------------------------------------------------------------------------------------------------------------
FROM dunglas/frankenphp:${FRANKENPHP_VERSION}-php${PHP_VERSION} AS base

SHELL ["/bin/bash", "-eo", "pipefail", "-c"]

# opcache is built into PHP 8.5; install-php-extensions skips what is already there.
# Debian security updates first: the base image tag can lag behind fixed packages (Trivy gate, D-179).
RUN apt-get update \
    && apt-get upgrade -y --no-install-recommends \
    && rm -rf /var/lib/apt/lists/* \
    && install-php-extensions pdo_pgsql pgsql redis intl zip gd bcmath pcntl opcache exif \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY docker/php/spmb.ini "$PHP_INI_DIR/conf.d/zz-spmb.ini"

WORKDIR /app

# ---------------------------------------------------------------------------------------------------------------
# vendor: production Composer dependencies with an optimised, authoritative class map.
# ---------------------------------------------------------------------------------------------------------------
FROM base AS vendor

COPY --from=composer/composer:2-bin@sha256:d3e0428ae2845c9a97ffc106720a3eacd8316729f976b760b29c226a84fce6af /composer /usr/local/bin/composer

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-progress

COPY . .
RUN mkdir -p bootstrap/cache storage/framework/cache storage/framework/sessions storage/framework/views \
        storage/logs storage/app/private storage/app/public \
    && composer dump-autoload --no-dev --optimize --classmap-authoritative \
    && php artisan package:discover --ansi

# ---------------------------------------------------------------------------------------------------------------
# assets: Vite build with the pnpm version pinned in package.json (`packageManager`).
# ---------------------------------------------------------------------------------------------------------------
FROM node:${NODE_VERSION}-alpine AS assets

SHELL ["/bin/ash", "-eo", "pipefail", "-c"]

WORKDIR /app

COPY package.json pnpm-lock.yaml .npmrc ./
RUN PNPM_VERSION="$(node -p "require('./package.json').packageManager.replace(/^pnpm@/, '').split('+')[0]")" \
    && npm install --global --no-fund --no-audit "pnpm@${PNPM_VERSION}" \
    && pnpm install --frozen-lockfile

COPY . .
# Tailwind scans Blade views inside vendor/ (resources/css/app.css `@source`).
COPY --from=vendor /app/vendor ./vendor
RUN pnpm run build

# ---------------------------------------------------------------------------------------------------------------
# app: the runtime image. Code is owned by root and read-only; only storage/ and bootstrap/cache/ are writable.
# ---------------------------------------------------------------------------------------------------------------
FROM base AS app

ARG APP_UID=1000
ARG APP_GID=1000

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    OCTANE_SERVER=frankenphp \
    OCTANE_MAX_REQUESTS=500 \
    XDG_CONFIG_HOME=/config \
    XDG_DATA_HOME=/data

COPY --from=vendor /app /app
COPY --from=assets /app/public/build /app/public/build
COPY docker/entrypoint.sh /usr/local/bin/spmb-entrypoint

# Octane's FrankenPHP worker script is generated here, not at start, because public/ is read-only at runtime.
# The binary loses its file capabilities (no low ports needed on :8000), which lets it run as a normal user.
# Compilers and kernel headers (linux-libc-dev, libc6-dev, g++) are only needed to build extensions: not at runtime.
RUN apt-get purge -y --auto-remove linux-libc-dev \
    && rm -rf /var/lib/apt/lists/* \
    && groupadd --gid "${APP_GID}" spmb \
    && useradd --uid "${APP_UID}" --gid spmb --no-create-home --home-dir /app --shell /usr/sbin/nologin spmb \
    && cp vendor/laravel/octane/src/Commands/stubs/frankenphp-worker.php public/frankenphp-worker.php \
    && rm -rf storage/framework/cache/* storage/framework/sessions/* storage/framework/views/* storage/logs/* \
    && setcap -r /usr/local/bin/frankenphp \
    && chmod 0755 /usr/local/bin/spmb-entrypoint \
    && chown -R spmb:spmb storage bootstrap/cache /config /data

USER ${APP_UID}:${APP_GID}

EXPOSE 8000

HEALTHCHECK --interval=15s --timeout=5s --start-period=30s --retries=3 \
    CMD ["curl", "--fail", "--silent", "--show-error", "--max-time", "4", "--output", "/dev/null", "http://127.0.0.1:8000/up"]

ENTRYPOINT ["spmb-entrypoint"]
CMD ["web"]
