# Next session

Paste the block below as the first message of a new session. Each session does one stage and replaces this
file with the prompt for the next stage before it ends (D-138).

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja.

Stage: overhaul 11 — wave 1 hardening + go/no-go (docs/overhaul-plan.md section 4, row 11; section 6 checkpoint).

Base: stage 10 is PR #79 into `react`; cut your branch from `origin/react` once it is merged (if it is still open,
ask the user before starting). Push after the first commit and open the PR into `react` right away. Check the open
PR list once at the start.

Read first: docs/overhaul-plan.md sections 1.5, 1.6, 2.9, 4 (row 11) and 6 (checkpoint and fallback); D-134,
D-138, D-139, D-144…D-152 in docs/decisions.md; docs/deployment.md and the `spmb-deploy` skill; docs/coordination.md;
tests/e2e/README.md; the stage follow-ups under "Next steps" in docs/progress.md; Fondasi's CLAUDE.md for server
work (attach `arumiforge/fondasi`).

Scope (coordinator: staging deploy, migration rehearsal, go/no-go report; 2 sub-agents for fixes, split by module):
1. Deploy `react` to staging (`spmb deploy staging origin/react`): check the `ssr` service (a public page carries
   `data-server-rendered`), gzip on HTML/JS, uploads outside `public/`, the queue and cron jobs. Ask the user for
   anything that needs server access this session does not have; never write secrets into the repo or docs.
2. Rehearse the data move on a copy of production (backup → restore into staging → `php spark migrate --all`):
   settings, waves, classes, users and roles (D-130), existing applicants; record timings and any manual step.
3. Run the Playwright suite against staging for the wave 1 path: settings, `/daftar` for both classes with uploads
   and statements, number `YYGCNNN`, Cek Status + card, staff review + paper receipt, test scheduling and
   attendance (scan → Catat Hadir), public site in ID/EN/AR. Phone checks at 360 px (the e2e files use 390; add
   360 where cheap). Fix what breaks (sub-agents, one module group each, D-114).
4. Install any delivered isometric art (`ai/README.md` queue, `spmb-ai-image`); pages keep neutral placeholders
   otherwise.
5. Small stage 10 follow-ups if time allows (see docs/progress.md): Referensi dialog URL after closing, readable
   audit values ("Sumber data: import"), DataTable card layout on the busiest phone tables, a "Baca panduan" button
   on App/Error.

Done when: the wave 1 path works on staging from `react` with migrated real setup data; composer test, composer
lint, npm run build, typecheck, lint:js, test:js and test:e2e green; a go/no-go report (what works, what is open,
whether stages 12–18 still fit before 30 December, overhaul-plan section 6) is in the PR and in docs/progress.md
for the user to decide; CHANGELOG.md and docs updated; this file replaced with the prompt for stage 12 (scores) on a
go, or for the fallback sessions on `main` on a no-go. Then stop and wait for the user's go/no-go.
```
