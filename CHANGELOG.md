# Changelog

All notable changes are documented here ([Keep a Changelog](https://keepachangelog.com/en/1.1.0/)).

## [Unreleased]

### Added
- Decision D-147: tests that a switched-off module's public and admin pages answer 404 and come back when it is
  switched on (ported from the closed PR #55); the footer no longer keeps its own list of switched-off routes.
- Overhaul plan (`docs/overhaul-plan.md`): Inertia adapter and React source layout, the school's ERD as tables
  with an in-place data move, every page mapped to a shadcn studio block, 19 one-session stages up to the switch
  before wave 1, isometric art briefs, risks, go/no-go on 20 December and the fallback.
- Data dictionary (`docs/data-dictionary.md`): every table and column of the overhaul schema with types, keys,
  defaults and the old → new mapping. Integration branch `react` created from `main`.
- Decision D-139: every module is switched on at the React switch; none ships switched off.
- Overhaul stage 1, foundation (D-132, D-140): Vite + React 19 + TypeScript strict + Tailwind v4 build next to the
  old one; shadcn/ui base primitives (Radix, logical RTL classes) in `resources/js/components/ui`; ESLint, Prettier,
  Vitest + React Testing Library (`npm run typecheck`, `lint:js`, `test:js`); in-house Inertia adapter
  (`app/Libraries/Inertia`: HTML and JSON pages, lazy/optional/always props, partial reloads, asset version 409,
  303 redirects, errors and flash, shared props, translations, location visits, XSRF cookie) with the root view
  `app/Views/inertia.php`, a Vite manifest helper and `InertiaAssertions` for feature tests; Hugeicons Pro
  compiler (`npm run icons` → `resources/js/icons/icons.generated.tsx`) and `<Icon>`; React dashboard preview at
  `/admin/baru`; CI frontend job runs typecheck, lint, Vitest and both builds.
- Isometric art (D-135, D-141): `ai/style-guide.md` rewritten for 3D isometric vector art (2:1 grid, three face
  tones, faceless santri figures, `--art-*` colour tokens for light/dark and white label, SVG budgets); 86 new
  Codex briefs 100–185 with `_template-iso.md`; `ai/tools/check_assets.py` checks isometric SVGs; the queue in
  `ai/README.md` is rebuilt and Codex art PRs go into `react`.

- Overhaul stage 2, shells and kits (D-142, D-143): React admin shell (sidebar from the menu with Hugeicons,
  collapses to icons on desktop and becomes a sheet on phones, breadcrumbs, light/dark toggle, account menu) with
  the dashboard preview at `/admin/baru`; React sign-in, two-step code and password change (Shield unchanged);
  React error page for Inertia visits (403/404/500); public shell (top bar, navbar with a phone sheet, news ticker,
  popup, footer, ID/EN/AR switch, right-to-left) with the home preview at `/baru`, `/en/baru`, `/ar/baru`;
  server-side rendering of public pages through the new `spmb-ssr` image and `ssr` service (internal network,
  1.5 s timeout, browser fallback); kits with Vitest tests: DataTable with `TableParams` (server-side paging,
  sorting, search, filters), form kit (react-hook-form + zod, Indonesian messages, server errors on the fields),
  FileDrop, ConfirmDialog/useConfirm, Toaster for flash messages, EmptyState, Art with `--art-*` tokens,
  StatusBadge; shadcn/ui sidebar, breadcrumb, alert-dialog, form, pagination, progress and sonner primitives.
- Overhaul stage 3, schema (D-144): the ERD core tables (`academic_years`, `class_types`, `class_statements`,
  `registration_waves`, `students`, `guardians`, `registrations`, `registration_history`, `consent_records`), the
  interview lists and tables, `student_documents` with `student_document_versions`, paper receipt and
  `upload_drafts` (`php spark spmb:bersihkan-draf`), and the roles of D-130 (Bendahara, Pimpinan, Petugas
  Perlengkapan, Petugas Tes). New services: `RegistrationService` (number, wave from the time of saving,
  required statements, guardians, class and wave changes with a reason), number tokens `{YY}`, `{G}`, `{K}`,
  `{NNN}` and `{ACAK}` with a 90% warning and a refusal when the sequence is full (D-117), `WaveResolver` and
  `WaveRules` (times, status, no overlap, D-121), `RegistrationStatus` and `RegistrationHistory` for the status
  areas (D-127), `DocumentService` for uploads, checks and paper receipt (D-118), and `RegistrationStats`.
- The page "Halaman ini sedang diperbarui" (`App/Updating`) for the pages the new schema replaced until their
  React page arrives; the routes keep their names and permission filters.
- Overhaul stage 4, settings, users and profile in React (D-145): new pages Tahun Ajaran (make current, draft and
  archived years), Kelas dan Pernyataan (class codes for `{K}`, statements per class with text versions, up/down
  order) and Gelombang (open and close times in WIB, announcement and re-registration dates, quota modes, status
  from the wave resolver); Formulir dan Nomor with a live preview of the registration number, the use of the
  current year's numbers with the 90% warning, restart per year or never, the online switch and a mode per form
  field (required, optional, staff only, hidden; field registry `FormFields` for stage 5); Pengguna with several
  roles per user, the interview permission per user (none, view, view and fill in) and confirm dialogs; Profil,
  two-step verification and backup codes (shown once, not cached); Identitas Sekolah, Keamanan (every role of
  D-130), Fitur and Kondisi server; Daftar Berkas with the document type form of D-118 (uploaded or on paper,
  inside the form, due per method, photo on the card, size in KB or MB, example file); card and test settings.
  Shared kits: `SettingsSection`/`SettingsSections` (account-settings layout with the "Isi halaman" rail),
  `RadioGroupField` and `CheckboxGroupField`. Demo data adds next year's academic year as a draft.
- Overhaul stage 5, public registration (D-146): `/daftar` in React in Indonesian, English and Arabic. Class
  choice and the "who fills in the form" question first (D-115, D-119), then five steps (child, previous school
  from the SD/MI list or typed, parents or guardian with the guardian question of D-107, documents, check and
  send). Fields follow the modes of `FormFields`; the photo and SD/MI letter are uploaded inside the form as upload
  drafts with the sample letter and the "own format accepted" note (D-118); statements per class start unticked,
  the send button waits for every required tick and ticks clear when the class or answers change, and the server
  checks the same rule (D-116). Typed answers (not files) are kept on the device until sending. Closed pages for
  online registration switched off, no open wave (with when the next one opens), wave full and all numbers used.
  Saving issues the number in one transaction with the consent records and moves the upload drafts to the
  child's documents; `/daftar/selesai` shows the number, the private link and the next steps once. Kit texts in
  English and Arabic (`Kit` language files). Parent guides (`/panduan/calon-murid`, documents guide) rewritten
  for the new form in three languages. Playwright end-to-end test for Kelas Reguler and Kelas Tahfidz
  (`npm run test:e2e`, `tests/e2e/README.md`).
- Overhaul stage 6, applicant access and card (D-148): `/cek-status` in React in three languages (number + date of
  birth, one message for every miss, limited per minute) and the private link `/tautan/<token>` lead to the new
  status page `/cek-status/data`: facts, progress per area (registration, documents, test; result, payment and
  equipment wait for stages 13, 16 and 17), card download, test schedule or "akan diinformasikan" (D-121), the
  documents with a new upload where the committee asked for one ("Perlu diganti"), and the contact details.
  `/cek-status/ubah` lets parents correct address and contact, audited. The card PDF shows the photo of the
  card-photo document type; the card check page `/kartu/<token>` is a small React page. Parent guides for status,
  card and documents rewritten in three languages. Vitest tests for the pages and a Playwright flow register →
  check status → edit → download card → private link.
- Overhaul stage 7, public site (D-149): `/`, `/persyaratan`, `/jadwal`, `/tanya-jawab`, `/panduan` and
  `/panduan/<halaman>` are React pages rendered on the server in Indonesian, English and Arabic (RTL). Home: hero
  with the registration banner and photo slides, "Cara mendaftar" steps, wave timeline, requirement and question
  teasers, map and contact. Jadwal shows the wave status of the wave resolver, open and close times, quota, test
  dates and the announcement and re-registration dates, or "akan diinformasikan" (D-121). Tanya Jawab and the
  guides search in the page while typing; guides mark the current section in the contents. The Asisten widget is
  a React component on every React public page (same stored conversation as the PHP widget). Every public page
  has a meta description, canonical, hreflang, Open Graph and a share image (`PublicProps::seo()`), also `/daftar`
  and `/cek-status`; the footer shows the visitor numbers. Lighthouse mobile (gzip as in production): `/` 98,
  `/daftar` 95 performance, 100 accessibility, best practices and SEO. Playwright check that every public page is
  server-rendered in three languages, reads without JavaScript and hydrates cleanly at 390 and 1280 px.
- Overhaul stage 8, admin registrations (D-150), built by three sub-agents after shared routes and prop contracts:
  - Dashboard home per role in React: registration counts per wave (with quota bars), class and status area
    (registration, documents, test) linked to the filtered list, uploads waiting for a check, today's test sessions
    with attendance counts, website visitors, the "Persiapan sistem" checklist and the account's two-step status;
    each block only for users who may see it.
  - Data Pendaftar in React: one academic year at a time with a year picker; search by number, name, NIK, NISN,
    phone or origin school; filters for class, wave, method, registration, document and test status and possible
    duplicates. "Unduh Excel" downloads the matching rows as XLSX (text cells; never income, occupation or interview
    data), audited as `registrations_exported`.
  - Registration detail page with tabs Data (guardians and the answered statements included), Berkas, Tes, Riwayat
    and placeholders for Hasil, Daftar ulang, Pembayaran and Perlengkapan; NIK, NISN and KK in full only with
    `pendaftar.edit`. Possible duplicates list their matches; "Sudah diperiksa" needs a note. "Buat tautan pribadi
    baru" shows the new link once with copy and WhatsApp buttons. WhatsApp buttons open a prepared message for the
    registration number or the documents to fix (D-125 step 1). "Cetak kartu" opens the card PDF.
  - Formulir Cadangan (D-119): every field that is not hidden, staff-only ones included, class, any wave of the year,
    method, the class statements confirmed by the parent and notes; the private link is shown once on the detail
    page. Staff correct the data in the same form; the number never changes (D-117). Pindah Kelas and Pindah
    Gelombang need a reason (history and audit); Ubah Status needs a note to cancel; Hapus is a soft delete with a
    reason (`registration_deleted`).
  - Berkas: "Periksa Berkas" queue of uploads waiting for a check (oldest first, filters by type, class and wave)
    with a review dialog (Terima / Minta perbaiki / Tolak with a note for the applicant) that moves on to the next
    upload. The Berkas tab lists uploads and paper documents; staff view files, record a paper document as received
    (date, officer, note; never asked again in a later registration, D-118) and upload a file for the applicant.
  - Kartu: "Daftar Kartu" lists every registration of the year with its card state and last scan, finds the owner
    of a pasted card code without counting it as a scan, and offers print and "Buat kartu baru".
  - Labels and tones for every status area (D-127) in `Status` and the StatusBadge kit.
  - Tests: feature tests per page with the roles of D-130, Vitest for the pages and dialogs, Playwright
    `tests/e2e/petugas.e2e.test.mjs` (staff open an applicant from the list, record a paper document once and
    accept an upload; staff pages at 390 and 1280 px).
- Overhaul stage 9, Tes (D-151), built by three sub-agents plus one for the browser flow:
  - Ruang Tes, Kalender Tes, Sesi Tes and Buat Banyak Sesi in React: rooms and sessions in dialogs, the session list
    with search, filters and sorting (from today unless "Waktu" says otherwise), a month calendar with a day view.
    Holidays can cover a date range (up to 60 days) and need a name. The session generator shows a preview first
    and creates sessions only after confirmation; a preview of an older form cannot be used.
  - Penjadwalan Otomatis in React with a preview and a confirm dialog. New Peserta Tes list (search; filters for
    session, date, wave, class and attendance) with a "Belum dapat jadwal" view. Riwayat Jadwal as a table with
    search, a date range and a change-type filter. New per-applicant schedule page (give, move or remove a seat with
    a reason, and the applicant's history), opened from the Tes tab of the registration detail ("Beri jadwal tes" /
    "Ubah jadwal tes").
  - Kehadiran Tes in React: today's sessions first, then upcoming and past days, and "Cari peserta" by card, number
    or name. The session page works on a phone: the card scanner on top (camera, typed number or a USB scanner),
    the roster with Hadir / Tidak hadir / Selesai / Batalkan, "Tandai sisanya tidak hadir", and moving an applicant
    who came to this session from another one. New `QrScanner` kit component.
  - The attendance sheet PDF gains a class column, the session's wave and a "Selesai" note.
  - The old PHP views of the Tes module and the "sedang diperbarui" placeholders of its pages are gone; the unused
    English and Arabic `TesPenjadwalan` language files are removed.
  - Tests: feature tests per page with the roles of D-130, Vitest for the pages and dialogs, Playwright
    `tests/e2e/tes.e2e.test.mjs`.
- Overhaul stage 10, remaining ports (D-152), built by three sub-agents:
  - Website admin in React: Tanya Jawab (drag to order), Berita Singkat, Popup and Tautan Footer (drag to order);
    Tanya Asisten settings, quick choices, questions and AI connections. New `SortableList` kit (dnd-kit); one
    `urutkan` route per list saves the whole order in one step with one audit entry. API keys never reach the
    browser.
  - Sekolah Asal (Referensi) in React: SD/MI list with dialogs, import with a file upload and a report, Sekolah
    Lain with mapping to a school, and the address matching preview. Riwayat Perubahan in React: list with filters
    and a readable detail.
  - Statistik and Pengunjung (Analitik) in React with charts in the school colour (Recharts through
    `components/ui/chart.tsx`), a text summary and "Lihat sebagai tabel" for every chart, downloads only with
    `laporan.export`, and a read-only view for Pimpinan (no settings form).
  - Staff guides in the dashboard in React: the list always opens, own guides first, search across all readable
    guides. New guides for Pimpinan, Bendahara, Petugas Tes and Petugas Perlengkapan.
  - 403/404/500 pages are the React error page on every load, with a WhatsApp button for visitors. The admin shell
    shows the "Developed by" credit (D-087).
  - Petugas Tes sees the applicant's photo while scanning (read-only photo route under `tes.kehadiran`). The card
    check page `/kartu/<token>` offers "Catat Hadir" to attendance staff (D-061). Session counts include "Selesai".
  - DataTable takes an optional card layout for phones.
  - Demo install adds a Pimpinan account.
  - Tests: feature tests per page with the roles of D-130, Vitest for pages and kits, Playwright
    `situs-admin`, `referensi-riwayat` and `statistik-panduan`.
- Overhaul stage 11, wave 1 hardening and go/no-go (D-153), with two sub-agents:
  - `spmb rehearse <env> [tag]`: a new image's migrations on a throwaway copy of the database inside the
    environment's own MySQL (scoped account, copy dropped after; production data never goes to staging).
  - `spmb tasks <env>` and the hourly `spmb-tasks@<env>.timer`: removes upload drafts never sent with a
    registration and prunes old visitor and assistant rows; enabled by `spmb init` and every deploy.
  - `spmb:branding` loads the school's setup from `setup.json`: classes and statements, number format and
    counter scope, document kinds and due dates, waves with times; insert-only unless `--perbarui-setup`, refused
    as a whole on any problem. First client pack: Kelas Tahfidz with "siap mondok", YYGCNNN, D-118 kinds,
    2027/2028 waves still to confirm.
  - Phone card layout for Data Pendaftar, Periksa Berkas, Sesi Tes, Peserta Tes and Riwayat Jadwal; "Baca
    Panduan" on the error page; Playwright `ponsel-360` checks the wave 1 pages at 360×740.
  - Switch rehearsed on local Docker stacks in production mode: `main` with 930 registrations → `react` in
    13–17 s, SSR on every public page in three languages, gzip on HTML and JS, uploads outside `public/`.
- Decision D-154: the owner's **go** at the stage 11 checkpoint (2026-12-14); the no-go fallback on `main` is dropped.
- Overhaul stage 14, WhatsApp sending (D-125, D-157, D-158, D-159), with three sub-agents: module Pesan
  ("Pesan WhatsApp").
  - Tables `notification_templates`, `notification_batches`, `notifications` (queue and delivery log) and
    `notification_events` (webhook log); three starting templates installed switched off.
  - Templat Pesan (Admin Sekolah): add, edit, switch on/off and delete templates, buttons that insert the allowed
    data codes and a live example; unknown codes are refused, and income, occupation, NIK/NISN and payment data can
    never be sent; one active template per automatic message.
  - Layanan WhatsApp (Super Admin): none / uji coba / Fonnte, the Fonnte token stored encrypted (only the last 4
    characters shown), sender number, send pace, the status webhook address (copy or renew) and a test message.
  - Fonnte driver (`api.fonnte.com/send`, final vs retryable refusals; tested with a mocked HTTP client only) and
    a status webhook verified by a secret in its address and the device number; statuses move forward only.
  - Kirim Pesan (Admin Sekolah, Panitia): template → recipients by wave, test session, class, statuses, visible
    result or picked children → preview with count, skipped numbers and one example → send now or at a time.
    Without a provider every recipient gets a "Buka WhatsApp" button with the ready message (D-139).
  - Riwayat Pesan: send-outs with counts per status, the messages of each, resend failed ones, cancel a scheduled
    send-out; a "Pesan" tab on the registration detail page.
  - Automatic messages for "Pendaftaran diterima" and "Hasil seleksi terbit" when their template is on and a
    provider is connected; queuing runs after the registration or publication is saved and never undoes it.
  - `php spark pesan:kirim` (dedupe, retries after 1, 5, 15, 60 minutes, stuck claims freed); on the server every
    minute by `spmb-pesan@<env>.timer` (`spmb pesan <env>`) and hourly in `spmb tasks`; `spmb check` reports the
    timer. The demo install uses the test driver with the templates on.
  - Guides for Admin Sekolah, Panitia and Super Admin; Playwright `pesan.e2e.test.mjs` at 1280/360 px.
- Overhaul stage 13, announcements and admission results (D-124, D-156), with two sub-agents: module Pengumuman
  ("Pengumuman dan Hasil Seleksi"). Pengumuman at `/admin/pengumuman`: write general or result announcements with
  optional English/Arabic versions, preview, "Setujui dan jadwalkan" with a publish time, "Kembalikan ke draf" with a
  reason, "Terbitkan sekarang", delete drafts; visibility is checked at request time and the hourly
  `pengumuman:terbitkan` (in `spmb tasks`) marks due ones published. Public `/pengumuman` and
  `/pengumuman/<slug>` in Indonesian, English and Arabic, server-rendered, 10 per page; the menu and footer link
  appear only while an announcement is visible. Hasil Seleksi at `/admin/hasil-seleksi`: decide results one by one
  or for a whole filter (wave, class, session, outcome, status; Tes scores shown), approve, reopen with a reason,
  and put approved results into a result announcement by filter or by picked children. Pengaturan → Hasil Seleksi:
  outcome list (an outcome in use cannot be removed), which outcomes need a class, and the note under every result.
  Cek Status shows the child's result (outcome, class, note, link to the announcement) only once an approved result
  is in a visible result announcement; drafts and future announcements never reach the status page, private link,
  card PDF or `/kartu/<token>` (tests on each). Guides for Admin Sekolah and applicants (ID/EN/AR), demo data, and
  Playwright `pengumuman.e2e.test.mjs` and `hasil-seleksi.e2e.test.mjs` at 1280/360 px.
- Overhaul stage 12, test scores (D-123, D-155), with two sub-agents:
  - Tables `test_components`, `test_results` (with the roster's `session_id`), `test_result_versions` (with a
    reopen `reason`) and `test_summaries`; `ScoreSummary` keeps the total, the weighted total (weighted average on
    the components' scale) and the summary status.
  - Pengaturan → Komponen Nilai: score or grade components per academic year with min/max, weight, grade options,
    order (drag or arrows) and on/off; a used component can only be switched off, its kind and limits stay fixed.
  - Isi Nilai: test sessions with today first, and a score sheet per session (one row per seated child, Tab/Enter,
    "Simpan draf" or Ctrl+S, a history per score, approved scores locked, unsaved-change warning); only children
    recorded present or finished; every change is a new version with an audit entry.
  - Persetujuan Nilai: per session, "Setujui" (complete rows) and "Umumkan" (approved rows) with a confirmation
    that states the count, "Buka lagi" with a required reason, and a committee note per child.
  - Cek Status shows the test scores, total and final score only after every score of the child is announced;
    drafts, approved scores, staff notes and the committee note never reach an applicant page, and the card never
    shows scores (tests on `/cek-status/data`, the private link, the card PDF and `/kartu/<token>`).
  - Guides: "Mengisi nilai tes" for Petugas Tes and Panitia, approving and announcing for Admin Sekolah, one line
    for applicants in three languages. Demo: five score components and draft scores for children already present.
  - Playwright `nilai.e2e.test.mjs`: seat → Hadir → Isi Nilai → Setujui → Umumkan → status page, score pages at
    1280 and 360 px, Panitia refused on Persetujuan Nilai.
- Overhaul stage 15, re-registration and parent interview (D-126, D-127, D-160…D-163), with three sub-agents:
  module DaftarUlang ("Daftar Ulang dan Wawancara"), tables `reregistrations` and `reregistration_documents`,
  permissions `daftar-ulang.view` and `daftar-ulang.setujui`.
  - Lookup by registration number or card QR (camera, typed, USB scanner), only children with an accepted and
    announced result, with a plain reason otherwise; re-registrations in progress to resume.
  - Workspace with Ringkasan, Berkas Asli and extension tabs (interview now; payment and equipment placeholders for
    stages 16–17 through `WorkspaceTab` and `Pages/workspace/registry.tsx`); separate statuses for re-registration,
    documents and interview; start, confirm with proof number `DU-<year>-<NNNN>`, confirm with an exception
    (Admin Sekolah, reason), withdraw, cancel, reopen, notes; every change in history and the audit log.
  - Paper originals per Daftar Berkas type: received, given back, cleared with a reason, note, who and when; the
    documents status becomes "lengkap" by itself.
  - Interview tab for users given `wawancara.view`/`wawancara.edit` per person: occupation, education, income as an
    amount or a band (never both) with known / no income / unknown / not applicable, dependants, notes; draft and
    resume, finish, reopen, exception. Income never in exports, lists, the dashboard, the proof, audit values or
    other users' pages. Pengaturan → Wawancara for the occupation, education and income band lists.
  - Proof of re-registration PDF without interview answers; Data Daftar Ulang with filters, counts and an XLSX
    download without economic data; "Daftar ulang" card on the dashboard.
  - Guides for Panitia, Admin Sekolah, Pimpinan and the new Pewawancara guide (read by users with the interview
    permission, D-163), one section for applicants in three languages. The registration detail's "Daftar ulang" tab
    opens the workspace.
  - Playwright `daftar-ulang.e2e.test.mjs`: accepted child → lookup by number and by the card QR (decoded from the
    card PDF by `tests/e2e/qr.mjs`) → originals → interview draft, resume, finish → confirm → proof PDF without the
    income, pages at 1280 and 360 px. `DaftarUlangIncomeLeakTest`: income, band and occupation never in either XLSX
    download, the proof, other users' props, the dashboard, the audit log or the registration history.

### Changed
- Stage 10: no admin page renders a PHP view any more. The PHP layouts, partials, module panels, the Referensi
  pickers, the old error, sign-in and denied views and their unused helpers (`lipatan_*`, `module_panels`,
  `social_icon`, `art_icon`, `public_bottom_nav`, …) are removed; PDFs, emails and `inertia.php` remain. The old
  guide address `/panduan/kepala-sekolah` now goes to the Pimpinan guide.
- Stage 8: `/admin` is the React dashboard and `/admin/baru` is gone; the PHP dashboard, its setup partial, the Tes
  and Analitik dashboard panels and the PHP card lookup are removed with their tests (layout tests now run on the
  PHP access-denied page). The menu says "Formulir Cadangan" and "Daftar Kartu". Unused keys of the old
  check-status, applicant, list and wizard pages are gone from the Pendaftaran language files (id, en, ar).
  `docs/modules/pendaftaran.md` describes the new tables and services.
- Stage 7: the preview `/baru` (and `/en/baru`, `/ar/baru`), the PHP home, Persyaratan, Jadwal, Tanya Jawab and
  public guide views and their tests are removed; the footer links show whether or not Situs is on.
- The HTML minifier leaves the server-rendered React body alone (it removed React's text separators, so pages
  failed to hydrate); `#app` gets `data-ready` once React has taken over, and the browser tests wait for it.
- Module files are named by their `Modules\<Name>` namespace in file discovery (`ModuleFileLocator`), so a
  module command is no longer loaded twice in one test run.
- Stage 6: the "being updated" page no longer covers `/cek-status` and `/tautan/<token>`. A card that cannot be
  downloaded yet sends the parent back to the status page with a message instead of a separate page. The private
  link has its own throttle bucket. Status tones know the stage 3 document codes and the test codes
  `scheduled`/`finished`. The registration steps of the end-to-end tests live in `tests/e2e/register.mjs`.
- Stage 5: online registration also closes when the year's registration numbers are used up
  (`publicClosedReason()` returns `sequence_full`). The "being updated" page no longer covers `/daftar` and
  `/daftar/selesai`.
- Tests: `App\\` classes load only through CodeIgniter's autoloader (removed from Composer's `psr-4`), which
  stops a "Cannot redeclare class" crash when commands are discovered again after `Services::reset()`.
- Inertia: JSON answers of `/daftar/berkas` refresh the `XSRF-TOKEN` cookie, so a second upload in the same form
  is accepted (the token regenerates after every POST).
- Stage 4: the old PHP views of Identitas Sekolah, Keamanan, Fitur, Kondisi server, Pengguna, Profil, two-step
  verification, backup codes, Berkas Wajib, card and test settings are deleted with their view tests (Inertia
  assertions instead). Form field modes are one setting (`Pendaftaran.formFields`, carried over from the old
  lists); the `Pendaftaran.academicYear` setting is no longer read (the academic years table is the source); the
  occupation and income lists left the registration settings (interview lists, D-126). "Berkas Wajib" is now
  "Daftar Berkas"; Pengguna sits next to Fitur in the menu. Inertia visits that send JSON reach `getPost()` as
  form values. Changing the password returns to Profil Saya.
- In-place data move (stage 3): every applicant becomes a student and a registration with the same id; waves,
  documents (with their ids), test sessions, seats, schedule changes, card tokens, counters (`year:<id>`) and
  audit entries move to the new tables; the old `applicants`, `waves` and `applicant_documents` tables are
  dropped last. The card shows the NISN (masked), the class and "jadwal tes akan diinformasikan" until a seat is
  given. The dashboard counts "Daftar sendiri" and "Dibantu di sekolah"; Statistik, the public schedule, Sekolah
  Lain and Alamat pendaftar read the new tables. Document statuses are belum, diunggah, diterima, ditolak and
  perlu diperbaiki; test status adds "selesai". The old PHP pages for registration, cek-status, the private link,
  the applicant list, waves, document checks, attendance and participants are removed with their tests; they
  return in React in their stage (D-144).
- Shared props gain `languages` and `urls`; the theme choice is remembered per browser (`spmb-theme`, light by
  default). `npm run build` also writes `build/ssr/ssr.js`; `npm run ssr` runs it. Vite assets use the `/build/`
  base. New frontend libraries (MIT): react-hook-form, @hookform/resolvers, zod, @tanstack/react-table, sonner.
- Painted briefs 001–079 are marked superseded (kept for history), the SVG kit (013–018, 049) is kept for review
  against the isometric style. `npm run build` runs both builds (`build:legacy`, `build:react`); `npm run dev` is
  the Vite dev server. CI4's CSRF header is `X-XSRF-TOKEN` (D-140). esbuild 0.28.
- Tests run in parallel (D-113): `composer test` uses one PHPUnit worker per CPU core with its own test
  database, and database tests migrate once per process and reset only the tables a test touched (full suite
  16 min → 72 s in a cloud session). `composer test:affected` runs only the tests for changed files,
  `composer test:serial` the old one-process run. CI runs the parallel suite with MySQL data in memory and a
  Composer cache. Every test now starts with fresh auth, settings, language and request services.
- Parallel agent workflow (D-114): coordinator with waves of up to three sub-agents in their own worktrees
  (`scripts/agent-worktree.sh`), coordinator-owned shared files, batch-branch merge rule, background CI wait
  (`scripts/ci-wait.sh`); `docs/coordination.md` holds the procedure and prompt templates; `CLAUDE.md` is
  shortened to 60 lines. Cloud sessions tune MySQL for tests (`.claude/cloud/setup.sh`).

### Added
- A unit test rejects new migrations that share a timestamp with another.

### Added
- Server flow (D-112): `deploy/server/check.sh` / `spmb check` shows where a server stands (fresh, already in
  use, set up, tunnel, repository, staging, production, live) and the next command, without changing anything;
  `spmb up <env> [domain]` brings an environment from any state to a running site; `docs/server-playbook.md`
  and `deploy/templates/app.compose.yaml` for other Docker apps on the same server.

### Changed
- `setup.sh` is safe on a server that already runs Docker or other services: keeps the installed Docker packages
  (adds Compose/Buildx), merges its settings into `daemon.json`, does not restart Docker while containers run,
  and does not switch the firewall on while public services are not listed in `ALLOW_PORTS`. `spmb init` also
  skips ports used by any container.

### Added
- National region list (D-111): 83,762 villages (Kepmendagri 2025) as default data, address picker province →
  regency/city → district → village with search on the registration and staff forms, one-time matching of old
  typed addresses.
- Statistik (D-111): applicant statistics for planning: home location drill-down, origin schools per district or
  regency, parents' occupation and income, guardian, gender, religion, age, registrations over time, cross-tabs,
  CSV export, small counts masked.
- Tanya Asisten (D-110): help widget with quick choices, Tanya Jawab search first, AI answers from the school's own
  content via rotating OpenAI-compatible connections with failover, WhatsApp handover, per-visitor and daily
  limits, question log; managed by Admin Sekolah and Super Admin.

### Fixed
- Closing the add/edit school dialog on Sekolah Asal returns the address to the list.
- Riwayat Perubahan shows stored codes, yes/no values, dates and linked records in plain Indonesian; module
  yes/no field lists no longer drop entries when merged.
- Compose never pulls the locally built `spmb-app`, `spmb-ssr` and `spmb-web` images (`pull_policy: never`).
- Pages of a module switched off in Fitur answer 404 (module routes are no longer auto-discovered).

### Added
- Admin round (D-098…D-109):
  - **Documents:** new default "Surat Keterangan Aktif dari SD/MI" (required, may follow; a migration adds it to
    existing installations). Each document type can carry an example file (on/off, "Unduh contoh"); the first client's
    letter installs from its client pack via `spmb:branding`.
  - **Dashboard:** "Persiapan sistem" checklist of what is missing before the system runs fully. Cards fold and
    remember it.
  - **Super Admin:** "Kondisi server" page (upload limit against the document limits, PHP, extensions, disk,
    database).
  - **Website menu:** "Berita singkat" (several items rotating under the top menu, off by default), "Popup beranda"
    (home page only; image, text, button, attachment, dates; once / daily / every visit), "Tautan bawah website"
    (editable footer links), "Pengunjung" (visitor statistics without personal data, chart, top pages, dashboard
    card, visitor line in the footer, `analitik:prune`). The footer shows social media and WhatsApp icons.
  - **Registration:** five-step form with a numbered stepper and a summary step; "Ada wali?" question before the
    guardian fields (`applicants.has_guardian`); explicit consent checkbox. Home "Cara mendaftar" as a timeline.
    Demo data has a complete example applicant.
  - **Languages (D-109):** the whole public site in Indonesian, English (`/en/…`) and Arabic (`/ar/…`, right to left,
    Noto Sans Arabic), switcher in the top bar, drawer and footer, `hreflang` links; optional English/Arabic fields
    for school-entered text with Indonesian fallback; each language can be switched off in Identitas Sekolah.

### Changed
- Settings and form pages show one column of full-width folding cards, with an "Isi halaman" rail and a second save
  button from 2xl (D-100, D-102). The admin sidebar is wider (18rem).
- `spmb deploy` clears the app cache after migrations.

### Fixed
- Saving a form with an error (for example adding a user) no longer opens the logo: the logo's 304 answer now
  carries its image type, so it is never remembered as the previous page.

### Changed
- Home "Lokasi dan kontak" (D-096): contacts in one tidy card on the left, one map card on the right (below the
  contacts on phones, full width) with a map icon caption and a "Buka petunjuk arah" button; WhatsApp row shows the
  WhatsApp mark.
- Staff guides (Panitia, Admin Sekolah, Super Admin) moved from the public site into the dashboard at
  `/admin/panduan` (D-097); each role reads its own guide, Super Admin reads all. Old public addresses redirect there
  (sign-in required); `/panduan` opens the applicant/parent guide.

### Added
- Search inside the page on Panduan and Tanya Jawab (D-097): parts without the typed words hide, matches are marked,
  folded parts and answers open, and a short message says how many parts match.
- Public polish round (D-090…D-095): Codex paintings 021–026 installed beside the headings of Persyaratan, Jadwal,
  Tanya Jawab, Cek Status, the card page and "Cara mendaftar"; generic link-preview painting (035) used when a school
  has no share image; "Cara mendaftar" cards with an art background and slots for step scenes (briefs 046–048
  rewritten, new brief 072); a map preview next to the address even without a pasted Google Maps embed; HTML
  responses minified on the way out (`minifyhtml` filter); "Lihat halaman depan" in the dashboard; the dashboard
  bottom bar ends with Pengaturan.
- UI round (D-080…D-088, `docs/ui-round-plan.md`): staff sign in with email **or username**; mobile bottom bar
  with five items on every page (public: Daftar raised in the middle; dashboard: raised "Cari pendaftar" quick
  search); menu drawer from the right; small top bar with the school's social media and the staff sign-in link;
  school slogan, Google Maps embed and social links in Identitas Sekolah; home page with an automatic hero
  slideshow (default Codex paintings, replaceable by up to 6 own pictures, soft edges), art buttons, "Cara
  mendaftar" and information cards with painted icons in 3D (three.js), and a location/contact section with the
  map; Indonesian date picker for every date field; "Lihat selengkapnya" folds and a contents list that
  highlights the section being read; "Developed by : Mr. F" in the footers; one painting slot per empty condition.
  Topic contents on Tanya Jawab stick under the header and highlight the topic in view. Codex briefs 036–071
  (painted home icons, step pictures, art-button kit, two hero slides, one painting per empty state; new art reads
  on light and dark pages without `-dark` copies). SVG originals live in `resources/img/`; `npm run build` writes
  minified copies to `public/assets/img/` (D-086). Dashboard: tiles 2×2 on phones, cards in 2–3 columns on wide
  screens, filters fold behind "Saring" on phones.
- Off-site backups (D-079): `spmb offsite setup|status|get`; daily and manual backups also upload an encrypted copy
  (restic) to a private Cloudflare R2 bucket; `setup.sh` installs restic; `spmb status` shows the last upload.
- `spmb domain <env> <domain>` changes an environment's domain on the server (stack.env, `app.baseURL`), restarts the
  app, checks it and prints the Cloudflare steps.
- Codex visual kit installed (briefs 015–018): tileable patterns, section dividers, the special "Daftar Sekarang"
  button and loaders (`resources/css/visual/`, `public/assets/img/{pola,pemisah,tombol,memuat}/`). Used on the home
  hero (pattern, curved divider, large button) and the registration buttons on Persyaratan, Jadwal and Tanya Jawab.
- Example settings files for the server stacks: `deploy/env/production/` and `deploy/env/staging/`
  (`stack.env.example`, `app.env.example`), matching what `spmb init` writes, with placeholders only.
- Platform round (D-066…D-075): writing standard skill `bahasa-indonesia-plain`; visual and chart rules in `spmb-ui`;
  Claude cloud environment setup kept in the repository (`.claude/cloud/setup.sh`, `docs/cloud-environment.md`);
  `AGENTS.md` for Codex and other agents.
- Dashboard chart of registration methods; charts keep their text readable on phones; gentle entrance and hover motion
  that respects "reduce motion" (D-070).
- Tanya Jawab (D-072): public page `/tanya-jawab` (topics, accordion, links to the real pages; shown in the menu only when
  something is published), admin screen under Website (`situs.kelola`, audited), starter questions for SMP NU Al Ma'ruf
  Kudus in the client pack loaded by `spmb:branding` (29 questions; 4 stay hidden until the school fills them in).
- Docker images (PHP 8.5 FPM + Nginx), compose stack for staging and production on one server, one-time server setup
  script (`deploy/server/setup.sh`: Docker, cloudflared, Cockpit, firewall with lock-out guards) and the `spmb` server
  CLI (init, deploy, rollback, status, logs, backup, restore, spark) with daily backups and automatic rollback of a
  failed deploy (D-066…D-068, D-076). Laragon setup for Windows in `docs/development.md`.
- Visual asset pipeline moved to Codex: identity style guide (santri, Islamic, NU, Indonesian, Bhinneka), strict respect
  rules for religious elements, 21 new briefs (patterns, dividers, special "Daftar sekarang" button, loader, page and
  state paintings, default share image) and an asset checker (`ai/tools/check_assets.py`).
- Tes, rooms and schedule: test rooms, test calendar with holidays, sessions (add, edit, deactivate, delete), creating many
  sessions at once with a preview, and Pengaturan → Tes (FR-TEST-01).
- Tes, allocation: automatic test seating with preview (registration order, waves, holidays), participant list,
  giving/moving/removing a test seat with a reason, schedule change log, and the test schedule on the applicant's page
  and the staff detail page (FR-TEST-02, FR-TEST-04).
- Tes, attendance: day overview, session roster with Hadir / Tidak hadir / undo, camera and USB card scanning, moving a
  walk-in into the session, marking the rest absent after the session, printable attendance sheet (PDF), test schedule
  and "Catat Hadir" on the card check page and card lookup, "Tes hari ini" on the dashboard (FR-TEST-03).
- Phase 3 foundation: module Tes (rooms, test holidays, sessions, assignments, schedule change log), settings `Tes`,
  test status labels, schedule on the registration card, panel slots `card_check`, `card_lookup` and `dashboard`,
  guide sections from `Guide/<audience>/*.md`, camera QR scanner bundle (`qr-scanner`, MIT), `docs/phase-3-plan.md`
  (D-059…D-062).
- Previous schools: the national SD/MI list (177,422 schools, 38 provinces) ships as default data and is loaded by
  `spmb:install` and on deploy (`php spark referensi:import --bawaan`, skipped once loaded) (D-058).
- Phase 2 foundation: modules Referensi, Pendaftaran, Berkas, Kartu and Situs (registry entries, menus, public
  navigation, audit labels); migrations for `ref_sekolah`, `waves`, `registration_counters`, `applicants`,
  `document_types`, `applicant_documents`, `card_tokens` with audited models; settings defaults
  `Pendaftaran`, `Berkas`, `Kartu`, `Referensi`; permission `referensi.kelola`; applicant session grant
  (`service('applicantAccess')`); module `requires`, panels (`module_panels()`), `Config/PublicMenu.php`,
  `Config/Audit.php` and installer seeders (D-033); `docs/coordination.md` and `docs/phase-2-plan.md`.
- Dependencies `setasign/fpdf` and `phpoffice/phpspreadsheet` (MIT, D-030).
- Referensi: previous-school list for admins (search, filters, add, edit, deactivate), CSV/XLSX import with a row report,
  mapping of schools typed by applicants, public school search `/sekolah-asal/cari` and the school picker,
  `php spark referensi:import` (Dapodik/file), demo schools (FR-REG-06).
- Berkas: required documents settings (`/admin/pengaturan/berkas`), document upload by applicants and staff, document check
  queue and review screen (`/admin/berkas`), photo resizing with EXIF removal, applicant document status (FR-DOC-01…04).
- Kartu: registration card PDF with random QR token, card check page `/kartu/<token>`, applicant card download, staff card
  lookup and card settings (FR-CARD-01…04).
- Pendaftaran: registration waves and settings (academic year, number format, required/hidden fields); online form `/daftar`
  with success page, private link and duplicate flagging; public status check `/cek-status`, applicant page, contact/address
  correction and private link `/tautan/<token>`; staff applicant list, offline registration, detail, edit, status change,
  duplicate review, new private link and delete (FR-REG-01…07).
- School answers: quota behaviour per wave (information only / close online / separate online limit), optional random
  code at the end of registration numbers (`{ACAK:n}`, max 5), KK number and parent/guardian occupation and income
  dropdowns (editable lists), field mode "Hanya diisi petugas" (D-047…D-049).
- Brand images: landscape logo (light/dark), app icon, link-preview image, parent organisation name and logo in the
  footer, Open Graph tags; `php spark spmb:branding` loads a school's branding pack; branding pack for SMP NU Al Ma'ruf
  Kudus (green `#005c2f`, LP Ma'arif NU); optional green illustration accent; `deploy/provision.sh` and a go-live
  checklist (D-054…D-056).
- Previous schools: `php spark referensi:import --file` reads the national SD/MI JSON list (array, NDJSON or .gz),
  matches Indonesian/English keys and takes the level from the school name when missing (D-057).
- Dark mode: lighter accent text tints so dark brand colours stay readable.
- Panitia Pendaftaran may also record test attendance, re-registration and uniform pickup (D-051).
- Dashboard shows real registration counts (total, today, per wave against quota, online/offline, documents complete).
- Situs: public pages `/persyaratan` and `/jadwal`; home page shows "Daftar Sekarang" while registration is open (FR-WEB-01, FR-WEB-02).
- Phase 0 foundation: project rules (`CLAUDE.md`), repo agent skills (`.claude/skills/`),
  staged documentation (`docs/`), interview round 1, AI image prompt workflow (`ai/`).
- `docs/progress.md` and the `spmb-session` skill for handoff between sessions and Claude accounts.
- GitHub Actions: CI (lint, coding standard, PHPUnit on MySQL 8.0), commit policy, manual release deploy over Cloudflare Access SSH.
- `.githooks/commit-msg` enforcing Arumi Studios authorship and no AI attribution.
- `Modules\` namespace for feature modules (`app/Modules`).

- Auth with CodeIgniter Shield: seven staff roles with Indonesian titles, permission matrix, routes `/masuk`, `/keluar`, `/verifikasi`; self-registration and magic links disabled.
- Migrations: profile fields on `users`, `audit_logs`, `user_two_factor` (plus Shield and Settings tables).
- Audit trail service and `Auditable` model trait (old/new values, redaction of secrets).
- TOTP two-factor service with encrypted secret, replay protection and single-use recovery codes.
- `php spark spmb:install` installer (idempotent) and demo account seeder for development.
- `School` config for white-label identity defaults; protected `/admin` dashboard placeholder.
- Tests: roles/permissions matrix, audit trail, 2FA, demo seeder, auth routes (29 tests on MySQL).
- Frontend build: Tailwind CSS v4, Flowbite, ApexCharts (`package.json`, `resources/`, output `public/build/`);
  primary colour scale derived from the school's colour setting.
- Layouts `admin` (full width, collapsible sidebar, mobile drawer, user menu, breadcrumbs, toasts),
  `auth` and `public`; partials for breadcrumbs, toasts, empty state, form field, status badge, pagination; dark mode.
- Indonesian sign-in screen and two-step verification step (`/verifikasi`) with Google Authenticator codes or recovery codes.
- Profile pages: change password, set up / turn off two-step verification with QR code, recovery codes shown once.
- School identity settings (`/admin/pengaturan/sekolah`) with logo and favicon upload; security policy
  (`/admin/pengaturan/keamanan`) to require two-step verification per role; permission `sistem.keamanan`.
- User management (`/admin/pengguna`): search, filters, create with temporary password, edit roles,
  deactivate/activate, reset password, reset two-step verification.
- Module registry (enable/disable via settings) and sidebar menu built from module menus and permissions.
- Guide pages `/panduan` and `/panduan/<peran>` assembled from module `Guide/` Markdown files.
- Public home page placeholder; friendly "no access" page.
- Tests for two-step flow, user management, settings, guides and UI helpers (71 tests); phase 1 finish brings the suite to 95 tests.

- Fitur page (`/admin/pengaturan/fitur`, `sistem.modul`) to switch feature modules on/off, audited; core modules always on; module `Config/Module.php` metadata (D-025).
- Audit log viewer Riwayat Perubahan (`/admin/riwayat`, `audit.view`): filters by staff, activity, data type, record and date range in the query string, pagination, detail page with readable before/after values, stacked cards on mobile.
- Friendly Indonesian 404 and 500 pages in the public layout, admin variant for signed-in staff, self-contained fallback (D-026).
- Guide sections for Fitur (Super Admin) and Riwayat Perubahan (Admin Sekolah); icons `grid`, `clock`, `compass`, `arrow-right`.
- Illustration briefs 001–012 rewritten in detail for a painted storybook style with a recurring cast; `ai/CHATGPT.md` lets ChatGPT generate the queue from the repository (D-027) and deliver it by pull request into `ai/generated/` for Claude to install (D-028); originals 001–012 delivered (PR #7).
- Painted illustrations installed (WebP in `public/assets/img/`, dark variants for dark mode) on the home page, sign-in, empty states, 404/500 pages and guide pages; `illustration()` view helper.
- `THIRD_PARTY_NOTICES.md` listing third-party licences.

### Changed
- Default tagline "Sistem Penerimaan Murid Baru (SPMB)" (migration updates the old default); the first client's
  branding pack and share image follow. Footer links: only Cek Status, Tanya Jawab and Panduan; the parent
  organisation sits on the right (desktop) or last above the copyright bar (phones). The green top bar is hidden on
  phones (its links are in the drawer). Phones show the hero picture before the title. Public empty states show an
  icon that fits the page instead of the same painting. Side-by-side form fields line up when a label wraps.
- Codex paintings 019, 020 and 027 repainted for D-089 (#49) and installed; 019 is now the first home hero slide.
- Codex batch `langkah` installed: the three "Cara mendaftar" cards show painted scenes (046–048) on botanical
  art backgrounds (072, `resources/css/visual/latar-langkah.css`); the interim pattern background is gone.
- Dashboard pages use the full width (forms in two card columns from `xl`); breadcrumbs without the home icon;
  no white plate behind pictures in dark mode (D-083); brand images are cached for a year with an ETag, so the
  logo no longer blinks on reload; the cloud setup script installs PHP from packages.sury.org (the ondrej PPA
  is frozen and failed with 503).
- Pages start in the light theme whatever the device theme; dark mode only after the theme toggle (D-078).
- README, roadmap, architecture, requirements, module index, third-party notices and agent guide updated to the
  current state (Docker deployment, PHP 8.5 / MySQL 8.4, Lucide icons, Tanya Jawab, Codex, D-066…D-077).
- The direct SSH port stays open with key-only login as the last way in, because the VPS has no provider console
  (D-077); `setup.sh` keeps it open for good and no longer tells the admin to close it.
- Minimum runtimes: PHP 8.5.13 (Composer platform too), Node.js 24, MySQL 8.4 in CI (D-069); 424 tests green on PHP 8.5.13.
- Icons are Lucide line icons without coloured backgrounds; eyebrow labels and accent borders removed (D-070).
  Icons are generated with `npm run icons` from `resources/icons.json` into `app/Helpers/lucide_icons.php`.
- `composer test` no longer stops at Composer's 300-second limit (the suite takes about six minutes).
- Only three roles: Admin Sekolah, Panitia (one committee role) and Siswa (applicant access); Kepala Sekolah, Petugas Tes,
  Petugas Daftar Ulang and Petugas Seragam removed and their accounts moved to Panitia; guide `/panduan/panitia` (D-063).
- Project licence is now proprietary (© Arumi Studios), replacing the inherited CodeIgniter MIT notice (D-017).
- CSRF protection and secure headers enabled for every request; sign-in and verification are rate limited.
- `composer test` runs PHPUnit without coverage (same as CI).
- Locale `id`, time zone `Asia/Jakarta`, Indonesian framework messages (`codeigniter4/translations`); URLs without `index.php`.
- Switched from the CodeIgniter framework distribution to the appstarter layout; framework 4.7 installed via Composer.

### Removed
- GitHub Actions SSH deploy workflow, `deploy/provision.sh` and `deploy/activate.sh` (replaced by the server pulling and
  building, D-068).

### Fixed
- `deploy/server/setup.sh` waits for the automatic updates a fresh Ubuntu server runs after its first boot instead
  of failing on the dpkg lock.
- Public menu links were duplicated because `Situs/Config/PublicMenu.php` overwrote the registry's items.
- First client's domain corrected to `spmbsmpnualmarufkudus.web.id` (docs, branding pack, share image) (D-065).
- `deploy/provision.sh` no longer locks the admin out: the SSH port (also a custom one) stays open until the tunnel
  runs, and password login is switched off (via `sshd_config.d/00-spmb.conf`, which also works on cloud images) only
  when an admin SSH key exists (D-065).
