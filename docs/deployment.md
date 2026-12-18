# Deployment (staging and production)

Operator guide for the SPMB server stacks. It describes what the repository really ships: `Dockerfile`,
`docker/entrypoint.sh`, `deploy/compose.yaml`, `deploy/compose.ops.yaml`, `deploy/app.env.example`,
`deploy/server/spmb`, `deploy/server/check-app` and the CI jobs `image`, `deploy-scripts` and `publish`. Server
facts (sizes, versions, ports in use) are in `docs/servers.md`. The server rules SPMB follows are SIGRAK's guide,
`docs/reference/app-on-sigrak-servers.md` (D-199).

Decisions: D-165 (database per school), D-166 (domains), D-172 (servers, images from CI), D-198 (monitoring),
D-199 (runtime rules), D-215 (health endpoint), D-216 (server layout and CLI; monitoring split), D-217 (compose
stack), D-218 (CI stack test as proof).

Rule of thumb: **the owner runs every command on a server; a session never does.** Secrets are made on the server
and kept in the password manager, never in git or chat.

## 1. Overview

| Environment | Server | Hostnames | State |
| --- | --- | --- | --- |
| `staging` | the shared staging server (`docs/servers.md`) | `staging.portalspmb.com`, `staging-<slug>.portalspmb.com` | first deploy in S2, domains finished in S3 |
| `production` | `sigrak-1` | `portalspmb.com`, then each school's own domain | stage S5 (platform), S6 (first school) |

Staging runs exactly like production (same image, same compose file, same CLI), with smaller limits and demo
schools.

### Services (`deploy/compose.yaml`)

One Compose project per environment: `spmb-staging`, `spmb-production`. Limits are the defaults (a small staging
box); each can be raised in `app.env`.

| Service | Image | Role | Memory (CPU) default | Health check |
| --- | --- | --- | --- | --- |
| `web` | `ghcr.io/arumiforge/spmb:<sha12>` | Laravel Octane on FrankenPHP, HTTP on :8000; the only published port, `127.0.0.1:${SPMB_PORT}` | `WEB_MEMORY` 768M (no CPU limit) | `curl http://127.0.0.1:8000/up` |
| `horizon` | same image, command `horizon` | queue workers (`queue:work` on every queue until Horizon is installed) | `HORIZON_MEMORY` 512M (`HORIZON_CPUS` 1, `cpu_shares` 512) | the worker is PID 1 |
| `scheduler` | same image, command `scheduler` | `php artisan schedule:work` | `SCHEDULER_MEMORY` 256M (`SCHEDULER_CPUS` 0.5, `cpu_shares` 512) | `schedule:work` is PID 1 |
| `migrate` | same image, command `migrate` | one-off (profile `tools`): central, reference, then every school database | `MIGRATE_MEMORY` 768M | none |
| `ssr` | `ghcr.io/arumiforge/spmb:ssr-<sha12>` | Node server-side rendering of public pages, :13714 | `SSR_MEMORY` 256M | `GET /health` |
| `gotenberg` | `gotenberg/gotenberg:${GOTENBERG_VERSION}` | PDF engine (Chromium) | `GOTENBERG_MEMORY` 1G | `GET /health` |
| `postgres` | `postgres:${POSTGRES_VERSION}` | central, reference and one database per school | `PG_MEMORY` 1G (no CPU limit); `PG_SHARED_BUFFERS` 256MB, `PG_MAX_CONNECTIONS` 100 | `pg_isready` as `spmb_app` |
| `valkey` | `valkey/valkey:${VALKEY_VERSION}` | queues and sessions; AOF on, `noeviction` | `VALKEY_MEMORY` 256M; `VALKEY_MAXMEMORY` 192mb | `valkey-cli ping` |
| `valkey-cache` | same Valkey image | cache only; no persistence, `allkeys-lru` | `VALKEY_CACHE_MEMORY` 128M; `VALKEY_CACHE_MAXMEMORY` 96mb | `valkey-cli ping` |

Versions of the third-party images come from `stack.env` of the deployed commit. Every container is read-only with
tmpfs for temporary paths, `cap_drop: ALL`, `no-new-privileges`, `restart: unless-stopped` and json-file logs
(10 MB x 5).

### Networks and volumes

