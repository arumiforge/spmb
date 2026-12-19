# Development

How to run SPMB on your machine, test it and check the code. Versions come from [`../stack.env`](../stack.env).

## Requirements

Either Docker with Compose, or natively:

- PHP 8.5 with `pgsql`, `redis`, `intl`, `gd`, `zip`, `bcmath`, `pcntl`, `mbstring`, `xml`, `curl`;
- PostgreSQL 18, Valkey 9, Composer 2;
- Node 26 and pnpm. Run `corepack enable` once: Corepack then uses the pnpm version pinned in `package.json`
  (`packageManager`). Never use npm or yarn; the lock file is `pnpm-lock.yaml`.

## Setup with Docker (`compose.dev.yaml`)

```bash
cp .env.example .env
docker compose -f compose.dev.yaml up -d          # PostgreSQL, Valkey and the app
docker compose -f compose.dev.yaml exec app composer install
docker compose -f compose.dev.yaml exec app php artisan key:generate
docker compose -f compose.dev.yaml exec app php artisan spmb:install --demo
pnpm install && pnpm run dev                      # or run them in the container
```

The service names and ports are in `compose.dev.yaml`.

## Setup natively

```bash
cp .env.example .env
composer install
php artisan key:generate
pnpm install
pnpm run build                  # or `pnpm run dev` while you work on the frontend
php artisan spmb:install --demo
php artisan octane:frankenphp   # http://localhost:8000
```

PostgreSQL needs a role that may create databases (`createuser -d -P spmb`, password `spmb`, as in `.env.example`).

## Databases

| Connection | Database (local) | Holds |
| --- | --- | --- |
| `central` (default) | `spmb_central` | schools, domains, plans, platform admins |
| `reference` | `spmb_reference` | shared reference data (regions, primary schools); read only for schools |
| `tenant` | `spmb_s_<slug>` | one school's data; chosen per request from the host |
| — | `spmb_template` | an empty, migrated school database; new schools are copied from it |

Migrations live in `database/migrations/central`, `reference` and `tenant`.

Important `.env` keys:

| Key | Meaning |
| --- | --- |
| `CENTRAL_DOMAINS` | Hosts of the platform app (default `localhost,127.0.0.1`); every other host is looked up as a school domain |
| `DB_*` | Server, user and the central database |
| `REFERENCE_DB_DATABASE` | Name of the reference database |
| `TENANT_DB_TEMPLATE`, `TENANT_DB_PREFIX` | Template database and the prefix of school databases (`spmb_s_`) |
| `REDIS_*`, `CACHE_STORE`, `SESSION_DRIVER`, `QUEUE_CONNECTION` | Valkey (Redis protocol) for cache, sessions and queues |
| `TEST_DB_PREFIX` | Prefix of the test databases (default `spmb_test`), see below |

## Demo schools

`php artisan spmb:install --demo` migrates the central and reference databases, builds the template and creates two
demo schools:

| School | Host |
| --- | --- |
| `demo-satu` | <http://satu.localhost:8000> |
| `demo-dua` | <http://dua.localhost:8000> |

Browsers resolve every `*.localhost` name to 127.0.0.1, so no hosts file is needed. For command-line tools use
`curl --resolve satu.localhost:8000:127.0.0.1 …` or `curl -H 'Host: satu.localhost' http://127.0.0.1:8000`.

Demo accounts (password `demo-spmb-2027`, set only when `APP_ENV` is `local` or `testing`; elsewhere a temporary
password is printed once and must be changed at first sign-in):

| Account | Where | Sign-in name |
| --- | --- | --- |
| Super Admin of each demo school | the school host | `admin` (email `admin@<host>`) |
| Platform Admin | central host (`localhost:8000`) | `platform` (email `platform@example.com`) |

Another school: `php artisan spmb:school:create <slug> "<name>" --domain=<host>`. Roles and permissions come from
code (`App\Auth\Roles\SchoolRoles`, D-208) and are written into each school at creation, by `spmb:school:migrate`
and by `php artisan spmb:roles:sync [--school=<slug>]`. A Platform Admin: `php artisan spmb:platform:admin <email>
"<name>" [--username=<name>]` (temporary password shown once).

