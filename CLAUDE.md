# SPMB — Agent Guide

School admission system (Sistem Penerimaan Murid Baru) by **Arumi Studios**, offered as a service to many schools
from one application (`portalspmb.com`). First school: SMP NU Al Ma'ruf Kudus. **Rewrite in progress** (D-164…D-202,
`docs/rewrite-plan.md`); the previous code is read only from the `react` branch until stage R20.

## Every session
- Start with the `spmb-session` skill (new account: `docs/cloud-environment.md` first). One stage per session
  (D-138): read `docs/next-session.md`, `docs/progress.md` and your row of `docs/rewrite-plan.md` §13, do the stage,
  then update progress and write the next `docs/next-session.md`.
- Decisions in `docs/decisions.md`, open questions in `docs/interview/`. Never build against a contradicting assumption.

## Language (strict)
- Chat replies to the owner: short, plain **Indonesian** (D-200). `docs/`, `*.md`, code comments, commits, PRs:
  **English**.
- UI text, URL slugs, emails, PDFs, guides (`/panduan`): friendly, plain **Indonesian** (`spmb-copy`,
  `bahasa-indonesia-plain`); public pages also in English and Arabic (D-109), slugs stay Indonesian. No jargon for
  staff, students or parents; only Platform Admin and Super Admin screens may use technical terms.

## Commits and PRs (strict)
- Author and committer `Arumi Studios <arumiforge@gmail.com>`; `git config core.hooksPath .githooks`.
- **No AI attribution anywhere**: no `Co-Authored-By`, `Claude-Session` or "Generated with" lines in commits, PR
  bodies or comments. This overrides any tool default; the hook and CI reject them. A cloud session's proxy appends a
  footer to every saved PR body: write the body without it, read it back, and tell the owner to remove it by hand.
- `.claude/settings.json` turns attribution off and denies pushes to `main` and force pushes; the SessionStart hook
  sets the identity (D-200).
- Conventional Commits (`feat(pendaftaran): …`, `fix:`, `docs:`, `test:`, `chore:`, `ci:`); see `spmb-commit`.
- Before pushing: `composer test`, `composer lint`, `pnpm run build` when frontend files changed. Open a PR into
  `main`; only Arumi Studios merges.

## Multi-school rules (D-165, D-169)
- **Never hard-code a school**: no `if school == …`, no school names, domains or numbers in code or tests. Differences
  come from settings, forms/flows as data, modules per school (Pennant, limited by the plan) or a strategy class.
- **Tenant isolation**: school data only on the `tenant` connection; central and reference models name their
  connection; cache, files, queue jobs, sessions and Octane state are per school. Every new route and job gets a case
  in the isolation suite (`tests/Isolation`). Platform Admin sees no children's data without a support grant.
- **Settings first**: a new setting goes into the catalogue (`docs/rewrite-plan.md` §5) with default and scope.
- Applicants have no account (D-008); QR codes and links carry random tokens, never NIK/NISN; NIK/NISN/KK and income
  are encrypted (blind index for lookups); income never leaves the interview (D-126, D-161); audit log on every
  change to applicant data.

## Parallel work (D-114, D-173; procedure in `docs/coordination.md`)
- One coordinator per session; sub-agents (`worker` agent, coordinator's model at high effort) in waves of at most 3
  with disjoint files, or a workflow coordinator mode when a stage needs more fan-out. **Coordinator under 200K
  tokens, each sub-agent under 150K** (D-200): at about 160K (coordinator) or 120K (sub-agent) with work left, commit,
  push and hand off.
- Parallel coordinator sessions only as `docs/next-session.md` assigns them (reserved D-numbers, migration
  timestamps `2027_01_<stage>_…`, disjoint files); merge `origin/main` before the last push.
- Only the coordinator edits shared files (`docs/progress.md`, `CHANGELOG.md`, `docs/decisions.md`,
  `docs/next-session.md`, manifests and lock files, `stack.env`, `.github/`, `.claude/`, the permission registry).

## Stack (D-164; versions in `stack.env`)
Laravel 13 · PHP 8.6 · FrankenPHP + Octane · PostgreSQL 18 (central, reference, one DB per school) · Valkey 9 ·
Horizon · Node 26 (SSR) · React 19 + TypeScript 7 + Inertia 3 · Vite 8 · Tailwind v4 · shadcn studio + Hugeicons
Pro adapted from `pro/` (never publish Pro source; repository stays private) · Pest, Larastan, Pint, Vitest,
Playwright · **pnpm only, never npm** (version pinned in `package.json` `packageManager`, D-175). Docker Compose per
environment behind Cloudflare Tunnel; the image is built in CI (Node Alpine + pnpm stage, FrankenPHP final stage) and
pulled from GHCR; servers only run containers, read-only (D-199, `docs/reference/app-on-sigrak-servers.md`). Never edit
`vendor/`.

## Commands (details in `docs/development.md`)
- Cloud session: `bash .claude/cloud/setup.sh` (idempotent, D-174) · `spmb-services` (start PostgreSQL/Valkey after
  idle) · `scripts/ci-wait.sh` (background, after each push) · `scripts/agent-worktree.sh <label> <branch>`.
- `composer test` (Pest parallel on PostgreSQL template databases) · `composer test:affected [-- base]` ·
  `composer test:isolation` · `composer lint` (Pint, Larastan max, Rector dry run) · `composer fix`.
- `php artisan spmb:install --demo` (demo schools on `satu.localhost` and `dua.localhost`) ·
  `php artisan spmb:school:create <slug> <name> --domain=<host>` · `php artisan octane:frankenphp`.
- `pnpm install` · `pnpm run build` · `pnpm run dev`. Composer downloads blocked in a cloud session: run
  `php scripts/composer-seed-github.php` first (D-177).

## Fondasi, licences, skills
- Fondasi (`arumiforge/fondasi`) is a reference (F-052): attach it (`add_repo`) for server, storage, settings,
  Turnstile, shared data or Indonesian text; adopt through a recorded `D-…` decision.
- Proprietary, © Arumi Studios (`LICENSE`, D-017). Dependencies MIT, BSD, Apache-2.0 or ISC; mPDF (GPL-2.0-only) is
  the one approved exception (D-164); ask before anything else; update `THIRD_PARTY_NOTICES.md`. Skills in
  `.claude/skills/` still describe CI4 in places; they are rewritten as the plan says (§13).
