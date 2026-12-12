# Next session

Paste the block below as the first message of a new session. Each session does one stage and replaces this
file with the prompt for the next stage before it ends (D-138).

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja.

Stage: overhaul 8 — admin registrations (docs/overhaul-plan.md section 4, row 8; section 3.2 rows Beranda dasbor,
Pendaftar, Berkas, Kartu).

Base: stage 7 is PR #76 into `react`; once it is merged, cut your branch from `origin/react` (if it is still open,
ask the user before starting). Push after the first commit and open the PR into `react` right away. Check the open
PR list once at the start.

Read first: docs/overhaul-plan.md sections 1.2–1.6, 2.2–2.8, 3.2 and section 4 row 8; D-115…D-130 (D-116, D-117,
D-118 paper documents, D-119 assisted form, D-121, D-125 WhatsApp step 1, D-127 status areas, D-130 roles), D-143
(kits), D-145…D-149 in docs/decisions.md; docs/coordination.md; docs/data-dictionary.md; docs/modules/pendaftaran.md,
berkas.md, kartu.md; the services from stage 3 (`RegistrationService`, `RegistrationStatus`, `RegistrationHistory`,
`DocumentService`, `RegistrationStats`); stage 4 admin pages as the pattern (`Pengaturan/Pages/*`, DataTable with
`TableParams`, form kit, `useConfirm`); `Pendaftaran/Config/Routes.php` (routes that show "sedang diperbarui");
the `spmb-ui`, `spmb-copy`, `bahasa-indonesia-plain` skills.

Scope (coordinator first: routes, permissions, props contracts, language keys; 3 sub-agents per the plan:
list + detail / backup form + changes / Berkas + paper receipt + Kartu):
1. Dashboard home per role (counts per class, wave and status area, today's test sessions, setup checklist);
   remove `/admin/baru` and its preview.
2. Pendaftar: list with filters (class, wave, method, status per area) and export; detail with tabs (data,
   documents, test, history; result, re-registration, payment, equipment as placeholders for later stages);
   backup form for staff (D-119, fields in "staff only" mode); class and wave change with a reason; duplicates;
   private link (show, renew); WhatsApp buttons that open wa.me with a prepared text (D-125 step 1). Audited.
3. Berkas: upload queue and review in a viewer dialog (accept, reject with reason, ask to fix); paper receipt per
   document, recorded once and never asked again (D-118). Kartu: card list and re-issue.
4. Remove the unused old check/my/edit keys in `Pendaftaran.php` language files; rewrite
   docs/modules/pendaftaran.md for the new tables.
5. Tests: feature tests per page (Inertia component, props, permissions per role of D-130, audit), Vitest for page
   logic, a Playwright flow: staff opens an applicant from the list, records a paper document, accepts an upload.

Done when: staff can review, correct and record papers for both classes; composer test, composer lint, npm run
build, typecheck, lint:js, test:js and test:e2e green; docs (CHANGELOG.md, decisions, staff guides, module docs)
updated; PR into `react` open; docs/progress.md updated; this file replaced with the prompt for stage 9 (Tes).
Tell the user to run `spmb deploy staging origin/react` afterwards. Then stop.
```
