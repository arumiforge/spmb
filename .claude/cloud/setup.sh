#!/usr/bin/env bash
# SPMB — setup script for a Claude Code cloud environment (any Claude account).
#
# The environment's "Setup script" field only needs this bootstrap (docs/cloud-environment.md):
#
#   if [ -f spmb/.claude/cloud/setup.sh ]; then bash spmb/.claude/cloud/setup.sh; else echo "spmb/.claude/cloud/setup.sh not found"; fi
#
# It runs as root after the repository is cloned. It is stack-aware (D-174):
#
# - composer.json requires laravel/framework (the rewrite, D-164) → PHP, Node, PostgreSQL, Valkey and FrankenPHP at
#   the versions in stack.env; PostgreSQL tuned for throwaway tests; central, reference, template and per-worker test
#   databases; composer install, npm ci, build, .env, demo install.
# - otherwise (CodeIgniter 4, until rewrite stage 1 replaces it) → the CI4 path exactly as before (PHP 8.5, Node 24,
#   MySQL, demo install), plus PostgreSQL, Valkey and FrankenPHP so the session can start the Laravel skeleton.
#
# Safe to run again (also by hand inside a session: `bash .claude/cloud/setup.sh`). Never put secrets in this file.
set -euo pipefail
export DEBIAN_FRONTEND=noninteractive

repo=$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)

# Versions: stack.env is the single source; the defaults only cover branches older than the file.
PHP_VERSION=8.5 NODE_VERSION=26 POSTGRES_VERSION=18 VALKEY_VERSION=9.2.2 FRANKENPHP_VERSION=1.14.1
if [ -f "$repo/stack.env" ]; then
  set -a
  # shellcheck disable=SC1091
  . "$repo/stack.env"
  set +a
fi

stack=ci4
if [ -f "$repo/composer.json" ] && grep -q '"laravel/framework"' "$repo/composer.json"; then stack=laravel; fi

log() { printf '\n==> %s\n' "$*"; }
apt_install() { apt-get install -y -qq -o Acquire::Retries=5 "$@" >/dev/null; }

log "SPMB setup: stack=$stack (repository $repo)"
apt-get update -qq
apt_install ca-certificates curl gnupg lsb-release
# shellcheck disable=SC1091
codename=$(. /etc/os-release && echo "$VERSION_CODENAME")

install_php() {
  log "PHP $PHP_VERSION"
  # packages.sury.org (the ondrej/php PPA is frozen and flaky)
  rm -f /etc/apt/sources.list.d/ondrej-ubuntu-php-*.sources /etc/apt/sources.list.d/ondrej-ubuntu-php-*.list
  if [ ! -f /usr/share/keyrings/debsuryorg-archive-keyring.gpg ]; then
    curl -fsSLo /tmp/debsuryorg-archive-keyring.deb https://packages.sury.org/debsuryorg-archive-keyring.deb
    dpkg -i /tmp/debsuryorg-archive-keyring.deb >/dev/null
  fi
  echo "deb [signed-by=/usr/share/keyrings/debsuryorg-archive-keyring.gpg] https://packages.sury.org/php/ $codename main" \
    > /etc/apt/sources.list.d/php.list
  apt-get update -qq
  local p=php$PHP_VERSION
  # cli brings pcntl/posix; common brings exif, fileinfo; mysql stays for the CI4 path.
  apt_install "$p-cli" "$p-common" "$p-intl" "$p-mbstring" "$p-gd" "$p-zip" "$p-xml" "$p-curl" "$p-bcmath" \
    "$p-pgsql" "$p-redis" "$p-mysql" "$p-sqlite3"
  update-alternatives --set php "/usr/bin/php$PHP_VERSION"
}