| Name (on the host) | What |
| --- | --- |
| `spmb-<env>_backend` | internal network (no internet): postgres, valkey, valkey-cache, ssr, gotenberg and the app containers |
| `spmb-<env>_default` | egress for `web`, `horizon`, `scheduler` (mail, WhatsApp, Cloudflare API) |
| `spmb-ops-ingest` | external, only when `SPMB_OPS_INGEST=1` (`deploy/compose.ops.yaml`); only `web`, `horizon`, `scheduler` join it |
| `spmb-<env>_postgres-data` | PostgreSQL data |
| `spmb-<env>_valkey-data` | Valkey AOF (queues, sessions) |
| `spmb-<env>_storage` | `storage/app` of the app (uploads) |

### Health endpoints

| Path | Where | Answer |
| --- | --- | --- |
| `/up` | public (Laravel's health route) | 200 when the app boots; does not need PostgreSQL or Valkey, so it serves the container health check and Uptime Kuma |
| `/kesehatan` | central hosts only (`CENTRAL_DOMAINS`), for the server itself on `127.0.0.1` (D-215) | 404 when the request carries `CF-Ray` or `CF-Connecting-IP` (it came through Cloudflare); otherwise JSON `{"status": "ok" or "fail", "checks": {...}}`, HTTP 200 or 503 |

`/kesehatan` checks, each `ok`, `fail` or `skip` (never a message; the reason goes to the log as a warning):
`central`, `reference` (a `select 1`), `valkey`, `valkey_cache` (PING), `storage` (write, read and delete a file),
`ssr` (skip when SSR is off), `gotenberg` (skip when no URL is set). Each check has a 2 s timeout. It never touches
school data. `spmb check` reads it.

## 2. How an image is built

CI (`.github/workflows/ci.yml`) builds every pull request and every push to `main`:

1. `image` job: builds the app image (`spmb:ci`) and the SSR image (`--target ssr`, `spmb-ssr:ci`) with the versions
   from `stack.env`; smoke-tests `/up` on a read-only container without a database; scans both with Trivy (HIGH and
   CRITICAL, unfixed ignored, `.trivyignore`); then runs the **stack test** `tests/deploy/stack.sh`: the real
   `deploy/compose.yaml` with exactly these images, operated by `deploy/server/spmb` as on staging (`init`, `deploy`
   with migrations, `demo` twice, `reference` (the full import),
   `check` must be green, each demo school's home page rendered by web + SSR,
   `/kesehatan` answering 404 with a `CF-Ray` header) (D-218).
2. `deploy-scripts` job: shellcheck on the server scripts and `bash tests/deploy/run.sh` (CLI tests with fake
   `docker` and `curl`).
3. `publish` job: **only on a push to `main`** and only when every gate passed (lint, test, js, audit,
   deploy-scripts, image). It pushes the tested images as `ghcr.io/arumiforge/spmb:<sha12>` and
   `ghcr.io/arumiforge/spmb:ssr-<sha12>` (`<sha12>` = the first 12 characters of the commit). The weekly scheduled
   run rebuilds and rescans `main` and publishes nothing.

A pull request is never deployable: merge it, wait for `publish`, then deploy the merge commit.

Find the tag of the newest `main` commit (on a laptop clone):

```bash
git fetch origin && git rev-parse origin/main | cut -c1-12
```

The `publish` run's summary on GitHub lists the two pushed tags (`Pushed ...`).

Run the stack test locally (Docker needed), after building both images:

```bash
docker buildx build --load -t spmb:ci .
```

```bash
docker buildx build --load --target ssr -t spmb-ssr:ci .
```

```bash
bash tests/deploy/stack.sh spmb:ci spmb-ssr:ci
```

It leaves the stack running in a temporary `SPMB_ROOT`; the script's header says how to take it down.

## 3. Server layout and the `spmb` command

```
/opt/apps/spmb/
  src/                      git clone of the repository (read-only deploy key)
  spmb -> src/deploy/server/spmb
  check-app -> src/deploy/server/check-app
  <env>/                    staging or production (mode 700)
    app.env                 secrets and settings, mode 600, owner root (made by `spmb init`)
    current -> releases/<tag>
    releases/<tag>/         `git archive <tag> deploy stack.env`; the 3 newest are kept, plus current and previous
    previous-tag            the tag before the current one (used by `spmb rollback`)
    postgres-initdb/        PostgreSQL init scripts copied from the release (fixed path)
    backups/<stamp>-<kind>/ one directory per backup run (mode 700), kept 7 days
    restic.env              optional, mode 600: off-site copy with restic (section 6)
/opt/apps/PORTS             one line per stack: `<port> spmb-<env> <hostname>`
```

- Compose project `spmb-<env>`; images `ghcr.io/arumiforge/spmb:<sha12>` and `:ssr-<sha12>` (`SPMB_IMAGE` in
  `app.env` changes the repository).
- Port: the highest free port in 8100-8199, taken from the top, written as a line in `/opt/apps/PORTS`; `web` is
  published on `127.0.0.1` only and cloudflared forwards the hostnames to it.
- The CLI always runs Compose as `docker compose -p spmb-<env> --project-directory /opt/apps/spmb/<env> -f
  current/deploy/compose.yaml [-f current/deploy/compose.ops.yaml] --env-file current/stack.env --env-file app.env`,
  so the compose file always matches the deployed commit. Never run `docker compose` by hand from the repository;
  use `spmb compose`.
- The CLI itself runs from the working tree of `src/` (a deploy fetches but never changes it). After a change to
  `deploy/server/` lands on `main`, update it (section 6).

### Commands

Run as root: `sudo /opt/apps/spmb/spmb <command> <env> ...`; `<env>` is `staging` or `production`.

| Command | What it does | Refuses when |
| --- | --- | --- |
| `init <env>` | creates `<env>/app.env` from `src/deploy/app.env.example` (mode 600), replaces every `CHANGE_ME` with `openssl rand -hex 32`, fills an empty `APP_KEY`, sets `SPMB_ENV` and `APP_ENV`; a new file also gets `SENTRY_ENVIRONMENT=<env>` (and an empty `SPMB_DEMO_SCHOOLS` on production); prints `NEXT:` steps. Safe to run again: existing values stay, keys new in the template are appended | the template is missing (`src` is not a checkout) |
| `deploy <env> <tag>` | fetches `src`, extracts `releases/<tag>`, pulls `web` and `ssr`, on production takes a `pre-deploy` backup (not on the very first deploy), starts postgres and both Valkeys, runs `migrate`, starts everything with `up --wait`, probes `/up`, swaps `current`, records `SPMB_TAG` and `previous-tag`, prunes old releases and old SPMB image tags (never a global prune) | the tag is not 12 hex characters; `app.env` is missing, still has `CHANGE_ME` or has no `SPMB_PORT`; the commit is not in `src`; another deploy, rollback or restore is running. Failed migrations stop it with the running release unchanged; a failed start or probe brings the previous release back |
| `rollback <env>` | deploys `previous-tag` again, **without migrations** and without a backup | no previous tag recorded |
| `demo <env>` | creates the missing schools of `SPMB_DEMO_SCHOOLS` with `spmb:school:create <slug> <name> --domain=<host> --preset=demo`; existing slugs are skipped | env is not `staging`; list empty; invalid slug or host; nothing deployed yet |
| `reference <env> [--force]` | loads the bundled reference data (regions, SD/MI; `referensi:import`, D-211) in a one-off `migrate` container with PHP's limit at `SPMB_IMPORT_PHP_MEMORY` (512M; the import peaks near 360M, above the image's 256M); skips versions already loaded | nothing deployed yet; import errors |
| `backup <env> [daily\|pre-deploy]` | dumps roles (`globals.sql`), every `spmb_` database (`pg_dump -Fc`), the storage volume (`storage.tar.gz`) and a copy of `app.env` into `backups/<stamp>-<kind>/` with a `manifest`; removes runs older than 7 days; off-site copy when `restic.env` exists. Default kind `daily` | nothing deployed; another backup still running after 15 min |
| `restore <env> <stamp> [--yes]` | without `--yes`: prints the plan and changes nothing. With `--yes`: stops web, horizon and scheduler, restores roles, drops and restores each database, replaces the storage volume, starts everything and runs `check`. `app.env` is never restored | stamp unknown or ambiguous; run incomplete or made for the other env; no dump in it |
| `check <env>` | read-only: `app.env` mode, release vs `SPMB_TAG`, every service running and healthy, `/up`, each `/kesehatan` check, the PORTS line, free disk (Docker root and `/opt/apps/spmb`), backup age, image. Prints `[ok]`, `[--]` (warning) and `[!!]` (problem) lines and `NEXT:` steps; exit 0 when fine | never |
| `status <env>` | deployed and previous tag, `docker compose ps -a` | nothing deployed |
| `logs <env> [service] [--since 10m] [-f]` | `docker compose logs --tail 200` (or `SPMB_LOG_TAIL`) plus the given arguments; a `--tail` you give replaces the default | nothing deployed |
| `artisan <env> <args...>` | `php artisan` in the running `web` container | nothing deployed |
| `compose <env> <args...>` | raw `docker compose` for this environment | nothing deployed |
| `help` | usage | |

