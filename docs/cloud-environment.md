# Claude cloud environment (any Claude account)

Claude accounts share nothing but this repository (`spmb-session`). Each account that works
on SPMB in Claude Code on the web needs its own cloud environment, set up once as below. The
setup itself lives in the repository (`.claude/cloud/setup.sh`), so every account stays in step:
change the script here, not in each account.

Official reference: <https://code.claude.com/docs/en/cloud-environments>.

## One-time setup in a new account

1. **GitHub**: connect GitHub in claude.ai with access to `arumiforge/spmb` (private), and make
   sure the Claude GitHub App is installed on the repository.
2. **Create the environment**: in a Claude Code session, open the cloud environment menu in the
   session's title bar → add a new environment (or Edit an existing one).

| Setting | Value |
| --- | --- |
| Name | `SPMB` |
| Repositories | `arumiforge/spmb` |
| Network access | Full (unrestricted). If the account must use Limited, allow at least the hosts listed below and keep "Allow package managers" ticked |
| Environment variables | `COMPOSER_ALLOW_SUPERUSER=1` and `TZ=Asia/Jakarta` (no secrets here: they are stored in plain text) |
| Setup script | the bootstrap line below |

Setup script (paste exactly; it runs the script from the repository):

```bash
if [ -f spmb/.claude/cloud/setup.sh ]; then bash spmb/.claude/cloud/setup.sh; else echo "spmb/.claude/cloud/setup.sh not found"; fi
```

The field holds only this line: every step lives in the repository script, so a new stack reaches every account
with the branch that changes it (D-174).

3. **Start a new session** on the environment. The setup script runs only when a container is built
   fresh; a resumed session keeps its old container. When it finishes (the last line reads
   `==> SPMB setup done (<stack>): php …, node …, postgresql …, Valkey …, frankenphp …`):
   - PHP 8.5, PostgreSQL 18 (port 5432, user `spmb`/`spmb`), Valkey 9 (port 6379) and FrankenPHP are installed;
   - on the Laravel path (rewrite, D-164): Node 26, `.env` with local values, dependencies, build and the demo
     install (`php artisan spmb:install --demo` once it exists, otherwise `migrate`);
   - on the CI4 path (`main` until rewrite stage 1): Node 24, MySQL with `spmb`/`spmb_test`, `.env`, build and
     `spmb:install --demo` as before; the dev Super Admin password is in `/root/spmb-superadmin.txt`.
4. **Begin work with the `spmb-session` skill** (git identity Arumi Studios, hooks, `docs/progress.md`).

## What the script does

`.claude/cloud/setup.sh` runs as root from the folder that holds the checkout (D-074, D-174). It reads the versions
from `stack.env` (D-173) and picks the path from `composer.json`:

| Step | Laravel path (`laravel/framework` required) | CI4 path (otherwise) |
| --- | --- | --- |
| PHP | `php<PHP_VERSION>-{cli,common,intl,mbstring,gd,zip,xml,curl,bcmath,pgsql,redis,mysql,sqlite3}` from packages.sury.org | same |
| PostgreSQL | `postgresql-<POSTGRES_VERSION>` from apt.postgresql.org; the image's older cluster is parked on port 5434 and never started | same (ready for stage 1) |
| Test tuning | `conf.d/zz-spmb-session.conf`: `fsync`, `synchronous_commit`, `full_page_writes` off, `wal_level = minimal`, a quarter of RAM as shared buffers. **Throwaway containers only; never on a server** | same |
| Databases | role `spmb` (CREATEDB); `spmb_central`, `spmb_reference`, `spmb_template` (template), `spmb_test_reference`, `spmb_test_template` (template), `spmb_test_<n>` for each CPU (parallel test workers, `docs/rewrite-plan.md` §9.2) | same |
| Valkey | release tarball `valkey-<VALKEY_VERSION>-<codename>-<arch>` into `/opt/valkey-<version>` (Ubuntu 24.04 only packages 7.2) | same |
| FrankenPHP | static binary `frankenphp-linux-<arch>` of `FRANKENPHP_VERSION` | same |
| Node | NodeSource `NODE_VERSION` | NodeSource 24 |
| MySQL | — | tuned for tests, `spmb`, `spmb_test%` |
| App | `composer install`, `npm ci`, `npm run build`, `.env` from `.env.example` (central/reference/template databases, Valkey for cache, sessions and queues), `key:generate`, demo install | `composer install`, `npm ci`, `npm run build`, `.env`, `spark key:generate`, `spmb:install --demo` |
| Services helper | `/usr/local/bin/spmb-services` starts PostgreSQL, Valkey (and MySQL while it exists) after an idle container | same |

It is idempotent: running it again changes nothing that is already in place. Inside a session it can be run by hand
(`bash .claude/cloud/setup.sh` from the repository, or from its parent folder) after a branch changes the stack, for
example right after rewrite stage 1 replaces `composer.json`.

## Hosts needed with Limited network access

Package registries (Packagist, npm) are covered by "Allow package managers". Add:

| Host | Why |
| --- | --- |
| `github.com`, `api.github.com`, `codeload.github.com`, `objects.githubusercontent.com` | Composer downloads package archives from GitHub; FrankenPHP binary |
| `packages.sury.org` | PHP packages and their signing key |
| `deb.nodesource.com` | Node.js |
| `apt.postgresql.org`, `www.postgresql.org` | PostgreSQL packages and their signing key |
| `download.valkey.io` | Valkey release tarballs |
| `registry-1.docker.io`, `auth.docker.io`, `production.cloudflare.docker.com`, `ghcr.io` | Docker images when testing the deployment image |
| `dapo.kemendikdasmen.go.id`, `sekolah.data.kemendikdasmen.go.id` | School data importer (only when that task needs it) |

Docker Hub can move its download hosts; if a pull is refused, add the host named in the error.

## When something fails

- **"Setup script failed"** when a session starts: the session cannot recover; fix the cause, then
  start a new session. Read the last lines of the error (for example a Composer platform message
  means the PHP version is wrong).
- **Composer says the PHP version does not satisfy `^8.5.13`**: the environment still runs the old
  inline script with the image's PHP 8.3; replace the setup script with the bootstrap above.
- **PostgreSQL, Valkey or MySQL stopped** after the container was idle: `spmb-services`.
- **`Cluster is not running` / exit code 2 in an old inline script**: the environment field holds more than the
  bootstrap; replace it with the bootstrap line above (everything else is in the repository script).
- Runtime versions change in `stack.env` only; the script, CI and the Dockerfiles read it (D-173). Keep this file
  in step when the script gains a step.