install_node() {
  local major=$1
  if node -v 2>/dev/null | grep -q "^v$major\."; then log "Node $(node -v) already in place"; return; fi
  log "Node $major (NodeSource)"
  curl -fsSL "https://deb.nodesource.com/setup_$major.x" | bash - >/dev/null
  apt_install nodejs
  # point the image's own node links at it
  for d in /opt/node22/bin /usr/local/bin; do
    for b in node npm npx; do
      if [ -e "$d/$b" ]; then ln -sf "/usr/bin/$b" "$d/$b"; fi
    done
  done
}

install_postgres() {
  local v=$POSTGRES_VERSION key=/usr/share/postgresql-common/pgdg/apt.postgresql.org.asc
  log "PostgreSQL $v (PGDG)"
  if [ ! -x "/usr/lib/postgresql/$v/bin/postgres" ]; then
    install -d "$(dirname "$key")"
    curl -fsSLo "$key" https://www.postgresql.org/media/keys/ACCC4CF8.asc
    echo "deb [signed-by=$key] https://apt.postgresql.org/pub/repos/apt $codename-pgdg main" \
      > /etc/apt/sources.list.d/pgdg.list
    apt-get update -qq
    apt_install "postgresql-$v" "postgresql-client-$v"
  fi
  # The image may ship an empty older cluster on 5432: park it on another port, never started.
  local other
  for other in /etc/postgresql/*/main; do
    [ -d "$other" ] || continue
    local ov; ov=$(basename "$(dirname "$other")")
    [ "$ov" = "$v" ] && continue
    pg_ctlcluster "$ov" main stop 2>/dev/null || true
    sed -i 's/^#\?port = .*/port = 5434/' "$other/postgresql.conf"
    echo manual > "$other/start.conf"
  done
  if [ ! -f "/etc/postgresql/$v/main/postgresql.conf" ]; then
    rm -rf "/etc/postgresql/$v/main" "/var/lib/postgresql/$v/main"
    pg_createcluster "$v" main --port 5432 >/dev/null
  fi
  # Throwaway test container only (D-174): no fsync, no synchronous commit, no full-page writes. NEVER on a server.
  local mem_mb; mem_mb=$(awk '/MemTotal/ {print int($2/1024)}' /proc/meminfo)
  cat > "/etc/postgresql/$v/main/conf.d/zz-spmb-session.conf" <<CONF
# SPMB cloud session: tuned for disposable test data only. Never use these settings on a server.
port = 5432
listen_addresses = 'localhost'
max_connections = 300
shared_buffers = $(( mem_mb / 4 ))MB
work_mem = 16MB
maintenance_work_mem = 256MB
fsync = off
synchronous_commit = off
full_page_writes = off
wal_level = minimal
max_wal_senders = 0
CONF
  pg_ctlcluster "$v" main restart 2>/dev/null || pg_ctlcluster "$v" main start
  pg_isready -q -p 5432 -t 30
}

pg() { su postgres -c "psql -p 5432 -qtAX -c \"$1\""; }

create_databases() {
  log "PostgreSQL role and databases"
  # Role spmb/spmb (local, disposable). CREATEDB: tests clone template databases per worker (rewrite plan §9).
  if [ "$(pg "SELECT 1 FROM pg_roles WHERE rolname = 'spmb'")" != 1 ]; then
    pg "CREATE ROLE spmb LOGIN CREATEDB PASSWORD 'spmb'"
  fi
  local workers db
  workers=$(nproc)
  # dev: central, reference, tenant template; tests: shared reference, tenant template, one central per worker
  for db in spmb_central spmb_reference spmb_template spmb_test_reference spmb_test_template $(seq -f 'spmb_test_%g' 1 "$workers"); do
    if [ "$(pg "SELECT 1 FROM pg_database WHERE datname = '$db'")" != 1 ]; then
      su postgres -c "createdb -p 5432 -O spmb $db"
    fi
  done
  pg "ALTER DATABASE spmb_template IS_TEMPLATE true" || true
  pg "ALTER DATABASE spmb_test_template IS_TEMPLATE true" || true
}

