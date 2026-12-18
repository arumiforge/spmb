# Servers

The facts file for the servers SPMB runs on: what each server is, the conventions SPMB must follow there, and
everything SPMB puts on it. Stage S1 (read-only pre-flight, D-180…D-182) fills the facts and conventions sections
from the output of commands the owner runs; stage S2 fills SPMB's footprint. Later server stages (S3 domains, S4
backups, S5 production, S6 first school) add to it.

How to operate the stacks is in `docs/deployment.md`; the server rules are SIGRAK's guide,
`docs/reference/app-on-sigrak-servers.md` (D-199).

No IP addresses, secrets, tokens, e-mail addresses or personal data in this file: names, paths and versions only.

## Servers

Known so far (D-172): `sigrak-1` runs production (Ubuntu 26.04.1 LTS, 8 vCPU, 24 GB RAM, Docker CE 29.10.1,
Compose 5.8.1, ports registry `/opt/apps/PORTS`) and already hosts `sigrak-production` (port 8199; the guide says
SIGRAK keeps 8192-8199), `milklife-produksi` (port 8103) and `sigrak-crowdsec`; its `check.sh` is in SIGRAK's
clone (guide §7). Staging is a separate shared server (8 cores, 12 GB RAM minimum, may change) that also hosts other
apps' staging; its details are unknown. S1 confirms or corrects every row.

| Fact | `sigrak-1` (production) | staging server (name pending S1) |
| --- | --- | --- |
| Role | pending S1 | pending S1 |
| OS | pending S1 | pending S1 |
| CPU / RAM / swap | pending S1 | pending S1 |
| Free disk on `/opt/apps` | pending S1 | pending S1 |
| Docker / Compose versions | pending S1 | pending S1 |
| Other stacks running | pending S1 | pending S1 |
| Existing PostgreSQL / WAL tooling (pgBackRest, restic) | pending S1 | pending S1 |
| Cloudflare tunnel (name, how ingress is managed) | pending S1 | pending S1 |
| Path of the server's `check.sh` | pending S1 | pending S1 |
| GHCR login present (read-only) | pending S1 | pending S1 |
| Ports used in 8100-8199 (`/opt/apps/PORTS`) | pending S1 | pending S1 |
| Highest free port | pending S1 | pending S1 |
| Tools present (`git`, `curl`, `openssl`, `flock`, `jq`) | pending S1 | pending S1 |

## Conventions to follow

From the guide (§0, §4, §6, §7); S1 confirms each one on each server.

- [ ] pending S1: everything of SPMB under `/opt/apps/spmb/`; the server never builds images, it only pulls from
  GHCR.
- [ ] pending S1: one line per environment in `/opt/apps/PORTS`, format `<port> <app>-<env> <hostname>`; ports
  8100-8199, taken from the top, skipping used ones.
- [ ] pending S1: published ports on `127.0.0.1` only; the public reaches the app only through the server's
  Cloudflare tunnel.
- [ ] pending S1: own Compose project, network, named volumes, database and Valkey containers; never a `sigrak-*`
  name, network or volume.
- [ ] pending S1: forbidden on `sigrak-1`: `network_mode: host` or `container:...`, `privileged`,
  `pid`/`ipc`/`userns_mode: host`, `cap_add`, `devices`, unconfined `security_opt`, the Docker socket, `volumes_from`
  a SIGRAK container, bind mounts under `/opt/apps/sigrak`.
- [ ] pending S1: memory limits on every service; never restart Docker; never touch other apps; no global image
  prune.
- [ ] pending S1: deploys are manual, by the owner, on the server; CI holds no server credentials.
- [ ] pending S1: staging and admin-only hostnames behind Cloudflare Access; a hostname is added only after its
  Access application.
- [ ] pending S1: the server's `check.sh` runs `/opt/apps/<app>/check-app` and shows it under "App: <app>".
- [ ] pending S1: backups at a quiet time that does not overlap SIGRAK's backups; off-site copies only to SPMB's own
  bucket.

## SPMB footprint (S2)

What SPMB puts on each server (D-216, D-217). `<env>` is `staging` or `production`.

