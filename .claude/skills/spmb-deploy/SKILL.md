---
name: spmb-deploy
description: Work on the SPMB server stack (FrankenPHP + Octane image and SSR image built in CI and pulled from GHCR, Docker Compose per environment under /opt/apps/spmb behind Cloudflare Tunnel, the `spmb` server CLI) and write deploy, rollback, backup, restore and check instructions for the owner. Use for any change to deploy/, docker/, the Dockerfile or the CI image jobs, and whenever a deploy, backup, monitoring or server question comes up.
---

# SPMB server stack

Full runbook: `docs/deployment.md`. Plan: `docs/rewrite-plan.md` §10. Decisions: D-172 (image in CI, GHCR, manual
deploy), D-173 (versions in `stack.env`), D-198 (monitoring through SIGRAK's ops panels), D-199 (runtime rules).
Server guide this stack follows: `docs/reference/app-on-sigrak-servers.md` (§0 ground rules, §7 forbidden features on
`sigrak-1`, §10 ops panels). Describe only what the files below really do; read them before answering.

## Hard rules

- **The agent never runs anything on a server.** It writes the commands for the owner: one ```bash block per
  command, with `sudo`, the environment and the tag spelled out, and says what the output should show
  (`OK: …`, `[ok]` lines). Ask for `sudo /opt/apps/spmb/spmb check <env>` output instead of guessing server state.
- **No secrets, IPs, tokens or e-mail addresses** in git or chat. Secrets live only in
  `/opt/apps/spmb/<env>/app.env` (mode 600), made on the server by `spmb init <env>`, copied to the password
  manager. Never ask the owner to paste `app.env`; ask for `spmb check` lines or a key name.
- **Images are built only in CI** (`image` job) and pushed by `publish` after every gate passed. Servers only pull
  and run read-only containers; they have no PHP, Composer, Node or pnpm, and never `docker build`.
- **On `sigrak-1` compose never uses** `network_mode: host` or `container:…`, `privileged`, `pid`/`ipc`/`userns_mode:
  host`, `cap_add`, `devices`, unconfined `security_opt`, the Docker socket, `volumes_from`, bind mounts under
  `/opt/apps/sigrak`, or any `sigrak-*` volume, network, project or container name. The only external network
  allowed is `spmb-ops-ingest` (`deploy/compose.ops.yaml`).
- **Every service**: `read_only` + tmpfs for writable paths, `cap_drop: [ALL]`, `no-new-privileges`, a memory
  limit, a healthcheck, json-file logs 10m x 5, `restart: unless-stopped`. Only `web` publishes a port, on
  `127.0.0.1:${SPMB_PORT}` (from `/opt/apps/PORTS`, 8100-8199 taken from the top).
- **Users first**: `web`, `postgres`, `valkey` and `valkey-cache` get no CPU limit; background work (`horizon`,
  `scheduler`) keeps a CPU limit and `cpu_shares: 512`. `OCTANE_WORKERS` is a fixed number, never `auto` on a
  shared server.
- **Never hard-code a school** (domains, slugs, names) in deploy files; demo schools come from `SPMB_DEMO_SCHOOLS`.
- Production personal data never goes to staging: `spmb restore` only accepts a run made for the same environment.

## The stack at a glance

One Compose project `spmb-<env>` per environment. `backend` is an internal network (no internet); `web`,
`horizon` and `scheduler` also join `default` for egress (mail, WhatsApp, Cloudflare API).

| Service | Image | Role | Health |
| --- | --- | --- | --- |
| `web` | `ghcr.io/arumiforge/spmb:<sha12>` | Octane on FrankenPHP, `:8000`, the only published port | `curl /up` |
| `horizon` | same image, command `horizon` | queue workers | `horizon`/`queue:work` in `/proc/1/cmdline` |
| `scheduler` | same image, command `scheduler` | `schedule:work` | `schedule:work` in `/proc/1/cmdline` |
| `migrate` | same image, command `migrate` (profile `tools`) | one-off: central, reference, every school | none |
| `ssr` | `ghcr.io/arumiforge/spmb:ssr-<sha12>` | Inertia SSR, `:13714`, backend only | `fetch /health` |
| `gotenberg` | `gotenberg/gotenberg:${GOTENBERG_VERSION}` | PDF (Chromium), backend only | `curl /health` |
| `postgres` | `postgres:${POSTGRES_VERSION}` | central, reference, one DB per school | `pg_isready` as `spmb_app` |
| `valkey` | `valkey/valkey:${VALKEY_VERSION}` | queues and sessions, AOF, `noeviction` | `valkey-cli ping` |
| `valkey-cache` | same | cache, no persistence, `allkeys-lru` | `valkey-cli ping` |

| File | What it does |
| --- | --- |
| `Dockerfile` | stages `base`, `vendor`, `assets`, `ssr` (Node slim, bundle only), `app` (last stage, uid 1000, read-only code) |
| `docker/entrypoint.sh` | the role is the command: `web` (default), `horizon`, `scheduler`, `migrate`; rebuilds caches at start |
| `deploy/compose.yaml` | the stack; anchors `x-hardening`, `x-app`, `x-app-depends`, `x-logging`; DB/Valkey hosts fixed here |
| `deploy/compose.ops.yaml` | adds `spmb-ops-ingest` to `web`/`horizon`/`scheduler` when `SPMB_OPS_INGEST=1` (sigrak-1 only) |
| `deploy/app.env.example` | template for `app.env`: stack keys, sizing, secrets (`CHANGE_ME`), app, mail, Sentry, overrides |
| `deploy/postgres/initdb/10-spmb.sh` | first start only: role `spmb_app` (CREATEDB), `spmb_central`, `spmb_reference`; superuser socket-only |
| `deploy/server/spmb` | the server CLI (below) |
| `deploy/server/check-app` | the server `check.sh` hook: runs `spmb check` for each environment present |
| `stack.env` | runtime versions (PHP, Node, PostgreSQL, Valkey, FrankenPHP, Gotenberg); Renovate comments |
| `tests/deploy/run.sh`, `tests/deploy/fakes/` | CLI tests with fake `docker` and `curl` |
| `tests/deploy/stack.sh` | the real stack with built images: init, deploy, demo, check, SSR home pages |
| `.github/workflows/ci.yml` | `deploy-scripts` (shellcheck + CLI tests), `image` (build, smoke, Trivy, stack test), `publish` (main only) |

## Server layout and the `spmb` command

```
/opt/apps/PORTS                     one line per stack: <port> spmb-<env> <hostname>
/opt/apps/spmb/src/                 read-only git checkout (deploy key); `git archive` source for releases
/opt/apps/spmb/spmb, check-app      links to src/deploy/server/spmb and src/deploy/server/check-app
/opt/apps/spmb/<env>/app.env        secrets and settings, mode 600
/opt/apps/spmb/<env>/current        symlink to releases/<tag> (deploy/ + stack.env of that commit; last 3 kept)
/opt/apps/spmb/<env>/previous-tag   used by rollback
/opt/apps/spmb/<env>/postgres-initdb/  copied from the release (fixed path: a deploy never recreates postgres)
/opt/apps/spmb/<env>/backups/       one directory per run, mode 700, 7 days; restic.env (600) adds the off-site copy
```

All commands run as `sudo /opt/apps/spmb/spmb <command> <env> …` (`<env>` = `staging` or `production`).

| Command | Does |
| --- | --- |
| `init <env>` | create `app.env` from the example; replace each `KEY=CHANGE_ME` with `openssl rand -hex 32`, fill an empty `APP_KEY`; keeps existing values; prints NEXT steps |
| `deploy <env> <tag>` | tag = 12 hex chars of a commit: extract release, pull `web`+`ssr`, production: `backup pre-deploy`, data services, `run --rm migrate`, `up --wait`, probe `/up`; on failure the old tag comes back |
| `rollback <env>` | deploy `previous-tag` again, no migrations |
| `demo <env>` | staging only: create missing demo schools from `SPMB_DEMO_SCHOOLS` (idempotent) |
| `reference <env> [--force]` | `referensi:import` in a one-off `migrate` container (PHP limit 512M; the import needs more than the image's 256M) |
| `backup <env> [daily\|pre-deploy]` | globals + `pg_dump` of every `spmb_*` DB, storage volume tarball, `app.env` copy, manifest; restic if configured |
| `restore <env> <stamp> [--yes]` | prints the plan; with `--yes` stops app services, restores roles, DBs and storage, runs `check`; `app.env` is not restored |
| `check <env>` | read-only: app.env mode, release vs `SPMB_TAG`, every service healthy, `/up`, `/kesehatan`, PORTS line, disk, backup age |
| `status`, `logs <env> [svc] [--since 10m] [-f]` | containers and tags; last 200 log lines |
| `artisan <env> …`, `compose <env> …` | `php artisan` in `web`; raw compose with the right project, files and env files |

## Changing things safely

- **New env key**: add it to `deploy/app.env.example` with a comment. If compose needs it, interpolate with a default
  (`${KEY:-…}`) or a clear error (`${KEY:?set KEY in app.env}`). A generated secret is written `KEY=CHANGE_ME`
  (deploys refuse while one is left); `APP_KEY` stays empty in the example. Keys compose fixes under `environment:`
  (DB/Valkey hosts, users, database names) never go in `app.env`. On a running server the owner pulls `src`
  and runs `spmb init <env>` again: it appends keys new in the template and generates new secrets. Changing `DB_PASSWORD` later
  also needs `ALTER ROLE` inside the container.
- **New service**: `<<: *hardening` (or `*app` for the app image), tmpfs for every writable path, `backend` only
  unless it needs the internet, `deploy.resources.limits.memory: ${X_MEMORY:-…}` (listed under "Optional" in the
  example), CPU limit + `cpu_shares: 512` if it is background work, a healthcheck that works without procps, its
  version in `stack.env` with a `# renovate:` comment. `spmb check` reads services from `compose config`; update
  the fake service lists in `tests/deploy/fakes/docker` and `tests/deploy/run.sh`, and `tests/deploy/stack.sh` if
  it must prove the service works.
- **Dockerfile**: keep `app` the last stage (a build without `--target` must give it) and the `ssr` target; no proxy
  settings or CA bundles; code root-owned and read-only; anything new that writes at runtime needs a tmpfs in
  compose and in the CI smoke test.
- **CLI** (`deploy/server/spmb`, `check-app`): shellcheck clean, never touch anything outside `$SPMB_ROOT` except the
  `spmb-<env>` project (no `docker image prune`), `check` stays read-only and under 120 s; add a `test_…` case in
  `tests/deploy/run.sh` (fake `docker`/`curl` record calls in `$FAKE_LOG`). Update `usage()` and this skill's table.
- **Versions**: only in `stack.env` (Dockerfile `ARG` defaults mirror it). A PostgreSQL major needs a dump/restore plan.

## Testing locally

```bash
bash tests/deploy/run.sh                 # all CLI tests (filter: bash tests/deploy/run.sh deploy)
shellcheck deploy/server/spmb deploy/server/check-app deploy/postgres/initdb/*.sh docker/entrypoint.sh \
  tests/deploy/run.sh tests/deploy/stack.sh tests/deploy/fakes/*
docker build -t spmb:ci . && docker build --target ssr -t spmb-ssr:ci .
SPMB_ROOT=$(mktemp -d)/spmb SPMB_SRC=$PWD SPMB_FETCH=0 SPMB_PULL=0 bash tests/deploy/stack.sh spmb:ci spmb-ssr:ci
SPMB_ROOT=… SPMB_SRC=$PWD deploy/server/spmb compose staging down -v --remove-orphans   # tear down
```

`stack.sh` tags the images as `ghcr.io/arumiforge/spmb:<HEAD sha12>`, writes a PORTS file (default
`$SPMB_ROOT/PORTS`, port `STACK_PORT` or 8199), then init, deploy, demo twice, check, and checks SSR on two school
hosts and that `/kesehatan` is 404 with a `CF-Ray` header. CI passes the same variables plus `SPMB_PORTS_FILE`. In a
cloud session Docker builds need the proxy CA (`/root/.ccr/README.md`, "docker build"); such tweaks stay local and
are never committed.

## Owner flows (for writing instructions)

- **First setup** (per environment): clone `src`, link `spmb` and `check-app`, `docker login ghcr.io` with a
  read-only `read:packages` token, `spmb init <env>`, set `SPMB_PORT`, `APP_URL`, `CENTRAL_DOMAINS` (keep
  `localhost,127.0.0.1`), mail, add the PORTS line, tunnel hostname to `http://127.0.0.1:<port>` (staging behind
  Cloudflare Access), then deploy.
- **Deploy**: wait for CI `publish` on `main` (tags `<sha12>` and `ssr-<sha12>`), then staging first; production only
  runs a tag that ran on staging. Migrations are two-step (add now, remove later) so rollback works.

```bash
sudo /opt/apps/spmb/spmb deploy staging <sha12>
```

- **Rollback**: `spmb rollback <env>`, then `spmb check <env>`. **Backup**: daily via a cron line in
  `/etc/cron.d/spmb-backup` (`spmb backup production daily`, quiet hours, not overlapping SIGRAK's); `pre-deploy`
  runs on every production deploy. **Restore**: `spmb restore <env> <stamp>` first without `--yes` to show the plan.
  pgBackRest, WAL to R2 and per-school dumps replace the dumps in stage S4.
- **Monitoring (D-198)**: `check-app` feeds the server's `check.sh`; Uptime Kuma watches the public `/up`; Netdata
  sees the `spmb-*` containers; errors go to SPMB's own GlitchTip organization through `SENTRY_LARAVEL_DSN` and,
  on `sigrak-1`, `SPMB_OPS_INGEST=1` (SIGRAK's side must create `spmb-ops-ingest` first, or `up` fails).
  `/kesehatan` is internal (404 through Cloudflare); no personal data in error events.