install_valkey() {
  local v=$VALKEY_VERSION dir=/opt/valkey-$VALKEY_VERSION
  if [ ! -x "$dir/bin/valkey-server" ]; then
    log "Valkey $v"
    # No Valkey package in Ubuntu 24.04: the official release tarball (BSD-3-Clause).
    local arch; arch=$(uname -m)
    rm -rf "$dir" && mkdir -p "$dir"
    curl -fsSL "https://download.valkey.io/releases/valkey-$v-$codename-$arch.tar.gz" | tar -xz -C "$dir" --strip-components=1
  fi
  ln -sf "$dir"/bin/valkey-* /usr/local/bin/
}

install_frankenphp() {
  local v=$FRANKENPHP_VERSION
  if frankenphp version 2>/dev/null | grep -q "v$v"; then return; fi
  log "FrankenPHP $v (static binary)"
  curl -fsSLo /usr/local/bin/frankenphp "https://github.com/php/frankenphp/releases/download/v$v/frankenphp-linux-$(uname -m)"
  chmod +x /usr/local/bin/frankenphp
}

write_services_helper() {
  # Services do not survive an idle container; `spmb-services` starts them again (docs/cloud-environment.md).
  cat > /usr/local/bin/spmb-services <<SVC
#!/usr/bin/env bash
# Start the SPMB session services again after the container was idle (written by .claude/cloud/setup.sh).
if command -v mysqld >/dev/null 2>&1; then service mysql start >/dev/null 2>&1 || true; fi
pg_ctlcluster $POSTGRES_VERSION main start >/dev/null 2>&1 || true
valkey-cli ping >/dev/null 2>&1 || valkey-server --daemonize yes --save '' --appendonly no --bind 127.0.0.1 --logfile /var/log/valkey.log
for _ in 1 2 3 4 5 6 7 8 9 10; do valkey-cli ping >/dev/null 2>&1 && break; sleep 1; done
printf 'postgresql: %s | valkey: %s' "\$(pg_isready -p 5432 | sed 's/.* - //')" "\$(valkey-cli ping 2>&1)"
if command -v mysqladmin >/dev/null 2>&1; then printf ' | mysql: %s' "\$(mysqladmin ping 2>&1)"; fi
echo
SVC
  chmod +x /usr/local/bin/spmb-services
  /usr/local/bin/spmb-services
}

# ---------------------------------------------------------------------------------------------------------------
# CI4 path: unchanged from before the rewrite (D-074, D-113), until stage 1 replaces the CodeIgniter code.
ci4_mysql() {
  log "MySQL (CI4 path)"
  apt_install mysql-server
  # MySQL for a throwaway container (D-113): buffer pool ~27% of RAM, no fsync per commit, no
  # binary log, no doublewrite. Fast for tests; never use these settings on a server.
  local mem_mb pool_mb
  mem_mb=$(awk '/MemTotal/ {print int($2/1024)}' /proc/meminfo)
  pool_mb=$(( mem_mb * 27 / 100 / 128 * 128 ))
  [ "$pool_mb" -ge 256 ] || pool_mb=256
  cat > /etc/mysql/mysql.conf.d/zz-spmb-session.cnf <<CNF
[mysqld]
innodb_buffer_pool_size = ${pool_mb}M
innodb_flush_log_at_trx_commit = 0
innodb_doublewrite = 0
sync_binlog = 0
disable_log_bin
performance_schema = OFF
max_connections = 300
CNF
  service mysql restart || service mysql start
  mysql -e "CREATE DATABASE IF NOT EXISTS spmb CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
  mysql -e "CREATE DATABASE IF NOT EXISTS spmb_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
  mysql -e "CREATE USER IF NOT EXISTS 'spmb'@'localhost' IDENTIFIED BY 'spmb'"
  # spmb_test plus one database per parallel test worker / agent worktree (spmb_test_1, spmb_test_a1_2, …)
  mysql -e "GRANT ALL ON spmb.* TO 'spmb'@'localhost'; GRANT ALL ON \`spmb\\_test%\`.* TO 'spmb'@'localhost'"
}