Environment overrides useful to operators: `SPMB_FETCH=0` (deploy without `git fetch`), `SPMB_PULL=0` (deploy with
images already on the server), `SPMB_UP_TRIES` / `SPMB_UP_DELAY` (the `/up` probe after a start; default 10 tries,
3 s apart), `SPMB_LOG_TAIL` (lines for `logs`, default 200). Pass them through sudo, e.g.
`sudo SPMB_PULL=0 /opt/apps/spmb/spmb deploy staging <tag>`. `SPMB_ROOT`, `SPMB_SRC` and `SPMB_PORTS_FILE` exist for
tests and stay at their defaults on a server.

`check-app` runs `spmb check` for each environment that exists under `/opt/apps/spmb` (at most 55 s each), indents
the lines under `spmb-<env>:` and exits non-zero when one fails. The server's `check.sh` shows it under
"App: spmb".

## 4. First staging deploy (owner runbook)

The owner runs every step on the staging server. Replace `<port>`, `<sha12>`, `<slug>` and `<github-user>`.

**Prerequisites**

- S1 pre-flight done and recorded in `docs/servers.md` (resources, free ports, tunnel, conventions).
- Docker Engine with the Compose plugin on the server; `git`, `curl`, `openssl` and `flock` present (`jq` optional).
- The staging server's Cloudflare tunnel exists and `portalspmb.com` is in the same Cloudflare account.
- A `main` commit whose `publish` job passed (section 2).

