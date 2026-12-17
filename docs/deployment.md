# Deployment

Docker on one Ubuntu Server 24.04 VPS, reached only through Cloudflare Tunnel (D-066…D-069).
Staging and production run as two stacks on the same server, from the one `main` branch (D-067).
The server pulls and builds; there is no deploy key in the repository or in GitHub (D-068).

| Piece | Where |
| --- | --- |
| Images | `docker/Dockerfile` (targets `app` = PHP-FPM 8.5, `web` = Nginx with `public/` only), `docker/nginx/`, `docker/php/` |
| Stack | `deploy/compose.yaml` (services `db` MySQL 8.4, `app`, `web`; volumes `db`, `writable`) |
| Server state check | `deploy/server/check.sh` / `spmb check` (read-only: state S0…S9 and the next command; flow in [server-playbook.md](server-playbook.md), D-112) |
| Server preparation | `deploy/server/setup.sh` (once per server, idempotent; fresh or already in use) |
| Server CLI | `deploy/server/spmb` → `/usr/local/bin/spmb` (`check`, `up`, `init`, `deploy`, `rollback`, `status`, `logs`, `backup`, `restore`, `spark`) |
| Other apps on the server | `deploy/templates/app.compose.yaml` and the rules in [server-playbook.md](server-playbook.md) |
| Agent how-to | `.claude/skills/spmb-deploy/SKILL.md` |

## Topology

```
Browser ──HTTPS──▶ Cloudflare (DNS, TLS, WAF, Access)
                      │  Cloudflare Tunnel (outbound from the server; only SSH is open, key-only)
                      ▼
 Ubuntu 24.04 host ── cloudflared ──┬─▶ 127.0.0.1:<prod port>    ─▶ spmb-production: web (Nginx) ─▶ app (PHP-FPM) ─▶ db (MySQL)
   (Cockpit, sshd,                  ├─▶ 127.0.0.1:<staging port> ─▶ spmb-staging:    web ─▶ app ─▶ db
    Docker, ufw)                    ├─▶ 127.0.0.1:9090  Cockpit (browser console)       [Access]
                                    └─▶ 127.0.0.1:<ssh port>  sshd                     [Access]
```

- Every app stack has its own network, database and volumes, and publishes **one** port on
  `127.0.0.1` from the port list `/opt/apps/PORTS` (8100–8199). Only sshd listens publicly, with key-only
  login (D-077); more apps can share the server and Docker's iptables rules never open a public port.
- `cloudflared` and Cockpit run on the host, not in Docker: admin access survives a broken Docker or
  a broken sshd (Cockpit has a terminal, services, logs and reboot).
- The VPS is a NAT VPS without a provider console. **Losing SSH and Cockpit means losing the server.**
  Every step below keeps a working way in before closing another.

### Server layout

```
/opt/apps/PORTS                      "<port> <name>" per line (spmb-staging, spmb-production, other apps)
/opt/apps/spmb/src/                  git checkout (developer's own read access); follows staging's commit
/opt/apps/spmb/staging/              stack.env (port, image tag, DB passwords), app.env (CodeIgniter .env),
/opt/apps/spmb/production/           compose.yaml (from the deployed commit), backups/, deploys.log
```

`stack.env` and `app.env` are made by `spmb init` and never leave the server (except inside backups).
`app.env` holds `encryption.key`: **keep a copy in the password manager** — 2FA secrets cannot be read
without it.

### Images

`spmb deploy` builds from `git archive <commit>`, so an image is always one exact commit (label
`org.opencontainers.image.revision`). Tag = the first 12 characters of the commit.

- `assets` stage: `node:24` runs `npm ci && npm run build` (Tailwind scans `app/`). Both `app` and `web`
  copy its `public/build/` and `public/assets/img/` (minified SVGs) — see *Build notes* below.
