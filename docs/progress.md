# Progress

Shared working memory across sessions and Claude accounts. **Read first, update
last** (see `.claude/skills/spmb-session`). Keep it short: current state only —
history lives in git, `CHANGELOG.md` and `decisions.md`. No secrets, emails or
personal data.

## Current phase

**Overhaul (D-115…D-156)**: stages 0–12 merged into `react` (#64–#81). **Go given 2026-12-14 (D-154).**

**Stage 14 (WhatsApp sending) done** on `claude/overhaul-14-whatsapp`, merged into `react` (#84) (three sub-agents, ran
in parallel with stage 15 in another session; D-157…D-159). Provider: **Fonnte** (D-157; account, device and token
not known yet). Module Pesan: Templat Pesan (closed placeholder list, no D-126 data, one active template per automatic
event), Layanan WhatsApp for Super Admin (none / uji coba / Fonnte, encrypted token, webhook address with a secret,
test message), Fonnte driver tested with a mocked HTTP client only, status webhook into `notification_events`, Kirim
Pesan (template → recipients by filter or picked children → preview → now or later; "Buka WhatsApp" buttons without
a provider), Riwayat Pesan (send-outs, resend, cancel) and a Pesan tab on the registration detail, automatic messages
for "Pendaftaran diterima" and "Hasil seleksi terbit" (after the commit, never undoing it), `pesan:kirim` every minute
(`spmb pesan`, `spmb-pesan@<env>.timer`) and hourly in `spmb tasks`. Guides for Admin Sekolah, Panitia and Super
Admin. 1040+ PHP and 685 Vitest tests green; Playwright `pesan.e2e` (4) green locally.

**Stage 15 (re-registration and interview) done** on `claude/overhaul-15-daftar-ulang`, merged into `react` (#85)
(three sub-agents, D-160…D-163; ran in parallel with stage 14, WhatsApp). Module DaftarUlang: lookup by number or
card QR (accepted and announced children only, `Libraries\Eligibility`), workspace with Ringkasan, Berkas Asli and
extension tabs (`WorkspaceTab` + `Pages/workspace/registry.tsx`: interview now, payment/equipment placeholders for
stages 16–17), separate statuses, exceptions with a reason, proof number `DU-<year>-<NNNN>`, paper originals;
interview tab for per-user `wawancara.*` (draft/resume, amount or band, never in exports/proof/audit values); proof
PDF; Data Daftar Ulang + XLSX; dashboard card; guides incl. the new Pewawancara guide (D-163). PHP and Vitest suites,
`DaftarUlangIncomeLeakTest` and Playwright `daftar-ulang.e2e` (3) green locally. Next: stages 16 and 17 in parallel
once 14 and 15 are merged (`docs/next-session.md`).

**Stage 13 (announcements and results) done** on `claude/overhaul-13-announcements`, PR #82 into `react` (two
sub-agents, D-156; the first session stopped after the foundation, a second session finished it). Module Pengumuman:
announcements (write, EN/AR versions, approve with a publish time, back to draft with a reason, publish now, delete
drafts; visible from `publish_at`, checked per request; hourly `pengumuman:terbitkan` in `spmb tasks`), public
`/pengumuman` + detail in ID/EN/AR with SSR (menu/footer link only while one is visible); Hasil Seleksi (decide one or
many by filter with Tes scores, approve, reopen, attach approved results to a result announcement by filter or by
child); Pengaturan → Hasil Seleksi (outcomes, class needed, note); the status page result area only through a visible
result announcement (leak tests on status page, private link, card PDF, `/kartu/<token>`). Guides for Admin Sekolah and
applicants. 970 PHP + 652 Vitest tests green; Playwright `pengumuman.e2e` (4) and `hasil-seleksi.e2e` (4) green
locally in the sub-agents. Merged (#82).

**Stage 12 (scores) done** on `claude/overhaul-12-scores`, merged into `react` (#81) (two sub-agents, D-155): Komponen
Nilai per academic year (score with min/max/weight or grade, order, on/off; used components keep their limits),
Isi Nilai per test session (only children present or finished, keyboard entry, drafts, a version and an audit entry
per change, history per score), Persetujuan Nilai ("Setujui", "Umumkan", "Buka lagi" with a reason, committee
note), `test_summaries` (total, weighted total, status), and announced scores on `/cek-status/data` only after every
score of the child is announced (guards on the status page, private link, card PDF and `/kartu/<token>`). Guides
for Petugas Tes, Panitia and Admin Sekolah, one line for applicants. 922 PHP + 613 Vitest tests green; Playwright
`nilai.e2e.test.mjs` (4) plus `tes`, `petugas` and `cek-status` (9) green locally. Stage 11 server steps done by the owner on
2026-12-15: staging runs `react`, rehearsal on a production copy passed (see *Blockers*).

**Stage 11 (wave 1 hardening) done** on
`claude/overhaul-11-hardening`, merged into `react` (#80, two sub-agents, D-153).
No server access from the cloud session, so the server CLI ran against local Docker stacks in production mode
(`SPMB_ROOT`): `main` with 930 registrations as "production", `react` on staging. Found and fixed: the first
`react` deploy fails under `main`'s CLI (no SSR image; auto rollback worked) → one manual checkout step in
`docs/deployment.md`; nothing ran the upload-draft clean-up → `spmb tasks` + hourly timer; a production copy may
not go to staging (D-067) → `spmb rehearse`; the client pack could not carry classes/statements/number
format/waves → `setup.json` in `spmb:branding`. Plus: phone cards on the busiest tables, readable Riwayat values,
Referensi dialog address, "Baca Panduan" on the error page, Playwright `ponsel-360`. 873 PHP + 574 Vitest tests,
CI green; Playwright 42 pass, 1 skipped.

### Go/no-go report (20 December checkpoint, overhaul-plan section 6)

**Works (checked on production-mode Docker stacks built by `spmb deploy` from this branch):**
- Switch path of stage 19: backup → deploy staging → promote production → 24 migrations moved 930
  registrations, 1,890 guardians, 53 documents, 3 waves, test seats and roles in 13 s (`spmb rehearse` on a copy:
  17 s, copy 7 s + migrations 3 s; `spmb restore` + migrate: 14 s) → client pack loaded Kelas Tahfidz, its
  statement and `{YY}{G}{K}{NNN}` → registrations numbered `2711032`, `2711033` (Reguler), `2712034` (Tahfidz).
- SSR (`data-server-rendered`) on `/`, persyaratan, jadwal, tanya jawab, panduan, daftar, cek-status in ID/EN/AR;
  gzip on HTML (66.9 → 16.3 kB) and JS (immutable cache); uploads in the `writable` volume, not reachable by URL;
  the web container has no `writable/`. `spmb tasks` runs the three routine jobs.
- Playwright against the staging stack (nginx + SSR, production mode, migrated data): 40 of 41 — `/daftar` both
  classes with uploads and statements, Cek Status + edit + card PDF + private link, staff review + paper receipt +
  upload accepted, Referensi, Riwayat, Situs admin, AI connections (Super Admin), Statistik/Panduan as Pimpinan,
  public pages in three languages at 390 px without JS, Tes pages and Panitia attendance. The one failure was test
  data: Penjadwalan Otomatis filled the test's new sessions with 60 of the 900 unscheduled migrated applicants, so
  the child had no free seat (full sessions are correctly not offered). Final suite on the demo install with SSR
  (all 12 files incl. `ponsel-360`): 42 pass, 0 fail, 1 skipped (AI connections without `E2E_SUPERADMIN`).

**Open (none blocks a go):**
1. Owner, on `spmb-prod` before 20 Dec: the one-time checkout step, `spmb deploy staging origin/react` (or this
   branch), check `/` for `data-server-rendered`, `spmb rehearse production` (counts and timings), `spmb check`
   (tasks timer). Report the output in the next session.
2. School: confirm the 2027/2028 wave dates and wave 1 opening hour in `clients/smp-nu-al-maruf-kudus/setup.json`
   (from the school's document; waves already made on `main` are kept by number); Kelas Tahfidz description;
   add KTP ayah/ibu, KTP/KIA anak and piagam in Daftar Berkas.
3. No isometric art delivered (86 briefs open); pages keep neutral placeholders.
4. Small: dialog address stays after closing on Sesi Tes, Ruang Tes and Tanya Jawab; Riwayat's subject column
   shows "#id" for most records; date fields in Riwayat Jadwal show the browser's mm/dd/yyyy hint on phones.

**Schedule:** stage 11 was planned for 18–20 Dec and is done on 14 Dec (stages run 3–4 days ahead). Stages 12–18
are seven one-day sessions: from 15 Dec they end about 21–22 Dec against the 28 Dec target, leaving the 29–31 Dec
switch and buffer intact. **Recommendation: go**, with item 1 done on the server before 20 Dec. No-go fallback
(plan section 6): two sessions on `main` (class choice + statements, number tokens, two uploads in the form,
wave times), React continues on `react` and switches before the tests in March.

**Stage 10 (remaining ports) done** on
`claude/overhaul-10-ports`, PR #79 into `react` (three sub-agents, D-152): Situs admin (Tanya Jawab and Tautan
Footer with drag to order via the new `SortableList` kit, Berita Singkat, Popup), Asisten admin (settings, choices,
questions, AI connections; keys never reach the browser), Referensi (SD/MI list, import, Sekolah Lain mapping,
address matching), Riwayat (list + readable detail), Statistik and Pengunjung with Recharts (theme colours, table
view, Pimpinan read-only, counts < 3 never sent), dashboard Panduan with search and guides for Pimpinan, Bendahara,
Petugas Tes and Petugas Perlengkapan. Coordinator: React 403/404/500 on full loads, "Developed by" credit, photo
route for Petugas Tes, "Catat Hadir" on `/kartu/<token>`, `finished` count, DataTable card layout, demo Pimpinan
account; every PHP layout, partial, module panel and their helpers removed (only PDFs, emails and `inertia.php`
remain). 855 PHP + 562 Vitest tests green; Playwright 40 pass, 1 skipped (AI page needs a Super Admin), with
the three new files `situs-admin`, `referensi-riwayat` and `statistik-panduan`.
Next: stage 11, wave 1 hardening + go/no-go (`docs/next-session.md`).

**Stage 9 (Tes) done** on
`nty/eloquent-einstein-2dy5rk`, PR #78 into `react` (three sub-agents + one for the browser flow, D-151): Ruang,
Kalender (month view, holiday ranges), Sesi with the bulk generator (preview, then create), Penjadwalan Otomatis
(preview + confirm), Peserta Tes (with "Belum dapat jadwal"), Riwayat Jadwal, one applicant's seat page
`/admin/pendaftar/<id>/tes` (linked from the detail's Tes tab), Kehadiran + per-session attendance with the
`QrScanner` kit (scan, typed number, USB scanner; Hadir / Tidak hadir / Selesai, rest absent, move here) and the
attendance sheet PDF with class and wave. Old Tes PHP views and placeholders are gone. 848 PHP + 474 Vitest tests
green; Playwright `tes.e2e.test.mjs` (4) plus daftar, cek-status and petugas (8) green locally.
Next: stage 10, remaining ports (`docs/next-session.md`).

**Stage 8 (admin registrations) done** on
`claude/project-thread-jc0xl0`, merged into `react` (#77): `/admin` is the React dashboard per permission (counts per wave,
class and status area, upload queue, today's sessions, visitors, setup checklist; `/admin/baru` gone); Data
Pendaftar list with filters and XLSX export, detail with tabs, Formulir Cadangan, data/class/wave/status changes and
soft delete with a reason, duplicates, private link shown once, WhatsApp buttons; Periksa Berkas queue + review
dialog, paper receipt once, staff upload; Daftar Kartu (D-150). 810 PHP + 386 Vitest + 3 new Playwright tests green.
Next: stage 9, Tes (`docs/next-session.md`).

**Stage 7 (public site) done** on
`claude/project-thread-r51zsa`, PR #76 into `react`: `/`, `/persyaratan`, `/jadwal`, `/tanya-jawab`, `/panduan` and
`/panduan/<halaman>` are React pages with SSR in ID/EN/AR (RTL), props from `Situs\Services\PublicSite`, search in
the page on Tanya Jawab and guides, React Asisten widget, SEO head with Open Graph and share image on every public
page (D-149); `/baru` and the old PHP public views are gone. 756 PHP + 342 Vitest + 9 Playwright tests green.
Lighthouse mobile behind gzip (as nginx in production): `/` 98 and `/daftar` 95 performance, 100 for accessibility,
best practices and SEO (without gzip: 83 and 81). Merged into `react` (#76).

**Stage 6 (applicant access and card) done**
on `claude/overhaul-6-cek-status`, merged into `react` (#74): `/cek-status` (number + birth date, one message for every
miss, throttled) and `/tautan/<token>` open the React status page `/cek-status/data` (areas with placeholders for
stages 13/16/17, card, test schedule or "akan diinformasikan", documents with a new upload where asked, contact);
`/cek-status/ubah` corrects address and contact (audited); the card PDF has the photo; `/kartu/<token>` is a React
page (D-148). Guides for status, card and documents rewritten in three languages. 745 PHP + 248 Vitest tests green;
Playwright: register → check status → edit → card → private link, at 1280 and 390 px. Open PRs #55 and #58 (into
`main`) were closed by the owner; #55's tests reached `react` as #73 (D-147).

**Admin round (D-098…D-109)** on `igi/gifted-davinci-j917i9`: document examples + SK Aktif, setup checklist, server page,
folding cards, one-column settings with "Isi halaman" rail, wider sidebar, news ticker, home popup, editable footer
links + social icons, visitor statistics (module Analitik), step-by-step registration with the guardian question and
consent, home timeline, complete demo applicant, logo-redirect fix. Merged into `main` as PR #56. Round two (D-110 Tanya Asisten, D-111 region list +
Statistik) merged on the same branch, PR next.

**Public polish round (D-090…D-095)**: merged into `main` (PR #50). Codex paintings 019–027 and 035 installed (019, 020, 027
repainted for D-089; 020 and 027 still need a slot in the views), "Cara mendaftar" art slots (briefs 046–048 rewritten, 072 new), map preview without an
embed, footer/top bar changes, official name "Sistem Penerimaan Murid Baru (SPMB)" (migration), HTML minifier,
dashboard: Pengaturan in the bottom bar, "Lihat halaman depan", aligned side-by-side fields.

**UI round (D-080…D-088, `docs/ui-round-plan.md`)**: done and merged into `main` (PR #47, 2026-11-24) with workers A–D
(465 tests green on PHP 8.5.13). Paintings for the new art slots wait for Codex (briefs 036–071).

**Platform round**: done and merged into `main` (PR #26, 2026-11-23; supersedes #25, which can be closed). Docker
on the VPS (staging + production, server pulls and builds, Cockpit + cloudflared on the host), PHP 8.5.13 / Node 24 /
MySQL 8.4, Lucide icons and visual rules, public Tanya Jawab page, Codex briefs, cloud environment setup in the repo
(D-066…D-076, `docs/platform-plan.md`). 442 tests green on PHP 8.5.13.

**Phase 3 — Placement test**: done and merged into `main` (PR #23; foundation #18, three roles #19, packages
B #20, A #22, C #21; 424 tests green). Module Tes: rooms, calendar with
holidays, sessions + generator, automatic allocation, seat moves with a change log, attendance by QR/search with an
attendance sheet PDF (`docs/modules/tes*.md`, D-059…D-064). Only three roles now: Admin Sekolah, Panitia, Siswa (D-063).
The national SD/MI list (177,422 schools) ships as default data (D-058).

**Phase 2 — Registration**: done and merged into `main` (PR #14; packages #9–#13, school answers #15–#16,
branding/go-live/JSON import #17). Modules: Referensi, Pendaftaran, Berkas, Kartu, Situs (`docs/modules/`).

**Phase 0 — Foundation**: done. **Phase 1 — Platform core**: core merged in
[PR #1](https://github.com/arumiforge/spmb/pull/1); **phase 1 UI** merged in
[PR #2](https://github.com/arumiforge/spmb/pull/2); **phase 1 finish** (Fitur page, audit log viewer,
404/500 pages, illustration prompts) merged in [PR #4](https://github.com/arumiforge/spmb/pull/4). Only the illustrations themselves remain
(installed on the home page, sign-in, empty states, error and guide pages; 002/006 wait for phase 2).

Done in phase 1: Shield auth with 7 roles, audit trail, TOTP 2FA (service, sign-in step, setup UI,
per-role enforcement), installer, frontend build (Tailwind v4 + Flowbite), admin/auth/public layouts,
school identity + branding settings, user management, module registry + permission-based sidebar,
Panduan skeleton, Fitur page (module on/off), Riwayat Perubahan (audit log viewer), friendly 404/500 pages.
95 tests green on MySQL 8.0.

## Active work

One row per open branch. Do not work on a branch claimed here by another session;
create your own branch from `main` instead.

| Branch | Session label | Task | Status |
| --- | --- | --- | --- |
| `claude/overhaul-14-whatsapp` | session overhaul-14 (coordinator; runs in parallel with stage 15) | Overhaul stage 14: WhatsApp sending (module Pesan: templates, Fonnte + fake driver, queue/worker, recipients, hooks, delivery log, webhook), 3 sub-agents, D-157…D-159 | merged into `react` (#84) |
| `claude/overhaul-15-daftar-ulang` | session overhaul-15 (coordinator; runs in parallel with stage 14) | Overhaul stage 15: re-registration (lookup by number/QR, workspace, paper originals, statuses, exceptions, proof PDF, lists) and interview (draft/resume, `wawancara.*`, income rules), 3 sub-agents (D-160…D-163) | merged into `react` (#85) |
| `claude/overhaul-13-announcements` | session overhaul-13 (coordinator; continued by a second session after the first stopped at the foundation) | Overhaul stage 13: announcements (write → approve → scheduled publish, public `/pengumuman`) and admission results (decide, bulk, audience, status page), 2 sub-agents (D-156) | merged into `react` (#82) |
| `claude/overhaul-12-scores` | session overhaul-12 (coordinator) | Overhaul stage 12: scores (components per year, entry per roster with versions, draft → approved → published, summaries, applicant guards), 2 sub-agents (D-155) | merged into `react` (#81) |
| `claude/overhaul-11-hardening` | session overhaul-11 (coordinator) | Overhaul stage 11: wave 1 hardening, switch rehearsal on Docker, `spmb rehearse`/`spmb tasks`, setup from the pack, phone cards, go/no-go report (2 sub-agents, D-153) | merged into `react` (#80); owner said **go** (D-154) |
| `claude/overhaul-10-ports` | session overhaul-10 (coordinator) | Overhaul stage 10: remaining ports (Situs admin, Asisten admin, Referensi, Riwayat, Analitik, Statistik, Panduan dashboard), old PHP views removed, 3 sub-agents (D-152) | merged into `react` (#79) |
| `nty/eloquent-einstein-2dy5rk` | session overhaul-9 (coordinator) | Overhaul stage 9: Tes in React (rooms, calendar, sessions + generator / scheduling, participants, history, seat move / attendance + PDF), 3 sub-agents + e2e (D-151) | merged into `react` (#78) |
| `claude/project-thread-jc0xl0` | session overhaul-8 (coordinator) | Overhaul stage 8: dashboard home, Pendaftar list/detail/backup form/changes, Berkas review + paper receipt, Kartu list (3 sub-agents, D-150) | merged into `react` (#77) |
| `claude/project-thread-r51zsa` | session overhaul-7 (coordinator) | Overhaul stage 7: public site in React with SSR (`/`, persyaratan, jadwal, tanya jawab, panduan), Asisten widget, SEO meta (D-149) | merged into `react` (#76) |
| `claude/overhaul-6-cek-status` | session overhaul-6 | Overhaul stage 6: Cek Status, private link, status page, edit, card PDF with photo, `/kartu/<token>` in React (D-148) | merged into `react` (#74) |
| `claude/module-routes-tests` | session overhaul-6 | Tests from PR #55 into `react` (D-147); #55 and #58 (old PRs into `main`) closed with comments | merged into `react` (#73) |
| `claude/overhaul-5-daftar` | session overhaul-5 (coordinator) | Overhaul stage 5: public registration `/daftar` and `/daftar/selesai` in React (3 sub-agents, D-146) | merged into `react` (#72) |
| `pw/affectionate-babbage-aykkmg` | session overhaul-4 (coordinator) | Overhaul stage 4: settings, users and profile in React (3 sub-agents, D-145) | merged into `react` (#71) |
| `pw/inspiring-allen-lnfkmk` | session overhaul-3 | Overhaul stage 3: schema (ERD tables, in-place data move, roles of D-130, number tokens, wave resolver, D-144) | merged into `react` (#70) |
| `claude/overhaul-2-shells` | session overhaul-2 | Overhaul stage 2: admin/public/auth shells, login + 2FA + password in React, error pages, kits, SSR (D-142, D-143) | merged into `react` (#69) |
| `claude/overhaul-1-foundation` | session overhaul-1 | Overhaul stage 1: toolchain, Inertia adapter, Hugeicons, `/admin/baru`, CI, isometric briefs (D-140, D-141) | merged into `react` (#67) |
| `react` | integration branch | Overhaul (D-132…D-138); every stage PRs into it; `react → main` at the switch | created 2026-12-07 from `main` |
| `pw/confident-bardeen-1rt2td` | session overhaul-0 | Overhaul stage 0: plan (#64), data dictionary (#65); D-139 into `react` (#66) | merged |
| `pw/festive-euler-0xqrc5` | session spec-review | School's specification checked; interview rounds 2–3 answered (D-115…D-138); licensed shadcn studio + Hugeicons Pro in `pro/` | merged into `main` (#63) |
| `nty/admiring-clarke-3c0shp` | session parallel-agents | Fast parallel tests (D-113), sub-agent workflow and shared-file rules (D-114), session MySQL tuning | merged into `main` (PR #61) |
| `pw/peaceful-tesla-bjooc9` | session server-flow | Server flow (D-112) (#59); pointer to Fondasi (#60) | merged into `main` |
| `igi/gifted-davinci-j917i9` | session admin-site | Admin round (D-098…D-111): round one (#56), round two (#57) | merged into `main` |
| `nty/intelligent-curie-pb1lv6` | session guides | Home map/contact layout (D-096), staff guides in the dashboard + in-page search on Panduan and Tanya Jawab (D-097) | merged into `main` (#54) |
| `pw/sleepy-hopper-d0a7h5` | session polish | Public polish round (D-090…D-095), Codex #49 and `langkah`, PR #43 notes | merged into `main` (#50, #51, #53) |
| `feat/ui-codex` | worker A (ui-round) | Codex briefs 036–071 (`docs/ui-round-plan.md` A) | merged into the integration branch (#42) |
| `feat/ui-minify` | worker B (ui-round) | Minified assets, SVG originals in `resources/img/` (B) | merged into the integration branch (#44) |
| `feat/ui-admin` | worker C (ui-round) | Dashboard full-width pass, AdminLayoutTest (C) | merged into the integration branch (#45) |
| `feat/ui-publik` | worker D (ui-round) | Public pages pass, home/settings tests (D) | merged into the integration branch |
| `nty/vigilant-wozniak-lvnhku` | coordinator (session ui-round) | Integration branch of the UI round. Foundation: email-or-username login, mobile bottom bar, right drawer, top bar, hero slideshow, three.js icons, date picker, folds/TOC, map + contact, full-width admin, Codex briefs 036+ (D-080…D-088) | merged into `main` (PR #47) |
| `pw/eager-archimedes-s119yf` | session go-live 2 | Go-live support: environment check, server rehearsal, docs | notes carried into `main`; PR #43 can be closed |
| `pw/zealous-albattani-2rz2z1` | coordinator (session docker) | Integration branch for the platform round (`docs/platform-plan.md`) | merged into `main` (PR #26) |
| `feat/plat-tanya-jawab` | worker C | Tanya Jawab page | merged into the integration branch (#30) |
| `feat/plat-docker` | worker A | Docker and server | merged into the integration branch (#29) |
| `feat/plat-ui` | worker B | Lucide icons and visual rules | merged into the integration branch (#28) |
| `feat/plat-codex` | worker D | Codex briefs and identity | merged into the integration branch (#27) |
| `nty/exciting-mendel-ukwgth` | session go-live | Domain typo fix, `provision.sh` lock-out guards (D-065) | in `main` through PR #26; PR #25 can be closed |
| `phase-3` | coordinator | Phase 3 integration branch | merged into `main` (PR #23) |
| `nty/nifty-mendel-u2jf9s` | coordinator | SD/MI default data + foundation (#18), three roles (#19), phase 3 docs | merged into `phase-3` |
| `feat/p3-jadwal`, `feat/p3-penjadwalan`, `feat/p3-kehadiran` | workers A, B, C | Phase 3 packages | merged into `phase-3` (#22, #20, #21) |
| `phase-2` and `feat/p2-*` | coordinator, workers A–D | Phase 2 | merged into `main` (PR #14) |

## Next steps

0. **Stage 15 follow-ups**: "re-registration confirmed → WhatsApp message" (hook for stage 14's sending module, e.g.
   from `ReregistrationService::confirm`); `interview_guardians.income_status` is NOT NULL DEFAULT `unknown`, so an
   untouched guardian in a draft reads as "Tidak tahu" (D-161; a nullable column would need a migration); the previously
   focused workspace tab keeps its focus outline; on 360 px the workspace tabs scroll sideways in their strip; the
   applicant guide shows "Daftar ulang setelah diterima" before "Melihat hasil seleksi" (GuideBuilder orders by module);
   an interviewer also needs a role with `daftar-ulang.proses` to reach the tab (D-163); the e2e decodes the card QR
   from the card PDF (`tests/e2e/qr.mjs`) because the token is shown nowhere; `daftar-ulang.e2e` needs `app.baseURL`
   to match the server port.
1. **Total overhaul (D-115…D-163)**: follow `docs/overhaul-plan.md` section 4, one stage per session, started from `docs/next-session.md` (D-138). Stages 0–15 done (14 in #84, 15 in #85); go given (D-154), so no fallback. Next: the parallel wave of stages 16 + 17 from `docs/next-session.md` ; each stage PRs into `react`, `main` stays deployable until the switch (stage 19, 29–30 December).
   Stage 14 follow-ups: "re-registration done → message" hook (stage 15 is merged; see its follow-up in item 0) (an event from the
   re-registration service, a template with event `reregistration_done`, like `MessageHooks`); instalment and
   equipment recipients (D-125) with stages 16–17; before wave 1 the owner or school creates the Fonnte account and
   device, Super Admin enters the token and device number, sends a test message and pastes the webhook address into
   Fonnte (D-157); check on staging that `spmb-pesan@staging.timer` is enabled and the webhook address is reachable
   through the tunnel; `pesan.e2e` seeds the demo DB with the test driver and is not in CI until stage 18; OTP access
   (D-122) is possible once a provider runs.
   Stage 13 follow-ups: the registration detail shows no admission result yet (Pendaftar detail, LaterTab); the
   dashboard has no result block; `Pengumuman` detail borrows `TextDialog` from `@modules/Tes/Pages/persetujuan`
   (move it to the kit); `AnnouncementModel` uses `Auditable` without `registerAuditCallbacks()` (AnnouncementService
   logs created/updated/deleted itself; remove those if callbacks are added); `Status.result` exists only in the
   Indonesian Status file (the status page uses `CekStatus.resultStatus.*`); the e2e files are not in CI until stage
   18; scratch databases `spmb_e2e_a1`, `spmb_e2e_a2` of a cloud session can be dropped; art 174/175 (iso-modul) not
   delivered yet.
   Stage 12 follow-ups: the registration detail's Tes tab shows no scores yet; the score pages pass their own
   status tone (the `score` group in `status.ts` exists now); a Petugas Tes cannot see who approved a locked score.
   Stage 10 follow-ups: the Referensi dialog URL stays after closing the dialog; Riwayat detail shows some raw values
   (e.g. "Sumber data: import"); Asisten painting 073 not delivered (the page shows the bot icon); the DataTable card
   layout is not yet used by any page; App/Error has no "Baca panduan" button; the Pimpinan guide lists the shared
   "Masuk ke dasbor" part between Pendaftaran and Statistik (GuideBuilder orders by module); Bendahara and Petugas
   Perlengkapan guides need their pages (stages 15–17); the Petugas Tes guide can mention the photo now shown while
   scanning; `situs-admin.e2e` skips the AI connections page without a Super Admin account; the PHP `icon()` helper
   and `lucide_icons.php` remain only for the Asisten avatar fallback.
   Stage 9 follow-ups: the generator's live estimate ignores holidays and overlaps (labelled
   approximate); DataTable has no card layout on phones (session, participant and history tables scroll sideways in
   their card); the shared Vitest Inertia mock has no `Link` (Kalender.test adds its own); e2e tests now sign in once
   per account (`signedInState()`, login limit 10 a minute): `petugas.e2e.test.mjs` could use it too; the scratch
   database `spmb_e2e_a4` of a cloud session can be dropped; `situs.e2e.test.mjs` was not run (needs SSR).
   Stage 8 follow-ups: on phones the list shows 7 stacked filters and the detail's 8 tabs scroll sideways (check
   on staging); WhatsApp buttons also show for cancelled registrations; the staff upload checks the file size only
   in the browser before the server rule; the Periksa Berkas queue could open the detail's `#berkas` tab; the e2e
   suite (`petugas` needs the demo Panitia account) is not in CI until stage 18; `Berkas.colName`, `colRules`,
   `badgeActive` and `actionsNamed` keys look unused; Tes participant and attendance pages are still placeholders
   (stage 9); the dashboard gains result, re-registration, payment and equipment blocks in stages 13–17.
   Stage 1 follow-ups: the `spmb-ai-image` skill still describes paintings (rewrite when isometric art arrives, D-141);
   Codex can start the isometric queue in `ai/README.md` (batch `iso-ikon` first, PRs into `react`); `/admin/baru`
   is temporary (removed in stage 8); the Docker image now also copies `vite.config.ts` and `tsconfig.json`.
   Stage 7 follow-ups: first `spmb deploy staging origin/react` must check the `ssr` service (`curl` a public page
   for `data-server-rendered`) and that nginx compresses HTML/JS (Lighthouse 83/81 without gzip); toasts can cover
   the Asisten button on phones; an answer link to a page of the same site reloads the page instead of an Inertia
   visit; Arabic guide anchors follow the Indonesian headings; Arabic pages mix Latin digits in dates;
   `/persyaratan` and `/jadwal` answer 404 while Pendaftaran is off (Situs requires it); the `Translations` type
   cannot hold lists; the old `Situs.*` public keys are unused and can go;
   `Daftar.intro` names the documents in text (white label: build it from the document types);
   `resources/js/asisten.js` and `public_end.php` stay for PHP pages; `/daftar/selesai` is server-rendered and
   should be `noindex`; check every public page at 360/1280 px on staging with the school's real photos.
   Stage 6 follow-ups: the applicant "Kirim Menyusul" choice and viewing the own file are gone from the status page
   (D-148; bring back only by decision); the edit form takes region names as text (codes cleared on change) rather
   than the region picker; the old check/my/edit keys in `Pendaftaran.php` language files are unused and can go in
   stage 8; the e2e lookups use 4 of the 5 attempts a minute per IP, so wait a minute between two e2e runs; check
   `/cek-status/data` and the card PDF on staging at 360/1280 px.
   Stage 5 follow-ups: consent records store the Indonesian statement text even when the visitor read English or
   Arabic (D-146; revisit if the school wants the shown text); the region list has no retry button when it fails
   to load (key `Daftar.region.retry` to add); the honeypot field's label is the literal "website"; a lint warning
   (`react-hooks/incompatible-library`, `form.watch`) as on other pages; `docs/modules/pendaftaran.md` still has
   the old ApplicantService tables (stage 8); the e2e tests are not in CI yet (stage 18); check `/daftar` at
   360/1280 px on staging.
   Stage 4 follow-ups: some stage 4 pages still pass `forceFormData` (harmless since D-145; drop when touched);
   `Pengaturan/Pages/components/CheckboxListField` could use the kit's `CheckboxGroupField`; StatusBadge could gain
   the groups `user`, `twoFactor` and `server` (pages pass tone and label today); no Playwright screenshots of the
   stage 4 pages were taken (only Vitest render tests): check them at 360/1280 px on staging; the occupation and
   income lists come back as interview lists in stage 15.
   Stage 2 follow-ups: the `spmb-ssr` image and
   the `ssr` service are not built or run yet (no Docker in the session): first `spmb deploy staging origin/react`
   must check them (`docker compose ps`, `curl` a public page for `data-server-rendered`); add `Kit` and `Status`
   language files to pages that use the kits in English/Arabic; pause/play icons for the ticker (inline SVG now).
00000000. **Parallel work (D-113, D-114)**: after the PR is merged, new cloud containers get the tuned MySQL
   from `.claude/cloud/setup.sh` (no environment change needed). Use `composer test` (parallel, ~75 s),
   `composer test:affected` for sub-agents, and `docs/coordination.md` for any multi-task batch. Owner: in
   GitHub branch protection for `main`, require the checks Lint, Tests (PHP 8.5, MySQL 8.4), Frontend build and
   check, and leave "Require branches to be up to date" off. Later: PHPUnit 11 + paratest could replace
   `scripts/test-parallel.php`; MySQL in cloud sessions is 8.0 (CI and servers run 8.4).
0000000. **Fondasi** (shared rules/data/skills, `arumiforge/server`, to be renamed `fondasi`; its decisions F-001…F-008):
   server scripts, app contract, settings/storage/Turnstile standards and the region/school data now live there too.
   Later in SPMB: import `wilayah`/`sekolah` via `fondasi-sync`, use Fondasi's `setup.sh`/`check.sh`, copy
   `bahasa-indonesia-plain` with `fondasi-sync skill`, add Turnstile and S3 storage per its `docs/settings.md` and
   `docs/storage.md`.
000000. **Server flow (D-112)**: merged (PR #59). On `spmb-prod`: `spmb deploy staging` (moves the
   checkout to the new commit, so `spmb check` and `spmb up` exist), then `spmb check` — expected state S9 with the earlier-setup marker note;
   run `setup.sh` once more (same variables) to write `/opt/apps/.server-setup` (its `daemon.json` is unchanged, so Docker
   is not restarted). Not yet rehearsed end to end on a VM: `setup.sh` on a server already running Docker containers and
   a public nginx (logic unit-tested: `daemon.json` merge, listener and published-port detection).
   First real run of `check.sh` on `spmb-prod` (2026-11-25): S9, both environments 200, Access on staging; a reboot was
   pending, and a third stack `milklife-staging` runs there (record its port in `/opt/apps/PORTS`, check.sh now flags it).

00000. **Admin round**: round one merged (#56). Round two (region list, Statistik, Tanya Asisten) in the next PR. After merge also: `spmb spark production referensi:cocokkan-alamat --dry-run` then without `--dry-run` (one-time), Super Admin adds the AI connection and switches AI on, Admin Sekolah switches the widget on. Codex batches `asisten-chat` and `kosong-states-2` (073–079) are queued; when 074 lands, copy it into the client pack as `asisten.webp`. After merge: `spmb deploy staging` (migrations: has_guardian, document examples,
   SK Aktif, site_news, analytics tables), check `/`, `/daftar`, `/admin`, Website pages, then production; run
   `spmb spark production spmb:branding clients/smp-nu-al-maruf-kudus/branding` once more to install the SK Aktif
   example. User to confirm two D-107 details (guardian name always required with "Ada wali"; explicit consent box).
   Follow-ups: per-parent "masih hidup / sudah meninggal"; referrer/device totals in Analitik (D-053); Codex
   empty-state paintings `kosong-berita`, `kosong-tautan`, `kosong-pengunjung`. Languages: translations for
   occupation/income lists and `Tes.instructions`; the client pack's starter Q&A in English/Arabic.
   Discussed with the user, waiting for answers: "Statistik" module (region list for applicant addresses, charts of
   parent occupation/income etc., later test-score analysis) and an AI chatbot limited to SPMB (OpenAI-compatible
   providers, rotation/failover; questions: primary provider + paid key, where shown, WhatsApp handover, daily limit).

0000. **Guides and contacts (D-096, D-097)**: after the PR is merged, `spmb deploy staging`, check `/` (map on the right,
   below the contacts on phones), `/tanya-jawab` and `/panduan/calon-murid` (search box), `/admin/panduan` as Panitia and
   Admin Sekolah, then `spmb deploy production`. No migration.
000. **Public polish round**: after the PR is merged, `spmb deploy staging` (runs the tagline migration), check, then
   `spmb deploy production`. Load the updated branding pack on production
   (`spmb spark production spmb:branding clients/smp-nu-al-maruf-kudus/branding`: new tagline and share image; production
   still shows no address or map) and fill in the address, WhatsApp and email in Identitas Sekolah. PR #49 (Codex) is merged
   through this branch. Codex `langkah` (046–048 + 072) is installed. Give 020 (school character) and 027 (test pages) a slot in the views.
00. **UI round** (merged, PR #47): start Codex with the starter prompt in
   `ai/README.md` (home art first: `tombol-seni`, `ikon-beranda`, `langkah`, `slide-beranda`, then `kosong-states`) and install
   each batch per `spmb-ai-image` (WebP → `public/assets/img/`, SVG → `resources/img/`); when 049 lands, remove the interim
   `.tombol-seni` / `.nav-bawah-tengah-bulat` blocks in `resources/css/komponen.css`. On the server: `spmb deploy staging`,
   check, promote; load the school's map/slogan with `spmb spark production spmb:branding clients/smp-nu-al-maruf-kudus/branding`
   (or fill Identitas Sekolah by hand) and add the social media links there.
0. PR #26 is merged; the domain is active on Cloudflare (go-live checklist step 1 done). Go-live continues at
   checklist step 2 (`setup.sh` on `spmb-prod`). Server flow rehearsed in a cloud container on 2026-11-23 with
   `SPMB_ROOT` (clean image build, `init`/`deploy` staging, `spmb:install`, branding, `--demo` refused, production
   promote, backup, restore, production-backup-on-staging refused, ports on 127.0.0.1 only): all passed. In cloud
   containers the image build needs the sandbox proxy CA in the build (`/root/.ccr/README.md`); the VPS does not.
   The school fills in the 4 hidden Tanya Jawab answers (`[ISI SEKOLAH: …]`: costs, contacts) in Website → Tanya jawab.

Start a new session from `origin/main` (`spmb-session`; `composer install`, `npm ci && npm run build`,
`php spark spmb:install --demo` for local work; in cloud containers run `service mysql start` first — MySQL stops
when the container idles).

1. **Go-live on `spmb-prod` (D-056, D-065…D-068, D-076)**: after the user merges PR #26, follow `docs/deployment.md` →
   "First server": upload `deploy/server/setup.sh` with Bitvise SFTP, `sudo DOMAIN=spmbsmpnualmarufkudus.web.id
   ADMIN_USER=<name> bash setup.sh`, connect the Cloudflare tunnel (`ssh.`, `konsol.`, `staging.` behind Access), test
   Cockpit and SSH through the tunnel, give the server read access to the repository (developer's own key or token),
   clone to `/opt/apps/spmb/src`, `spmb init staging staging.<domain>`, `spmb deploy staging` (first real clean image
   build), `spmb spark staging spmb:install`, then `spmb init production <domain>`, `spmb deploy production`,
   `spmb spark production spmb:install` and `spmb spark production spmb:branding clients/smp-nu-al-maruf-kudus/branding`.
   Only two staff roles exist: create the school's Admin Sekolah, who adds Panitia accounts. The direct SSH port stays open,
   key-only (D-077): add the key, sign in with it, run `setup.sh` again to switch password login off.
2. **Phase 4 — Re-registration & reports** (FR-DU-01, FR-SRG-01, dashboard stats, filters, XLSX/CSV/PDF export, XLSX
   import): same protocol (`docs/coordination.md`, integration branch `phase-4`, foundation first, workers). Panitia does
   re-registration and uniform pickup (D-051, D-063); reports are for Admin Sekolah.
3. **Visual assets (Codex, D-073/D-075)**: batch `svg-kit` (015–018) installed (patterns, dividers, `.tombol-daftar`, loaders;
   home hero and the registration buttons). Still to wire: the loader (`.memuat`, `role="status"`) where content loads
   (charts, school importer, card generation, `/cek-status`), the busy state of submit buttons, patterns on `/masuk`,
   the card header and the dashboard welcome band. Next Codex batches: `paintings-pages`, `paintings-states`,
   `variants-001-012` (013/014); review each with `python3 ai/tools/check_assets.py` and install per `spmb-ai-image`.
4. **Copy sweep (D-071)**: sentence case for existing headings, buttons and labels in all `Language/id` files (for example `Situs.academicYear` "Tahun Ajaran {0}", "Daftar Sekarang", "Cek Status"), in one pass.
5. **Small follow-ups**: Indonesian "Pilih berkas" button instead of the browser's "Choose File" on the applicant page;
   use the Lucide icons `camera`, `printer`, `undo-2` (now available) on the attendance page instead of `eye`/`clipboard`/`x`; update the
   share image year each academic year.

## Blockers / waiting on

- **Stage 11 server steps: done 2026-12-15** (owner on `spmb-prod`). First try without the checkout step rolled back by itself (no `spmb-ssr` image, as D-153 says). After the checkout step: `spmb deploy staging origin/react` → staging runs `5dc93232` (react, #80), all four containers healthy, 24 migrations ran, HTTP 200, `/` has `data-server-rendered`, backup `spmb-staging-20261215-083243.tar`. `spmb rehearse production` (5dc93232 on a copy): copy 14 s, migrations 3 s; production has 4 applicants → 4 registrations/students, 8 guardians, 1 document, 1 wave, 1 test seat, 2 card tokens, 99 audit rows kept; copy dropped, production unchanged. `spmb check`: all ok; production still on `830c2095` (main) with its tasks timer off until its next deploy (the switch); a host reboot is pending (reboot in a quiet hour, not during a deploy).
- **Total overhaul by wave 1 (D-132…D-135, D-134 risk accepted)**: React + TypeScript via Inertia on CI4, shadcn studio + Hugeicons (`pro/`, D-136), schema restructured to the school's ERD, all school features of D-115…D-130, 3D isometric art; deadline about 1 January 2027. Round 3 open items (production data, art people/colours, exact opening time) unanswered: build with the defaults in `docs/interview/round-03.md`.
- **WhatsApp (D-157)**: the school uses Fonnte; whether an account, device (number) and token exist is unknown. Until
  Super Admin enters them in Pengaturan → Layanan WhatsApp, staff get the ready-message buttons (D-139). No session
  may call the real Fonnte API or store a token in the repository.
- School still to confirm (phase 3 works with any answer): test days, sessions per day, rooms and capacity; tests per wave or after all waves.
- Each Claude account needs its cloud environment set up once from `docs/cloud-environment.md` (old inline scripts fail on PHP 8.5.13).
- Check the ApexCharts v4 licence terms (revenue threshold) before launch; buy a licence or switch library if needed (D-017).
- Go-live (D-056): staging and production run `main` on `spmb-prod`; staging, `konsol.` and `ssh.` behind Access; off-site
  backups to R2 set up. Left: Admin Sekolah account (handed over in person), the school fills in contacts, waves, documents
  and the 4 hidden Tanya Jawab answers; external uptime monitor; 2FA on Cloudflare/GitHub/email; Cloudflare rate limiting on
  `/masuk` and `/daftar`.
- Codex: the painted queue is superseded (D-135); the isometric briefs 100–185 are queued in `ai/README.md` (start with `iso-ikon`, PRs into `react`); waiting for the user to start Codex.

## Session log (newest first, keep the last 10)

- 2026-12-17 · session overhaul-14 · `claude/overhaul-14-whatsapp` — stage 14 in parallel with stage 15: Fonnte chosen (D-157); coordinator: migrations, models, driver interface + fake driver, placeholder whitelist, `spmb pesan` + every-minute timer, D-158; sub-agents: templates + provider + Fonnte + webhook / recipients + queue + worker + send screens + log + hooks / Playwright + guides; fixes: late failure after sent, result hook after commit, `{jadwal_tes}` hidden with schedules, CLI-safe Cek Status link (D-159); 1040+ PHP + 685 Vitest + 4 Playwright tests green. PR #84 into `react`. Next: stages 16 + 17 (see `docs/next-session.md`).
- 2026-12-17 · session overhaul-15 · `claude/overhaul-15-daftar-ulang` — stage 15 (parallel with stage 14): coordinator migrations, module skeleton, permissions, eligibility rule, workspace tab registry, Pewawancara guide role; sub-agents: lookup + workspace + originals / interview + proof PDF + list settings / lists + XLSX + dashboard + guides, then e2e + income leak test; D-160…D-163; next-session prompts for stages 16 and 17. PR #85 into `react`. Next: stages 16 and 17 in parallel.
- 2026-12-15 · session overhaul-13 · `claude/overhaul-13-announcements` — first session: module foundation (tables, models with visibility at query time, outcome settings, `pengumuman:terbitkan` in `spmb tasks`, D-156); second session: demo seeder entry, two sub-agents (announcements admin + public `/pengumuman` + schedule / Hasil Seleksi + outcome settings + status page + leak tests), both resumed after a usage-limit stop; Codex prompt checked (AGENTS.md now says PRs into `react`); 970 PHP + 652 Vitest tests green. PR #82 into `react`. Next: stage 14, WhatsApp sending.
- 2026-12-15 · session overhaul-12 · `claude/overhaul-12-scores` — go recorded (D-154); coordinator: score migrations, shared models, `ScoreSummary`, menu group Nilai, audit and status labels; sub-agents: components + entry + versions / approval + announcement + applicant view + guards (both resumed after a usage-limit stop); Playwright `nilai.e2e`; D-155; 922 PHP + 613 Vitest tests green. PR #81 into `react`. Next: stage 13, announcements and results.
- 2026-12-14 · session overhaul-11 · `claude/overhaul-11-hardening` — stage 11: switch rehearsed with the server CLI on local Docker stacks (`main` + 930 registrations → `react`), first-deploy step documented, `spmb tasks` + hourly timer, `spmb rehearse`, compose `pull_policy: never`; sub-agents: setup from the client pack (`setup.json`), stage 10 follow-ups + phone cards + `ponsel-360`; D-153; go/no-go report (recommend go). PR #80 into `react`. Next: owner's go/no-go and server steps, then stage 12.
- 2026-12-13 · session overhaul-10 · `claude/overhaul-10-ports` — stage 10 with three sub-agents (Situs + Asisten admin / Referensi + Riwayat / Statistik + Analitik + Panduan dashboard and new role guides); coordinator: icons, Recharts + dnd-kit, React error pages, credit footer, Tes photo route, Kartu "Catat Hadir", `finished` count, DataTable card layout, demo Pimpinan, old PHP layouts/partials/panels/helpers removed, D-152; 855 PHP + 562 Vitest + 40 Playwright tests green. PR #79 into `react`. Next: stage 11, wave 1 hardening + go/no-go.
- 2026-12-13 · session overhaul-9 · `nty/eloquent-einstein-2dy5rk` — stage 9 with three sub-agents (rooms + calendar + sessions / scheduling + participants + history + seat page / attendance + PDF) and one for the Playwright flow; coordinator: icons, D-151, CHANGELOG, `tes.md`, Kartu throttle test made deterministic (CI race); 848 PHP + 474 Vitest + 12 Playwright tests green. PR #78 into `react`. Next: stage 10, remaining ports.
- 2026-12-12 · session overhaul-8 · `claude/project-thread-jc0xl0` — stage 8 with three sub-agents (list + detail / backup form + changes / Berkas + paper receipt + Kartu) after shared routes and prop contracts; coordinator: dashboard home per permission, `/admin/baru` and the PHP dashboard panels removed, old Pendaftaran language keys removed, `pendaftaran.md` rewritten, Playwright staff flow, D-150; 810 PHP + 386 Vitest + 3 new Playwright tests green. PR #77 into `react`. Next: stage 9, Tes.
- 2026-12-10 · session overhaul-7 · `claude/project-thread-r51zsa` — stage 7 with three sub-agents (home + info pages / Tanya Jawab + guides + search / Asisten widget): public site in React with SSR in three languages, `PublicSite` props, SEO head, `/baru` and the old views removed, hydration fix in the HTML minifier, `ModuleFileLocator` (no double command load in tests), D-149; 756 PHP + 342 Vitest + 9 Playwright tests green; Lighthouse mobile 98 (`/`) and 95 (`/daftar`) behind gzip. PR #76 into `react`. Next: stage 8, admin registrations.
- 2026-12-10 · session overhaul-6 · `claude/overhaul-6-cek-status` — PR #55's tests ported as #73 (D-147, merged; #55 and #58 closed by the owner); stage 6: `/cek-status`, `/tautan/<token>`, `/cek-status/data`, `/cek-status/ubah`, applicant upload, card with photo and React `/kartu/<token>` (D-148), guides in three languages; 745 PHP + 248 Vitest + 5 Playwright tests green. PR #74 merged into `react`. Next: stage 7, public site.
