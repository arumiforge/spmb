# Next session

Paste the block below as the first message of a new session. Each session does one stage and replaces this
file with the prompt for the next stage before it ends (D-138).

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja.

Stage: overhaul 6 — applicant access and card (docs/overhaul-plan.md section 4, row 6; section 3.1 rows for
`/cek-status`, `/tautan/<token>`, `/cek-status/data`, `/cek-status/ubah`, `/cek-status/kartu`, `/kartu/<token>`).

Base: stage 5 is PR #72 (`claude/overhaul-5-daftar` → `react`). If it is merged, cut your branch from
`origin/react`; if it is still open, cut it from `origin/claude/overhaul-5-daftar`. Push after the first commit
and open the PR into `react` right away.

Read first: docs/overhaul-plan.md sections 1.2–1.6, 3.1 and section 4 row 6; docs/data-dictionary.md;
D-008, D-116…D-121, D-142…D-146 in docs/decisions.md; docs/coordination.md; docs/modules/pendaftaran.md
("Public form /daftar") and berkas.md; stage 5 code as the pattern: Pendaftaran/Controllers/Daftar.php,
Pages/Daftar.tsx, DaftarSelesai.tsx and Pages/daftar/** (http.ts sends X-XSRF-TOKEN; JSON answers must refresh
the cookie with `Factory::setXsrfCookie`, D-146); App\Libraries\ApplicantAccess (grant made at the end of
registration); the Kartu module (Unduh controller, card PDF); Routes.php (`cek-status` and `tautan` still show
"sedang diperbarui"); the old views for reference (`git show 812e767c^:app/Modules/Pendaftaran/...`); tests/e2e
(Playwright with node:test, `npm run test:e2e`); the `spmb-ui`, `spmb-copy`, `bahasa-indonesia-plain` skills.

Scope (coordinator first: routes, props contract, language keys ID/EN/AR; up to 3 sub-agents):
1. `/cek-status` (number + birth date, throttled, no hint which one was wrong) and `/tautan/<token>` (private
   link) → status page `/cek-status/data`: status per area, documents with re-upload when asked ("Perlu
   diganti"), test schedule or "akan diinformasikan" (D-121); result, payment and equipment areas as placeholders
   for stages 13, 16, 17. `/cek-status/ubah`: edit the data parents may change (address, contacts), audited.
2. Card: `/cek-status/kartu` PDF with photo, class, masked NISN, QR with a random token (never NIK/NISN);
   `/kartu/<token>` small verify page.
3. Tests: feature tests (wrong number/date, throttle, private link, edit audited, card access), Vitest for page
   logic, Playwright: register → check status → download card. Remove the "sedang diperbarui" handling for these
   routes and keep DiperbaruiTest green.

Done when: the Playwright flow passes; composer test, composer lint, npm run build, typecheck, lint:js, test:js and
test:e2e green; docs (CHANGELOG.md, decisions, `/panduan/calon-murid` in three languages, module docs) updated;
PR into `react` open; docs/progress.md updated; this file replaced with the prompt for stage 7. Tell the user to
run `spmb deploy staging origin/react` afterwards. Then stop.
```