**1. GHCR read-only token.** On GitHub, create a classic personal access token with only the `read:packages`
scope, for an account that can read the `arumiforge/spmb` package; keep it in the password manager. If the server
is already logged in to `ghcr.io` with such a token, go to step 2. Log in as root; the token is typed on the server
at the password prompt, never in chat or git:

```bash
sudo -H docker login ghcr.io -u <github-user>
```

Root's Docker config (`/root/.docker/config.json`) now holds it; `spmb deploy` pulls with it. Rotate it by creating
a new token, logging in again and revoking the old one.

**2. Deploy key and clone.** Create a read-only deploy key for `arumiforge/spmb` (repository settings, "Deploy
keys", write access off), with the private key under `/root/.ssh/` and an SSH alias `github-spmb` in
`/root/.ssh/config` (guide §7 step 1). Then:

```bash
sudo mkdir -p /opt/apps/spmb
```

```bash
sudo git clone github-spmb:arumiforge/spmb.git /opt/apps/spmb/src
```

**3. Symlinks.**

```bash
sudo ln -s /opt/apps/spmb/src/deploy/server/spmb /opt/apps/spmb/spmb
```

```bash
sudo ln -s /opt/apps/spmb/src/deploy/server/check-app /opt/apps/spmb/check-app
```

**4. Port.** Pick the highest free port in 8100-8199 (from the top, skipping used ones):

```bash
sudo cat /opt/apps/PORTS
```

Add the line `<port> spmb-staging staging.portalspmb.com` to `/opt/apps/PORTS` (any editor, as root).

**5. app.env.**

```bash
sudo /opt/apps/spmb/spmb init staging
```

Then edit `/opt/apps/spmb/staging/app.env` as root and set:

| Key | Staging value |
| --- | --- |
| `SPMB_PORT` | `<port>` from step 4 |
| `APP_URL` | `https://staging.portalspmb.com` |
| `CENTRAL_DOMAINS` | `staging.portalspmb.com,localhost,127.0.0.1` (keep `localhost,127.0.0.1`: `/kesehatan` is reached through them) |
| `SPMB_DEMO_SCHOOLS` | 2-3 entries `slug\|Name\|staging-<slug>.portalspmb.com`, separated by `;`, the whole value in single quotes |
| `MAIL_MAILER`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | `log` is fine for a first deploy; for SMTP also `MAIL_SCHEME`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` |
| `OCTANE_WORKERS` | 2-4 (a fixed number, never `auto` on a shared server) |

Leave `SPMB_TAG` empty (the deploy writes it) and `SPMB_OPS_INGEST=0` (the staging server has no `spmb-ops-ingest`
network). Copy the generated secrets (`APP_KEY`, `DB_PASSWORD`, `DB_ROOT_PASSWORD`, `REDIS_PASSWORD`,
`BLIND_INDEX_KEY`) into the password manager. `DB_PASSWORD` should not change after the first deploy (section 8);
`BLIND_INDEX_KEY` (D-240) never changes once applicants exist, or duplicate checks stop finding earlier registrations.
An existing `app.env` gets the new key from `spmb init <env>` (keys new in the template are appended).

**6. Deploy.** It ends with `OK: spmb-staging runs <sha12>`.

```bash
sudo /opt/apps/spmb/spmb deploy staging <sha12>
```

**7. Demo schools.**

```bash
sudo /opt/apps/spmb/spmb demo staging
```

**7b. Reference data.** Regions and SD/MI schools for the forms' lookups (about a minute; run it again after a deploy
whose release notes say the bundled data changed).

```bash
sudo /opt/apps/spmb/spmb reference staging
```

**8. Check.** Every line should be `[ok]`; `[--] no backup yet` is expected on staging.

```bash
sudo /opt/apps/spmb/spmb check staging
```

**9. Cloudflare Access first.** In Cloudflare Zero Trust, create a self-hosted Access application for
`staging.portalspmb.com` and each `staging-<slug>.portalspmb.com`, with one Allow policy that includes only the
owner's identity. S3 does the full domain work later (plan §10.3).

**10. Tunnel ingress.** On the staging server's tunnel, add a public hostname for `staging.portalspmb.com` and one
for each `staging-<slug>.portalspmb.com`, each pointing to the service `http://127.0.0.1:<port>`.

**11. Verify in the browser.** `https://staging.portalspmb.com/up` and each `https://staging-<slug>.portalspmb.com/`
ask for the Access login, then answer. `https://staging.portalspmb.com/kesehatan` answers 404 (it came through
Cloudflare). The central home page `/` currently answers 500 (section 8); a school's home page is the real test.

**12. Server check.** The `check-app` link from step 3 is all the server's `check.sh` needs. Run `check.sh` (its
path on the staging server is in `docs/servers.md`) and look for "App: spmb" with `[ok]` lines, or run SPMB's part
alone:

