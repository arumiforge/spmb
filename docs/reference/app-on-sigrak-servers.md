# Running a Laravel app on Arumi Studios servers (next to SIGRAK, or on its own VPS)

> **SPMB note (D-199):** reference copy from SIGRAK, used by stages S2–S6. For SPMB, `<app>` = `spmb`, and these
> differences apply: Valkey 9 instead of Redis 8; server secrets in `app.env` (the repository's `stack.env` is the
> versions file); central, reference and one database per school, backed up with pgBackRest WAL to R2 plus nightly
> per-school dumps; the app runs in UTC (time zone per school); extra `ssr` and `gotenberg` containers; the image
> stays Debian-based. Monitoring follows §10 (D-198).

A guide for the agent and the owner working in **another app's repository**. The app is Laravel
(Octane + FrankenPHP, Inertia with Vite and pnpm, PostgreSQL, Redis). It follows the same server rules as
SIGRAK, so it can start on SIGRAK's production VPS (`sigrak-1`) and move to its own VPS later without
changes to the app or its image.

- **Shared part (§1–§6):** what the app repository holds and how every server runs it. The same for
  both versions.
- **Version A (§7):** the app runs on `sigrak-1`, next to SIGRAK.
- **Version B (§8):** the app runs on its own VPS.
- **§9:** moving from A to B. **§10:** sharing SIGRAK's ops panels (GlitchTip, Uptime Kuma, Netdata).

Replace every `<app>` (short lowercase name, e.g. `rapor`), `<owner>` (GitHub owner, e.g. `arumiforge`),
`<domain>` and `<port>`. Never put real IPs, secrets, tokens or emails in the repository.

---

## 0. Ground rules (taken from SIGRAK)

| Rule | Why |
| --- | --- |
| The image is built in CI and pulled from GHCR; the server never builds, and has no PHP, Composer, Node or pnpm | Builds would take CPU and RAM from running apps; the image tested on staging is the one in production |
| Image tag = first 12 characters of the commit | One command to deploy or roll back an exact version |
| Deploys are manual, by the owner, on the server. CI holds no server credentials | Nothing outside the server can change it |
| Everything of the app under `/opt/apps/<app>/` (`src/` checkout, one folder per environment) | Backups and checks know where to look |
| One line per environment in `/opt/apps/PORTS`: `<port> <app>-<env> <hostname>`; ports 8100–8199, other apps take them from the top (8199, 8198, …), skipping used ones | No two stacks share a port |
| Publish ports on `127.0.0.1` only; the public reaches the app only through the VPS's Cloudflare Tunnel | Docker bypasses ufw; loopback keeps the app private |
| Compose project `<app>-<env>`, own network, own named volumes, **own database and Redis containers** | One app's restore never touches another's data |
| `restart: unless-stopped`, a healthcheck on every service, json-file logs `10m × 5`, CPU and memory limits | Survives reboots, `up --wait` knows when it is ready, logs and memory cannot run away |
| Secrets in `stack.env` (mode 600) next to the compose file, made on the server with `openssl rand -hex 32`, never in git or chat | Secrets stay on the server and in the password manager |
| Daily backup (database + files + `stack.env`) and one before every production deploy; off-site copy with restic to **the app's own bucket** | Never share a backup bucket with SIGRAK |
| Staging and admin-only hostnames behind Cloudflare Access | Only listed people can open them |

---

## 1. Files in the app repository

```
.github/workflows/image.yml     # build, scan, push (§2)
Dockerfile                      # multi-stage: composer, pnpm/Vite, FrankenPHP runtime (§3)
.dockerignore
deploy/compose.yaml             # the stack every server runs (§4)
deploy/server/deploy.sh         # deploy and rollback on the server (§5)
deploy/server/backup.sh         # daily and pre-deploy backup (§6)
deploy/server/check-app         # read-only check shown by the server's check.sh (§6)
deploy/stack.env.example        # every variable, no values
```

App prerequisites: `composer require laravel/octane` then `php artisan octane:install --server=frankenphp`;
`composer require laravel/horizon sentry/sentry-laravel`; the `/up` health route (Laravel 11+ default in
`bootstrap/app.php`); `"packageManager": "pnpm@<version>"` in `package.json`.

In `bootstrap/app.php`, trust the proxy (the app is reachable only through cloudflared on loopback), so
`request()->ip()` is the visitor's address:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->trustProxies(at: '*');
})
```

---

## 2. CI: `.github/workflows/image.yml`

Push to `main`: build, scan, push. Pull request: build and scan only. Weekly: rebuild and rescan, no push.
Actions are pinned to a commit SHA (same SHAs SIGRAK uses; Renovate or Dependabot keeps them current).

```yaml
name: Image

on:
  push:
    branches: [main]
  pull_request:
    branches: [main]
  schedule:
    - cron: '41 20 * * 0' # Mondays 03:41 WIB

permissions:
  contents: read

concurrency:
  group: image-${{ github.event_name }}-${{ github.ref }}
  cancel-in-progress: ${{ github.event_name == 'pull_request' }}

