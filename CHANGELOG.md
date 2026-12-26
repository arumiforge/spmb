# Changelog

All notable changes are documented here ([Keep a Changelog](https://keepachangelog.com/en/1.1.0/)). The log starts
with the rewrite (D-164…D-179); earlier changes are not carried over.

## [Unreleased]

### Added
- Rewrite stage R18 (Tanya Asisten, D-278…D-282):
  - A chat button on public and applicant pages, off by default: quick choices, then the search of Tanya Jawab, then
    an AI answer with its label, then WhatsApp of the committee. In Indonesian, English and Arabic.
  - AI answers come only from the school's own public content. Long numbers and email addresses are hidden in the
    browser and again on the server; a page view sends and stores nothing.
  - Limits count AI answers only: 10 per visitor and the plan's number per school per day. Quick choices and the
    search keep working when a limit is reached.
  - Tanya Asisten at `/admin/asisten`: switch, greeting, picture, AI answers, how long questions are kept, and up to 8
    quick choices to add, change, sort (keyboard too), delete and restore.
  - Pertanyaan pengunjung at `/admin/asisten/pertanyaan`: totals per kind of answer, the questions asked most, search
    and filter, without any visitor data. Old questions are deleted each night.
  - A staff guide for both pages; the change history names the quick choices in plain words.
  - Koneksi AI for Platform Admins: add, change, sort, switch, test and delete connections. Keys are write-only and
    masked in errors; a changed service or address needs a new key; internal addresses are refused. A failing
    connection rests 5 minutes while the next one answers.
- Rewrite stage R17 (announcements, selection results and scores for parents, D-273…D-276):
  - Pengumuman at `/admin/pengumuman`: write a draft, look at the preview, approve it with a publish time or publish it
    at once, and return it to a draft with a reason. An approved announcement appears by itself at its time.
  - Public pages `/pengumuman` and `/pengumuman/<slug>` in three languages, in the menu, footer and sitemap only while
    something is published. They never name an applicant.
  - Hasil Seleksi at `/admin/hasil-seleksi`: decide, approve and put into an announcement for one child, chosen children
    or everyone in the filter; open a result again with a reason. Total scores are advice for staff only.
  - Pilihan hasil at `/pengaturan/hasil-seleksi`: the school's own outcomes, their order, and the note under each result.
  - "Umumkan nilai" on the score approval page. Cek Status shows the announced result with class, note and next steps,
    and the test scores if the school turns that on (off by default).
  - Staff guides for the new pages, and the day of the results in the registration guide for parents.
- Rewrite stage R15b (test scores, D-270…D-272):
  - Komponen Nilai at `/pengaturan/nilai`: components with a number range and weight or with choices, their order,
    and a switch; a component with values keeps its kind and range.
  - Isi Nilai at `/admin/tes/nilai`: values and a note per child of a session, for children who came; saved as a draft,
    all or nothing, with the history of each value.
  - Persetujuan Nilai at `/admin/tes/nilai/persetujuan`: approve one or many children, open values again with a reason,
    and a recommendation. Totals follow the weights; parents see no scores yet.
  - Attendance cannot be undone while a child has scores.
  - Staff guides for the three pages.
- Rewrite stage R15a (attendance on the test day, D-268, D-269):
  - Kehadiran Tes at `/admin/tes/kehadiran`: sessions today, upcoming and past, and a search for a child over all
    sessions.
  - Session page: counts, roster in seat order with present, absent, finished and undo, camera scanner, and one field
    for USB scanners and typed numbers. A scan only shows who it is, with the photo; "Catat Hadir" records it.
  - Someone who turns up at another session can be seated there and recorded in one step; after the session has ended the
    rest can be marked absent at once. Every mark is in the change log.
  - Attendance sheet PDF per session, and "Catat Hadir" on the card check page for signed-in staff.
  - Staff guides for the test pages and an updated guide for Petugas Tes.
- Rewrite stage R16 (Situs admin, Riwayat, Statistik, Analitik admin, Panduan, D-261…D-265):
  - Situs admin pages Tanya jawab, Berita singkat and Popup under `/admin/situs`: questions by topic, news with dates and
    a readable state, and a popup with picture, dates, frequency and preview (D-264).
  - Situs admin pages Beranda (order, visibility and titles of the home page sections, own texts, search result text),
    Persyaratan dan jadwal (opening texts) and Menu dan kaki halaman (menu choice, footer links and text) (D-264).
  - Riwayat perubahan (`/admin/riwayat`) and Riwayat pendaftaran (`/admin/riwayat/pendaftaran`): read-only lists with
    search, filters and readable before/after values; income and other D-126 data never appear (D-261).
  - Statistik at `/admin/statistik`: registrations of one academic year by wave, class, status, origin school and
    region, with a CSV per breakdown; groups of one or two show as "< 3" and no personal data is sent (D-262).
  - Staff guides per role at `/admin/panduan` with a search, built from the guide texts of the modules that are on
    (D-263).
  - Visitor statistics for staff at `/admin/pengunjung`: 7, 30 or 90 days, this year or chosen dates, compared with
    the previous period, by page, origin, device and language; the footer counter switch needs `situs.kelola` (D-265).
  - New website settings: ticker speed, popup dates, frequency and button text, footer text, menu choice and the
    introductions of the requirements and schedule pages; staff can preview the popup before it is on (D-264).
- Rewrite stage R9 (central panel II, D-230…D-234): central subscriptions (one per school, with a full history of
  every change, its reason and its actor), invoices, payments, payment proofs, reminders and a central number
  counter; `PlanLimits` now reads the school's subscription plan.
- Platform "Paket" page to list, add, edit and retire plans, with every plan limit editable.
- Platform "Langganan" pages with every school's subscription, its full history, and manual actions (start, extend,
  change plan, suspend, activate, archive) that each need a reason.
- Daily `spmb:subscriptions:tick` (one job per school) moves a lapsed subscription from grace to read-only, then
  suspended, then archived, and holds it in grace while a registration wave is open (D-231).
- Subscription gate on school hosts (D-232): a staff banner in grace; read-only keeps the public site and status
  checks readable but refuses changes; suspended shows a friendly "service stopped" page; archived shows the
  not-found page. `SchoolAccess::mayAcceptRegistrations()` and `::isReadOnly()` for code; the public registration
  form closes when the subscription no longer accepts registrations.
- Schools see their plan, end date, open invoice and payment history at `/langganan` and send a payment proof (JPG,
  PNG, WebP or PDF); one payment can wait for review at a time.
- Platform Admin reviews payments at `/pembayaran` (waiting first, filters, proof preview and download), records
  payments by hand, and confirms (extends the subscription by one plan period, marks the invoice paid, issues a
  receipt) or rejects with a reason the school sees.
- Invoice (tagihan) and receipt (kuitansi) PDFs in Indonesian with central numbers, archived in the school's own PDF
  archive; the Platform Admin and the school's Super Admin can download them.
- Schools get reminders by email (and WhatsApp when set up) before the trial or subscription ends and when its status
  changes, at most once a day. A new school starts with a free trial (`platform.subscription.trial_days`, default 30).
- New settings `platform.subscription.invoice_due_days` and `platform.subscription.proof_max_kb`.
- The Platform Admin home shows subscriptions and payments at a glance: subscriptions per status (each opening the
  filtered Langganan list), subscriptions ending in the next 14 days, schools held while a registration wave is
  open, payments waiting for review and the sum of payments confirmed this month.
- Browser spec for the subscription payment round trip and the lapse steps (grace, read-only, suspended, activated),
  including the success messages.
- A payment confirmed during the free trial ends the trial: the subscription becomes active from that day (D-231). A
  Platform Admin who extends a trial by hand keeps it a trial.
- Rewrite stage R10 (public website + visit counting, D-235…D-239): the public header, menu, footer, news ticker
  and popup built from school settings in the visitor's language; a requirements page (`/persyaratan`) with example
  file links and empty states; Q&A and news tables on the school database.
- Home page from `site.home_sections` (hero, waves with quota, key dates, steps, photos, text blocks) and a schedule
  page (`/jadwal`) with wave dates in the school time zone, in Indonesian, English and Arabic; the demo home page is
  gone.
- Search and sharing: title and description per page and language, canonical and hreflang links, a generated
  1200×630 share image cached per school, JSON-LD, `sitemap.xml` and `robots.txt` per school, `noindex` outside
  production and off the school's main domain; pages "Tanya jawab" (when `site.qna.enabled`) and "Panduan
  pendaftaran".
- Visit counting per school without IP, browser details or cookies: daily views, unique visitors, pages, referrers,
  devices and languages saved every five minutes (`analitik:flush`); the footer counter shows real numbers when
  `analytics.footer_counter` is on.
- Faster public pages on phones (Lighthouse mobile 95–99 on every public page, 98 on home): deferred sections,
  Arabic font preload, lighter number formatting, better contrast and larger footer contact links; Playwright specs
  for the public site and a 360 px phone on the `demo` and `umum` presets.
- Rewrite stage R13 (staff registrations + Berkas, D-250…D-255): Data Pendaftar at `/admin/pendaftar` with
  this year's registrations, search by number, name or full NISN, filters (year, wave, class, status, document
  status, possible duplicate), sort, phone cards, a quiet "Mungkin ganda" badge and rows per page from the new
  setting `staff.list_page_size`.
