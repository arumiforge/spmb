# Next session

The rewrite starts with **two coordinator sessions in parallel** (D-173): **R1** (foundation) and **S1** (server
pre-flight, read-only). Start them after the owner has merged the stage R0 PR into `main`. Paste one block into each
new session; each does its own stage and stops (D-138). R1 writes the next prompts (R2 ∥ R3 ∥ R4) into this file;
S1 adds only its findings to `docs/progress.md`.

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja. You are the coordinator of this stage.

Stage: rewrite R1 — foundation (docs/rewrite-plan.md §13 row R1; §2, §3, §6.1, §9, §11; D-164, D-165, D-173, D-174).
Base: origin/main. Work on your session branch; push after the first commit and open the PR into main right away.
Never merge it.

The previous system is NOT in main: it lives only on the read-only `react` branch (plan §8; no tag, never merged,
never pushed to). Read what you reuse with `git show origin/react:<path>`. main still holds an older CodeIgniter
version: delete it, do not port anything from it.
PARALLEL RUN: S1 (server pre-flight) runs at the same time. Decisions: you own D-175…D-179 (S1 owns D-180…D-182).
Migration timestamps: 2027_01_01_HHMMSS only. You are the only session that edits composer/npm manifests and
lock files, .github/, .claude/, stack.env, CLAUDE.md and the permission registry. S1 owns docs/servers.md and
scripts/server-preflight.sh: do not create or delete them. Shared docs (progress, CHANGELOG, decisions): merge
origin/main before your last push and keep both sessions' lines.

Scope (plan §13 R1):
1. Delete the old code (keep docs/, pro/, clients/, .claude/, .githooks/, scripts/agent-worktree.sh,
   scripts/ci-wait.sh, LICENSE, THIRD_PARTY_NOTICES.md, AGENTS.md; replace ai/ with `git checkout origin/react -- ai`;
   art, icons and frontend kits come from `react` in R3). Rewrite AGENTS.md and README.md for the new stack.
   Laravel 13 skeleton (laravel/laravel, PHP 8.5) in its place; composer.json proprietary, package.json UNLICENSED.
2. Octane + FrankenPHP config (worker mode, auto-HTTPS off); connections central / reference / tenant (PostgreSQL),
   Valkey for cache, session, queue (prefix per school); spatie/laravel-multitenancy 4 with DomainSchoolFinder and
   switch tasks (database, cache prefix, PrefixStorageTask; stubs for Pennant/locale tasks), migrations in
   database/migrations/{central,reference,tenant}; command `spmb:school:create` (template DB clone, tenant migrate,
   invite stub) and `spmb:install --demo` (two demo schools on two local hosts).
3. Pest 5 parallel on template databases (§9.2), first isolation tests (DB, cache, files, queued job, Octane-style
   loop over two schools), Larastan max, Pint, Rector; composer scripts test, test:affected, lint.
4. CI (.github/workflows/ci.yml): PostgreSQL 18 + Valkey 9.2 services, versions from stack.env, lint, test,
   non-blocking PHP 8.6 job, audits, Docker image build + Trivy; keep commit-policy.yml. Renovate workflow +
   renovate.json under the Arumi Studios identity (D-173; the owner adds RENOVATE_TOKEN).
5. Dockerfile skeleton (FrankenPHP image, versions from stack.env as build args) + compose.dev.yaml; `/up` answers.
6. Cloud setup verified on the Laravel path: run `bash .claude/cloud/setup.sh` after composer.json changes and see
   it green; update docs/cloud-environment.md (drop the old-code path from the text), CLAUDE.md "Commands", and write a new
   docs/development.md for Laravel. Remove the old-code path (MySQL) from .claude/cloud/setup.sh once main is Laravel.
7. Sub-agents (waves of ≤ 3, disjoint files) or workflow mode after the skeleton commit, e.g. a1 tenancy core +
   isolation tests, a2 CI + Renovate + Docker, a3 test infrastructure; every job < 250k tokens of context.
Done when: composer test green on PostgreSQL incl. isolation tests; CI green; image builds and answers /up; a fresh
cloud session sets up the Laravel path with no manual step; THIRD_PARTY_NOTICES.md lists the new packages.
Then: docs/progress.md, CHANGELOG.md, decisions (D-175…), next-session.md with R2 ∥ R3 ∥ R4 (plan §13), commit as
Arumi Studios (no AI attribution), push, scripts/ci-wait.sh in the background, report the PR link, stop.
```

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja. You are the coordinator of this stage.

Stage: rewrite S1 — server pre-flight, READ-ONLY (docs/rewrite-plan.md §10.3 and §13 row S1; D-172).
Base: origin/main. Work on your session branch; push after the first commit and open the PR into main. Never merge.
This session has no server access: the owner runs commands and pastes the output. Change nothing on any server.

PARALLEL RUN: R1 (foundation) runs at the same time and rewrites most of the repository. You own D-180…D-182 and
only these files: docs/servers.md (new), scripts/server-preflight.sh (new), plus your lines in docs/progress.md,
CHANGELOG.md and docs/decisions.md (merge origin/main before your last push and keep both sessions' lines). No
migrations. Do not touch deploy/, docker/, composer/npm files, .github/ or .claude/.

Steps:
1. Attach arumiforge/fondasi (add_repo); read its server-playbook, app-contract, servers.md and server/check.sh.
2. Write scripts/server-preflight.sh: read-only, no sudo-only side effects, prints a pasteable report for one
   server: OS, CPU/RAM/swap/disk (/opt/apps), Docker/Compose/Buildx versions and daemon.json, running compose
   projects with their memory/CPU limits and published ports, /opt/apps/PORTS, free ports in 8100–8199, cloudflared
   tunnel status and ingress hostnames (config only, no tokens), ufw status, sshd listen config (no keys), Cockpit,
   existing PostgreSQL containers and their WAL archiving tool (pgBackRest/WAL-G/other, from process lists and
   config names only), crowdsec, Fondasi checkout and its check.sh state, unattended-upgrades. shellcheck clean.
3. Ask the owner to run `sudo bash /opt/apps/_fondasi/server/check.sh` and the pre-flight script on sigrak-1 and on
   the staging server, and paste the outputs (remind: no secrets in the paste).
4. Write docs/servers.md: both servers' facts, the port SPMB will take on each, memory/CPU budget for the SPMB
   containers of plan §10.1 against what is free, conventions to follow (folder names, compose project names,
   tunnel, Access, backups, PostgreSQL/WAL tooling already in use), risks, and open questions. Ask the owner any open
   question before finishing; record answers as D-180….
Done when: docs/servers.md complete for both servers with no open question; the script is in the repository.
Then: progress, CHANGELOG, decisions, commit as Arumi Studios, push, scripts/ci-wait.sh, report the PR link, stop.
```

After R1: **R2 ∥ R3 ∥ R4** (platform core backend, frontend foundation, PDF service), each as its own coordinator
session; R1 writes those prompts here with reserved D-numbers and migration ranges `2027_01_02_…`, `2027_01_03_…`,
`2027_01_04_…`.
