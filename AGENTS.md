# Agents in this repository

Rules for every AI agent (Claude, Codex or another). Claude also reads [`CLAUDE.md`](CLAUDE.md) and its skills.

## What SPMB is

A school admission system (Sistem Penerimaan Murid Baru) by **Arumi Studios**, offered as a service to many schools
from one application (`portalspmb.com`). Each school has its own domain, its own PostgreSQL database and its own
settings. The plan, the settings catalogue and the stage table are in [`docs/rewrite-plan.md`](docs/rewrite-plan.md);
decisions in [`docs/decisions.md`](docs/decisions.md); the current stage in [`docs/progress.md`](docs/progress.md).

## Stack

Laravel 13 · PHP 8.5 · FrankenPHP + Octane · PostgreSQL 18 (central, reference, one database per school) · Valkey 9 ·
Horizon · React 19 + TypeScript 6 + Inertia 3 (SSR on Node 26) · Vite 8 · Tailwind v4 · Pest, Larastan, Pint, Rector.
Runtime versions: [`stack.env`](stack.env). JavaScript packages: **pnpm only** (never npm or yarn).

## Multi-school rules

- Never hard-code a school: no school names, domains or numbers in code or tests. Differences come from settings,
  forms and flows as data, modules per school or a strategy class.
- School data lives only on the `tenant` connection. Central and reference models name their connection. Cache,
  files, queue jobs, sessions and Octane state are per school.
- Every new route and job gets a case in the isolation suite (`tests/Isolation`).
- A new setting goes into the catalogue (`docs/rewrite-plan.md` §5) with its default and scope.
- Applicants have no account. Links and QR codes carry random tokens, never NIK or NISN. NIK, NISN, KK and income
  are encrypted. Every change to applicant data is audited.

## Language

- English: code, comments, docs, commits, pull requests and chat with the owner.
- Plain, friendly Indonesian: UI text, URL slugs, emails, PDFs and guides. Public pages also in English and Arabic.

## Commands

| Command | What it does |
| --- | --- |
| `composer test` | Pest in parallel on all cores (PostgreSQL template databases) |
| `composer test:affected -- [base]` | Only the tests of files changed since `origin/main` (or `base`) |
| `composer test:isolation` | The tenant isolation suite |
| `composer lint` | Pint check, Larastan (max level), Rector dry run |
| `composer fix` | Rector, then Pint, writing the changes |
| `pnpm install`, `pnpm run build` | Frontend dependencies and build |

Setup, databases and tests in detail: [`docs/development.md`](docs/development.md).

## Commits, branches, files

- Commit as `Arumi Studios <arumiforge@gmail.com>` and run `git config core.hooksPath .githooks`.
- Conventional Commits in English (`feat(pendaftaran): …`, `fix: …`, `docs: …`, `test: …`, `chore: …`).
- **No AI attribution of any kind**: no `Co-authored-by`, `Claude-Session` or "Generated with" lines in commits,
  pull request bodies or comments. The hook and CI reject them.
- Run `composer test`, `composer lint` and (after frontend changes) `pnpm run build` before pushing. Open a pull
  request into `main`; only Arumi Studios merges.
- Parallel work and file ownership: [`docs/coordination.md`](docs/coordination.md). Only the coordinator edits shared
  files (`docs/progress.md`, `CHANGELOG.md`, `docs/decisions.md`, `docs/next-session.md`, manifests and lock files,
  `stack.env`, `.github/`, `.claude/`).
- Never edit `vendor/`. Never publish the Pro sources in `pro/`. Dependencies must be MIT, BSD, Apache-2.0 or ISC;
  ask before anything else.

## Codex (visual assets)

Read [`ai/CODEX.md`](ai/CODEX.md), then [`ai/style-guide.md`](ai/style-guide.md) and the brief. Your scope is
`ai/generated/` plus the `status:` lines of the briefs you delivered and the queue in `ai/README.md`. Never change
application code or docs, and never copy school logos or licensed sources into an asset.

The repository is private and proprietary ([`LICENSE`](LICENSE)); never publish its contents.
