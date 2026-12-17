# SPMB — Sistem Penerimaan Murid Baru

School admission system by **Arumi Studios**, offered as a service to many schools from one application
(`portalspmb.com`). Each school has its own domain, its own database and its own settings. First school:
SMP NU Al Ma'ruf Kudus.

Tracks every applicant from registration (online and offline) → registration card with QR → placement test,
scores and results → re-registration and interview → payments, equipment and reports.

## Status

Being rebuilt on a new stack (decisions D-164…D-174). The plan, the settings catalogue and the stage table are in
[`docs/rewrite-plan.md`](docs/rewrite-plan.md); the current stage is in [`docs/progress.md`](docs/progress.md).
Until stage R1 lands, `main` still holds the previous code: do not extend it.

## Stack

Laravel 13 · PHP 8.5 · FrankenPHP + Octane · PostgreSQL 18 (central, reference, one database per school) · Valkey 9 ·
Horizon · React 19 + TypeScript 6 + Inertia 3 (SSR on Node 26) · Vite 8 · Tailwind v4 · shadcn studio · Hugeicons.
Versions: [`stack.env`](stack.env). Docker Compose per environment behind Cloudflare Tunnel; images built in CI.

## Documentation

- [docs/](docs/README.md) — plan, decisions, requirements, data dictionary, roadmap, progress
- [docs/cloud-environment.md](docs/cloud-environment.md) — Claude Code cloud environment for any Claude account
- [CLAUDE.md](CLAUDE.md) — rules for AI coding agents working in this repo
- [AGENTS.md](AGENTS.md) — rules for Codex and other agents
- [ai/](ai/README.md) — Codex briefs for visual assets

## Licence

Proprietary, © Arumi Studios. See [LICENSE](LICENSE) and [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md).