New schools can also be added from the Platform Admin panel (`/sekolah/baru`, D-219). To try the Cloudflare steps
locally without a real account, set `CLOUDFLARE_FAKE=true` and `CLOUDFLARE_TUNNEL_ORIGIN=http://127.0.0.1:8000` in
`.env` (the fake starts without a tunnel rule for the central host). Leave both unset when running `composer test`:
the domain tests expect Cloudflare to be unconfigured unless a test configures it.

## Running the app

- `php artisan octane:frankenphp` serves the app with FrankenPHP workers on all cores. Restart it after PHP
  changes (`php artisan octane:reload`). Octane keeps the app in memory: never keep request or school state in
  static properties or singletons.
- `php artisan horizon` (or `php artisan queue:work`) runs queued jobs from Valkey. Jobs carry their school. The
  dashboard is at `/horizon` on the first central host, for Platform Admins only (D-221).
- `pnpm run dev` starts the Vite dev server with hot reload.

## Tests

| Command | What it does |
| --- | --- |
| `composer test` | The whole Pest suite in parallel, one worker per core |
| `composer test:affected` | Only the tests of files changed since the merge base with `origin/main` |
| `composer test:affected -- <base> -- <pest args>` | Same against another branch or commit, with extra Pest arguments (e.g. `--filter=…`) |
| `composer test:isolation` | Only the isolation suite (`tests/Isolation`) |
| `pnpm run test:browser` (or `composer test:browser`) | The browser tests (`tests/Browser`), see below |
| `composer test:slow` | Long tests left out of `composer test` (group `slow`, e.g. the full reference import); CI runs them too |

`test:affected` (`scripts/test-affected.php`) looks at committed, staged, unstaged and untracked changes. A changed
test runs itself; `app/Modules/<Module>/…` runs the tests of that module; another `app/…/<Class>.php` runs the tests
whose path contains the class name. Changes to shared ground run the full suite: `tests/Isolation`, `tests/Support`,
`tests/TestCase.php`, `tests/Pest.php`, `phpunit.xml`, `composer.lock`, `config/`, `bootstrap/`,
`database/migrations/`, `routes/`, `app/Tenancy`, `app/Central`, `app/Providers`. Docs or frontend changes run no PHP
test. Several selected files run through a generated `phpunit.affected.xml` (git-ignored, removed after the run),
because the parallel runner takes one path only.

Test databases (prefix `TEST_DB_PREFIX`, default `spmb_test`; worker `n` = 1, 2, …):

| Database | Use |
| --- | --- |
| `<prefix>_<n>` | the central database of worker `n` |
| `<prefix>_reference` | a small fixed reference set |
| `<prefix>_template` | the migrated school schema; rebuilt when the migrations change |
| `<prefix>_<n>_s_<slug>` | a school database of worker `n`, copied from the template |

Missing databases are created on the fly, so the database role needs `CREATEDB`. Each worker also gets its own Valkey
prefix. Tests run inside transactions; tests that need real commits use a fresh copy and drop it afterwards.

### Isolation cases

Every new route and queued job needs a case in `tests/Isolation` (rewrite plan §9.3). A case signs in as school A
(staff, or an applicant session) and tries to reach school B's data through the new route or job: B's ids in the URL,
B's records in queries, files, cache and queued work. It passes only when nothing of B comes back. The route list test
in the suite fails when a route has no case, so add the case in the same change as the route. Follow the existing
cases and helpers in `tests/Isolation` and `tests/Support`.

### Browser tests

Browser tests (D-210) are Playwright Test specs in `tests/Browser/specs`, run in Chromium against the real app:

```bash
pnpm run build:client           # once, and after frontend changes (or keep `pnpm run dev` running)
pnpm run test:browser           # all specs; extra arguments go to Playwright, e.g. -- --grep passkey
pnpm run test:browser -- --headed --debug   # watch a spec step by step (needs a display)
```

The server does not build assets: a stale `public/build` (for example in a new agent worktree) makes specs fail on
old pages or missing head tags, so build first. To run some specs without traces, use
`BROWSER_TRACE=off pnpm run test:browser tests/Browser/specs/situs.spec.ts`.

