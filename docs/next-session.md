# Next session

Paste the block below as the first message of a new session. Each session does one stage and replaces this
file with the prompt for the next stage before it ends (D-138).

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja.

Stage: overhaul 9 — Tes (docs/overhaul-plan.md section 4, row 9; section 3.2 row Tes).

Base: stage 8 is PR #77 into `react`; once it is merged, cut your branch from `origin/react` (if it is still open,
ask the user before starting). Push after the first commit and open the PR into `react` right away. Check the open
PR list once at the start.

Read first: docs/overhaul-plan.md sections 1.2–1.6, 2.2–2.8, 3.2 and section 4 row 9; D-059…D-064 (phase 3),
D-116, D-121, D-127 (status areas), D-130 (roles: petugas_tes), D-143 (kits), D-145…D-150 in docs/decisions.md;
docs/coordination.md; docs/data-dictionary.md (test tables); docs/modules/tes.md, tes-jadwal.md,
tes-penjadwalan.md, tes-kehadiran.md; the Tes controllers and services that still render PHP views; stage 8 pages
as the pattern (`Pendaftaran/Pages/Admin/*`, `Berkas/Pages/Periksa.tsx`, DataTable with `TableParams`,
`useConfirm`, the detail page's Tes tab and `App/Dashboard` sessions card); the `spmb-ui`, `spmb-copy`,
`bahasa-indonesia-plain` skills.

Scope (coordinator first: routes, permissions, props contracts, language keys; 3 sub-agents per the plan:
rooms + calendar + sessions / scheduling + participants + history / attendance + PDF):
1. Rooms, calendar with holidays (event calendar), sessions with the bulk generator and its preview, in React.
2. Automatic scheduling, participants list (`tes.peserta`), schedule history, per-applicant schedule and seat move
   with a reason (`tes.jadwal-pendaftar`; decide with the detail page's Tes tab whether the route stays).
3. Attendance (`tes.kehadiran`, `tes.kehadiran.sesi`): QR scanner + roster, search, "selesai" (finished), the
   attendance sheet PDF; every change audited. Replace all `Diperbarui` placeholders of the Tes module and remove
   the old PHP views and unused language keys.
4. Tests: feature tests per page (Inertia component, props, permissions per role of D-130, audit), Vitest for page
   logic, a Playwright flow: generate sessions, schedule applicants, mark attendance by search at 390 and 1280 px.

Done when: the phase 3 flows pass again on the ERD; composer test, composer lint, npm run build, typecheck,
lint:js, test:js and test:e2e green; docs (CHANGELOG.md, decisions, Tes guides, module docs) updated; PR into
`react` open; docs/progress.md updated; this file replaced with the prompt for stage 10 (docs/overhaul-plan.md
section 4, row 10). Tell the user to run `spmb deploy staging origin/react` afterwards. Then stop.
```