ci4_app() {
  log "CI4 app: dependencies, build, demo install"
  cd "$repo"
  export COMPOSER_ALLOW_SUPERUSER=1
  composer install --no-interaction --no-progress
  npm ci --no-audit --no-fund
  npm run build
  if [ ! -f .env ]; then
    cp env .env
    cat >> .env <<'ENV'
CI_ENVIRONMENT = development
app.baseURL = 'http://localhost:8080/'
database.default.hostname = 127.0.0.1
database.default.database = spmb
database.default.username = spmb
database.default.password = spmb
database.default.DBDriver = MySQLi
database.default.charset = utf8mb4
database.default.DBCollat = utf8mb4_unicode_ci
database.tests.hostname = 127.0.0.1
database.tests.database = spmb_test
database.tests.username = spmb
database.tests.password = spmb
database.tests.DBDriver = MySQLi
database.tests.charset = utf8mb4
database.tests.DBCollat = utf8mb4_unicode_ci
ENV
    php spark key:generate
  fi
  # Dev Super Admin gets a random password, kept only inside this container.
  local pw; pw="Dev-$(openssl rand -hex 8)-2027!"
  if php spark spmb:install --demo --username superadmin --email super@demo.test \
      --name "Pengelola Sistem" --password "$pw" </dev/null; then
    echo "superadmin / super@demo.test : $pw" > /root/spmb-superadmin.txt
  else
    echo "spmb:install failed; run php spark spmb:install --demo manually"
  fi
}

# ---------------------------------------------------------------------------------------------------------------
# Laravel path (rewrite, D-164…).
set_env() { # set_env KEY VALUE: replace or append one line in .env
  if grep -q "^$1=" .env; then sed -i "s|^$1=.*|$1=$2|" .env; else echo "$1=$2" >> .env; fi
}

laravel_app() {
  log "Laravel app: dependencies, build, .env, demo install"
  cd "$repo"
  export COMPOSER_ALLOW_SUPERUSER=1
  composer install --no-interaction --no-progress
  npm ci --no-audit --no-fund
  npm run build
  if [ ! -f .env ]; then
    cp .env.example .env
    # Local, disposable values only (rewrite plan §2 and §9); real environments get theirs on the server.
    set_env APP_ENV local
    set_env APP_URL http://localhost:8000
    set_env CENTRAL_DOMAINS localhost,127.0.0.1
    set_env DB_CONNECTION central
    set_env DB_HOST 127.0.0.1
    set_env DB_PORT 5432
    set_env DB_DATABASE spmb_central
    set_env DB_USERNAME spmb
    set_env DB_PASSWORD spmb
    set_env REFERENCE_DB_DATABASE spmb_reference
    set_env TENANT_DB_TEMPLATE spmb_template
    set_env REDIS_CLIENT phpredis
    set_env REDIS_HOST 127.0.0.1
    set_env REDIS_PORT 6379
    set_env CACHE_STORE redis
    set_env SESSION_DRIVER redis
    set_env QUEUE_CONNECTION redis
    set_env PDF_GOTENBERG_URL ""
    php artisan key:generate --force
  fi
  if php artisan list --raw 2>/dev/null | grep -q '^spmb:install'; then
    php artisan spmb:install --demo --no-interaction
  else
    php artisan migrate --force --no-interaction
  fi
}

# ---------------------------------------------------------------------------------------------------------------
install_php
install_postgres
create_databases
install_valkey
install_frankenphp
if [ "$stack" = laravel ]; then
  install_node "$NODE_VERSION"
  write_services_helper
  [ -d "$repo" ] && laravel_app
else
  install_node 24 # D-069, CI4 path unchanged
  ci4_mysql
  write_services_helper
  [ -d "$repo" ] && ci4_app
fi
log "SPMB setup done ($stack): php $(php -r 'echo PHP_VERSION;'), node $(node -v), $(psql --version | awk '{print "postgresql " $3}'), $(valkey-server --version | awk '{print $1 " " $3}'), $(frankenphp version | awk '{print "frankenphp " $2}')"
