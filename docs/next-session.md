# Next session

Paste the block below as the first message of a new session. Each session does one stage and replaces this
file with the prompt for the next stage before it ends (D-138).

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja.

Stage: overhaul 5 — public registration `/daftar` (docs/overhaul-plan.md section 4, row 5).

Base: stage 4 is PR #71 (`pw/affectionate-babbage-aykkmg` → `react`). If it is merged, cut your branch from
`origin/react`; if it is still open, cut it from `origin/pw/affectionate-babbage-aykkmg`. Push after the first
commit and open the PR into `react` right away.

Read first: docs/overhaul-plan.md sections 1.2–1.6, 3.1 (`/daftar`, `/daftar/selesai`) and section 4 row 5;
docs/data-dictionary.md sections 2–3; D-107, D-115…D-121, D-126, D-142, D-143, D-144 and D-145 in docs/decisions.md;
docs/coordination.md; the React kits (resources/js: PublicLayout, form kit incl. RadioGroupField and
CheckboxGroupField, FileDrop, ConfirmDialog) and their Vitest tests; the stage 3/4 code the form must use:
RegistrationService (number, wave from the time of saving, required statements, guardians), FormFields (field
modes from `Pendaftaran.formFields`), ClassTypeModel/ClassStatementModel (statements per class, versions),
WaveResolver (open wave, "opens on …"), RegistrationNumber (NumberSequenceFull), DocumentService and upload drafts
(D-118, `upload_drafts`, `spmb:bersihkan-draf`), DocumentTypeModel (in_form, due); the Referensi region picker and
SD/MI search; the old form for reference (`git show 812e767c^:app/Modules/Pendaftaran/Controllers/Daftar.php`,
Views/daftar*, the old wizard); app/Modules/Pendaftaran/Config/Routes.php (`daftar`, `daftar.selesai` still show
"sedang diperbarui"); the `spmb-ui`, `spmb-copy` and `bahasa-indonesia-plain` skills.

Scope (coordinator first: routes, shared props, language keys, hand out file lists; up to 3 sub-agents):
1. `/daftar` (SSR, PublicLayout, ID/EN/AR): class choice first (D-115), then 5 steps — identity, previous school
   (SD/MI list or free text), parents/guardian (D-107 guardian question), documents (the in-form uploads of
   D-118 as upload drafts, template download + "format dari SD/MI juga diterima" notice), confirmation with the
   statements (D-116: all unticked, button off until every required one is ticked, ticks reset when class or
   data change; server checks the same and refuses without issuing a number). Method question mandiri/dibantu
   (D-119, information only). Fields and modes from FormFields (required / optional / hidden; staff-only not
   shown); D-120 fields. Closed states: online switch off, no open wave (show when the next one opens), wave
   full, number sequence full. Browser-side draft of typed values (not files).
2. Saving: RegistrationService issues the number (D-117), wave from the server time (D-121), consent records,
   upload drafts moved to student documents; `/daftar/selesai` shows the number, the private link and next steps.
3. Tests: feature tests (Inertia + POST: missing ticks, missing files, closed wave, full sequence, success),
   Vitest for the step and statements logic, Playwright: one Reguler and one Tahfidz registration end to end.
   Delete the "sedang diperbarui" handling for these two routes and keep DiperbaruiTest green.

Done when: both classes register end to end (Playwright); the server refuses missing ticks or files without
issuing a number; composer test, composer lint, npm run build, typecheck, lint:js and test:js green; docs
(CHANGELOG.md, decisions for any deviation, `/panduan/calon-murid` in three languages, module docs) updated; PR into
`react` open; docs/progress.md updated; this file replaced with the prompt for stage 6 (applicant access and
card). Tell the user to run `spmb deploy staging origin/react` afterwards. Then stop.
```