jobs:
  image:
    name: Build, scan, push
    runs-on: ubuntu-latest
    timeout-minutes: 30
    permissions:
      contents: read
      packages: write
    steps:
      - uses: actions/checkout@3d3c42e5aac5ba805825da76410c181273ba90b1 # v7.0.1
        with:
          persist-credentials: false

      - name: Image name and tag
        id: meta
        run: |
          set -euo pipefail
          image="ghcr.io/${GITHUB_REPOSITORY,,}"
          short="${GITHUB_SHA:0:12}"
          push=false
          [ "$GITHUB_EVENT_NAME" = push ] && push=true
          {
            echo "image=$image"
            echo "short=$short"
            echo "push=$push"
            echo "created=$(git show -s --format=%cI HEAD)"
          } >> "$GITHUB_OUTPUT"

      - uses: docker/setup-buildx-action@f87e5991a6d7451dcb8d9637bfbc97413f497069 # v4.4.1

      - name: Build
        uses: docker/build-push-action@c3c9e263c25d99ce0380d002d59b67737d91b0dc # v7.4.0
        with:
          context: .
          file: Dockerfile
          platforms: linux/amd64
          load: true # into the runner's Docker for the scan; pushed only after it passes
          push: false
          provenance: false
          tags: ${{ steps.meta.outputs.image }}:${{ steps.meta.outputs.short }}
          build-args: |
            APP_REVISION=${{ github.sha }}
          labels: |
            org.opencontainers.image.source=${{ github.server_url }}/${{ github.repository }}
            org.opencontainers.image.revision=${{ github.sha }}
            org.opencontainers.image.created=${{ steps.meta.outputs.created }}
          cache-from: type=gha
          cache-to: type=gha,mode=max

      - name: Save the image for the scan
        run: |
          mkdir -p .scan
          docker save -o .scan/image.tar "${{ steps.meta.outputs.image }}:${{ steps.meta.outputs.short }}"

      # Fails on HIGH or CRITICAL findings that have a fix. The report stays in this log.
      - name: Trivy
        uses: docker://ghcr.io/aquasecurity/trivy:0.76.2@sha256:8f6bb947dbc528902e11f2f5be52f7b519f6a39d5d148f41166f2040499768fb
        with:
          args: image --input /github/workspace/.scan/image.tar --scanners vuln --severity HIGH,CRITICAL --ignore-unfixed --exit-code 1 --no-progress --table-mode detailed

      - name: Log in to GHCR
        if: steps.meta.outputs.push == 'true'
        uses: docker/login-action@8aa5831fb8d48d8f76594c7ddde61ae58019f550 # v4.8.0
        with:
          registry: ghcr.io
          username: ${{ github.actor }}
          password: ${{ secrets.GITHUB_TOKEN }}

      - name: Push
        if: steps.meta.outputs.push == 'true'
        run: docker push --quiet "${{ steps.meta.outputs.image }}:${{ steps.meta.outputs.short }}"

      - name: Summary
        if: steps.meta.outputs.push == 'true'
        env:
          SHORT: ${{ steps.meta.outputs.short }}
        run: |
          {
            echo "## Image ghcr.io/${GITHUB_REPOSITORY,,}:$SHORT"
            echo
            echo "Deploy by hand on the server, staging first:"
            echo
            echo '```bash'
            echo "sudo /opt/apps/<app>/src/deploy/server/deploy.sh staging $SHORT"
            echo "sudo /opt/apps/<app>/src/deploy/server/deploy.sh production $SHORT"
            echo '```'
          } >> "$GITHUB_STEP_SUMMARY"
```

Tests (Pest/PHPUnit, Vitest, Pint, PHPStan) live in a separate `ci.yml` on pull requests.

---

## 3. `Dockerfile` (one image, every process role)

The role is the command: `web` (Octane) by default, `horizon`, `scheduler`, `migrate`.

```dockerfile
# Pin every base image by digest (tag@sha256:...); Renovate updates them.
ARG PHP_IMAGE=dunglas/frankenphp:1-php8.5-alpine
ARG COMPOSER_IMAGE=composer:2
ARG NODE_IMAGE=node:26-alpine

# --- PHP dependencies (no dev packages) -----------------------------------
FROM ${COMPOSER_IMAGE} AS vendor
WORKDIR /src
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --classmap-authoritative --no-dev

# --- Frontend assets (Vite + pnpm at the version in package.json) ----------
FROM ${NODE_IMAGE} AS assets
WORKDIR /src
ENV PNPM_HOME=/pnpm CI=true
COPY package.json pnpm-lock.yaml ./
RUN npm install -g --no-fund --no-audit "pnpm@$(node -p 'require("./package.json").packageManager.split("@")[1]')" \
 && pnpm install --frozen-lockfile
COPY . .
# vendor/ is needed when the frontend imports from it (Ziggy, Inertia helpers)
COPY --from=vendor /src/vendor ./vendor
RUN pnpm run build

# --- Runtime ----------------------------------------------------------------
FROM ${PHP_IMAGE} AS runtime
ARG APP_REVISION=unknown
LABEL org.opencontainers.image.revision="${APP_REVISION}"