- Data Pendaftar export as XLSX or CSV (OpenSpout) from a fixed column list that never holds NIK, KK, guardians,
  the school's own questions or interview data; every download is audited with the new `exported` event.
- The staff dashboard shows this year's registration numbers, each linking to the filtered list.
- Registration detail page `/admin/pendaftar/{id}` with a summary, Data / Berkas / Riwayat tabs and a quiet
  possible-duplicate note; staff change the data, the class or the wave, and cancel, restore or delete a
  registration, each with a reason kept in the history and the audit log; the number never changes and wave quotas
  are checked.
- Interview round 7 (D-255): classes can have an optional quota (Pengaturan Kelas); the public form shows a full
  class as "Penuh" and refuses it, while staff may still add or move a registration into it with a warning.
- The Tambah pendaftar form has an optional "Unggah Berkas" step; attached files are saved with the registration.
- Periksa Berkas at `/admin/berkas`: documents waiting for a check first, filters and search, accept, reject or ask
  for a fix with a reason, note paper documents as received, replace a file, short-lived private previews and a
  paper receipt PDF with the new setting `staff.receipt_note`.
- The Berkas tab of the detail page shows the same documents panel; the open tab stays in the address, and the
  history names documents and statuses plainly, with staff notes as "Catatan". The dashboard counts registrations
  with an upload waiting for a check and leads document checkers to Periksa Berkas.
