#!/usr/bin/env bash
# SPMB — setup script for a Claude Code cloud environment (any Claude account).
#
# The environment's "Setup script" field only needs this bootstrap (docs/cloud-environment.md):
#
#   if [ -f spmb/.claude/cloud/setup.sh ]; then bash spmb/.claude/cloud/setup.sh; else echo "spmb/.claude/cloud/setup.sh not found"; fi
#
# It runs as root after the repository is cloned, from the folder that holds the checkout
# (so the repository is ./spmb). It installs PHP 8.5.13+ and Node.js 24 (D-069) and MySQL,
# tunes MySQL for tests, creates the dev and test databases, installs dependencies, builds the
# frontend and runs `spmb:install --demo`. Safe to run again. Never put secrets in this file.
set -e
export DEBIAN_FRONTEND=noninteractive
apt-get update -qq
apt-get install -y -qq ca-certificates curl mysql-server
# PHP 8.5.13+ (D-069) from packages.sury.org (the ondrej/php PPA is frozen and flaky)
rm -f /etc/apt/sources.list.d/ondrej-ubuntu-php-*.sources /etc/apt/sources.list.d/ondrej-ubuntu-php-*.list
curl -fsSLo /tmp/debsuryorg-archive-keyring.deb https://packages.sury.org/debsuryorg-archive-keyring.deb
dpkg -i /tmp/debsuryorg-archive-keyring.deb
echo "deb [signed-by=/usr/share/keyrings/debsuryorg-archive-keyring.gpg] https://packages.sury.org/php/ $(. /etc/os-release && echo "$VERSION_CODENAME") main" > /etc/apt/sources.list.d/php.list
apt-get update -qq
apt-get install -y -qq -o Acquire::Retries=5 php8.5-cli php8.5-intl php8.5-mbstring php8.5-mysql php8.5-gd php8.5-zip php8.5-xml php8.5-curl
update-alternatives --set php /usr/bin/php8.5
# Node.js 24 (D-069) from NodeSource; point the image's own node links at it
curl -fsSL https://deb.nodesource.com/setup_24.x | bash -
apt-get install -y -qq nodejs
for d in /opt/node22/bin /usr/local/bin; do
  for b in node npm npx; do
    if [ -e "$d/$b" ]; then ln -sf "/usr/bin/$b" "$d/$b"; fi
  done
done
# MySQL for a throwaway container (D-113): buffer pool ~27% of RAM, no fsync per commit, no
# binary log, no doublewrite. Fast for tests; never use these settings on a server.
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
if [ -d spmb ]; then
  cd spmb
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
  pw="Dev-$(openssl rand -hex 8)-2027!"
  if php spark spmb:install --demo --username superadmin --email super@demo.test \
      --name "Pengelola Sistem" --password "$pw" </dev/null; then
    echo "superadmin / super@demo.test : $pw" > /root/spmb-superadmin.txt
  else
    echo "spmb:install failed; run it manually (docs/development.md)"
  fi
  cd ..
fi
