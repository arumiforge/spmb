# Progress

Shared working memory across sessions and Claude accounts. **Read first, update
last** (see `.claude/skills/spmb-session`). Keep it short: current state only —
history lives in git, `CHANGELOG.md` and `decisions.md`. No secrets, emails or
personal data.

## Current phase

**Rewrite (D-164…D-174)** — one multi-school application on Laravel 13, FrankenPHP/Octane, PostgreSQL 18 (central,
reference, one database per school), Valkey, React 19 + Inertia 3. Plan and stage table: `docs/rewrite-plan.md`.
No deadline: nothing goes live until the whole system is finished and tested (D-164).

- **Stage R0 (plan, decisions, cloud setup) done** on `igi/modest-cerf-hgapaf`: interview round 4
  (`docs/interview/round-04.md`), D-164…D-174, the earlier decisions condensed to those in force,
  `docs/rewrite-plan.md`, `stack.env`, stack-aware `.claude/cloud/setup.sh` (both paths run green in a session),
  CLAUDE.md for the new stack, documentation of the previous system removed.
- The previous system (overhaul stages 0–15) stays only on the read-only `react` branch as a reference for reuse; it
  is never merged into `main` and gets no tag. The owner deletes it after R20 (`docs/rewrite-plan.md` §8). The
  cancelled payments, equipment and reports come back as R21–R23.
- Old production server `spmb-prod` is not touched until the first school moves to the new system (D-166, stage S6).

## Active work

One row per open branch. Do not work on a branch claimed here by another session; create your own from `main`.

| Branch | Session label | Task | Status |
| --- | --- | --- | --- |
| `igi/modest-cerf-hgapaf` | session rewrite-0 | Rewrite stage R0: plan, D-164…D-174, `stack.env`, stack-aware cloud setup, docs | PR into `main` open |
| `react` | previous system | read-only reference for reuse (§8 of the plan) | frozen; deleted by the owner after R20 |
| older session branches | — | already merged or superseded | may be deleted by the owner |

## Next steps

1. Owner: merge the stage R0 PR into `main`.
2. Start **R1 (foundation)** and, in parallel, **S1 (server pre-flight, read-only)** from `docs/next-session.md`.
3. Then the wave R2 ∥ R3 ∥ R4 (platform core, frontend foundation, PDF), and on through `docs/rewrite-plan.md` §13.

## Blockers / waiting on

- **Owner actions before or during R1**: a fine-grained token of the `arumiforge` account for Renovate as the
  repository secret `RENOVATE_TOKEN` (D-173); GHCR is used by CI with the built-in token (no action) and servers will
  need a read-only pull token (S2).
- **Domains**: `portalspmb.com` must be in the Cloudflare account before S3; the staging hostnames are one level deep
  (`staging-<school>.portalspmb.com`, D-166).
- **Staging server**: details unknown until the S1 pre-flight; production is `sigrak-1` (D-172).
- **Cloud environment**: the "SPMB" environment of this account still carries extra steps after the bootstrap (fixed
  on 2026-12-17 so a stopped PostgreSQL 16 cluster no longer aborts it); once this PR is in `main` the field can be
  reduced to the bootstrap line (`docs/cloud-environment.md`). Other accounts: set up once from that page.
- **WhatsApp (D-157)**: Fonnte account, device and token of the school are still unknown; entered per school in the
  new panel later (R19). No session calls the real Fonnte API.
- **Legal (D-164)**: UU PDP documents are handled by the owner with a lawyer outside the repository.
- Codex art: new briefs go into `main` once R1 has brought `ai/` over from `react`; PR #83 (art into `react`) is the
  owner's to merge or close.

## Session log (newest first, keep the last 10)

- 2026-12-17 · session rewrite-0 · `igi/modest-cerf-hgapaf` — rewrite stage R0: environment setup script fixed
  (a stopped PostgreSQL 16 cluster aborted it); round 4 recorded; D-164…D-174; versions re-checked (Gotenberg 9.x,
  PostgreSQL 19 out, TypeScript 7 out, Wayfinder/Prism pre-1.0, Renovate under the Arumi Studios identity);
  `docs/rewrite-plan.md` with the stage table; `stack.env`; stack-aware `.claude/cloud/setup.sh` run green on both
  paths; owner decided no `ci4-final` tag and no `react` → `main` merge (R4-17, R4-18): branch rebuilt on `main`,
  old docs and logs removed, decisions condensed; next: R1 ∥ S1.