- Staff add a family through the backup form ("Tambah pendaftar", `/admin/pendaftar/tambah`): the same form and
  rules as online, channel `admin`, no robot check, documents follow from the detail page; it works while online
  registration is switched off or a wave's quota is full (D-047, D-254).
- Playwright specs `petugas` and `petugas-tambah` for staff screens on the `umum` and `demo` presets.
- Rewrite stage R11 (public registration form + Berkas upload service, D-240…D-244): applicant tables on the school
  database (students, guardians, registrations, history, consent records, drafts, documents with versions) with
  encrypted NIK, NISN and KK and per-school blind indexes (`BLIND_INDEX_KEY`); no income fields (D-126, D-161).
- Public registration form `/daftar` (also `/en/daftar`, `/ar/daftar`): class and wave choice, the method question,
  steps built from the school's published form, drafts saved per step with autosave and resume within the session
  time, and hourly cleanup of expired drafts and their files (`registration.draft_retention_hours`).
- Uploads on the form: type and size rules per document type, photos made smaller and stripped of metadata, files
  private (signed previews only), storage within the school's plan, example files at `/contoh-berkas/{id}`, unused
  draft files removed daily (`berkas:prune`).
- Sending the form (`POST /daftar/kirim`): Turnstile check that fails closed, ordered closing rules (online switch,
  plan gate, open wave, wave quota, plan limit, number range) with the next opening time, race-safe registration
  numbers per year or for all years (a failed send uses no number), possible duplicates flagged quietly, consents
  stored with text and version, every write audited; a one-time finish page with the number, next steps and a
  private access link.
- Browser specs for the form on the `umum` and `demo` presets (phone screen, reload, statements, Arabic) and tests
  for preset number formats, concurrent numbering, the drafts flow and per-school clean-ups.
- Rewrite stage R12 (Kartu + applicant access, D-245…D-249): Cek Status (`/cek-status`, also `/en/cek-status` and
  `/ar/cek-status`): applicants open their own registration with the registration number and date of birth; every
  failed try gets the same message, 10 tries a minute per address, Turnstile when the school turns it on. The private
  link `/tautan/{token}` signs in directly; "Keluar" signs out; a new private link replaces the old one (audited as
  the applicant). The applicant's access covers one registration of one school and ends after
  `registration.applicant_session_minutes` without use; its pages are never cached or indexed.
- Status page `/cek-status/data`: progress, missing or rejected documents, schedule and announcements (empty until
  R14/R15), the card when it is ready, and a summary of the applicant's own data with NIK and KK masked; no income,
  occupation or education. While the school allows it (`status_page.corrections_enabled`,
  `status_page.uploads_enabled`), applicants correct their address and contact details (`/cek-status/ubah`, audited
  and kept in the registration history) and upload missing, rejected or to-be-fixed documents.