RUN apk upgrade --no-cache \
 && apk add --no-cache libcap \
 && install-php-extensions pdo_pgsql redis pcntl intl zip bcmath gd opcache \
 && addgroup -S app && adduser -S -G app -h /app app \
 # port 8000 needs no privileged-port capability; dropping it lets the binary run with cap_drop: ALL
 && setcap -r /usr/local/bin/frankenphp \
 && rm -rf /usr/local/bin/install-php-extensions

WORKDIR /app
COPY --chown=root:root . .
COPY --from=vendor --chown=root:root /src/vendor ./vendor
COPY --from=assets --chown=root:root /src/public/build ./public/build
COPY deploy/docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY deploy/docker/role /usr/local/bin/role
# storage/app becomes the uploads volume: it starts with this owner, so the app user can write it
RUN rm -rf node_modules tests .git \
 && mkdir -p storage/app && chown app:app storage/app \
 && chmod 0755 /usr/local/bin/role

ENV APP_ENV=production \
    LOG_CHANNEL=stderr \
    OCTANE_SERVER=frankenphp \
    APP_REVISION=${APP_REVISION} \
    XDG_CONFIG_HOME=/tmp/caddy-config \
    XDG_DATA_HOME=/tmp/caddy-data

USER app
EXPOSE 8000
HEALTHCHECK --interval=15s --timeout=5s --start-period=30s --retries=3 \
  CMD php -r "exit(@file_get_contents('http://127.0.0.1:8000/up') === false ? 1 : 0);"
ENTRYPOINT ["/usr/local/bin/role"]
CMD ["web"]
```

`deploy/docker/role`: caches config at start (from the real environment, not at build time), then starts
the role.

```sh
#!/bin/sh
set -eu
role="${1:-web}"
# bootstrap/cache and storage/framework are tmpfs (read-only image): rebuild caches each start.
mkdir -p storage/framework/views storage/framework/cache storage/framework/sessions
php artisan optimize --no-interaction >/dev/null

case "$role" in
  web)
    exec php artisan octane:frankenphp --host=0.0.0.0 --port=8000 \
      --workers="${OCTANE_WORKERS:-4}" --max-requests="${OCTANE_MAX_REQUESTS:-500}" ;;
  horizon)   exec php artisan horizon ;;
  scheduler) exec php artisan schedule:work ;;
  migrate)   exec php artisan migrate --force --no-interaction ;;
  *)         exec "$@" ;;
esac
```

`deploy/docker/php.ini`:

```ini
expose_php = Off
memory_limit = 256M
upload_max_filesize = 20M
post_max_size = 24M
opcache.enable_cli = 1
opcache.validate_timestamps = 0
opcache.memory_consumption = 128
date.timezone = Asia/Jakarta
```

**Async and many cores:** Octane keeps `OCTANE_WORKERS` PHP workers in memory, one request each at a time;
set it to about the number of cores `web` should use (do not use `auto`: it counts every core of the host).
Background work goes to Horizon queues (`config/horizon.php`: `maxProcesses`, `balance: auto`), which use
the remaining cores. Each Octane worker takes about 40–80 MB.

**Users first, background later (as SIGRAK, D-674).** What users wait for is served first; background work
may take longer as long as it finishes:

- `web`, `db`, `redis` and `redis-cache`: no CPU limit, default CPU weight. Idle cores are free for them.
- `horizon` and `scheduler`: keep a CPU limit and get half the weight (`cpu_shares: 512`, about
  `cpu.weight` 58 against 100 under cgroup v2), so they yield when users are busy.
- So "later" never becomes "never": jobs with a deadline (reminders, notifications, payments) go to their
  own Horizon queue (`high`) with its own supervisor, bulk work (exports, imports, reports) to `low`;
  Horizon's `waits` setting raises a "long wait" notification per queue (for example `redis:high` 60 s,
  `redis:low` 900 s); every job has `$timeout`, `$tries` and `$backoff`.
- Memory limits stay on every service: memory, unlike CPU, cannot be shared gracefully.

---

## 4. `deploy/compose.yaml`

```yaml
# Run on the server with:
#   docker compose -p <app>-<env> -f deploy/compose.yaml --env-file stack.env ...
# stack.env (mode 600, never in git) sets APP_ENV, APP_PORT, APP_TAG, APP_KEY, DB_PASSWORD,
# REDIS_PASSWORD, SENTRY_LARAVEL_DSN and the rest (deploy/stack.env.example).

name: <app>-${APP_ENV:?APP_ENV is not set}

x-logging: &logging
  driver: json-file
  options: { max-size: '10m', max-file: '5' }

