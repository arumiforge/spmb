# Interview — Round 5 (2026-12-18)

Focus: how SPMB adapts two documents the owner brought from SIGRAK (another Arumi Studios app): the guide for
running a Laravel app on Arumi Studios servers (kept as `docs/reference/app-on-sigrak-servers.md`) and the "light
repository rules". Asked after stage R1; recorded as D-198…D-200 (D-180…D-197 stay reserved for S1, R2, R3, R4).

## Answers (owner, 2026-12-18)

| # | Question | Answer | Decision |
| --- | --- | --- | --- |
| R5-1 | Monitoring through SIGRAK's GlitchTip, Uptime Kuma and Netdata, with `sentry/sentry-laravel`? | Yes, set up in S2 (staging stack), before any school goes live | D-198 |
| R5-2 | Image base: Debian (current) or Alpine (as SIGRAK)? | Stay on Debian | D-199 |
| R5-3 | Token limits per job | Coordinator under 200K (auto-compact at 200K), each sub-agent under 150K | D-200 |
| R5-4 | Chat reply language | Short, plain Indonesian; everything in the repository stays English | D-200 |
| R5-5 | Server secrets file name | `app.env` on the server; `stack.env` stays the versions file in git | D-199 |
| R5-6 | Independent reviewer sub-agent for risky changes? | No: CI and tests are enough | D-200 |
| R5-7 | Server runtime rules from the guide (users first, fixed web workers, two Valkey instances, read-only containers) | Adopt all: image hardening now, compose, deploy, backups and check-app in S2 | D-199 |
| R5-8 | One adaptation PR now? | Yes | — |
