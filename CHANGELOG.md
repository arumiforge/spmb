# Changelog

All notable changes are documented here ([Keep a Changelog](https://keepachangelog.com/en/1.1.0/)). The log starts
with the rewrite (D-164…D-174); earlier changes are not carried over.

## [Unreleased]

### Added
- Rewrite stage R0: interview round 4 (`docs/interview/round-04.md`) and decisions D-164…D-174 (Laravel 13 +
  FrankenPHP/Octane + PostgreSQL 18 + Valkey stack, a database per school with central and reference databases,
  school domains and `portalspmb.com`, accounts and support access, subscriptions with manual payments, four layers
  of per-school flexibility and presets, PDF engines, feature scope, servers and deploy, process and updates,
  stack-aware cloud setup).
- `docs/rewrite-plan.md`: architecture, tenancy package choice (spatie/laravel-multitenancy), central app pages,
  settings catalogue, PostgreSQL schema mapping (encrypted NIK/NISN/KK with blind indexes, pg_trgm search), module
  build order, frontend reuse, testing on template databases and tenant leak tests, servers and deploy, update
  policy, risks and the stage table (R1…R24, S1…S6).
- `stack.env`: the one versions file (PHP, Node, PostgreSQL, Valkey, FrankenPHP, Gotenberg) for Dockerfiles, CI and
  the cloud setup.

### Changed
- `.claude/cloud/setup.sh` is stack-aware (D-174): a Laravel path (PostgreSQL 18 tuned for tests with central,
  reference, template and per-worker test databases, Valkey, Node 26, FrankenPHP, `.env`, demo install) next to the
  path for the previous code; `spmb-services` restarts the services.
- `CLAUDE.md`, `README.md`, `docs/progress.md`, `docs/roadmap.md`, `docs/README.md`, `docs/cloud-environment.md`
  and `docs/coordination.md` rewritten for the new stack; `docs/decisions.md` condensed to the decisions in force.

### Removed
- Documentation of the previous system: architecture, deployment, development, server playbook, the earlier phase
  and overhaul plans, module notes, i18n notes, interview rounds 1–3, the old changelog and session logs.