x-app: &app
  image: ghcr.io/<owner>/<app>:${APP_TAG:?APP_TAG is not set}
  restart: unless-stopped
  env_file: ../stack.env
  environment: &app-environment
    DB_CONNECTION: pgsql
    DB_HOST: db
    DB_PORT: '5432'
    DB_DATABASE: <app>
    DB_USERNAME: <app>
    REDIS_HOST: redis
    REDIS_CACHE_HOST: redis-cache
    QUEUE_CONNECTION: redis
    CACHE_STORE: redis
    SESSION_DRIVER: redis
    SENTRY_ENVIRONMENT: ${APP_ENV}
    SENTRY_RELEASE: ${APP_TAG}
    TZ: Asia/Jakarta
  read_only: true
  tmpfs:
    - /tmp
    - /app/bootstrap/cache:mode=1777
    - /app/storage/framework:mode=1777
    - /app/storage/logs:mode=1777 # Octane keeps its server state here; app logs go to stderr
  volumes:
    - storage:/app/storage/app # uploads; backed up by backup.sh
  security_opt: [no-new-privileges:true]
  cap_drop: [ALL]
  depends_on:
    db: { condition: service_healthy }
    redis: { condition: service_healthy }
    redis-cache: { condition: service_healthy }
  logging: *logging

services:
  web:
    <<: *app
    command: ['web']
    environment:
      <<: *app-environment
      OCTANE_WORKERS: ${WEB_WORKERS:-4}
    ports:
      - '127.0.0.1:${APP_PORT:?APP_PORT is not set}:8000' # from /opt/apps/PORTS; cloudflared forwards to it
    stop_grace_period: 20s
    deploy:
      resources:
        limits: { memory: ${WEB_MEMORY:-768M} } # no CPU limit: users first (D-674)
        reservations: { memory: 256M }

  horizon:
    <<: *app
    command: ['horizon']
    healthcheck:
      test: ['CMD-SHELL', 'php artisan horizon:status | grep -q running']
      interval: 30s
      timeout: 10s
      retries: 3
    stop_grace_period: 60s # lets running jobs finish
    cpu_shares: 512 # background: half the weight of web (D-674)
    deploy:
      resources:
        limits: { cpus: '${HORIZON_CPUS:-2}', memory: ${HORIZON_MEMORY:-768M} }
        reservations: { memory: 192M }

  scheduler:
    <<: *app
    command: ['scheduler']
    healthcheck:
      test: ['CMD-SHELL', 'pgrep -f schedule:work >/dev/null']
      interval: 30s
    cpu_shares: 512
    deploy:
      resources:
        limits: { cpus: '0.5', memory: 256M }

  migrate: # one-off: deploy.sh runs it with `run --rm`
    <<: *app
    command: ['migrate']
    restart: 'no'
    profiles: [tools]

  db:
    image: postgres:18-alpine # pin by digest
    restart: unless-stopped
    environment:
      POSTGRES_DB: <app>
      POSTGRES_USER: <app>
      POSTGRES_PASSWORD: ${DB_PASSWORD:?DB_PASSWORD is not set}
      TZ: Asia/Jakarta
    command: ['postgres', '-c', 'shared_buffers=${DB_SHARED_BUFFERS:-256MB}', '-c', 'max_connections=60']
    volumes: [db:/var/lib/postgresql]
    shm_size: 128m
    healthcheck:
      test: ['CMD-SHELL', 'pg_isready -U <app> -d <app>']
      interval: 10s
      retries: 10
      start_period: 30s
    stop_grace_period: 60s
    deploy:
      resources:
        limits: { memory: ${DB_MEMORY:-1G} }
        reservations: { memory: 384M }
    logging: *logging

  redis: # queues and sessions: persistent, never evicts
    image: redis:8-alpine # pin by digest
    restart: unless-stopped
    command: ['redis-server', '--requirepass', '${REDIS_PASSWORD:?}', '--appendonly', 'yes', '--maxmemory', '192mb', '--maxmemory-policy', 'noeviction']
    volumes: [redis:/data]
    healthcheck:
      test: ['CMD-SHELL', 'redis-cli -a "$$REDIS_PASSWORD" --no-auth-warning ping | grep -q PONG']
      interval: 10s
    environment: { REDIS_PASSWORD: '${REDIS_PASSWORD}' }
    deploy:
      resources:
        limits: { memory: 256M }
    logging: *logging

  redis-cache: # cache only: no persistence, evicts the least used keys
    image: redis:8-alpine
    restart: unless-stopped
    command: ['redis-server', '--requirepass', '${REDIS_PASSWORD:?}', '--save', '', '--appendonly', 'no', '--maxmemory', '128mb', '--maxmemory-policy', 'allkeys-lru']
    healthcheck:
      test: ['CMD-SHELL', 'redis-cli -a "$$REDIS_PASSWORD" --no-auth-warning ping | grep -q PONG']
      interval: 10s
    environment: { REDIS_PASSWORD: '${REDIS_PASSWORD}' }
    deploy:
      resources:
        limits: { memory: 160M }
    logging: *logging

volumes:
  storage:
  db:
  redis:
```

Point `config/database.php` at `REDIS_CACHE_HOST` for the `cache` Redis connection. With one `web`
replica a deploy restarts it, so the app is unreachable for a few seconds; that is accepted here (SIGRAK
uses several replicas behind nginx to avoid it, which this app can add later).

---

## 5. Deploy and rollback: `deploy/server/deploy.sh`

Same flow as SIGRAK: take `deploy/` from the exact commit, pull the image, back up, migrate, start, check,
remember the previous tag.

```bash
#!/usr/bin/env bash
#   sudo /opt/apps/<app>/src/deploy/server/deploy.sh <staging|production> <tag>
#   sudo /opt/apps/<app>/src/deploy/server/deploy.sh <staging|production> --rollback
set -euo pipefail
APP=<app>
ENV="${1:?usage: deploy.sh <staging|production> <tag>|--rollback}"
ARG="${2:?usage: deploy.sh <staging|production> <tag>|--rollback}"
ROOT="/opt/apps/$APP"
DIR="$ROOT/$ENV"
SRC="$ROOT/src"
cd "$DIR"