```bash
sudo /opt/apps/spmb/check-app
```

Then record the port, hostnames, Access application and the done items in `docs/servers.md` (SPMB footprint).

## 5. Production differences

Production starts in stage S5 (`portalspmb.com`: landing and platform sign-in only) and gets its first school in
S6. Nothing goes live before those stages.

- Server `sigrak-1`, path `/opt/apps/spmb/production`, PORTS line `<port> spmb-production portalspmb.com`. The
  server may already be logged in to `ghcr.io` (guide §7 step 2).
- `sudo /opt/apps/spmb/spmb init production` sets `SPMB_ENV`, `APP_ENV` and `SENTRY_ENVIRONMENT` to `production`
  and empties `SPMB_DEMO_SCHOOLS` (staging only; `demo` refuses on production anyway); set by hand
  `APP_URL=https://portalspmb.com`, `CENTRAL_DOMAINS=portalspmb.com,localhost,127.0.0.1` and real mail settings.
- No demo schools. Schools are created from their preset (S6).
- Every `deploy` takes a `pre-deploy` backup first (automatic; not on the first deploy, not on `rollback`).
- Daily backup from cron: the file `/etc/cron.d/spmb-backup` holds this line (a quiet time that does not overlap
  SIGRAK's backups):

```
17 2 * * * root /opt/apps/spmb/spmb backup production daily
```

- `check` treats a missing backup, or one older than 26 h, as a problem (`[!!]`) on production.
- `SPMB_OPS_INGEST=1` once SIGRAK's side has created the `spmb-ops-ingest` network (section 7).
- Raise the limits in `app.env` after watching Netdata. Production start values (plan §10.1, memory only):

| Key | Default | Production start |
| --- | --- | --- |
| `OCTANE_WORKERS` | 4 | 2-4 on `sigrak-1` (D-199) |
| `WEB_MEMORY` | 768M | 2G |
| `HORIZON_MEMORY` / `HORIZON_CPUS` | 512M / 1 | 1G / 1 |
| `SCHEDULER_MEMORY` / `SCHEDULER_CPUS` | 256M / 0.5 | 512M / 0.5 |
| `SSR_MEMORY` | 256M | 768M |
| `GOTENBERG_MEMORY` | 1G | 1G |
| `PG_MEMORY` / `PG_SHARED_BUFFERS` | 1G / 256MB | 4G / 1GB |
| `VALKEY_MEMORY` / `VALKEY_MAXMEMORY` | 256M / 192mb | 768M / 512mb |

`web`, PostgreSQL and Valkey never get a CPU limit (users first, D-199). A changed limit takes effect at the next
deploy, or at once with `sudo /opt/apps/spmb/spmb compose production up -d --wait`.

## 6. Procedures

### Update (deploy a new commit)

Merge to `main`, wait for `publish`, find the tag (section 2), deploy and check:

```bash
sudo /opt/apps/spmb/spmb deploy staging <sha12>
```

```bash
sudo /opt/apps/spmb/spmb check staging
```

Try every tag on staging before production. Migrations are never rolled back, so they must also work with the
previous release (two-step changes: add first, remove in a later release).

### Update the server CLI

A deploy uses `deploy/` and `stack.env` of the deployed tag, but the CLI and `check-app` run from the working tree
of `src/`. When `deploy/server/` changed on `main`:

```bash
sudo git -C /opt/apps/spmb/src pull --ff-only
```

Then run `sudo /opt/apps/spmb/spmb init <env>` again: it appends keys that a newer `deploy/app.env.example` added
(with the template's value; new secrets are generated) and keeps every existing value. Check the added keys it
names before the next deploy.

### Rollback

```bash
sudo /opt/apps/spmb/spmb rollback staging
```

It starts the previous tag without migrations. A second rollback returns to the newer tag (each deploy records the
tag it replaced).

### Backup

```bash
sudo /opt/apps/spmb/spmb backup staging
```

A run is `backups/<YYYYMMDD-HHMMSS>-<kind>/` with `globals.sql`, one `db-<database>.dump` per `spmb_` database,
`storage.tar.gz`, `app.env` and `manifest`. Runs are kept 7 days on the server. Optional off-site copy: when
`<env>/restic.env` (mode 600; `RESTIC_REPOSITORY`, `RESTIC_PASSWORD_FILE` and the keys of SPMB's own bucket, never
SIGRAK's) exists and `restic` is installed on the host, each run is copied with the tag `spmb-<env>` and pruned to
14 daily, 8 weekly and 12 monthly snapshots. Without it, backups stay on the server until stage S4.

### Restore

List the runs, read the plan, then restore:

```bash
sudo ls /opt/apps/spmb/staging/backups
```

```bash
sudo /opt/apps/spmb/spmb restore staging <stamp>
```

```bash
sudo /opt/apps/spmb/spmb restore staging <stamp> --yes
```

`<stamp>` is `YYYYMMDD-HHMMSS`, or the full run name with `-daily` or `-pre-deploy`. Role passwords become those of
the run: compare `DB_PASSWORD` and `DB_ROOT_PASSWORD` in `app.env` with the run's copy of `app.env`. Messages of
the role restore go to `backups/restore-<time>.log`. If a database restore fails, web, horizon and scheduler stay
stopped; after fixing the cause, start them:

```bash
sudo /opt/apps/spmb/spmb compose staging up -d
```

### Logs

The app logs to stderr, so everything is in the container logs:

```bash
sudo /opt/apps/spmb/spmb logs staging web --since 10m
```

```bash
sudo /opt/apps/spmb/spmb logs staging -f
```

`/kesehatan` failures are logged by `web` as `Health check failed.` with the check name.

### Troubleshooting

| Message | Cause and fix |
| --- | --- |
| `app.env still has CHANGE_ME values: <keys>` | run `spmb init <env>` again (it fills them) or set them by hand |
| `SPMB_PORT is not set in .../app.env` | set `SPMB_PORT` to the port of the PORTS line |
| `[!!] port <port> is not listed in /opt/apps/PORTS` (check) | add `<port> spmb-<env> <hostname>`; `listed ... for <name>` means another stack owns the port: pick another |
| `commit <tag> is not in /opt/apps/spmb/src (pushed and fetched?)` | the commit is not on GitHub, or the deploy key cannot fetch |
| image pull fails (`unauthorized` or `manifest unknown`) | root is not logged in to `ghcr.io`, or `publish` did not run for that commit (not on `main`, or a gate failed) |
| `migrations failed; the running release (<tag>) is unchanged` | the old release keeps running; read the migration output above it, fix the code, deploy a new tag |
| `deploy of <tag> failed`, `bringing <tag> back` | a container did not become healthy or `/up` did not answer; `spmb logs <env> web`; the previous release runs again |
| `another deploy, rollback or restore is running` | wait for the other run to finish |
| `no previous tag recorded` | only one tag was ever deployed; deploy a known good tag instead |
| network `spmb-ops-ingest` not found on `up` | set `SPMB_OPS_INGEST=0` (the network exists only on `sigrak-1`, once SIGRAK's side made it) |
| `[!!] /kesehatan: unexpected answer` | `CENTRAL_DOMAINS` lacks `localhost,127.0.0.1`, so the request is treated as a school host |
| `[!!] health <check>: fail` | that service is down or misconfigured: `spmb status <env>`, then the service's logs |
| `NEXT:` lines | `check` prints the next command for each problem; follow them in order |

## 7. Monitoring (D-198)

SIGRAK's ops panels on `sigrak-1` serve SPMB (guide §10). The server side is part of S2; the app side follows
later (D-216).

- **Ops ingest network (`sigrak-1` only).** The owner adds `spmb` on SIGRAK's side as guide §10 "Version A"
  describes, which creates the network `spmb-ops-ingest`. Then `SPMB_OPS_INGEST=1` in
  `/opt/apps/spmb/production/app.env`: the CLI adds `deploy/compose.ops.yaml`, which joins only `web`, `horizon` and
  `scheduler` to that external network. Never any `sigrak-*` network. Staging keeps `SPMB_OPS_INGEST=0`.
- **Uptime Kuma.** An HTTP monitor on `https://<host>/up` in the monitor group `spmb` (it proves the tunnel too).
  Staging hostnames are behind Access, so a monitor there would see the Access login; whether staging gets a monitor
  (for example through an Access bypass for `/up` only) is decided in S3.
- **Netdata.** Sees the `spmb-*` containers on `sigrak-1` by itself; nothing to do.
- **GlitchTip.** Organization `spmb` with projects `spmb-server` and `spmb-browser`, own DSNs and alert rules. The
  DSNs go into `app.env` once the app ships the Sentry SDK and the `POST /errors` route, work of a later app stage
  (see D-216). Keys already in `deploy/app.env.example`:

| Key | Meaning |
| --- | --- |
| `SENTRY_LARAVEL_DSN` | DSN of `spmb-server`; empty until the SDK ships (on `sigrak-1` through the ingest network, guide §10) |
| `SENTRY_ENVIRONMENT` | set to the environment by `spmb init` when it creates `app.env` |
| `SENTRY_TRACES_SAMPLE_RATE` | `0` (no performance traces) |

`SENTRY_RELEASE` is not in `app.env`: compose sets it to the deployed tag.

## 8. Known limitations

- **Backups** are a `pg_dump` per database plus a storage tar per run, kept 7 days on the server, with an optional
  restic copy. pgBackRest with WAL archiving to R2, point-in-time recovery and nightly per-school dumps come in stage
  S4 (plan §13).
- **Horizon is not installed yet**: the `horizon` container runs `queue:work` on the queues
  `high,default,messages,pdf,provisioning,maintenance,low` until a later app stage installs it (D-216).
- **Central `/` answers 500** in the image (the welcome page's Vite entry is missing; an app issue, reported).
  `/up`, `/kesehatan` and the school pages work.
- **The app role owns its tables.** `spmb_app` owns the central and reference databases and creates the school
  databases, so the append-only `REVOKE UPDATE, DELETE` does not bind it; the role split is decided later (D-217).
- **Changing `DB_PASSWORD`** after the first start does not change the role's password (the init script runs only on
  an empty volume). Change both: `ALTER ROLE spmb_app PASSWORD '...'` as the superuser inside the container
  (`sudo /opt/apps/spmb/spmb compose <env> exec postgres psql -U postgres`), then the value in `app.env`, then
  `sudo /opt/apps/spmb/spmb compose <env> up -d` so the app containers read it.
- `app.env` reaches every app container (it is their `env_file`), `DB_ROOT_PASSWORD` included; the superuser cannot
  log in over TCP (`pg_hba.conf` rejects it), only through the socket inside the postgres container (D-217).
