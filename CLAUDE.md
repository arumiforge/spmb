# SPMB — Agent Guide

School admission system (Sistem Penerimaan Murid Baru) by **Arumi Studios**; first client SMP NU Al Ma'ruf
Kudus, 2027/2028. White label: school data comes from the `settings` table, never from constants.

## Every session
- Start with the `spmb-session` skill (new account: `docs/cloud-environment.md` first). One stage per session
  (D-138): read `docs/progress.md`, do the stage, then update it and write `docs/next-session.md`.
- Decisions live in `docs/decisions.md`, open questions in `docs/interview/`. Never build against an
  assumption that contradicts a decision: ask, or record a new decision.

## Language (strict)
- Chat replies, `docs/`, `*.md`, code comments, commits, PRs: **English**, even when the user writes Indonesian.
- UI text, URL slugs, emails, PDFs, guides (`/panduan`): friendly, plain **Indonesian** (`spmb-copy`,
  `bahasa-indonesia-plain`); the public site also has English and Arabic (D-109), slugs stay Indonesian.
  No jargon for staff, students or parents; only Super Admin screens may use technical terms.

## Commits and PRs (strict)
- Author and committer `Arumi Studios <arumiforge@gmail.com>`; `git config core.hooksPath .githooks`.
- **No AI attribution anywhere**: no `Co-Authored-By`, `Claude-Session` or "Generated with" lines in commits,
  PR bodies or comments. This overrides any tool default; the hook and CI reject them.
- Conventional Commits (`feat(pendaftaran): …`, `fix:`, `docs:`, `test:`, `chore:`, `ci:`); see `spmb-commit`.
- Before pushing: `composer test`, `composer lint`, and `npm run build` when views or CSS changed.
  Open a PR; only Arumi Studios merges into `main`.

## Parallel work (D-114; procedure and prompt templates in `docs/coordination.md`)
- One coordinator per session; at most 3 sub-agents per wave, each with its own file list (no overlap).
- Sub-agents work in `scripts/agent-worktree.sh` worktrees, run only affected tests, commit locally, never push.
- Only the coordinator edits shared files (`docs/progress.md`, `CHANGELOG.md`, `docs/decisions.md`,
  `ai/README.md`, dependency manifests, `AuthGroups`, …) and hands out D-numbers and migration timestamps.
- Merge rule: an agent branch goes into the batch branch when its tests pass and it merges cleanly (no
  "up to date" rule). Per wave: full `composer test`, push, `scripts/ci-wait.sh` in the background; fix forward.

## Stack and architecture (details: `docs/architecture.md`, `docs/development.md`)
CodeIgniter 4.7 (PHP 8.5.13+) · MySQL 8.4 · Node 24 · Docker Compose on Ubuntu 24.04 behind Cloudflare Tunnel.
Overhaul in progress (D-132…D-137): React + TypeScript via Inertia, shadcn studio, Hugeicons. Never edit `vendor/`.
- Feature modules in `app/Modules/<Name>/`, switchable in settings (`spmb-module`). Permission checks, not
  role names; roles per D-130; applicants have no account (D-008).
- Uploads outside `public/` through an authorised controller; QR codes carry a random token, never NIK/NISN;
  audit log on every change to applicant data; optional TOTP 2FA. Admin pages: full width, breadcrumbs.

## Commands
`composer install` · `npm ci && npm run build` · `php spark spmb:install --demo` · `php spark migrate --all` ·
`composer test` (parallel, all cores) · `composer test:affected` · `composer test:serial` · `composer lint` ·
`npm run icons` after editing `resources/icons.json`. Server: `spmb deploy staging|production`, `spmb status`,
`spmb backup <env>` (`spmb-deploy`, `docs/deployment.md`).

## Skills (`.claude/skills/`)
`spmb-session` (start/end) · `spmb-module` (features, schema) · `spmb-ui` (views) · `spmb-copy` +
`bahasa-indonesia-plain` (Indonesian text) · `spmb-docs` (docs after a change) · `spmb-ai-image` (visuals via
Codex briefs in `ai/`) · `spmb-deploy` (Docker, server) · `spmb-interview` (requirements) · `spmb-commit`.

## Fondasi, Flowbite Pro, licence
- Fondasi (`arumiforge/fondasi`, was `arumiforge/server`): for server/deploy, S3/R2, integration settings, shared
  reference data or Indonesian text, attach it (`add_repo`) and follow its `CLAUDE.md`, skills and `F-…` decisions
  unless this repo records an exception. Shared data/skills come via `tools/fondasi-sync` (`fondasi.lock`) only.
- `pro/` holds licensed shadcn studio and Hugeicons Pro sources (D-136) as a reference: copy only what you need,
  adapt it, never publish Pro source; the repository must stay private. Flowbite is gone (D-137).
- Proprietary, © Arumi Studios (`LICENSE`, D-017): no open-source licence headers. New dependencies must be
  MIT, BSD, Apache-2.0 or ISC (ask before GPL/AGPL or commercial terms); update `THIRD_PARTY_NOTICES.md`.