current="$(sed -n 's/^APP_TAG=//p' stack.env)"
rollback=0
if [ "$ARG" = --rollback ]; then
  TAG="$(cat previous-tag)"
  rollback=1
else
  TAG="$ARG"
fi
[[ "$TAG" =~ ^[0-9a-f]{12}$ ]] || { echo "tag must be 12 hex characters: $TAG" >&2; exit 2; }

# 1. deploy/ from that commit, so compose and config always match the image
git -C "$SRC" fetch --quiet origin
mkdir -p "releases/$TAG"
git -C "$SRC" archive "$TAG" deploy | tar -x -C "releases/$TAG"
rm -rf deploy.new && cp -a "releases/$TAG/deploy" deploy.new

export APP_TAG="$TAG"
dc() { docker compose -p "$APP-$ENV" -f deploy.new/compose.yaml --env-file stack.env "$@"; }

# 2. image
dc pull --quiet web

# 3. backup before a production deploy (not on rollback)
if [ "$ENV" = production ] && [ "$rollback" = 0 ]; then
  "releases/$TAG/deploy/server/backup.sh" "$ENV" pre-deploy
fi

# 4. data services, then migrations (must also work with the previous release; never rolled back)
dc up -d --wait db redis redis-cache
[ "$rollback" = 0 ] && dc run --rm migrate

# 5. everything else
if ! dc up -d --wait --wait-timeout 300 --remove-orphans; then
  echo "Deploy failed; going back to $current" >&2
  APP_TAG="$current" docker compose -p "$APP-$ENV" -f deploy/compose.yaml --env-file stack.env up -d --wait
  exit 1
fi
port="$(sed -n 's/^APP_PORT=//p' stack.env)"
curl -fsS -o /dev/null "http://127.0.0.1:$port/up"

# 6. remember: tag, previous tag, the deploy folder Compose reads from now on
rm -rf deploy && mv deploy.new deploy
sed -i "s/^APP_TAG=.*/APP_TAG=$TAG/" stack.env
[ "$current" != "$TAG" ] && echo "$current" > previous-tag
ls -1t releases | tail -n +3 | xargs -r -I{} rm -rf "releases/{}"
docker image prune -f >/dev/null
echo "OK: $APP-$ENV runs $TAG"
```

Day-to-day commands:

```bash
cd /opt/apps/<app>/production
dc() { docker compose -p <app>-production -f deploy/compose.yaml --env-file stack.env "$@"; }
dc ps
dc logs -f --tail 100 web
dc exec web php artisan tinker
```

---

## 6. Backups and checks

### `deploy/server/backup.sh`

```bash
#!/usr/bin/env bash
#   sudo backup.sh <staging|production> [daily|pre-deploy]
set -euo pipefail
APP=<app>
ENV="${1:?env}"
KIND="${2:-daily}"
DIR="/opt/apps/$APP/$ENV"
OUT="$DIR/backups"
stamp="$(date +%Y%m%d-%H%M%S)"
umask 077
mkdir -p "$OUT" && chmod 700 "$OUT"

dc() { docker compose -p "$APP-$ENV" -f "$DIR/deploy/compose.yaml" --env-file "$DIR/stack.env" "$@"; }

dc exec -T db pg_dump -U "$APP" -d "$APP" -Fc > "$OUT/db-$KIND-$stamp.dump"
docker run --rm -v "$APP-${ENV}_storage:/s:ro" -v "$OUT:/b" alpine:3 \
  tar -czf "/b/files-$KIND-$stamp.tar.gz" -C /s .
cp "$DIR/stack.env" "$OUT/stack.env-$stamp"

find "$OUT" -type f -mtime +7 -delete # 7 days locally

# off-site: the app's OWN bucket (never SIGRAK's); restic.env (600) holds
# RESTIC_REPOSITORY, RESTIC_PASSWORD_FILE and the bucket keys
if [ -f "$DIR/restic.env" ]; then
  set -a; . "$DIR/restic.env"; set +a
  restic backup --quiet --tag "$APP-$ENV" "$OUT"
  restic forget --quiet --tag "$APP-$ENV" --keep-daily 14 --keep-weekly 8 --keep-monthly 12 --prune
