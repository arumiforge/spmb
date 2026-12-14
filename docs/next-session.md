# Next session

Paste the block below as the first message of a new session. Each session does one stage and replaces this
file with the prompt for the next stage before it ends (D-138).

Stage 11 ended with a go/no-go report (`docs/progress.md`, *Current phase*; PR #80). Use the first block after
the owner says **go**, the second after a **no-go**.

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja.

Stage: overhaul 12 — scores (docs/overhaul-plan.md section 4, row 12; schema 2.4).

Base: stage 11 is PR #80 into `react`; cut your branch from `origin/react` once it is merged (if it is still open,
ask the user before starting). Push after the first commit and open the PR into `react` right away. Check the open
PR list once at the start. Ask the user once for the output of the stage 11 server steps (`spmb deploy staging
origin/react` after the checkout step, `spmb rehearse production`, `spmb check`) and record it in progress.md.

Read first: docs/overhaul-plan.md 2.4, 2.10, 4 (row 12) and 6; D-123, D-124, D-130, D-139, D-150…D-153 in
docs/decisions.md; docs/data-dictionary.md (test_components, test_results, test_result_versions, test_summaries);
docs/modules/tes.md; docs/coordination.md; tests/e2e/README.md.

Scope (coordinator: migrations with timestamps, permissions in AuthGroups, menu, shared language keys first;
2 sub-agents per D-114):
1. Test components per academic year (Pengaturan Tes): code, name, kind score/grade, min/max, weight, grade
   options, order, active; settings page in React with tests.
2. Score entry per roster (session or room): one row per seated child, keyboard-friendly, draft saves; values
   checked against min/max or the grade list; versions in test_result_versions; audit log.
3. Approval flow draft → approved → published (D-123): who may enter, approve and publish per D-130; summaries
   (total, weighted total) in test_summaries; nothing visible to applicants before publish (tests on every
   applicant route: /cek-status/data, card, private link).
4. Staff guides for score entry and approval (Petugas Tes, Admin Sekolah) in Indonesian.
Agents: a1 components + entry + versions; a2 approval/publish + summaries + applicant-side guards. Playwright: one
flow entry → approve → publish at 1280 and 360 px.

Done when: composer test, composer lint, npm run build, typecheck, lint:js, test:js and the new e2e file green;
docs, CHANGELOG.md and decisions updated; this file replaced with the prompt for stage 13 (announcements and
results).
```

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja.

Stage: fallback session 1 of 2 on `main` (no-go at the stage 11 checkpoint; docs/overhaul-plan.md section 6).

Base: a new branch from `origin/main`; PR into `main`. The React work stays on `react` and switches before the
tests in March (the in-place move in 2.9 also moves applicants registered meanwhile).
Read first: overhaul-plan section 6; D-115…D-121 and D-153 in docs/decisions.md; docs/modules/pendaftaran.md and
berkas.md on `main`; clients/smp-nu-al-maruf-kudus/setup.json on `react` (the school's values).
Scope on the old views, smallest change that works: class choice before the form + per-class statements (D-115,
D-116, server check), number tokens {YY}{G}{K}{NNN} (D-117). Session 2: the two uploads inside the form (D-118)
and wave opening/closing times (D-121). Tests for each; no schema that `react`'s migrations cannot move (check
2.9 and the data dictionary before adding a column).
Done when: composer test + lint green, deployable with `spmb deploy staging`; this file replaced with session 2.
```