- Optional module Kartu: a registration card PDF on the top half of A4 with a cut line (school logo, number, name,
  class, wave, photo or a "Tempel pas foto" box, the school's note `card.note`, and a vector QR code that carries
  only the check address), on all three PDF engines; available right away or after the committee's check
  (`card.available_when`). Public check page `/kartu/<token>` (three languages, never indexed or cached, rate
  limited) shows valid, cancelled or not valid. Staff with `kartu.cetak` print a card and issue a new one, which
  makes the old QR code invalid. Settings page "Kartu dan halaman status" (`/pengaturan/kartu`). Table
  `card_tokens`; audit events `card_issued`, `card_revoked`, `card_printed`.
- Browser tests for Cek Status: sign-in, status page, corrections, card PDF and its check page, new private link
  and sign-out, on two presets, desktop and phone, in English and Arabic.
- Rewrite stage R8 (Pengaturan + presets, D-224…D-228): the Pengaturan module with tenant tables for academic
  years, classes, class statements, registration waves, document types, form versions and flows (audited models and
  actions); new settings `school.identity.tagline` and `school.identity.website`.
- School settings pages under `/pengaturan`, each behind its permission: Identitas sekolah, Tampilan (logos, icon,
  cover photos, colours), Bahasa dan waktu, Tahun ajaran, Kelas dan pernyataan, Gelombang, Nomor pendaftaran (pattern
  with tokens and a live preview, D-226), Jenis berkas (with example files), Sistem (technical settings with
  write-only secrets), PDF (engines within the plan) and Fitur (module switches within the plan).
- Form builder `/pengaturan/formulir` (field modes, labels in three languages, the school's own questions, preview,
  draft, publish and discard; every published form is a version) and flow page `/pengaturan/alur` (stages with
  their options; registration and announcement cannot be switched off).
- Setup checklist on the school dashboard (D-227): items from a registry that modules add to, shown until every
  item is done.
- Public brand images at `/aset/merek/{file}` (PNG, JPG, WebP; SVG refused).
- Presets carry academic years, classes, statements, waves, document types (with example files), the form and the
  flows through a section registry, plus branding images (D-225); `umum` holds neutral defaults, `demo` invented
  demo data (D-205). `spmb:preset:from-client` builds a client preset from `clients/<dir>` as data only; a test
  checks that it reproduces the client's `setup.json`. Preset files may not be symlinks and example files must match
  their extension.
- Rewrite stage R7 (central panel I, D-219…D-223): Sekolah pages for Platform Admins (list, four-step new-school
  wizard, detail with the provisioning checklist and a live log) and a provisioning engine of ordered, retryable
  steps (database, migrations, roles, plan, preset, domains, Cloudflare DNS, Super Admin with a one-time temporary
  password); suspend, activate and archive (status only); `spmb:school:create` uses the same engine.
- Domain page per school: status checklist (resolves, zone, DNS, tunnel rule, HTTPS, school proof at
  `/.well-known/spmb-sekolah`), check history, "Hubungkan" through Cloudflare (`CloudflareClient` with a fake client
  for tests and local work), daily `spmb:domains:check`.
- "Kondisi server" page from the `/kesehatan` facts; Horizon with its dashboard for Platform Admins only; Sentry
  (GlitchTip) with personal data scrubbed and `POST /errors` for browser errors.
- Platform settings page (`/pengaturan-platform`) built from the catalogue, with write-only secrets, read-only
  server keys and audited saves.
- Portal front page on the central host at `/`, `/en` and `/ar` (SSR, Arabic right to left) and a Platform Admin
  home with school counts, latest provisioning runs and failed domains.
- Browser test that provisions a school end to end and checks and connects its domain against the fake Cloudflare.
- Rewrite stage R5 (auth and accounts, D-206…D-210): sign-in with email or username on Laravel Fortify, two-step
  verification with recovery codes, forced change of a temporary password, passkeys (`laravel/passkeys`), forgot and
  reset password; two guards, `web` for school staff and `platform` for Platform Admins, chosen per host by
  `AuthContext` (guard, password broker, passkey relying party; Octane-safe). Fortify and passkey package routes are
  off: the pages are SPMB's own.