fi
echo "backup $APP-$ENV $KIND $stamp ok"
```

Schedule it (`/etc/cron.d/<app>-backup`, at a quiet time that does not overlap SIGRAK's backups):

```
17 2 * * * root /opt/apps/<app>/production/deploy/server/backup.sh production daily >> /var/log/<app>-backup.log 2>&1
```

Practise a restore once (`pg_restore -c` into a scratch database) before calling it done.

### `deploy/server/check-app` (read-only)

The server's `check.sh` runs `/opt/apps/<app>/check-app` and shows it under "App: <app>". Link it once:
`sudo ln -s /opt/apps/<app>/src/deploy/server/check-app /opt/apps/<app>/check-app`.

```bash
#!/usr/bin/env bash
# Contract: read-only; prints [ok]/[--]/[!!] lines and NEXT: steps; exit 0 when fine; under 120 s.
set -uo pipefail
APP=<app>
ROOT="${APPS_ROOT:-/opt/apps}/$APP"
rc=0
for env in staging production; do
  [ -d "$ROOT/$env" ] || continue
  project="$APP-$env"
  unhealthy="$(docker ps --filter "label=com.docker.compose.project=$project" --filter health=unhealthy -q | wc -l)"
  running="$(docker ps --filter "label=com.docker.compose.project=$project" --filter status=running -q | wc -l)"
  if [ "$running" -eq 0 ]; then
    echo "  [!!] $env: no container running"; rc=1
    echo "NEXT: sudo $ROOT/src/deploy/server/deploy.sh $env \$(sed -n 's/^APP_TAG=//p' $ROOT/$env/stack.env)"
  elif [ "$unhealthy" -gt 0 ]; then
    echo "  [!!] $env: $unhealthy unhealthy container(s)"; rc=1
    echo "NEXT: docker ps --filter label=com.docker.compose.project=$project"
  else
    echo "  [ok] $env: $running container(s) running and healthy"
  fi
  port="$(sed -n 's/^APP_PORT=//p' "$ROOT/$env/stack.env" 2>/dev/null)"
  if [ -n "$port" ] && curl -fsS -m 5 -o /dev/null "http://127.0.0.1:$port/up"; then
    echo "  [ok] $env: /up answers on 127.0.0.1:$port"
  else
    echo "  [!!] $env: /up does not answer"; rc=1
  fi
  if [ -z "$(find "$ROOT/$env/backups" -type f -name 'db-*' -mtime -2 2>/dev/null | head -n 1)" ]; then
    echo "  [--] $env: no database backup from the last 2 days"
    echo "NEXT: sudo $ROOT/$env/deploy/server/backup.sh $env"
    [ "$env" = production ] && rc=1
  fi
done
exit "$rc"
```

---

## 7. Version A: on `sigrak-1`, next to SIGRAK

`sigrak-1` (8 cores, 24 GB) is already prepared by SIGRAK (Docker, cloudflared, firewall, Cockpit, tmux,
auditd, CrowdSec, `/opt/apps/PORTS`). Nothing is installed on the host for this app.

**Resources.** SIGRAK's memory limits are sized for the whole server (about 20.3 of 23 GiB). The owner
accepts that this app competes with SIGRAK for CPU and RAM. SIGRAK already wins CPU under load by itself:
each of its user-facing containers carries four times the weight of a container without a setting, its
background containers twice (D-671, D-674); this app sets nothing for that. Still:

- keep the memory limits in §4: memory, unlike CPU, cannot be shared gracefully; without a limit the
  kernel's OOM killer may pick SIGRAK's PostgreSQL;
- start small (`WEB_WORKERS=2–4`, `DB_SHARED_BUFFERS=256MB`) and raise only after watching Netdata;
- schedule heavy jobs and backups outside school hours.

**Signs it is time for Version B** (Netdata on `netdata.sigrak.com`): RAM "available" below 2 GB for
long periods, swap in use, CPU above 70 % at busy hours, CPU steal rising, or SIGRAK pages getting slower
while this app is busy.

**The SIGRAK side** is in SIGRAK's repository, `docs/server/aplikasi-lain.md` (Indonesian): ports, the
CPU check, GlitchTip, monitoring and what this app must never do on `sigrak-1`. In short, its compose file
never uses `network_mode: host` or `container:…`, `privileged`, `pid`/`ipc`/`userns_mode: host`,
`cap_add`, `devices`, unconfined `security_opt`, the Docker socket, SIGRAK's volumes (`sigrak-*`),
`volumes_from` a SIGRAK container, bind mounts under `/opt/apps/sigrak`, or any `sigrak-*` network,
and no project or container name starting with `sigrak-`.

**Steps (owner, on `sigrak-1`):**

```bash
sudo bash /opt/apps/sigrak/src/deploy/server/base/check.sh      # free RAM/disk, taken ports
sudo cat /opt/apps/PORTS                                         # SIGRAK uses 8192-8199: take the next free one from the top, e.g. 8191
```

1. Deploy key: create a read-only key for the app repository, SSH alias `github-<app>` in
   `/root/.ssh/config`, then `git clone github-<app>:<owner>/<app>.git /opt/apps/<app>/src`.
2. GHCR: the server is already logged in to `ghcr.io` with a read-only token (`read:packages`) of the
   `<owner>` account; it can pull this app's image if the package belongs to the same account. Otherwise
   `docker login ghcr.io` with a read-only token.
3. `sudo mkdir -p /opt/apps/<app>/production/backups`, write `stack.env` (mode 600; secrets from
   `openssl rand -hex 32`, `APP_KEY` from `php artisan key:generate --show` on a laptop), `APP_ENV=production`,
   `APP_PORT=<port>`, `APP_TAG=<first tag>`.
4. Add `<port> <app>-production <app>.<domain>` to `/opt/apps/PORTS`.
5. `sudo /opt/apps/<app>/src/deploy/server/deploy.sh production <tag>`.
6. Cloudflare: on **sigrak-1's existing tunnel** add the public hostname `<app>.<domain>` →
   `http://127.0.0.1:<port>` (the domain must be in the same Cloudflare account). Admin-only paths or a
   staging hostname: add a Cloudflare Access application first, then the hostname.