- `ssr` (D-142): `node:24-alpine` runs `build/ssr/ssr.js` (server-side rendering of public pages) as the
  `node` user on port 13714, read-only, no capabilities. It sits on the stack's internal `ssr` network with
  `app` only (no published port, no internet); `app` reaches it as `http://ssr:13714/render` through the env
  vars `inertia_ssr_enabled` / `inertia_ssr_url` (underscore names: the image's shell drops names with dots).
  When it is down, slow (1.5 s) or broken, pages render in the browser and the error is logged, never a 500.
  `spmb deploy` builds the image only for commits whose Dockerfile has the `ssr` stage, so older commits still
  deploy and roll back; `compose up --wait` also waits for its health check.
- `app`: `php:8.5-fpm` + intl, mysqli, gd (jpeg, webp, freetype), zip, exif, pcntl; `php.ini-production`
  with `docker/php/spmb.ini` (upload 10M, post 12M, memory 256M, `expose_php Off`, Asia/Jakarta, OPcache
  without timestamp checks); Composer `--no-dev --optimize`. Code is owned by root and read-only;
  only `writable/` belongs to `www-data`, which runs PHP-FPM. No `spark optimize` (it edits
  `app/Config/Optimize.php`).
- `web`: `nginx:1.28-alpine` with `public/` and the built assets only. Real client IP from
  `CF-Connecting-IP` (trusted from loopback and the Docker bridge ranges), `HTTPS on` for PHP when
  `X-Forwarded-Proto: https`, `client_max_body_size 12m`, dotfiles denied, only `index.php` runs PHP,
  `/build/` cached for a year (URLs carry `?v=<mtime>`), `/assets/` for a week, `/healthz` for Docker.
- Not in the image (`.dockerignore`): `flowbite/` (licensed Pro source, D-018), `node_modules`, `vendor`
  (rebuilt), `.git`, `tests`, `docs`, `ai`, `deploy`, client `originals/` and `source/`, `writable/*` content,
  `.env`.

#### Build notes: minified assets (D-086)

Everything the public downloads is minified; the readable originals stay in the repository.

| Asset | Original (edit this) | Served file | Made by |
| --- | --- | --- | --- |
| CSS | `resources/css/` | `public/build/app.css` | `npm run build:css` (Tailwind `--minify`) |
| JavaScript | `resources/js/` | `public/build/*.js` | `npm run build:js` (esbuild `--minify`) |
| SVG (patterns, dividers, loaders, button ornament) | `resources/img/<area>/*.svg`, unminified, as Codex delivered them | `public/assets/img/<area>/*.svg` | `npm run build:img` (`scripts/minify-assets.mjs`, svgo) |
| WebP illustrations | masters in `ai/generated/` | `public/assets/img/<area>/*.webp` (committed) | already compressed by Codex; copied as is |

- `npm run build` runs `build:img`, `build:css` and `build:js`, locally (Laragon), in CI and in the Docker
  `assets` stage. `public/build/` and `public/assets/img/**/*.svg` are build output and ignored by git, so a
  fresh checkout shows no patterns or loaders until `npm run build` has run.
- svgo settings: `multipass`, `preset-default` with `cleanupIds`, `inlineStyles`, `minifyStyles`,
  `mergePaths` and `convertShapeToPath` off. The `viewBox` is kept (svgo 4 no longer removes it by default),
  so are ids (`memuat-kecil.svg#diam` is a `<view>` target, patterns use `<use href="#…">`), classes and
  `style="--urutan:…"`. svgo 4 cannot parse `@keyframes` selectors, so the script hides each `<style>` body
  while svgo runs and puts it back with only its whitespace collapsed (it fails the build if a block is lost).
- To add or replace an SVG: put the original in `resources/img/<area>/`, run `npm run build:img`
  (`node scripts/minify-assets.mjs --verbose` lists each file's size), reference it as
  `/assets/img/<area>/<name>.svg`. Never edit the files under `public/assets/img/` by hand.
- First run (11 SVGs): 6,698 → 6,137 bytes (−8.4 %). The delivered SVGs were already hand-compact; the gain is
  mostly shorter path data and removed line breaks.

Examples of both settings files, with every key explained and no real values, are in
`deploy/env/production/` and `deploy/env/staging/` (`stack.env.example`, `app.env.example`). `spmb init` writes
the real files with fresh passwords and keys; use the examples to check or repair a file by hand.

## First server (once)

Not sure where a server stands (fresh, Docker already there, half set up)? Upload `deploy/server/check.sh`
too and run `sudo bash check.sh` first: it changes nothing and prints the state and the next command
([server-playbook.md](server-playbook.md)). A server that already runs Docker or other services is fine:
`setup.sh` keeps its Docker packages, merges `daemon.json`, does not restart Docker while containers run,
and does not switch the firewall on while public services are not listed in `ALLOW_PORTS` (D-112).

Prerequisites: a VPS with Ubuntu Server 24.04 (2 vCPU, 2–4 GB RAM, 40 GB disk is enough for the first year),
root access (password from the provider panel), the domain on the developer's Cloudflare account.
Server IPs, ports and passwords stay out of the repository.

1. **Upload and run `setup.sh`.** From Bitvise (SFTP window) upload `deploy/server/setup.sh` to `/root/`
   (if it was edited on Windows: `sed -i 's/\r$//' setup.sh`). In the terminal:

   ```bash
   sudo DOMAIN=spmbsmpnualmarufkudus.web.id ADMIN_USER=<name> bash setup.sh
   ```

   It asks for the new admin user's password (Cockpit refuses root). It installs Docker (Docker's apt
   repository, `live-restore`, log limits), cloudflared, Cockpit on `127.0.0.1:9090`, unattended security
   updates (no automatic reboot), swap if none, journald limits, ufw (deny incoming) and `/opt/apps`, and
   prints the next steps. Run it again any time; it changes only what differs.

   Lock-out guards (D-065, D-066):
   - Every port sshd listens on (22, or the provider's custom port, read from `ssh.socket` or `sshd -T`)
     stays open in ufw for good (D-077), and so does the port of the SSH session running the script.
     `KEEP_SSH_OPEN=0` skips the first rule only.
   - Password login is switched off only when root or a sudo user has an SSH key **and** the session
     running the script signed in with a key (found in sshd's log); it goes into
     `/etc/ssh/sshd_config.d/00-spmb.conf` (wins over `50-cloud-init.conf`) after `sshd -t` accepts it.
     Otherwise it stays on with a warning. `SSH_PASSWORD_LOGIN=keep` never touches it.
   - sshd is reloaded, never restarted; the network configuration is not touched (Cockpit is installed
     without NetworkManager).

2. **Tunnel.** Cloudflare Zero Trust → Networks → Tunnels → *Create a tunnel* (cloudflared) → copy the
   `cloudflared service install <token>` command and run it on the server. Public hostnames (always
   `127.0.0.1`, not `localhost`):

   | Hostname | Service |
   | --- | --- |
   | `ssh.<domain>` | `ssh://127.0.0.1:<ssh port>` (printed by `setup.sh`) |
   | `konsol.<domain>` | `http://127.0.0.1:9090` (Cockpit) |
   | `staging.<domain>` | `http://127.0.0.1:<staging port>` (after `spmb init staging`) |
   | `<domain>` | `http://127.0.0.1:<production port>` (after `spmb init production`) |

3. **Access policies.** Zero Trust → Access → Applications → *Self-hosted*: one application for
   `ssh.<domain>`, `konsol.<domain>` and `staging.<domain>`, policy *Allow* for the developers' emails
   (one-time PIN or Google). The production domain stays public. SSL/TLS mode "Full", "Always Use HTTPS" on.

4. **Test the tunnel, then make SSH key-only (D-077).** The direct SSH port stays open on purpose: the
   VPS has no provider console, so direct SSH with a key is the last way in when the tunnel is down.
   - Cockpit: open `https://konsol.<domain>`, sign in as the admin user.
   - SSH through the tunnel: install `cloudflared` on Windows, run
     `cloudflared access tcp --hostname ssh.<domain> --url 127.0.0.1:2222`, then connect Bitvise to
     `127.0.0.1` port `2222`. OpenSSH clients can use `ProxyCommand cloudflared access ssh --hostname %h`
     in `~/.ssh/config` instead.
   - Make a key in Bitvise: *Client key manager* → *Generate New* (ed25519, with a passphrase) → *Export*
     the public key in OpenSSH format. Keep a copy of the private key in the password manager: without it
     and without passwords there is no way in.
   - Add the public key on the server for root and the admin user
     (`~/.ssh/authorized_keys`, mode 600, folder 700). In Bitvise set *Initial method* to *publickey*,
     choose the key and sign in with it **while the password session stays open**.
   - From the key session run `sudo bash setup.sh` again (same variables): it sees the key login and
     switches password login off (`/etc/ssh/sshd_config.d/00-spmb.conf`). Open one more key session to
     check before you close the old ones.
   - Do not install fail2ban or similar: on a NAT VPS every SSH client appears to come from the provider's
     gateway address, so a ban would lock everyone out. Key-only login already defeats password guessing.

5. **Repository access (developer).** Give the server read access yourself with a read-only deploy key
   made on the server. GitHub accepts a deploy key for one repository only, so each repository gets its own
   key and an SSH host alias (`github-<app>`); other apps on the same server then add their own pair
   without touching this one. Never put the key in the repository, in GitHub secrets or in these docs.

   ```bash
   ssh-keygen -t ed25519 -f /root/.ssh/spmb_deploy -N "" -C "spmb-prod deploy (read-only)"
   printf 'Host github-spmb\n  HostName github.com\n  User git\n  IdentityFile /root/.ssh/spmb_deploy\n  IdentitiesOnly yes\n' >> /root/.ssh/config
   chmod 600 /root/.ssh/config
   cat /root/.ssh/spmb_deploy.pub   # GitHub → repository → Settings → Deploy keys → Add (no write access)
   mkdir -p /opt/apps/spmb && git clone git@github-spmb:arumiforge/spmb.git /opt/apps/spmb/src
   ```

   The key has no passphrase because `spmb deploy` fetches unattended; it can only read this repository.

   **Other apps on the same server** live in `/opt/apps/<app>/` with their own deploy key and alias, their
   own Docker stack published on a free `127.0.0.1` port that they record in `/opt/apps/PORTS`
   (`<port> <name>`), and their own public hostname on the same tunnel (any domain on the same Cloudflare
   account). Watch memory: each SPMB environment runs its own MySQL. A second SPMB school on the same
   server is not supported by the `spmb` command yet (it always uses `/opt/apps/spmb` and the `spmb-<env>`
   stack names).

6. **Staging.**

   ```bash
   bash /opt/apps/spmb/src/deploy/server/spmb up staging staging.<domain>   # init + deploy + first Super Admin; links /usr/local/bin/spmb
   spmb spark staging spmb:branding clients/<school>/branding
   ```

   `spmb up` is the same as `spmb init staging staging.<domain>`, `spmb deploy staging` (origin/main) and
   `spmb spark staging spmb:install`, each only when still needed; run it again at any time.

   Add the staging port (printed by `init`, also in `/opt/apps/PORTS`) as the `staging.<domain>` public hostname.
   Staging runs with `CI_ENVIRONMENT = production`, so `--demo` accounts are refused there too; create
   test accounts in the admin. Staging data is test data only; production personal data never goes to
   staging (UU PDP, D-067), and `spmb restore` refuses a production backup on staging.

7. **Production.**

   ```bash
   spmb up production <domain>               # init + promote staging's image (asks) + first Super Admin
   spmb spark production spmb:branding clients/<school>/branding
   ```

## Everyday commands

| Task | Command |
| --- | --- |
| Where is this server, what next? | `spmb check` (read-only) |
| Bring an environment up (new, stopped or broken start) | `spmb up <env> [domain]` (safe to repeat) |
| Deploy the latest `main` to staging | `spmb deploy staging` |
| Deploy a branch, tag or commit to staging | `spmb deploy staging <ref>` |
| Promote what staging runs to production | `spmb deploy production` (asks; `--yes` to skip) |
| Production from a given ref (not tested on staging; warns) | `spmb deploy production <ref>` |
| Back to the previous image | `spmb rollback <env>` |
| Overview | `spmb status` |
| Logs | `spmb logs <env> [web|app|db]` |
| Backup now (also off-site when set up) | `spmb backup <env>` |
| Off-site backups | `spmb offsite setup` · `spmb offsite status` · `spmb offsite get <env> [snapshot]` |
| Restore | `spmb restore <env> /opt/apps/spmb/<env>/backups/<file>.tar` |
| Spark command | `spmb spark <env> <command> [args]`, e.g. `spmb spark production spmb:install` |
| Routine jobs now (also hourly by timer) | `spmb tasks <env>` |
| Send queued WhatsApp messages now (also every minute by timer) | `spmb pesan <env>` |
| Try a new image's migrations on a throwaway copy of the database (D-153) | `spmb rehearse <env> [tag]` |
| Change a domain | `spmb domain <env> <new domain>` (production asks; see "Changing a domain") |
| Edit settings (`.env`) | `nano /opt/apps/spmb/<env>/app.env`, then `docker restart spmb-<env>-app-1` |

### What `spmb deploy` does

1. `git fetch` in `/opt/apps/spmb/src`, resolve the ref (staging default `origin/main`).
2. Build `spmb-app:<tag>`, `spmb-web:<tag>` and, from the commit that added it, `spmb-ssr:<tag>` (D-142)
   from `git archive <commit>` (skipped when they exist). Compose never pulls these images (`pull_policy:
   never`): a missing image stops the start at once. The build
   runs `npm ci && npm run build` (minified CSS/JS, svgo SVGs) and `composer install --no-dev` with an optimised
   autoloader; HTML is minified at request time by the `minifyhtml` filter. Nothing to run by hand.
   Production without a ref reuses staging's image — **same image, no rebuild**.
3. Staging only: the checkout moves to that commit (detached), so the CLI matches what runs.
4. Copy `deploy/compose.yaml` of that commit into the environment folder.
5. Back up the database and uploads (when the stack already runs).
6. `docker compose up -d --wait` (healthchecks: MySQL ping, PHP-FPM port, Nginx `/healthz`).
7. `php spark migrate --all`, then `php spark referensi:import --bawaan` (a no-op unless the bundled
   SD/MI list or region list changed, D-058, D-111), then `php spark cache:clear` (cached values from the old code are dropped).
8. Health check: HTTP 200 on `/` through the published port.
9. Keep the newest 5 image tags plus every tag in use or recorded as previous; remove older ones.

If step 6, 7 or 8 fails, the stack switches back to the previous image automatically. Migrations that
already ran are **not** undone: if the old version misbehaves, restore the backup made in step 5.

Every deploy also enables `spmb-tasks@<env>.timer` when it is off (see "Routine jobs").

**First deploy of the `react` branch (overhaul, D-132…D-139): once, by hand.** The checkout follows what
staging runs, so `spmb deploy staging origin/react` on a server that still runs `main` is executed by
`main`'s CLI, which does not build `spmb-ssr`; the start then fails and staging rolls back by itself
(rehearsed 2026-12-14). Move the checkout first, then deploy:

```bash
git -C /opt/apps/spmb/src fetch origin
git -C /opt/apps/spmb/src checkout -q --detach origin/react
spmb deploy staging origin/react
```

The same applies to production at the switch only if production is deployed with a ref before staging
runs `react`; the normal path (staging first, then `spmb deploy production`) needs nothing extra.

Deploys and rollbacks are logged in `/opt/apps/spmb/<env>/deploys.log`. Only one `spmb` command runs at a
time (lock file).

## One-time step after the region list arrives (D-111)

The first deploy with the national region list loads it automatically (step 7, about 5 seconds). Applicants who
registered before typed their address by hand; match those addresses once so Statistik can group them by village
and district:

```bash
spmb spark <env> referensi:cocokkan-alamat --dry-run   # look at the result first
spmb spark <env> referensi:cocokkan-alamat             # save; every change is in Riwayat Perubahan
```

Admin Sekolah can do the same without a shell: Sekolah Asal → Alamat pendaftar → "Lihat hasil pencocokan" →
"Simpan hasil pencocokan". It is not run automatically because it rewrites applicant data. Running it again is safe.
Ask the school to choose its regency/city in Identitas Sekolah, so the form starts with the school's region.

## Migration rehearsal (D-153)

`spmb rehearse production` tries the migrations of the image staging runs (or `spmb rehearse <env> <tag>`)
on a copy of that environment's database: the copy `spmb_rehearsal` is made inside the environment's own
MySQL container, the new image runs `php spark migrate --all` as a one-off container on the stack's network,
and the command prints the row counts before and after and the timings, then drops the copy. Production
data never leaves production (D-067: `spmb restore` still refuses a production backup on staging). Two
guards keep the one-off container away from the real database: its `.env` names the copy, and its MySQL
account (made for the run, dropped after it) has rights on the copy only; the command also warns if the real
database's migration count changed. The running stack is not touched; nothing is backed up or restarted.

Rehearsed in a cloud container on 2026-12-14 with `main` on "production" (930 registrations, 3 waves,
53 documents, 30 test seats, the first client's branding pack) and `react` (#79) on staging: copy 7 s,
migrations 3 s, 17 s in all; afterwards 930 students and registrations, 1,890 guardians, 30 interviews
(only rows with occupation or income answers), 53 documents with 44 versions, 3 waves, 1 academic year.
`spmb restore` of the same backup onto a stack already running `react` (restore + migrate) took 14 s.

## Routine jobs

`spmb tasks <env>` runs the app's routine commands, each on its own so one failure does not stop the
others: `spmb:bersihkan-draf` (files uploaded in the registration form but never sent with a registration,
older than 24 hours, D-118), `analitik:prune` and `asisten:prune` (retention of visitor and assistant
rows), `pengumuman:terbitkan` (due announcements, D-156) and `pesan:kirim` (WhatsApp queue, D-158).
`spmb-tasks@<env>.timer` runs it hourly (± 5 min); `spmb init` and every `spmb deploy` enable it,
and `spmb check` reports it when it is off.

The WhatsApp queue also runs every minute: `spmb pesan <env>` (only `pesan:kirim`, quiet when the stack is down
or the image has no such command) from `spmb-pesan@<env>.timer`, enabled together with the tasks timer and
reported by `spmb check` when it is off. The Fonnte status webhook needs the public address
`https://<domain>/pesan/webhook/fonnte/<secret>` reachable through the tunnel (Super Admin copies it from
Pengaturan → Layanan WhatsApp into the device settings at Fonnte).

## Backups

- `spmb init` enables `spmb-backup@<env>.timer` (systemd): daily at 01:30 WIB (± 20 min), plus one before
  every deploy and every restore.
- An archive `backups/spmb-<env>-<time>.tar` holds `db.sql.gz` (`mysqldump --single-transaction`),
  `uploads.tar.gz` (`writable/uploads`: documents, photos, branding), `app.env` (with `encryption.key`)
  and `backup.info` (environment, time, image, commit). Archives are `0600` in a `0700` folder; they are
  kept 14 days.
- **Off-site copies (D-079):** after `spmb offsite setup`, every daily and manual `spmb backup <env>` also
  uploads the archive, encrypted by restic on the server, to a private Cloudflare R2 bucket. Retention there:
  14 daily, 8 weekly, 12 monthly per environment. The backup before a deploy stays local only.
- Restore drill: monthly, restore a **staging** backup on staging (`spmb restore staging <file>`).

### Off-site backups (Cloudflare R2)

1. Cloudflare → **R2** → create a private bucket (no public access, no custom domain).
2. R2 → **Manage API tokens** → *Create API token*: permission **Object Read & Write**, **only this bucket**.
   Note the *Access Key ID* and *Secret Access Key* (shown once) and the S3 endpoint
   `https://<account id>.r2.cloudflarestorage.com`. Never put them in the repository or in a chat.
3. On the server: `spmb offsite setup`. It asks for the bucket URL (`https://<account id>.r2.cloudflarestorage.com/<bucket>`)
   and both keys, writes `/opt/apps/spmb/offsite.env` (root, `0600`), creates the restic repository
   (`<bucket>/spmb`) and prints the **encryption password once**: save it in the password manager. Without it
   the off-site backups cannot be read.
4. First upload: `spmb backup production` (and `spmb backup staging`). Check with `spmb offsite status`;
   `spmb status` shows the last upload.
5. Restore from off-site (e.g. on a new server): `spmb offsite setup` cannot reuse an existing repository, so
   copy `offsite.env` from the password manager (bucket URL, keys, `RESTIC_PASSWORD`) to
   `/opt/apps/spmb/offsite.env` (`chmod 600`), then `spmb offsite get production` (or a snapshot ID from
   `spmb offsite status`) and `spmb restore production <file>`.

A failed upload makes `spmb backup` (and the systemd unit) fail while the local archive stays; check
`systemctl status spmb-backup@production` or run `spmb backup production` by hand.

### Restore

`spmb restore <env> <file>` asks first, makes a safety backup, drops and recreates the database, loads the
dump, replaces `writable/uploads`, takes `encryption.key` from the archive when it differs (the old
`app.env` is kept as `app.env.before-restore`), restarts the app, runs migrations and the health check.
The stack must be running (deploy first on a new server).

## Changing a domain

1. Add the new domain to the Cloudflare account (registrar nameservers → Cloudflare).
2. On the server: `spmb domain <env> <new domain>`. It writes `SPMB_DOMAIN` in `stack.env` and
   `app.baseURL` in `app.env` (old copies `*.before-domain`), restarts the app and runs the health check.
   Passwords, `encryption.key`, port, data and image stay as they are. Production asks first (`--yes`).
3. Cloudflare: a tunnel route for the new hostname to the same `127.0.0.1` port; keep the old hostname for a
   while with a 301 Redirect Rule to the new one; for staging, replace the hostname in the Access application.
4. A new base domain also changes `konsol.` and `ssh.`: add their routes and Access hostnames and run
   `setup.sh` again with the new `DOMAIN` (Cockpit accepts only its own origin).
5. Update the website address in Pengaturan → Identitas Sekolah; re-render the share image if it shows the domain.
   People signed in on the old domain sign in again.

## Moving to another server

1. Old server: `spmb backup production` (and staging if wanted); copy the archives off the server.
2. New server: steps 1–5 of "First server", then `spmb init production <domain>` and
   `spmb deploy production <ref>` (the commit in `backup.info`, or newer).
3. `spmb restore production <file>` — brings the data, uploads and `encryption.key`.
4. Point the tunnel's public hostname to the new server: install the same tunnel on the new server
   (`cloudflared service install <token>`) and uninstall it on the old one, or create a new tunnel and
   move the hostnames. Check the site, then retire the old server.

## Troubleshooting

| Symptom | Check |
| --- | --- |
| 502 from the site | `spmb status`; `spmb logs <env> app` |
| Site down, SSH down | Cockpit at `https://konsol.<domain>` → Terminal |
| Cockpit down, SSH works | `systemctl status cockpit.socket` |
| Both down | Direct SSH with your key on the provider's SSH port (Bitvise) still works (D-077); then check `systemctl status cloudflared` and the Cloudflare dashboard → Tunnels |
| `setup.sh` says "Could not get lock /var/lib/dpkg/lock-frontend … (unattended-upgr)" | A fresh server runs its automatic security updates first. Do not kill them; wait until `pgrep -af 'unattended-upgrade( |$)|apt-get|dpkg'` prints nothing (not `pgrep -x unattended-upgr`: that also matches the always-running `unattended-upgrade-shutdown` service), then run `setup.sh` again. The current `setup.sh` waits by itself |
| Disk full | `docker system df`; `docker image prune`; old backups in `/opt/apps/spmb/<env>/backups/` |
| Reboot needed (`/var/run/reboot-required`) | Reboot in a quiet hour; containers come back (`restart: unless-stopped`) |

## First client: SMP NU Al Ma'ruf Kudus

| Item | Value |
| --- | --- |
| Domain | `spmbsmpnualmarufkudus.web.id`; staging `staging.spmbsmpnualmarufkudus.web.id`; console `konsol.…`; SSH `ssh.…` |
| School name (Pengaturan → Identitas Sekolah) | SMP NU Al Ma'ruf Kudus |
| Installation | One installation and database per school (D-050) |
| Cloudflare | Arumi Studios' account (developer); the domain's nameservers point there |
| Branding pack | `clients/smp-nu-al-maruf-kudus/branding` (logos, favicon, app icon, share image, green `#005c2f`, LP Ma'arif NU footer logo) |
| VPS | `spmb-prod`, Ubuntu 24.04.5, NAT VPS with no public IP of its own (the provider forwards only the SSH port; the site, staging and Cockpit are reached only through the Cloudflare Tunnel), sshd on a provider-set custom port, root with a password from Bitvise, **no provider console**; IP and port are in the provider panel, not in the repository |

### School setup from the pack (D-153)

`spmb spark <env> spmb:branding clients/<school>/branding` also loads the school's setup from
`clients/<school>/setup.json` (classes, statements, number format, document kinds, waves). It only adds what is
missing and keeps what staff changed; add `--perbarui-setup` to make the file win. If it prints
`setup.json ditolak: …`, nothing from the file was written: fix the named problem (often a wave that overlaps an
existing one in Pengaturan → Gelombang) and run it again. The academic year of the waves must exist first.

### Go-live checklist

The school checks the site on its own domain before registration opens; it enters its waves itself
(no wave = the online form shows "pendaftaran belum dibuka").

| # | Step | Who |
| --- | --- | --- |
| 1 | Domain on Cloudflare (registrar nameservers → Cloudflare) | Arumi Studios |
| 2 | `setup.sh` on `spmb-prod` with `DOMAIN=spmbsmpnualmarufkudus.web.id` and an admin user (First server, step 1) | Arumi Studios |
| 3 | Tunnel + public hostnames + Access (steps 2–3) | Arumi Studios |
| 4 | Cockpit and SSH through the tunnel work from the Windows PC; SSH key added and password login off; the direct SSH port stays open, key-only (step 4) | Arumi Studios |
| 5 | Repository read access on the server and the clone (step 5) | Arumi Studios |
| 6 | `spmb init staging staging.spmbsmpnualmarufkudus.web.id`, `spmb deploy staging`, `spmb spark staging spmb:install`, branding pack; test on staging | Arumi Studios |
| 7 | `spmb init production spmbsmpnualmarufkudus.web.id`, `spmb deploy production`, `spmb spark production spmb:install`, `spmb spark production spmb:branding clients/smp-nu-al-maruf-kudus/branding` | Arumi Studios |
| 8 | Save both `encryption.key` values in the password manager; check `spmb status` shows the backup timer's first archive the next day | Arumi Studios |
| 9 | Create the Admin Sekolah account (Pengguna → Tambah), hand over the temporary password in person; the school fills in address/contact, waves, documents and card settings | School |

While the school reviews, no wave is open, so nobody can register by accident. Never use `--demo` on
the server. Later schools get their own `clients/<school>/` folder and installation.