| Item | staging | production |
| --- | --- | --- |
| Server | staging server | `sigrak-1` |
| Shared paths | `/opt/apps/spmb/src` (clone, deploy key, read-only), links `/opt/apps/spmb/spmb` and `/opt/apps/spmb/check-app` | same |
| Environment path | `/opt/apps/spmb/staging` (`app.env` 600, `current`, `releases/`, `previous-tag`, `backups/`, `postgres-initdb/`) | `/opt/apps/spmb/production` (same layout) |
| Compose project | `spmb-staging` | `spmb-production` |
| Containers | `spmb-staging-<service>-1` for `web`, `horizon`, `scheduler`, `ssr`, `gotenberg`, `postgres`, `valkey`, `valkey-cache` (plus a short-lived `migrate` during deploys) | `spmb-production-<service>-1`, same services |
| Port | `<pending: line in /opt/apps/PORTS>` | `<pending: line in /opt/apps/PORTS>` |
| PORTS line | `<port> spmb-staging staging.portalspmb.com` | `<port> spmb-production portalspmb.com` |
| Networks | `spmb-staging_backend` (internal), `spmb-staging_default` | `spmb-production_backend` (internal), `spmb-production_default`, `spmb-ops-ingest` only when `SPMB_OPS_INGEST=1` |
| Volumes | `spmb-staging_postgres-data`, `spmb-staging_valkey-data`, `spmb-staging_storage` | `spmb-production_postgres-data`, `spmb-production_valkey-data`, `spmb-production_storage` |
| Images | `ghcr.io/arumiforge/spmb:<sha12>`, `:ssr-<sha12>`; `postgres`, `valkey/valkey`, `gotenberg/gotenberg` at the `stack.env` versions | same |
| Cron | none (optional daily backup) | `/etc/cron.d/spmb-backup`: `17 2 * * * root /opt/apps/spmb/spmb backup production daily` |
| Tunnel hostnames | `staging.portalspmb.com`, `staging-<slug>.portalspmb.com` per demo school, to `http://127.0.0.1:<port>` | `portalspmb.com` (S5), school domains (S6) |
| Access application | one for the staging hostnames, owner only (S2; full domain work in S3) | admin-only paths, decided in S5 |
| Monitoring | none yet (staging hostnames are behind Access; decided in S3) | Uptime Kuma HTTP monitor on `https://portalspmb.com/up` in group `spmb`; Netdata sees `spmb-production-*`; GlitchTip organization `spmb` (`spmb-server`, `spmb-browser`), DSNs once the app ships the SDK |
| GHCR token | classic token, only `read:packages`, in root's Docker config (`/root/.docker/config.json`) and the password manager; rotate by logging in with a new token and revoking the old one | same, or SIGRAK's existing read-only login if it can read the package (guide §7) |
| Deploy key | read-only deploy key on `arumiforge/spmb`, private key under `/root/.ssh/`, SSH alias `github-spmb` | same (its own key) |

### Done on each server

Staging server:

- [ ] GHCR read-only login as root
- [ ] deploy key and clone in `/opt/apps/spmb/src`
- [ ] links `spmb` and `check-app`
- [ ] PORTS line
- [ ] `spmb init staging`, `app.env` filled, secrets in the password manager
- [ ] `spmb deploy staging <sha12>`
- [ ] `spmb demo staging`
- [ ] `spmb check staging` green
- [ ] Access application for the staging hostnames
- [ ] tunnel public hostnames
- [ ] verified in the browser
- [ ] `check.sh` shows "App: spmb"

`sigrak-1` (stage S5):

- [ ] GHCR read-only login checked
- [ ] deploy key and clone in `/opt/apps/spmb/src`
- [ ] links `spmb` and `check-app`
- [ ] PORTS line
- [ ] `spmb init production`, `app.env` filled, secrets in the password manager
- [ ] `spmb-ops-ingest` network made on SIGRAK's side, `SPMB_OPS_INGEST=1`
- [ ] `spmb deploy production <sha12>`, `spmb check production` green
- [ ] `/etc/cron.d/spmb-backup`
- [ ] tunnel public hostname and Access for admin-only paths
- [ ] Uptime Kuma monitor, GlitchTip organization and projects
- [ ] `check.sh` shows "App: spmb"

## Change log

- 2026-12-18, S2: file created; SPMB footprint for staging and production written; facts and conventions wait for
  S1.