7. Link `check-app` (§6), add the cron line (§6), then `sudo bash /opt/apps/sigrak/src/deploy/server/base/check.sh`.
8. Monitoring: §10, "Version A".

Not covered: SIGRAK's standby server `sigrak-2` and SIGRAK's backup jobs do not include this app; it has
its own backups (§6). SIGRAK's CrowdSec reads only SIGRAK's nginx logs; this app relies on Cloudflare's
WAF and rate limiting rules for its hostname.

---

## 8. Version B: on its own VPS

Prepare the VPS the same way SIGRAK's servers were prepared (Ubuntu Server 26.04).

1. **Base layer.** Copy SIGRAK's app-neutral base scripts to the new server (from the SIGRAK checkout on
   `sigrak-1`, `/opt/apps/sigrak/src/deploy/server/base/`, or from a laptop clone): `setup.sh` and
   `check.sh`. Keep a copy in this app's repository as well, under `deploy/server/base/`, with the SIGRAK
   commit it came from in the first line. Then:

   ```bash
   sudo SERVER_NAME=<app>-1 DOMAIN=<domain> ADMIN_USER=<your account> bash setup.sh
   ```

   It installs Docker (compose, buildx, live-restore), cloudflared, Cockpit on 127.0.0.1, unattended
   security updates, swap, log limits, ufw (deny incoming), and `/opt/apps` with `PORTS`. It never cuts off
   SSH: the SSH port is closed only later with `CLOSE_SSH=1`, from an SSH session that came through the
   tunnel.

2. **Tunnel.** One tunnel per VPS: create a new tunnel `<app>-1` in Cloudflare, run
   `sudo cloudflared service install <token>` on the server. Hostnames: `<app>.<domain>` →
   `http://127.0.0.1:<port>`, `ssh-<app>-1.<domain>` (SSH, behind Access), `konsol-<app>-1.<domain>`
   (Cockpit, behind Access). Once SSH through the tunnel works: `sudo CLOSE_SSH=1 bash setup.sh`.

3. **Server extras** (SIGRAK's layer B, short version, by hand):

   ```bash
   sudo apt-get install -y tmux btop ncdu chrony needrestart zram-tools auditd lynis
   echo 'vm.overcommit_memory = 1' | sudo tee /etc/sysctl.d/90-redis.conf && sudo sysctl --system   # Redis
   ```

4. **App.** Same as Version A steps 1–7, with `8199` as the port (first app on this server) and the new
   tunnel. GHCR: `docker login ghcr.io` with a read-only `read:packages` token kept in the password
   manager.

5. **Resources.** The app owns the server: raise the limits in `stack.env` (`WEB_WORKERS`, `WEB_CPUS`,
   `HORIZON_CPUS`, `DB_MEMORY`, `DB_SHARED_BUFFERS` about 25 % of the RAM given to PostgreSQL), leaving
   about 15 % of RAM for the OS and page cache.

6. **Monitoring:** §10, "Version B".

---

## 9. Moving from Version A to Version B

Nothing in the image or the repository changes; only the server, the tunnel route and two monitoring
settings do.

1. Prepare the new VPS (§8 steps 1–3), clone the repository, log in to GHCR, copy `stack.env` (through
   the password manager, never chat) and change `APP_PORT` if needed.
2. Deploy the **same tag** that runs on `sigrak-1`, then stop it again (`dc down`), so images and volumes
   exist.
3. Maintenance window: on `sigrak-1` run `dc exec web php artisan down`, then
   `backup.sh production pre-deploy`.
4. Copy the newest `db-*.dump` and `files-*.tar.gz` to the new server (`scp` through the tunnel); restore:
   `dc up -d db`, `dc exec -T db pg_restore -U <app> -d <app> -c < db-….dump`, and untar the files into
   the `storage` volume.
5. `deploy.sh production <tag>` on the new server; test it on `http://127.0.0.1:<port>/up`.
6. Cloudflare: remove `<app>.<domain>` from sigrak-1's tunnel and add it to the new tunnel (same hostname,
   so users notice nothing).
7. Monitoring: switch GlitchTip from the internal network to the public ingest route (§10 "Version B");
   Uptime Kuma needs no change (it checks the public hostname).
8. On `sigrak-1`: keep the old stack stopped (`dc down`, volumes kept) for 7 days, then remove it with its
   volumes, its `/opt/apps/PORTS` line, its cron line and `/opt/apps/<app>`.

---

## 10. Sharing SIGRAK's ops panels (sigrak-ops on `sigrak-1`)

SIGRAK's `sigrak-ops` project (GlitchTip, Uptime Kuma, Netdata, PgHero, Portainer, Backrest) can serve
other apps too. Every panel is behind Cloudflare Access (owner only). Keep the apps apart like this:

