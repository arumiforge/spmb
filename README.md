# SPMB — Sistem Penerimaan Murid Baru

School admission system by **Arumi Studios**, offered as a service to many schools from one application
(`portalspmb.com`). Each school has its own domain, its own database and its own settings.

It tracks every applicant from registration (online and offline) → registration card with QR → placement test,
scores and results → re-registration and interview → payments, equipment and reports.

## Status

Being built stage by stage ([`docs/rewrite-plan.md`](docs/rewrite-plan.md) §13). The current stage is in
[`docs/progress.md`](docs/progress.md).

## Stack

Laravel 13 · PHP 8.5 · FrankenPHP + Octane · PostgreSQL 18 (central, reference, one database per school) · Valkey 9 ·
Horizon · React 19 + TypeScript 6 + Inertia 3 (SSR on Node 26) · Vite 8 · Tailwind v4 · shadcn studio · Hugeicons ·
Pest, Larastan, Pint, Rector. Versions: [`stack.env`](stack.env). Docker Compose per environment behind Cloudflare
Tunnel; images are built in CI and pulled from GHCR.

## Requirements

- Docker with Compose, **or** natively: PHP 8.5 (pgsql, redis, intl, gd, zip, bcmath, pcntl), PostgreSQL 18,
  Valkey 9, Composer 2, Node 26 and pnpm (through Corepack; the version is pinned in `package.json`).

## Quick start (native)

```bash
cp .env.example .env
composer install && php artisan key:generate
pnpm install && pnpm run build
php artisan spmb:install --demo        # central and reference databases, two demo schools
php artisan octane:frankenphp          # serves on port 8000
```

Then open <http://satu.localhost:8000> and <http://dua.localhost:8000> (the two demo schools). With Docker, use
`compose.dev.yaml` instead. Full guide: [`docs/development.md`](docs/development.md).

## Commands

| Command | What it does |
| --- | --- |
| `composer test` | All tests, in parallel |
| `composer test:affected` | Tests of the files changed on this branch |
| `composer test:isolation` | Tests that schools never see each other's data |
| `composer lint` / `composer fix` | Check / fix code style, static analysis and refactorings |
| `pnpm run dev` / `pnpm run build` | Vite dev server / production build |

## Structure

| Path | Content |
| --- | --- |
| `app/Central`, `app/Tenancy` | Platform (central) app and switching between schools |
| `app/Modules/<Name>` | Feature modules (from stage R2 on) |
| `database/migrations/{central,reference,tenant}` | Migrations per database |
| `tests/` | Pest tests; `tests/Isolation` holds the isolation suite |
| `docs/` | Plan, decisions, requirements, development guide ([index](docs/README.md)) |
| `scripts/` | Helper scripts for tests, CI and agent worktrees |
| `ai/` | Briefs for visual assets |

## Documentation

- [docs/](docs/README.md) — plan, decisions, requirements, data dictionary, progress
- [docs/development.md](docs/development.md) — local setup, databases, tests, lint
- [docs/cloud-environment.md](docs/cloud-environment.md) — Claude Code cloud environment
- [CLAUDE.md](CLAUDE.md) and [AGENTS.md](AGENTS.md) — rules for AI agents

## Licence

Proprietary, © Arumi Studios. All rights reserved. See [LICENSE](LICENSE) and
[THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md).
