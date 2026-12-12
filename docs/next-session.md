# Next session

Paste the block below as the first message of a new session. Each session does one stage and replaces this
file with the prompt for the next stage before it ends (D-138).

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja.

Stage: overhaul 10 — remaining ports (docs/overhaul-plan.md section 4, row 10; section 3.2 rows Statistik,
Analitik, Situs, Referensi, Riwayat, Asisten, Panduan).

Base: stage 9 is PR #78 into `react`; cut your branch from `origin/react` once it is merged (if it is still open,
ask the user before starting). Push after the first commit and open the PR into `react` right away. Check the open
PR list once at the start.

Read first: docs/overhaul-plan.md sections 1.2–1.6, 3.2 and section 4 row 10; D-097, D-101…D-111 (admin round:
footer links, popup, ticker, visitors, Asisten, region list, Statistik), D-130 (roles: pimpinan read-only,
bendahara, petugas_*), D-143, D-145…D-151 in docs/decisions.md; docs/coordination.md; the module docs of Situs,
Referensi, Riwayat, Analitik, Statistik, Asisten and Panduan; the controllers that still render PHP views
(`grep -rln "view(" app/Modules/*/Controllers app/Controllers`); stage 8/9 pages as the pattern
(`Pendaftaran/Pages/Admin/*`, `Tes/Pages/*`, DataTable with `TableParams`, `useConfirm`, the form kit); the
`spmb-ui`, `spmb-copy`, `bahasa-indonesia-plain` skills.

Scope (coordinator first: routes, permissions, prop contracts, icons, language keys; 3 sub-agents, e.g.
Situs admin + Asisten admin / Referensi + Riwayat / Analitik + Statistik + Panduan dashboard):
1. Situs admin (Tanya Jawab with drag to order, Berita Singkat, Popup, Tautan Footer) and Asisten admin
   (settings, choices, questions, AI connections) in React.
2. Referensi (SD/MI list, import with file upload, other schools mapping, address matching) and Riwayat (audit
   log list and detail) in React.
3. Analitik and Statistik (charts with Recharts per the `dataviz` skill, downloads; a read-only view for
   Pimpinan), and the dashboard Panduan (staff guides with search) including guides for the new roles of D-130
   (bendahara, pimpinan, petugas perlengkapan, petugas tes: attendance pages of stage 9).
4. Remove the old PHP views, layouts and helpers no page uses any more (keep PDFs, emails, `inertia.php`);
   tests: feature tests per page (component, props, permissions per role of D-130, audit), Vitest for page logic,
   Playwright screenshots at 390 and 1280 px.

Stage 9 follow-ups you may pick up if small: a read-only applicant photo route under `tes.kehadiran` for the
scanner; the "Catat Hadir" button on `/kartu/<token>` (D-061, Kartu); `TestSessionModel::withStats()` without a
`finished` count; DataTable has no card layout on phones.

Done when: no admin page renders an old PHP view (except PDFs/emails); composer test, composer lint, npm run
build, typecheck, lint:js, test:js and test:e2e green; docs (CHANGELOG.md, decisions, guides, module docs)
updated; PR into `react` open; docs/progress.md updated; this file replaced with the prompt for stage 11
(docs/overhaul-plan.md section 4, row 11: wave 1 hardening + go/no-go). Then stop.
```