| Panel | How this app is kept apart |
| --- | --- |
| GlitchTip | Its own organization `<app>` with projects `<app>-server` and `<app>-browser`, own DSNs, own alert rules and rate limits; this app's people are never invited to SIGRAK's organization; 2FA on every account; `SENTRY_ENVIRONMENT` tells staging and production apart |
| Uptime Kuma | A monitor group `<app>` and, if wanted, its own status page; same Telegram notification |
| Netdata | Version A: sees this app's containers automatically (names `<app>-production-*`). Version B: its own Netdata on that VPS |
| PgHero, Portainer, Backrest | Not shared: SIGRAK's only (D-671). This app keeps its own backups (§6) |

**Never** join this app to any `sigrak-*` network (`sigrak-ops-ingest`, `sigrak-ops-probe` and the
rest): SIGRAK's app containers and databases sit on them, so this app could reach SIGRAK directly, around
SIGRAK's nginx. SIGRAK's `networks.sh` reports any foreign container on them.

**Personal data in error events** (before this app gets a DSN, as SIGRAK, D-403): `send_default_pii`
false (`SENTRY_SEND_DEFAULT_PII=false`), no request bodies (`max_request_body_size` `never`), no SQL
bindings in breadcrumbs (`breadcrumbs.sql_bindings` false), and a `before_send` that removes names, ID
numbers, email, phone, IP, cookies, tokens and form contents.

### Version A (same server)

- **GlitchTip:** a dedicated internal network `<app>-ops-ingest` that only this app and `glitchtip-ingest`
  join. `glitchtip-ingest` is a small proxy in `sigrak-ops` that passes only the error-sending requests
  (`POST /api/<id>/envelope/` and `/store/`), so this app never reaches GlitchTip's login or API. Nothing
  changes in SIGRAK's repository: the owner adds `<app>` to `OPS_APPS` in `/opt/apps/sigrak/ops/stack.env`,
  runs `sudo bash /opt/apps/sigrak/src/deploy/ops/networks.sh --apps` (it makes the network) and adds the
  app to the server-side override `/opt/apps/sigrak/ops/compose.apps.yaml`. The exact steps are in
  SIGRAK's `docs/server/aplikasi-lain.md`. In this app:

  ```yaml
  services:
    web: { networks: [default, ops-ingest] }
    horizon: { networks: [default, ops-ingest] }
    scheduler: { networks: [default, ops-ingest] }
  networks:
    ops-ingest:
      name: <app>-ops-ingest
      external: true
  ```

  DSN: `SENTRY_LARAVEL_DSN=http://<key>@glitchtip:8000/<project id>`.
- **Uptime Kuma:** HTTP monitor `https://<app>.<domain>/up` (proves the tunnel works too); optionally
  "Docker container" monitors for `horizon` and `db`.
- **Netdata:** nothing to do.

### Version B (other server)

- **GlitchTip, public ingest:** the SDK sends events to `https://glitchtip.sigrak.com`. Because
  `glitchtip.sigrak.com` sits behind Access, the owner adds in Cloudflare Access a second application for
  only the ingest paths of this app's projects, with a **Bypass** policy:
  `glitchtip.sigrak.com/api/<project id>/envelope/` and `glitchtip.sigrak.com/api/<project id>/store/`.
  The rest of GlitchTip stays behind the login. With the bypass the owner also adds a Cloudflare rule
  that allows only `POST` on exactly those two paths (rate limit and method). DSN:
  `SENTRY_LARAVEL_DSN=https://<key>@glitchtip.sigrak.com/<project id>`.
- **Uptime Kuma:** the same public monitor; nothing changes on a move.
- **Netdata:** run Netdata on the new VPS (same settings as SIGRAK's: telemetry off, never claimed to
  Netdata Cloud, port on 127.0.0.1) behind `netdata-<app>-1.<domain>` in the ops Access application;
  same Telegram alerts.

### Browser errors (both versions)

Do not put the GlitchTip host in the browser. Like SIGRAK, send browser errors to the app itself and
forward them from the server: in the frontend SDK set `tunnel: '/errors'`; a Laravel route `POST /errors`
(throttled, size-limited) checks the project ID, strips personal data and forwards the envelope to the
`<app>-browser` DSN.

---

## Checklist

- [ ] `image.yml` builds, Trivy passes, image `ghcr.io/<owner>/<app>:<12 chars>` exists
- [ ] Image runs read-only as a non-root user; `/up` answers; `OCTANE_WORKERS` matches the cores `web` should use
- [ ] `/opt/apps/<app>/{src,production}` on the server, `stack.env` mode 600, PORTS line added
- [ ] `deploy.sh production <tag>` and `deploy.sh production --rollback` both tried on staging first
- [ ] Tunnel hostname works; admin and staging hostnames behind Access
- [ ] `check.sh` shows "App: <app>" with `[ok]` lines
- [ ] Daily backup runs, off-site copy in the app's own bucket, one restore practised
- [ ] GlitchTip projects, Uptime Kuma monitor, Netdata view in place (§10)
