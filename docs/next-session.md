# Next session

Paste the block below as the first message of a new session. Each session does one stage and replaces this
file with the prompt for the next stage before it ends (D-138).

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja.

Stage: overhaul 4 — settings and users (docs/overhaul-plan.md section 4, row 4).

Base: stage 3 is PR #70 (`pw/inspiring-allen-lnfkmk` → `react`). If it is merged, cut your branch from
`origin/react`; if it is still open, cut it from `origin/pw/inspiring-allen-lnfkmk`. Push after the first commit
and open the PR into `react` right away.

Read first: docs/overhaul-plan.md section 3 (page → block mapping for the settings, users and profile pages) and
section 4 row 4; docs/data-dictionary.md sections 1–3; D-115…D-121, D-130, D-133, D-142, D-143 and D-144 in
docs/decisions.md; docs/coordination.md; the React kits (resources/js: layouts, DataTable + TableParams, form kit,
FileDrop, ConfirmDialog, StatusBadge) and their Vitest tests; the current PHP settings pages (app/Modules/Pengaturan,
the Pengaturan controllers of Berkas, Kartu and Tes, Fitur, Kondisi Server), Pengguna and Profil with 2FA and their
feature tests; app/Config/AuthGroups.php (roles of D-130); the stage 3 services the forms must use:
RegistrationNumber (isValidFormat, format, usage), WaveRules, WaveResolver, ClassStatementModel (version bump),
DocumentTypeModel (KINDS, DUE); app/Modules/Pendaftaran/Config/Routes.php (the `gelombang` and
`pengaturan.pendaftaran` routes still show the "sedang diperbarui" page); the `spmb-ui`, `spmb-copy` and
`bahasa-indonesia-plain` skills.

Scope:
1. Coordinator first: routes, menu entries and shared props for the new pages; hand out file lists; shared files
   (AuthGroups, language files, CHANGELOG, decisions) stay with the coordinator.
2. Up to 3 sub-agents with separate file lists:
   (a) school identity, security (2FA policy), features (module on/off), server page; Pengguna with several
       roles per user and the per-user interview permission (`wawancara.view`/`wawancara.edit`); Profil + 2FA.
   (b) registration settings: academic years (status, make current), classes + statements (required flag,
       text versions per D-116), waves with times (WaveRules: number 1–9, no overlap, re-registration order,
       quota modes; status from WaveResolver), registration (number format with {YY} {G} {K} {NNN} {ACAK},
       live preview, usage and the 90% warning, restart per year or never, online switch, fields of D-120 as
       required / optional / staff only / hidden).
   (c) document types (kind upload/paper, in form, due for self-registered and assisted, show on card, sizes,
       extensions, example templates), card settings, tes settings.
   Each React page replaces its PHP page in the same PR; delete the old views and their view tests (replaced, not
   skipped). Plain friendly Indonesian on every page (Super Admin pages may use technical words).
3. `php spark spmb:install --demo` seeds the new settings (classes, statements, waves with times, document kinds)
   so every settings page has data to show.

Done when: every settings, users and profile page works in React with feature tests (Inertia assertions) and Vitest
tests for the form logic; the demo install seeds the new settings; composer test, composer lint, npm run build,
typecheck, lint:js and test:js are green; docs (CHANGELOG.md, decisions for any deviation, guides under /panduan
that name the settings pages) updated; PR into `react` open; docs/progress.md updated; this file replaced with
the prompt for stage 5 (public registration). Then stop.
```