Playwright starts `tests/Browser/server.ts`, which resets the browser databases and installs the two demo schools
(`php artisan spmb:testing:browser-setup`, testing only), then serves the app with PHP's built-in server on
`127.0.0.1:8123` (`BROWSER_PORT`). Every host answers there: the central host `localhost` and the schools
`satu.localhost` and `dua.localhost` (`url('satu', '/path')`, `gotoSchool()`, `gotoCentral()` in
`tests/Browser/support`). The server never touches your own databases: it uses `spmb_browser_central`,
`spmb_browser_reference`, `spmb_browser_template` and `spmb_browser_s_<slug>` (an agent worktree with
`TEST_DB_PREFIX=spmb_test_a1` uses `spmb_browser_a1_*`; `BROWSER_DB_PREFIX` overrides) and the Valkey prefix
`spmb:browser:<prefix>:`. The databases are rebuilt at every run and stay afterwards for a look.

- **Test data**: a spec creates what it needs with `fixture('<name>', { school: 'demo-satu', data: {...} })`. It runs
  `php artisan spmb:testing:fixture`, which calls the class `Tests\Browser\Fixtures\<Name>` (implements
  `App\Console\Commands\Testing\BrowserFixture`) inside that school and returns its result as JSON. Fixtures make
  unique records (e.g. a random username) so specs can run in parallel without cleaning up.
- **Passkeys**: `addVirtualAuthenticator(page)` adds a CTAP2 platform authenticator (resident keys, user
  verification) through the Chrome DevTools Protocol, so `navigator.credentials.create/get` work without hardware.
  `*.localhost` is a secure context, so WebAuthn works over plain http.
- **Results**: traces, screenshots and the failure context go to `storage/browser/results`
  (`pnpm exec playwright show-trace <file>`); the server's log is `storage/logs/browser-server.log`. Locally the trace
  of a failed test is kept; CI records traces only when it retries a failed test and uploads them only on failure.
  `BROWSER_TRACE=on` records every test.
- **Cloud session**: Chromium is preinstalled (`PLAYWRIGHT_BROWSERS_PATH=/opt/pw-browsers`) and `@playwright/test` is
  pinned to the matching version; never run `playwright install` there. Start PostgreSQL and Valkey first
  (`spmb-services`). When Playwright is updated, the cloud image's browsers must match, or set `BROWSER_CHROMIUM` to a
  Chromium binary.
- **CI**: the `browser` job installs the matching Chromium headless shell, builds the client and runs the specs.

## Lint and fix

| Command | What it does |
| --- | --- |
| `composer lint` | `pint --test`, Larastan at max level (`phpstan.neon`), `rector --dry-run` (`rector.php`) |
| `composer fix` | Rector, then Pint, writing the changes |

Larastan uses no baseline. Fix a finding, or ignore one line with its identifier and a reason
(`// @phpstan-ignore argument.type (why)`). `tests/` is not analysed by Larastan (Pest types `$this` in test closures
as its own `TestCall`). Caches go to `build/` (ignored by git).

## Frontend

| Command | What it does |
| --- | --- |
| `pnpm install` | Install packages from `pnpm-lock.yaml` |
| `pnpm run dev` | Vite dev server |
| `pnpm run build` | Production build into `public/build` |

## Agent worktrees

Sub-agents work in their own worktree (`docs/coordination.md`):

```bash
scripts/agent-worktree.sh a1 <batch-branch>-a1    # → ../spmb-a1
```

The worktree gets hard-linked `vendor/` and `node_modules/` and a `.env` with `TEST_DB_PREFIX=spmb_test_a1`. Its tests
use `spmb_test_a1_<n>`, `spmb_test_a1_reference`, `spmb_test_a1_template` and `spmb_test_a1_<n>_s_<slug>`, so
parallel agents never share a database. Remove it when merged:
`git worktree remove ../spmb-a1 && git branch -d <branch>`.

## Claude cloud sessions

The setup script prepares everything ([`cloud-environment.md`](cloud-environment.md)). The session's network proxy
refuses GitHub archive downloads but allows git clones. Composer packages that only ship a GitHub zip would then
fail to install, so the setup script first runs `php scripts/composer-seed-github.php`: it clones those packages at
the locked commit and puts the archive into Composer's cache. Run it by hand before `composer install` when the lock
file gains such a package. After an idle period, `spmb-services` starts PostgreSQL and Valkey again.