- Staff accounts with username, deactivation and two-step columns; the school roles of D-130 per school as
  permissions in the module registry (`spmb:roles:sync`); Pengguna pages (list, add with a temporary password, edit,
  deactivate, reactivate, new temporary password, switch off two-step) with the rules of D-021/D-145 in policies and
  the plan's staff limit; Keamanan page for the roles that must use two-step verification.
- Platform Admins on their own guard (`spmb:platform:admin`, platform passkeys); Platform Admin management at
  `/admin-platform` (add with a one-time temporary password, edit, deactivate and reactivate, never yourself or the
  last active admin; new temporary password; switch off another admin's two-step), all audited; platform menu.
- Support access (D-209): a school's Super Admin switches it on until a set time within the plan; Platform Admins see
  active grants on "Akses dukungan" and enter through a one-time signed hand-over as a hidden support user; marked
  sessions with a "Mode bantuan" banner, re-checked on every request, audited with the Platform Admin as actor; the
  school can end them.
- Profil page (`/profil`, both hosts): own name and password, two-step verification (new recovery codes, switch
  off unless required), passkeys; support sessions cannot change any of these. "Akses dukungan" in the Pengaturan
  menu and a Profil link in the account menu.
- `X-Request-Id` on every response (`AssignRequestId`); a valid incoming id is kept and written to the audit log.
- PDF engine choice, fallback chain and allowed engines per school from the settings store and the plan
  (`pdf.engine.<document>`, `pdf.fallback`, `plan.pdf_engines`), Gotenberg URL from the platform setting.
- Demo Super Admin and Platform Admin in `spmb:install --demo`.
- Browser tests with Playwright Test (D-210): sign-in, two-step, passkey with a virtual authenticator and the support
  hand-over against dedicated browser databases; `composer test:browser`; CI job `browser` gates publishing.
- Server stage S2 (staging stack, D-215…D-218): production compose (`deploy/compose.yaml`) with web, horizon,
  scheduler, migrate, SSR, Gotenberg, PostgreSQL and two Valkeys (queues/sessions and an evicting cache). All
  containers are read-only with dropped capabilities, memory limits and health checks, and only web is published, on
  127.0.0.1. An optional `deploy/compose.ops.yaml` joins the monitoring network (D-198).
- SSR image (`Dockerfile` target `ssr`, published as `ghcr.io/arumiforge/spmb:ssr-<sha12>` next to the app image).
- `spmb` server CLI (`deploy/server/spmb`: init, deploy, rollback, demo, reference, backup, restore, check, status,
  logs, artisan, compose), `check-app` for the server's check script, `deploy/app.env.example`, bash tests with fake
  `docker`/`curl` (`tests/deploy/run.sh`).
- CI: shellcheck and the CLI tests (`deploy-scripts` job). The image job builds and scans the SSR image, then starts
  the whole stack from the CI images with `spmb deploy`, two demo schools and `spmb check` (`tests/deploy/stack.sh`).
- `GET /kesehatan` on central hosts: a JSON health check of the databases, both Valkeys, storage, SSR and
  Gotenberg for the server; it answers 404 through Cloudflare.
- Docs: `docs/deployment.md` (operator guide and the first staging deploy for the owner), `docs/servers.md` (SPMB's
  footprint per server; S1 fills the server facts), `spmb-deploy` skill rewritten for the Laravel stack.
- Rewrite stage R2 (platform core, D-183…D-187): typed settings catalogue (`config/spmb-settings.php`) with
  `SchoolSettings` and `PlatformSettings` (environment first, then stored value, then default; secrets encrypted;
  every change audited).
- Append-only audit logs per school (`audit_logs`) and for the platform (`central_audit_logs`): who, what, request
  id, IP and browser; sensitive values shown as "diubah"; income never recorded; queued jobs keep the actor and the
  request id.
- Modules switched on and off per school (Pennant in the school database; a switched-off module answers 404 and
  leaves the menu and guide; core modules always on); central plans with limits (modules, applicants per year, staff
  accounts, WhatsApp per month, storage, PDF engines, AI answers per day, domains, languages, support access) and a
  friendly refusal when a limit is reached.
- School presets (`database/presets/<name>/preset.json`, format v1) with neutral presets `umum` and `demo`, and
  `spmb:preset:apply {preset} --school=… | --all [--overwrite] [--dry-run]`; `spmb:school:create --preset=<name|path>`;
  `spmb:install --demo` applies the `demo` preset to the demo schools.
- PostgreSQL conventions (D-187): UTF-8 databases, enums as text with CHECK constraints, append-only tables by revoked
  privileges, translated text as a jsonb cast, a `maintenance` connection for the owner role.
- Docs: data dictionary rewritten for PostgreSQL (central, reference, tenant; type mapping; encrypted columns and
  blind indexes; planned tables per stage); `spmb-module` skill rewritten for Laravel 13; settings catalogue in
  `docs/rewrite-plan.md` §5 made concrete.
- Rewrite stage R3 (frontend foundation, D-188…D-192): Inertia 3 with React 19, TypeScript 6, Vite 8 and Tailwind v4;
  server-side rendering for public pages with a browser fallback and an `ssr` service in `compose.dev.yaml`; public
  pages in Indonesian, English and Arabic (`/x`, `/en/x`, `/ar/x`, right-to-left for Arabic, Western digits);
  shared props from laravel-data classes with generated TypeScript types (`composer types`, checked in CI); Wayfinder
  routes; error pages with "Baca Panduan"; demo public and admin pages on the demo school hosts.
- Kits from the `react` branch adapted: shadcn-based `ui` components, SPMB components (PageLayout with an "Isi
  halaman" rail, FoldingCard, SettingsSection, Stepper, Timeline), DataTable shown as cards on phones, layouts, art
  and Hugeicons icons; ESLint, Prettier and Vitest; a CI job for typecheck, lint, Vitest and the build.
- Rewrite stage R4 (PDF service, D-193…D-197): one `PdfRenderer` with three engines — Gotenberg (Chromium), mPDF
  and a browser engine (pdfmake on the viewer's device, downloads only) — chosen per document type with a fallback
  chain (Gotenberg → mPDF) limited by the plan's engines; DejaVu Sans on every engine, a CSS subset and A4/F4 paper;
  `pdf_archive` per school with SHA-256 and random file paths; sample document and pdftotext tests on all three
  engines; Gotenberg service in `compose.dev.yaml` and CI.
- Rewrite stage R6 (Referensi, D-211…D-214): reference database with national regions and the SD/MI list
  (`regions`, `schools_reference`, `reference_versions`), read-only for the app (models throw, the app role has
  SELECT only); imports through a separate `reference_owner` connection.
- `php artisan referensi:import [--force] [--only=…]` loads the bundled region list and SD/MI list: checks each file
  against its manifest and refuses on mismatch, matches schools by NPSN or by name and region, never deletes rows or
  wipes values with empty cells, skips versions already loaded and writes one central audit event (`imported`) per
  run; `database/reference/README.md` on the list format and updates.
- Public lookups on school hosts, no account, throttled per IP: `GET /sekolah-asal/cari` (national and the school's
  own list, ranked by the school's region), `GET /wilayah/daftar` and `GET /wilayah/cari`; trigram search with
  `pg_trgm` on normalised names.
- Staff page "Sekolah Asal" (`/admin/referensi/sekolah`, permission `referensi.kelola`): the school's own origin
  schools in `origin_schools_local` (add, edit, deactivate, activate; NPSN duplicates refused; audited), with a guide
  page.
- Platform Admin: read-only reference data page `/referensi` on the central hosts (dataset versions, counts per
  region and school level, region and school search, import steps); a temporary access check until the platform
  login (R5).
- Audit: a `guest` actor for visitors without an account (D-213); archived PDFs name their creator by the audit
  actor key (D-214).
- TypeScript types are generated from module Data classes and Enums too; `composer test:slow` and a CI step for long
  tests; `composer test:affected` runs several test files through a generated configuration.
- Interview round 6 (D-203…D-205): server page for Platform Admin only, setup and provisioning checklists, neutral
  default art with school-specific art in presets, UI patterns carried over, guides/scenarios/demo data reused, no
  feature dropped; detailed coordinator prompt for stage R2 in `docs/next-session.md`.
- Daily security check of the PHP and production JavaScript packages on `main` (`Security audit` workflow), and a
  daily Renovate run that proposes security fixes on any day; normal updates stay on Mondays and wait until a version
  is 1 day old (D-266).
- Renovate Dependency Dashboard issue, Node updates in their own PR, and a weekly Claude session (Mondays 05:37
  WIB) that reports what the open dependency updates bring (D-202) and may prepare one PR that adapts the code to
  them, never merging (D-267).
- Interview round 5 (D-198…D-200): SIGRAK's server guide adopted as `docs/reference/app-on-sigrak-servers.md` with
  SPMB's differences; monitoring through SIGRAK's ops panels planned for S2; `.claude/settings.json` (attribution off,
  no pushes to `main` or force pushes, auto-compact at 200K), a SessionStart hook for the git identity and the
  `worker` sub-agent.
- Image roles `web`, `horizon`, `scheduler`, `migrate`; containers run read-only (CI smoke test checks it); trusted
  proxies; weekly CI rebuild and rescan; Renovate pins GitHub Actions to commit SHAs and holds PHP 8.6 and
  PostgreSQL 19 until 8.6.2 / 19.2 (D-201).
- Rewrite stage R1 (foundation): Laravel 13.48 skeleton on PHP 8.5 in place of the older code; laravel/octane with
  FrankenPHP worker mode; PostgreSQL connections `central`, `reference` and `tenant`; Valkey for cache, sessions and
  queues.
- One database per school (D-178): the school comes from the request host (`IdentifySchool`, `DomainSchoolFinder`);
  its database, cache prefix and files folder switch with it; unknown hosts get a "Sekolah tidak ditemukan" page;
  Octane forgets the school after every request. Migrations in `database/migrations/{central,reference,tenant}`.
- Commands `spmb:install [--demo]` (two demo schools on `satu.localhost` and `dua.localhost`),
  `spmb:school:create` and `spmb:school:migrate`; new school databases are cloned from a migrated template that is
  rebuilt when the school migrations change.
- Tests (D-176): Pest 5 in parallel on PostgreSQL with one central database per worker, a shared template and school
  databases cloned on demand; isolation suite for database, cache, locks, files, queued jobs, an Octane-style request
  loop and route coverage; `composer test`, `test:affected`, `test:isolation`.
- Lint: Larastan at the max level, Pint, Rector (`composer lint`, `composer fix`).
- Application image (D-179): FrankenPHP 1.14.1 + PHP 8.5, Octane workers per CPU, non-root, `/up` health check;
  `compose.dev.yaml` for local work.
- CI: lint, tests on PostgreSQL 18 + Valkey 9.2, PHP 8.6 run (non-blocking), pnpm build, audits, image build with a
  `/up` smoke test and Trivy scan, publish to GHCR from `main`. Weekly Renovate under the Arumi Studios identity.
- `scripts/composer-seed-github.php` (D-177) for cloud sessions whose proxy blocks GitHub zip downloads;
  `docs/development.md`.
- Rewrite stage R0: interview round 4 (`docs/interview/round-04.md`) and decisions D-164…D-174 (Laravel 13 +
  FrankenPHP/Octane + PostgreSQL 18 + Valkey stack, a database per school with central and reference databases,
  school domains and `portalspmb.com`, accounts and support access, subscriptions with manual payments, four layers
  of per-school flexibility and presets, PDF engines, feature scope, servers and deploy, process and updates,
  stack-aware cloud setup).
- `docs/rewrite-plan.md`: architecture, tenancy package choice (spatie/laravel-multitenancy), central app pages,
  settings catalogue, PostgreSQL schema mapping (encrypted NIK/NISN/KK with blind indexes, pg_trgm search), module
  build order, frontend reuse, testing on template databases and tenant leak tests, servers and deploy, update
  policy, risks and the stage table (R1…R24, S1…S6).
- `stack.env`: the one versions file (PHP, Node, PostgreSQL, Valkey, FrankenPHP, Gotenberg) for Dockerfiles, CI and
  the cloud setup.
- Rewrite stage R14 (Tes I: scheduling, D-256…D-260), the optional module `tes`: test rooms with a capacity
  (`/admin/tes/ruang`), a month calendar with test holidays (`/admin/tes/kalender`) and test sessions
  (`/admin/tes/sesi`), which refuse holidays and overlaps in the same room.
- "Buat Banyak Sesi" makes sessions for a range of dates, times and rooms after a preview; holidays and clashes are
  skipped with the reason.
- Automatic scheduling (`/admin/tes/penjadwalan`) shows the plan per wave first, then places applicants by wave and
  registration time in a queued job; it never goes past a session's seats and is safe to run again.
- Peserta Tes (`/admin/tes/peserta`): participants per session and applicants still without a schedule, with filters,
  search and phone cards.
- The test seat page of one applicant (`/admin/pendaftar/{id}/tes`) gives, moves or removes a seat with a reason;
  Riwayat Jadwal (`/admin/tes/riwayat-jadwal`) lists every change with who, when and why.
- Pengaturan Tes (`/pengaturan/tes`): who is scheduled, complete documents, whether applicants see their schedule and
  the instructions for them in three languages.
- Applicants see their test schedule on the status page and on the registration card (D-259).
- The registration detail page links the card PDF ("Cetak kartu") and has a button for a new card.

### Changed
- The stack moves to PHP 8.6, TypeScript 7 and the newest version of every package. Oxlint replaces ESLint, and only
  PostgreSQL is still held back, on 18 until 19.2 (D-267).
- Staff moving or restoring a registration into a full wave now get a warning instead of a refusal (D-255).
- Every staff member who may open a registration sees NIK, NISN and KK in full (D-255).
- The plan's yearly applicant limit no longer counts cancelled registrations (D-255).
- A sent registration now gives the browser access to the applicant's status page right away (R12).
- Once a school has a subscription, its status buttons on the school page ask for a reason and are recorded in the
  subscription history.
- School name, short name, motto, logo, brand colour, public languages, time zone and enabled modules come from the
  settings store and the plan instead of R3's stand-ins (R5).
- The central home page `/` is the Platform Admin home (guests go to `/masuk`); the Referensi platform page is behind
  the platform sign-in instead of R6's stand-in check (R5).
- The PHP test suite runs without a Vite build (`withoutVite()` in `TestCase`); routes repeated per central host are
  named once (`route:cache`), checked by a test (R5).
- The `spmb-ui` skill describes the React/Inertia frontend (R3).
- Token limits: coordinator under 200K, sub-agents under 150K (was 250k for every job); chat replies to the owner in
  short Indonesian (D-200). Octane web workers default to a fixed 4 instead of one per CPU (D-199).
- pnpm replaces npm everywhere, pinned through `packageManager` (D-175); the image is built in CI and pulled from GHCR.
- `.claude/cloud/setup.sh` is Laravel-only (pnpm, Node 26, PostgreSQL 18, Valkey, FrankenPHP, demo install);
  `spmb-services` starts PostgreSQL and Valkey. `scripts/agent-worktree.sh` sets `TEST_DB_PREFIX` per worktree.
- `AGENTS.md`, `README.md`, `CLAUDE.md` (Commands), `docs/cloud-environment.md`, `docs/coordination.md`,
  `THIRD_PARTY_NOTICES.md` and the `spmb-session`/`spmb-commit` skills describe the new stack; `ai/` refreshed from
  the `react` branch.
- `.claude/cloud/setup.sh` is stack-aware (D-174): a Laravel path (PostgreSQL 18 tuned for tests with central,
  reference, template and per-worker test databases, Valkey, Node 26, FrankenPHP, `.env`, demo install) next to the
  path for the previous code; `spmb-services` restarts the services.
- `CLAUDE.md`, `README.md`, `docs/progress.md`, `docs/roadmap.md`, `docs/README.md`, `docs/cloud-environment.md`
  and `docs/coordination.md` rewritten for the new stack; `docs/decisions.md` condensed to the decisions in force.

### Fixed
- The card check page failed in schools with more than one public language: the language links left out the address
  parameters (R17).
- Synchronising roles from two processes at the same moment ended in a duplicate key error; it now takes a database
  lock (R17).
- The card check page showed "undefined" instead of the school name in the header and footer (R15a).
- The document status of a registration is worked out again right after the family uploads a file, on the status page
  or with the form; before, it changed only when staff touched a document.
- Security updates: `league/commonmark` 2.11.2, `openspout/openspout` 5.16.2 (from 4.33) and
  `spomky-labs/pki-framework` 1.6.5 close the advisories that made the `audit` check fail. The Data Pendaftar export
  keeps its format.
- A staff file stored inside a transaction that rolls back is now removed from the school disk.
- Visit counting works again next to the subscription gate: the Analitik middleware is added to the `web` group
  through the HTTP kernel, so a later kernel change no longer drops it.
- Success messages after a Platform Admin billing action (confirm a payment, activate a subscription, …) are shown
  again: a central request that runs code for a school now gets its own session back afterwards (`PrefixCacheTask`).
- The decorative SVGs (patterns, dividers, loaders, step cards, the register button) are bundled by Vite from
  `resources/img/` into `public/build` instead of missing `/assets/img/…` copies (D-229).

### Removed
- Lucide and Simple Icons from the icon build, `komponen.css` and the CodeIgniter-era pages of the frontend (R3).
- The older CodeIgniter 4 code, its Docker/deploy files, MySQL path of the cloud setup and its scripts.
- Documentation of the previous system: architecture, deployment, development, server playbook, the earlier phase
  and overhaul plans, module notes, i18n notes, interview rounds 1–3, the old changelog and session logs.
