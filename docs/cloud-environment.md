# Claude cloud environment (any Claude account)

Claude accounts share nothing but this repository (`spmb-session`). Each account that works on SPMB in Claude Code on
the web needs its own cloud environment, set up once as below. The setup itself lives in the repository
(`.claude/cloud/setup.sh`), so every account stays in step: change the script here, not in each account.

Official reference: <https://code.claude.com/docs/en/cloud-environments>.

## One-time setup in a new account

1. **GitHub**: connect GitHub in claude.ai with access to `arumiforge/spmb` (private), and make sure the Claude
   GitHub App is installed on the repository.
2. **Create the environment**: in a Claude Code session, open the cloud environment menu in the session's title bar
   → add a new environment (or Edit an existing one).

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

The field holds only this line. Every step lives in the repository script, so a stack change reaches every account
with the branch that makes it (D-174).

3. **Start a new session** on the environment. The setup script runs only when a container is built fresh; a resumed
   session keeps its old container. When it finishes, the last line reads
   `==> SPMB setup done: php …, node …, postgresql …, Valkey …, frankenphp …`. Then:
   - PHP 8.5, Node 26 with pnpm, PostgreSQL 18 (port 5432, user `spmb`/`spmb`), Valkey 9 (port 6379) and
     FrankenPHP are installed;
   - `.env` holds local values, dependencies are installed, the frontend is built and the demo schools exist
     (`php artisan spmb:install --demo`).
4. **Begin work with the `spmb-session` skill** (git identity Arumi Studios, hooks, `docs/progress.md`).

## What the script does

`.claude/cloud/setup.sh` runs as root from the folder that holds the checkout (D-074, D-174). It reads the versions
from `stack.env` (D-173).

| Step | What happens |
| --- | --- |
| PHP | `php<PHP_VERSION>-{cli,common,intl,mbstring,gd,zip,xml,curl,bcmath,pgsql,redis}` from packages.sury.org |
| Node | NodeSource `NODE_VERSION`; pnpm through Corepack at the version pinned in `package.json` |
| PostgreSQL | `postgresql-<POSTGRES_VERSION>` from apt.postgresql.org; an older cluster of the image is parked on port 5434 and never started |
| Test tuning | `conf.d/zz-spmb-session.conf`: `fsync`, `synchronous_commit`, `full_page_writes` off, `wal_level = minimal`, a quarter of RAM as shared buffers. **Throwaway containers only; never on a server** |
| Databases | role `spmb` (CREATEDB); `spmb_central`, `spmb_reference`, `spmb_template`; test databases (`spmb_test_*`) are created by the tests when missing (`docs/development.md`) |
| Valkey | release tarball `valkey-<VALKEY_VERSION>-<codename>-<arch>` into `/opt/valkey-<version>` (Ubuntu 24.04 only packages 7.2) |
| FrankenPHP | static binary `frankenphp-linux-<arch>` of `FRANKENPHP_VERSION` |
| Composer | `php scripts/composer-seed-github.php` first (the proxy refuses GitHub zip downloads but allows git clones; the script puts those packages into Composer's cache), then `composer install` |
| App | `pnpm install --frozen-lockfile`, `pnpm run build`, `.env` from `.env.example`, `php artisan key:generate`, `php artisan spmb:install --demo` |
| Services helper | `/usr/local/bin/spmb-services` starts PostgreSQL and Valkey after an idle container |

It is idempotent: running it again changes nothing that is already in place. Inside a session it can be run by hand
(`bash .claude/cloud/setup.sh` from the repository) after a branch changes the stack.

## Hosts needed with Limited network access

Package registries (Packagist, npm) are covered by "Allow package managers". Add:

| Host | Why |
| --- | --- |
| `github.com`, `release-assets.githubusercontent.com` | git clones for the Composer seed; the FrankenPHP release download, which redirects to the second host |
| `packages.sury.org` | PHP packages and their signing key |
| `deb.nodesource.com` | Node.js |
| `apt.postgresql.org`, `www.postgresql.org` | PostgreSQL packages and their signing key |
| `download.valkey.io` | Valkey release tarballs |
| `registry-1.docker.io`, `auth.docker.io`, `production.cloudfront.docker.com`, `ghcr.io` | Docker images when testing the deployment image |
| `dapo.kemendikdasmen.go.id`, `sekolah.data.kemendikdasmen.go.id` | School data importer (only when that task needs it) |

A rerun of the setup script in an existing session passed with only the GitHub, PHP, Node.js, PostgreSQL and Valkey
hosts above plus "Allow package managers" (2026-12-24). Docker Hub and GitHub can move their download hosts; if a
download is refused, add the host named in the error.

## When something fails

- **"Setup script failed"** when a session starts: the session cannot recover. Fix the cause, then start a new
  session. Read the last lines of the error (for example a Composer platform message means the PHP version is wrong).
- **Composer cannot download a package from GitHub**: run `php scripts/composer-seed-github.php`, then
  `composer install` again.
- **PostgreSQL or Valkey stopped** after the container was idle: `spmb-services`.
- **The environment field holds more than the bootstrap line**: replace it with the line above; everything else is in
  the repository script.
- Runtime versions change in `stack.env` only; the script, CI and the Dockerfile read it (D-173). Keep this file in
  step when the script gains a step.
