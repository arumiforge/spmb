# Next session

Paste the block below as the first message of a new session. Each session does one stage and replaces this
file with the prompt for the next stage before it ends (D-138).

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja.

Stage: overhaul 3 — schema (docs/overhaul-plan.md section 4, row 3).

Base: stage 2 is PR #69 (`claude/overhaul-2-shells` → `react`). If it is merged, cut your branch from `origin/react`;
if it is still open, cut it from `origin/claude/overhaul-2-shells`. Push after the first commit and open the PR into
`react` right away.

Read first: docs/overhaul-plan.md sections 2 (all of it: 2.1–2.10) and 3; docs/data-dictionary.md (every table and
column, old → new mapping); D-115…D-130 (features behind the tables), D-133, D-139, D-142, D-143 in docs/decisions.md;
docs/coordination.md; tests/unit/MigrationTimestampsTest.php; tests/_support (FastDatabase); app/Database/Migrations
and the module migrations (app/Modules/*/Database/Migrations); the current models of Pendaftaran, Berkas, Kartu, Tes;
app/Config/AuthGroups.php + tests/unit/AuthGroupsTest.php; the `spmb-module` skill.

Scope:
1. Coordinator first: AuthGroups per plan 2.10 (superadmin, admin, panitia, bendahara, pimpinan,
   petugas_perlengkapan, petugas_tes; `wawancara.view`/`wawancara.edit` in no role) with tests; hand out migration
   timestamps; write the core migrations of 2.2 (academic_years, class_types, class_statements, registration_waves,
   students, guardians, registrations with the status areas of D-127, registration_history, consent_records).
2. Then up to 2 sub-agents with separate file lists: (a) documents 2.3 (document_types columns, student_documents,
   student_document_versions, upload_drafts + `spmb:bersihkan-draf`) and their models; (b) tests 2.4 repoint
   (test_sessions, test_assignments, test_schedule_changes) and registration_counters scope `year:<id>`.
   Tables of 2.4 for scores/results and 2.5–2.8 come in their own stages (12–17) unless the data dictionary needs them now.
3. In-place data move (2.9 steps 1–7, the drop of old tables in a separate last migration with a down() that
   recreates them empty); same ids for registrations; demo data must move (`php spark spmb:install --demo`, then migrate).
4. Models and services: number generator tokens `{YY}{G}{K}{NNN}` + `{ACAK}` (D-117, row-locked counter per year,
   refusal at the end, warning at 90%), wave resolver from time, overlap check, status areas, registration history.
5. Delete the old Pendaftaran/Berkas/Kartu/Tes controllers, views and view tests that the schema breaks (replaced by
   the React pages in stages 5–9, not skipped); keep the public site and dashboard routes working where they still can,
   or answer a friendly "sedang diperbarui" page.

Done when: `php spark migrate` on a copy of the demo database moves everything (test proves counts and ids);
composer test, composer lint, npm run build, typecheck, lint:js and test:js are green; docs (data-dictionary.md if
names changed, CHANGELOG.md, decisions for any deviation) updated; PR into `react` open; docs/progress.md updated;
this file replaced with the prompt for stage 4 (settings and users). Then stop.
```
