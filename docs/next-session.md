# Next session

R1–R14, R16 and S2 are merged. Next: **R15a** (attendance), prompt below, then **R15b** (scores), notes after it; R15 is
split so that each session stays short. R17 and R18 follow R15b and may run in parallel. S1 (server pre-flight) and the
first staging deploy (`docs/deployment.md` §4) can run whenever the owner can run the server commands.
D-268 and D-269 are reserved for R15a, D-270…D-272 for R15b; the next free number is D-273.

```text
Lanjutkan SPMB. Jalankan skill spmb-session, lalu kerjakan tahap ini saja. You are the COORDINATOR of this stage.
Stage: rewrite R15a, attendance (Kehadiran Tes). R15 is split in two for shorter sessions (owner, 2026-12-25); scores
are R15b, the next session. Do not build scores here.

BASE. origin/main. If PR #125 (docs only, branch pw/sleepy-ride-zk2ytd) is not merged yet, merge that branch into yours.
Own branch; push after the first commit, open a ready PR into main, update it after each wave, never merge it.
You own D-268 and D-269, tenant migrations 2027_01_15_00…_02…, and in app/Modules/Tes the attendance files, plus
lang/<locale>/TesKehadiran.php, tests and tests/Browser/specs/tes-kehadiran.spec.ts.

READ ONLY THIS (keep tokens low). docs/next-session.md up to the R14 result, not the older results; D-061, D-064, D-151,
D-152 and D-256…D-260 in docs/decisions.md (grep, not the whole file); skills spmb-module, spmb-ui and spmb-copy when
you reach that work. Old code: `git show origin/react:<path>`: app/Modules/Tes/Services/Attendance.php,
Libraries/AttendanceSheetPdf.php, Language/id/TesKehadiran.php, Pages/Kehadiran.tsx, Pages/KehadiranSesi.tsx,
Pages/kehadiran/*, tests/e2e/tes.e2e.test.mjs (attendance part), tests/feature/TesKehadiran*Test.php and
TesDaftarHadirTest.php.

KNOWN FACTS (read in the code on 2026-12-25; no R15 application code exists yet)
- test_assignments already has status, attended_at and recorded_by; AssignmentStatus and the registration's TestStatus
  already have present, absent and finished. Only the new audit event needs a migration:
  EnumCheck::replace('audit_logs', 'event', AuditEvent::class), as in 2027_01_14_010600.
- Only App\Modules\Tes\Seats\SeatService changes a seat, so attendance goes there: record (present, absent, finished,
  undo) and markRemainingAbsent. Its syncTestStatus refuses to go back to Scheduled from anything but Unscheduled, so
  undo, and moving someone marked absent, need that changed. Models log through AuditLogger::school() on the registration.
- Reuse: Kartu CardTokenService::resolve() (null for unknown or revoked tokens), Participants/ParticipantQuery (search
  by number or name, never NIK/NISN), resources/js/components/spmb/QrScanner.tsx (qr-scanner is already installed),
  PDF via PdfDocument + PdfManager (example app/Modules/Kartu/Cards/CardDocument.php), setting pdf.engine.attendance.
- Permission tes.kehadiran exists and is granted to Admin Sekolah, Panitia and Petugas Tes. Menu: a MenuItem in
  TesServiceProvider::menu(), group 'tes'; a new icon needs a line in resources/js/lib/menu-icons.ts.
- /kartu/{token} is app/Modules/Kartu/Http/Controllers/PeriksaController.php; Kartu must keep working with Tes off.
- tests/Feature/Tes/RoutePermissionTest.php collects tes.* routes; add the new ones to ATTEND_ROUTES.
- Page props: use `abilities` and `actions`; never name a prop `can` or `urls`.

SCOPE AND RULES
1. Kehadiran Tes: sessions today, upcoming and past, and a search over all sessions. A session page: counts, roster in
   seat order, camera scanner, a field for USB scanners and typed numbers.
2. A scan or typed number only shows who it is, with the photo (read-only); staff then tap "Catat Hadir" (D-151). Number
   matches anywhere from four characters, else by last digits. Revoked card, cancelled or deleted registration: refused.
3. Someone from another session is moved here first, reason "Hadir di sesi lain", in the change log. A full session needs
   tes.atur and an explicit tick; a move to an earlier date needs tes.atur.
4. Undo returns to "Belum tes" on any day. "Tandai Sisanya Tidak Hadir" only after the session has ended. Every mark
   writes one audit event per child (`test_attendance`, old and new value); the same status again changes nothing.
5. Attendance sheet PDF per session. "Catat Hadir" on /kartu/<token> for signed-in staff with tes.kehadiran.
6. Event label in lang/*/Riwayat.php; guide text for the Tes pages (guideSections() in TesServiceProvider, Markdown in
   app/Modules/Panduan/Guide/) and app/Modules/Panduan/Guide/peran/petugas-tes.md, which still says these pages are
   being prepared.
Never show NIK, NISN, KK or income. No school names in code or tests.

ORDER. Run bash .claude/cloud/setup.sh first if php -v is below stack.env. Coordinator: migration, audit event,
SeatService methods with tests, routes and menu; commit. Then one wave of at most 2 `worker` agents in worktrees with
disjoint files (docs/coordination.md): A = pages, scanner, search, photo; B = PDF, /kartu button, guides. Then browser spec.

DONE WHEN. The attendance part of the old tes.e2e is green on `umum` and `demo` at 1280 and 360 px; permission test per
route and an isolation case per route and job; composer test, composer test:isolation, composer lint and pnpm run build
green; CI green (scripts/ci-wait.sh).
THEN. Update progress, CHANGELOG, decisions and the data dictionary; put the R15a result and the R15b prompt (from the
notes in docs/next-session.md) in docs/next-session.md; commit as Arumi Studios with no AI attribution anywhere, merge
origin/main, push. Read back the PR body and tell the owner in Indonesian to remove the proxy footer by hand. Stop.
LIMITS. Coordinator under 200K tokens, each sub-agent under 150K. Chat replies to the owner in short, plain Indonesian.
```

## Notes for R15b (scores; after R15a is merged)

Decisions D-121, D-123, D-155. Owns D-270…D-272, tenant migrations `2027_01_15_10…`–`_12…`, `lang/<locale>/Nilai*.php`,
`tests/Browser/specs/nilai*.spec.ts`. Waves: groundwork (tables, services), then components + entry, and approval.
- Permissions `nilai.input`, `nilai.setujui`, `nilai.atur` are in the registry and granted by role; the Tes provider does
  not declare them yet. `scores.formula.strategy` is in the catalogue (`weighted_average` only); copy the strategy
  pattern of `app/Modules/Pendaftaran/Numbering/RegistrationNumberStrategy.php`.
- Tables on `react`: `test_components` (year, code, name, kind score or grade, min, max, weight, grade options, order,
  active), `test_results` (one per registration and component; draft, approved, published; version),
  `test_result_versions` (append-only), `test_summaries` (one per registration).
- Rules: only children marked present or finished get values; only drafts change; one invalid value fails the whole save;
  each change adds a version and each child one audit event; "Buka lagi" needs a reason (5–255 characters) and returns to
  draft; a component with results keeps its kind and range and can only be switched off; a weight change recomputes the
  year's summaries. Weighted total = Σ(score × weight) ÷ Σ(weight); the summary status is the least advanced component.
- Scores never appear on a public page in this stage and never decide admission. Do not port the part of `nilai.e2e`
  where parents see scores; test that they do not.
- Old code on `react`: `app/Modules/Tes/{Services/Score*.php,Models/Test{Component,Result,Summary}*.php,Pages/Nilai*.tsx,
  Pages/{nilai,persetujuan}/*,Language/id/TesNilai*.php}`, `tests/e2e/nilai.e2e.test.mjs`, `tests/feature/TesNilai*Test.php`,
  `tests/database/TesScore*Test.php`.
- New audited models need a `RecordKind` case and `lang/*/Riwayat.php` lines; add the Nilai guide text.
- Done when: `nilai.e2e` scenarios green on `umum` and `demo`; the same checks as R15a.

Results of the finished stages (APIs later stages use):

**R16 result (PR #114, `igi/sleepy-euler-z13896`, D-261…D-265)** — for R15 onwards:
- Staff routes: `situs-admin.*` (`/admin/situs/…`, `situs.kelola`; lists in `Staff/Routes/daftar.php`, texts and footer
  in `Staff/Routes/tampilan.php`), `riwayat` and `riwayat.pendaftaran` (`audit.view`), `statistik` (`laporan.view`) and
  `statistik.unduh` (`laporan.export`), `pengunjung` (`analitik.view`) and `pengunjung.pengaturan` (`situs.kelola` as
  well), `panduan` and `panduan.peran` (any staff member, own roles only).
- Guides: a module returns its texts from `Module::guideSections()` and keeps the Markdown under
  `app/Modules/Panduan/Guide/`; `[text](route:<name>)` becomes a link once that route exists. A new page brings its
  guide text in the same change.
- Riwayat: a newly audited model shows as "Data lain" until it gets a case in `app/Modules/Riwayat/Support/RecordKind.php`
  and label lines in `lang/*/Riwayat.php`.
- A new public page needs a name in `PublicPageNames` and `AnalitikAdmin.pages` (a test enforces it).
- Reusable: `BarsChart` from `@modules/Statistik`; `FormDialog`, `SiteSettingsCard` and `OpenSiteButton` in
  `app/Modules/Situs/Pages/Staff/components/`; `Staff/Support/PopupImage` as the model for a staff picture upload.
- Menu: the sidebar marks only the closest entry (`SharedProps::menu()`); a new icon name also needs a line in
  `resources/js/lib/menu-icons.ts`.
- No tenant migrations. Open points: see "From R16" in `docs/progress.md`.

**R14 result (PR #115, `igi/inspiring-lamport-rfkfjj`, D-256…D-260)** — for R15 onwards:
- Module `tes` (optional). Permissions `tes.atur` (Admin Sekolah, Super Admin) and `tes.kehadiran` (also Panitia and
  Petugas Tes). Tenant tables `test_rooms`, `test_holidays`, `test_sessions`, `test_assignments`,
  `test_schedule_changes` (append-only; data dictionary).
- Staff routes, `tes.atur`: `tes.ruang`, `tes.kalender`, `tes.sesi`, `tes.sesi.buat-banyak`, `tes.penjadwalan`,
  `pengaturan.tes`; `tes.kehadiran`: `tes.peserta` (`?jadwal=belum`, filters, phone cards; R15 adds attendance here),
  `tes.jadwal-pendaftar` (`/admin/pendaftar/{id}/tes`, `.beri`, `.pindah`, `.keluarkan`), `tes.riwayat-jadwal`.
- Seams: `Seats\SeatService` is the only place that changes a seat (`place`, `move`, `remove`; locks the session row,
  writes the log and the audit event); `Seats\StaffSeatChanges` holds the staff rules; `FreeSeatOnCancel` frees a seat
  when a registration is cancelled or deleted, except when it is marked present or finished;
  `ScheduleChangeRow::of($change)` is the reusable row of the schedule log. Job `AllocateTestSeats` (unique per
  school, one attempt).
- The applicant side reads the seat through `Pendaftaran\Applicant\Contracts\StatusSchedule` (D-259). Settings
  `tes.eligible_statuses`, `tes.require_complete_documents`, `tes.schedule_visible`, `tes.instructions`.
- `tests/Feature/Tes/RoutePermissionTest.php` checks every Tes route from the router: list a new `tes.kehadiran` route
  in `ATTEND_ROUTES`. Browser spec `tests/Browser/specs/tes.spec.ts` (`umum` and `demo`).
- Open: Tes staff guide (R16's guide engine is there now), see progress.

**R13 result (PR #113, `igi/friendly-brahmagupta-6b535o`, D-250…D-255)** — for R14 onwards:
- Staff routes (admin prefix, `auth`): `pendaftar` (Data Pendaftar, filters incl. `berkas=pending`, phone cards, quiet
  duplicate flag), `pendaftar.ekspor` (OpenSpout xlsx/csv, never D-126 fields; audit `exported`), `pendaftar.tambah`
  GET/`pendaftar.simpan` POST (backup form, D-254), `pendaftar.show` (detail with `?tab=data|berkas|riwayat`),
  `pendaftar.update`, `pendaftar.placement` (class/wave move), `pendaftar.cancel`, `pendaftar.restore`,
  `pendaftar.destroy` (each needs a reason, D-251); Berkas: `antrean-berkas` (`/admin/berkas`), `.lihat` (signed 5-min
  preview), `.ganti`, `.periksa`, `.terima`, `.tanda-terima` (receipt PDF type `receipt`). `dasbor` shows
  `RegistrationSummary` for users with `pendaftar.view`.
- Permissions: `pendaftar.view`, `.create`, `.edit`, `.delete`, `.export`, `pendaftar.verifikasi` (Berkas). Page props
  `abilities` and `actions` (do not name a page prop `can` or `urls`; shared props use those).
- Seams: `RegistrationAvailability::forStaff()` (ignores the online switch and every wave quota, D-047),
  `SubmitRegistration::submitForStaff()` (no Turnstile, channel `admin`, first history row by the staff member,
  `classOverQuota` instead of refusing a full class), `ClassQuota` (`isFull`, `fullClassIds`, `lockAndCheck`; D-255),
  `ChangeOutcome` (warnings of a class/wave move or restore, flashed as `warning`), `UploadService::storeStaffVersion()`, `DocumentProgressCalculator::refresh()/compute()` (sets
  `document_status`), `RegistrationDocumentsData::for()`, `AuditEvent::Exported`. History areas: `status`, `class`,
  `wave`, `deleted`, `data_*`, `berkas`, `document_status` (data dictionary). Settings `staff.list_page_size`,
  `staff.receipt_note`. Browser fixture `petugas-registration`.
- Done in R14: the detail page links `kartu.cetak` and posts `kartu.baru`; an applicant's upload calls
  `DocumentProgressCalculator::refresh()`.
- Round 7 (D-255): staff moves and restores into a full wave or class pass with a warning; class quota
  (`class_types.quota`); the plan limit leaves cancelled registrations out; staff see NIK/NISN/KK in full; the backup
  form has an optional upload step (`pendaftar.verifikasi` + Berkas module) stored in the registration's transaction.

**R12 result (PR #112, `igi/kind-franklin-jpplut`, D-245…D-249)** — for R13 onwards:
- Applicant side in `app/Modules/Pendaftaran/Applicant/`: `Session\ApplicantSession` (`grant(registration)`,
  `current()`, `expired()`, `touch()`, `end()`, `minutes()`; one registration per browser session, bound to the school,
  expires after `registration.applicant_session_minutes` idle) and middleware `EnsureApplicantSession`; R11's submit
  grants it, so the finish page can link straight to the status page.
- Routes (`web` + `school`, public, three languages where GET): `cek-status` (sign-in page), POST `cek-status.masuk`
  (number + date of birth + Turnstile, 10/min per IP), `pendaftaran.tautan` `/tautan/{token}` (20/min, no-store,
  Referrer-Policy no-referrer), POST `cek-status.keluar`, POST `cek-status.tautan-baru` (rotates the private link,
  5/min), `cek-status.data` (status page), `cek-status.ubah` GET/PUT (corrections while
  `status_page.corrections_enabled`), POST `cek-status.berkas` (one file per document type, through `UploadService`,
  while `status_page.uploads_enabled`), `cek-status.kartu` (card PDF), `kartu.periksa` `/kartu/{token}` (30/min).
- Module `kartu` (optional, D-247): `Cards\CardTokenService` (`tokenFor`, `renew`, `resolve`, `touch`, `printed`;
  43-char random token, table `card_tokens`), `Cards\CardAvailability` (`immediately` / `after_check`, never for
  cancelled), `Cards\CardDocument` (PDF type `card`, engine `pdf.engine.card`). It binds
  `Applicant\Contracts\StatusCard`; with the module off the status page has no card area. Staff routes (auth):
  `kartu.cetak` GET `/pendaftar/{registration}/kartu`, `kartu.baru` POST `/pendaftar/{registration}/kartu/baru`,
  settings page `pengaturan.kartu` (`/pengaturan/kartu`, `pengaturan.pendaftaran`). R13: link both from the staff
  registration page (`kartu.baru` as a POST form) and add `pendaftar.show` so the check page can link staff to it.
- Audit: `card_issued`, `card_revoked`, `card_printed` (tenant CHECK only); corrections write `updated` with guest actor
  and a `correction` history row. Settings `card.note`, `status_page.corrections_enabled`, `status_page.uploads_enabled`
  added to the catalogue.
- Not done here (see progress open points): corrections and uploads in read_only, `SitePages::localizedPaths` with route parameters.


**R9 result (PR #111, `igi/brave-tesla-ojp5os`, replaces #109; D-230…D-234)** — for R10 onwards:
- `App\Central\Billing\Access\SchoolAccess` (static, Octane-safe: read once per routed request, on every call in
  console and queue code): `state()`, `mayAcceptRegistrations()` (true for no subscription, trial, active, grace),
  `isReadOnly()`, `isStopped()`, `showsBanner()`, `subscription()`, `forget()`. R11's `RegistrationGate` is bound to
  `Access\SubscriptionRegistrationGate` (allows exactly when `mayAcceptRegistrations()`); applicant status-check
  routes must be named `cek-status*` (R12) to stay open in read_only.
- Gate (`SubscriptionGate` on the `web` group, school hosts only, D-232): trial/active unchanged; grace adds the staff
  banner (shared prop `subscriptionBanner`; do not name a page prop that); read_only lets GET/HEAD through and
  refuses other requests except `SubscriptionGate::READ_ONLY_ALLOWED` route names; suspended shows
  `errors.school-stopped` (503) except `SUSPENDED_ALLOWED` (sign-in, `dukungan.*`, `langganan*`); archived shows the
  not-found page. Central hosts are never gated. A school without a subscription follows `schools.status`.
- `PlanLimits` keeps its API and reads the plan from the school's subscription, falling back to `schools.plan_id`.
- Every subscription change goes through `SubscriptionChanges` (history + audit + `schools.status`/`plan_id` mirror);
  `SubscriptionStatusChanged` fires after each status change. A new school gets a trial in the provisioning step
  `plan` (`platform.subscription.trial_days`).
- School page `/langganan` (core module `langganan`, permission `sistem.langganan`, Super Admin) and Platform pages
  `/paket`, `/langganan`, `/pembayaran` (route names `platform.*`). Commands: `spmb:subscriptions:tick` (00:15),
  `spmb:subscriptions:remind` (07:05).
- A central request may run code for a school (`$school->execute(...)`): `PrefixCacheTask` gives the request its own
  session store back afterwards, so flash messages set after it are saved. A confirmed payment ends a trial.
**R10 result (PR #110, `igi/relaxed-albattani-7ktxi5`, D-235…D-239)** — for R12 onwards:
- Modules: `situs` (public pages, optional, D-235) and `analitik` (visit counting, optional, D-236/D-238). Tenant
  tables `site_qna_items`, `site_news_items`, `analytics_daily`, `analytics_daily_breakdowns` (data dictionary C.11).
- Public routes (base names; `en.<name>` and `ar.<name>` exist for the pages, via `PublicRoute::get`): home
  `PublicRoute::HOME` (`beranda`, `/`), `situs.persyaratan` `/persyaratan`, `situs.jadwal` `/jadwal`,
  `situs.tanya-jawab` `/tanya-jawab` (404 unless `site.qna.enabled`), `situs.panduan` `/panduan-pendaftaran`;
  per school, one language: `situs.sitemap` `/sitemap.xml`, `situs.robots` `/robots.txt`, `situs.gambar-bagikan`
  `/aset/situs/gambar-bagikan.png`. Situs pages 404 while the module is off; the home page then shows only the hero.
- Links to other stages appear only while their route exists: the "Daftar" button (`Navigation::REGISTER_ROUTE` =
  `pendaftaran.formulir`) and example files (`PersyaratanDocumentData::EXAMPLE_ROUTE` = `berkas.contoh`, by type id).
- Layout: `PublicLayout({ children, chrome? })` (unchanged signature). Shared props on public pages only (re-shared
  on `RouteMatched`, Octane-safe): `site` (`SiteChrome`: menu, register button, identity, contacts, social links,
  footer links, ticker, popup, visitor counter; types in `resources/js/components/public/types.ts`) and `seo`
  (`SeoData`, rendered by `SeoHead`). A new public page gets title/description from `lang/<locale>/SitusSeo.php`
  `pages.<key>` (key = route name without `situs.`, dots → dashes); robots is `index, follow` only in production, on
  the primary domain and for sitemap pages plus the form (D-239), so status and card pages are `noindex` by default.
- Counting API: `CountVisit` middleware on the `web` group (GET, 200, full HTML or Inertia navigation; no bots,
  signed-in users, prefetch or partial reloads) → `VisitBuffer` (Valkey, `<schoolId>:analitik:`) → `FlushVisits`
  job via `analitik:flush` every five minutes per school (`low` queue). Read side: `App\Modules\Situs\Contracts\
  VisitorCounts::footer()` (bound by Analitik; `NoVisitorCounts` when off), shown when `analytics.footer_counter`.
  R16 builds the admin pages on `AnalyticsDay` / `AnalyticsBreakdown`.

**R11 result (PR #108, `igi/affectionate-darwin-pp38xw`, D-240…D-244)** — for R12 onwards:
- Routes (all behind `web` + `school`, core modules): `pendaftaran.formulir` GET `/daftar` (+`/en`, `/ar`, RTL;
  Inertia `Pendaftaran/Formulir`), `pendaftaran.draf.mulai|tampil|simpan|hapus` (POST/GET/PUT
  `daftar/draf/langkah/{step}`/DELETE under `/daftar/draf`), `pendaftaran.kirim` POST `/daftar/kirim` (throttled;
  JSON 201 `{message, redirect}`, 422 with keys `form`, `consent`, `turnstile`, `answers.<step>.<field>`; 409 when the
  draft is missing, expired or already sent), `pendaftaran.selesai` GET `/daftar/selesai` (+`/en`, `/ar`; one-time
  session data, noindex), `berkas.unggah` POST `/daftar/berkas/{documentType}`, `berkas.hapus` DELETE
  `/daftar/berkas/{uploadDraft}`, `berkas.lihat` GET `/daftar/berkas/{uploadDraft}/lihat` (signed, 5 minutes),
  `berkas.contoh` GET `/contoh-berkas/{documentType}` (public example file; R10 links to it and to `/daftar`).
- Models (tenant): Pendaftaran `Student` (NIK/NISN/KK encrypted with blind indexes through `BlindIndex`, no income
  field), `Guardian`, `Registration`, `RegistrationHistory`, `RegistrationDraft`, `RegistrationCounter`,
  `ConsentRecord`; Berkas `UploadDraft`, `StudentDocument`, `StudentDocumentVersion`. Enums in
  `Pendaftaran/Enums` (statuses per step, channel, method, relation). Every change audited; guests through
  `AuditActor::guest()`. `BLIND_INDEX_KEY` must be set on servers and never changed.
- Access seam: `Access\ApplicantAccessToken` (`issue(Registration)`, `find(token)`, `hash()`; 32 random bytes, only
  the hash stored) and `Access\AccessLink` (`forToken(token, locale)` uses route `pendaftaran.tautan` once R12 adds
  it, else builds `/tautan/{token}`; `status()` uses route `cek-status`, null until it exists).
- Gate: `Contracts\RegistrationGate` (`allows()`, `reason()`), bound to `OpenRegistrationGate` (always allowed);
  R9's subscription class binds it. Closing rules: `Availability\RegistrationAvailability` (`check(?wave)`,
  `lockForSubmit(wave)`, `isFull`) with `ClosedReason`.
- Numbers: `Numbering\RegistrationNumberStrategy` (`allocate(wave, classType)` inside a tenant transaction, counter
  row locked; default pattern `PMB-{YEAR}-{0000}`; `RegistrationNumbersExhausted`). Duplicates:
  `Duplicates\DuplicateDetector::find(student, year, ?exceptId)` (blind-index match, quiet flag for staff).
- Submit: `Submit\SubmitRegistration::submit(draft, SubmitInput)` → `SubmittedRegistration` (registration, access
  token, possibleDuplicate); `SubmitRefused` carries field errors. Staff backup form (R13) reuses it with its own
  channel.
- Uploads: `Berkas\Uploads\UploadService` — `acceptsUploads(type)`, `storeDraftUpload(draft, type, file)` (type and
  size checks, images re-encoded, plan storage limit), `deleteDraftUpload`, `draftUploads`, `deleteDraftFiles`,
  `usedBytes`, `promote(draft, registration)` (inside the submit transaction; files deleted after commit),
  `previewUrl`, `present`, `disk()`; refusals as `UploadRefused` with a reason code.
- Turnstile: `App\Platform\Security\Turnstile\TurnstileVerifier` (Cloudflare verifier fails closed; fake verifier
  only in local/testing with `TURNSTILE_FAKE`, passes every token except `''` and `fail`).
- Commands: `pendaftaran:drafts:prune` (hourly), `berkas:prune` (daily). Browser fixtures: `uji-umum` school on
  `umum.localhost` (umum preset) next to the demo schools; helpers in `tests/Browser/support/daftar.ts`.
**R8 result (PR #105, `igi/zen-cerf-ens5hk`, D-224…D-228)** — for R9 onwards:
- Module `app/Modules/Pengaturan` (core): pages under `/pengaturan/…` (`auth:web` + `can:pengaturan.sekolah`,
  `pengaturan.pendaftaran`, `sistem.pengaturan` or `sistem.modul`); route files in `Routes/` listed in the provider's
  `ROUTE_FILES`. Brand images are served at `/aset/merek/{file}` (`SchoolBranding` maps stored paths to it).
- Tables and models (tenant, audited): `AcademicYear` (`is_current`, at most one), `ClassType` (code 0–9),
  `ClassStatement` (class or all), `RegistrationWave` (per academic year, number 1–9), `DocumentType` (code never
  changes, optional example file in `templates/`), `FormDefinition` (versions; the `published` one is used),
  `Flow` (`key = applicant`). Write through the actions in `Actions/` (`Save*`, `PublishForm`, `SetCurrentAcademicYear`,
  `SetListItemActive`, `DeleteListItem` refuses rows in use). Shapes in `docs/data-dictionary.md` and D-228.
- Form: `Forms\FieldCatalogue` (built-in fields), `StandardForm`, `FormDefinitionValidator`, `EnsureStandardForm`;
  R11 renders the published definition's steps → sections → fields (modes required/optional/staff/hidden).
- Flow: `Forms\StandardFlow`; read the `applicant` flow to know which stages and options are on.
- Number: `Support\NumberPattern` (tokens `{YEAR}`, `{YY}`, `{G}`, `{K}`, one counter; D-226) with
  `registration.number.*` settings; R11 owns the counter. `Support\SchoolTime` gives the school's time zone.
- Setup checklist (D-227): implement `Pengaturan\Checklist\ChecklistItem` (`key`, `label`, `hint`, `permission`,
  `route`, `available`, `done`; cheap, stateless) and register it in your provider's `boot()` with
  `$this->app->make(SetupChecklist::class)->register(new MyItem)`; the same key replaces a step in place.
- Presets: register a `PresetSection` in a module provider's `boot()` through `PresetSections` (files:
  `UsesPresetFiles`); `umum`, `demo` and the client preset in `database/presets`; `spmb:preset:from-client`;
  helpers for tests in `tests/Support/Presets/PresetCatalogue.php`.
- Frontend: settings kit in `app/Modules/Pengaturan/components` (SettingsSection, SettingField, TranslationFields,
  ImageField, ColorField, SecretField, SaveBar); lang files `Pengaturan*.php`.
- Open points: `docs/progress.md` (Next steps, "From R8").

**R7 result (PR #106, `igi/epic-gates-d42tsx`, D-219…D-223)** — for R8 onwards:
- Provisioning: `App\Central\Schools\Provisioning\Provisioner` runs `ProvisioningSteps::STEPS` (database, migrate,
  roles, plan, preset, domains, dns, super_admin) as `ProvisionSchool` on the `provisioning` queue; a new step is a
  class implementing `ProvisioningStep` (idempotent, throws `ProvisioningFailed`) and one line in `STEPS`. Runs and
  steps in `provisioning_runs` / `provisioning_steps`; `schools.status` has `provisioning`. `spmb:school:create` uses
  the same engine (`--plan`, `--admin-email`, `--admin-name`). Suspend/activate/archive change the status only: R9
  adds billing, trial and what a suspended school still serves.
- Domains: `App\Central\Domains\Cloudflare\CloudflareClient` (HTTP and fake; `CLOUDFLARE_FAKE=true` in
  local/testing), `DomainConnector::connect()`, `DomainChecker` (checklist), `domains.status`/`checked_at`,
  `domain_checks`, `spmb:domains:check`. School proof at `/.well-known/spmb-sekolah`.
- Monitoring: Horizon (discovery off; `App\Providers\HorizonServiceProvider`; supervisors `spmb-users` and
  `spmb-background`), Sentry with `App\Monitoring\Scrubber`, `POST /errors` fed by
  `resources/js/lib/error-reporter.ts`, "Kondisi server" (`app/Central/Server`).
- Platform pages: `/sekolah`, `/sekolah/{school}/domain`, `/kondisi-server`, `/horizon` (first central host),
  `/pengaturan-platform` (catalogue-driven, so new `platform.*` keys need no page change). The central `/` shows
  the portal front page (`/en`, `/ar`, SSR) to guests and the Platform Admin home to Platform Admins
  (`App\Central\Home`). Browser spec `tests/Browser/specs/platform-provisioning.spec.ts`.
- Open points: `docs/progress.md` (Next steps, "From R7").

**R3 result (PR #99, `claude/r3-frontend-foundation`)**: done; D-188…D-192. What later stages use:
- Pages live in `app/Modules/<Owner>/Pages/<Name>.tsx`, rendered as `Inertia::render('<Owner>/<Name>')`; layouts via
  `Page.layout` (`AdminLayout`, `PublicLayout`, `AuthLayout` in `resources/js/layouts`).
- Public pages: `App\Http\Frontend\PublicRoute::get('slug', …)` registers `/slug`, `/en/slug`, `/ar/slug` with
  SSR (D-188, D-189); admin pages stay client-rendered. Translations: `lang/<locale>/<File>.php`, shared per route with
  the `lang:<File>` middleware, read with `useT()` (`t('File.key')`, `t.or`).
- Shared props: `App\Http\Data\*Data` (laravel-data) → `resources/js/types/generated.d.ts` via `composer types`
  (committed, CI checks drift, D-190). Routes: Wayfinder (generated, not committed) wrapped by `resources/js/lib/route.ts`.
- Kits: `resources/js/components/{ui,spmb}` (PageLayout + "Isi halaman" rail, FoldingCard, SettingsSection, Stepper,
  Timeline, DataTable with phone cards); rules in `.claude/skills/spmb-ui`.
- R3's `R2:` stubs (languages, branding, time zone, features) were replaced in R5 by the settings store and modules.
- Production SSR container belongs to S2's compose (dev service is in `compose.dev.yaml`).

R4 result (PR #101, D-193…D-197): `App\Pdf\Contracts\PdfRenderer::render(PdfDocument, PdfContext)`; templates in
`resources/pdf` on `base.css` (CSS subset, DejaVu Sans, A4/F4); engines Gotenberg, mPDF, browser (Download only);
`App\Pdf\Archive\PdfArchiver::archive()/verify()`. For R5: bind `App\Pdf\Contracts\EngineSettings` to the
settings store (keys in D-194). For the frontend: add `resources/js/pdf/browser.js` to the Vite inputs and set the
default of `pdf.browser.entry`. Open points in `docs/progress.md` (Next steps).

R2 result (PR #100, D-183…D-187) — APIs for R5, R6 and R8:
- Settings: `App\Platform\Settings\SettingsCatalogue` (definitions from `config/spmb-settings.php`, §5),
  `SchoolSettings` / `PlatformSettings` `get/set/forget` (environment > stored > default; secrets encrypted; every
  change audited). New settings go into the catalogue and §5 first.
- Audit: models use `AuditsChanges` + implement `Auditable`; `AuditLogger::school()/central()` for other events;
  the actor comes from `AuditActorResolver` (implement `App\Platform\Audit\Contracts\ProvidesAuditActor` on
  `PlatformUser` in R5); queued jobs carry actor and request id.
- Modules: a module is a `ModuleServiceProvider` (key, label, permissions, menu, guideSections, routes, schedule)
  collected by `ModuleRegistry`; routes behind `module:<key>`; check with `ModuleManager::isEnabled()`, switch with
  `enable/disable/sync`; never raw `Feature::active`. Plans: `PlanLimits::limit()/allows()/assertAllows()` with
  `PlanLimitKey`.
- Presets: `PresetLoader::load()`, `PresetApplier::check()/apply()`; `spmb:preset:apply`, `spmb:school:create
  --preset=`. R8 adds client presets and fills `document_types`, `lists`, `templates`.
- Schema: `App\Support\Database\EnumCheck`, `AppendOnly`, `App\Support\Casts\Translations`; the `maintenance`
  connection; `docs/data-dictionary.md`; `.claude/skills/spmb-module` describes the module recipe.
- Open points for later stages: `docs/progress.md` (Next steps, "From R2").


R6 result (PR #102, `igi/optimistic-darwin-avek2a`, D-211…D-214) — APIs for R7 (forms), R8 and later stages:
- Reference data (read-only, `reference` connection): `App\Modules\Referensi\Models\{Region, ReferenceSchool,
  ReferenceVersion}`; writes throw `ReferenceIsReadOnly`; only `php artisan referensi:import [--force]
  [--only=wilayah|sekolah-sd-mi]` writes, through `reference_owner`. Search text: `Support\SearchName::of()`.
- Public JSON lookups for forms (school hosts, no account, send `Accept: application/json`, show your own text for
  404/429): `GET /sekolah-asal/cari?q=` (`referensi.sekolah-asal.cari`; national + the school's local list),
  `GET /wilayah/daftar?induk=` and `GET /wilayah/cari?q=&tingkat=`. Server side: `Search\OriginSchoolSearch`,
  `RegionDirectory`, `RegionSearch`, `ReferenceSchoolSearch` (reference rows only).
- A school's own origin schools: tenant `origin_schools_local` (`Models\OriginSchoolLocal`, audited), staff page
  `/admin/referensi/sekolah` behind `can:referensi.kelola` (R5's roles grant it). Applicant rows should keep
  `origin_school_reference_id` or a local id plus the typed name (data dictionary).
- Audit: `AuditActor::guest()` / `AuditActorType::Guest` for requests without a user; `AuditActor::key()` labels an
  actor (used by `pdf_archive.created_by`); `AuditEvent::Imported` for bulk loads.
- Platform page `/referensi` (central hosts) is behind `auth:platform` (R5 replaced R6's stand-in).
- Tooling: module `Data` classes and `Enums` are in `composer types`; `composer test:slow` (group `slow`, own CI step).

R5 result (PR #104, `igi/magical-mayer-dumeod`, D-206…D-210) — for R7 onwards:
- Guards: `web` (staff, `User`, tenant) and `platform` (`Central\Models\PlatformUser`, central); `Auth\AuthContext`
  picks guard, password broker and passkey relying party per host (Octane-safe). `Auth\Accounts::current()` gives the
  signed-in account of the host; `Accounts::isSupport($user)` marks a support user. Fortify and passkey package
  routes are off; the pages are ours (`app/Auth/routes.php`: `/masuk`, two-step, passkey, forgot/reset, forced
  password change).
- A staff page: `Route::middleware(['auth:web', 'lang:<Page>'])` plus `can:<permission>`; the `web` group already runs
  `account.active`, `account.password` and `account.two-factor`. A platform page: `auth:platform` on each central
  host, named for the first central host only (`route:cache` rejects a name used twice; `tests/Feature/Routing/
  RouteNamesTest.php`).
- Roles: `Auth\Roles\SchoolRoles` (catalogue of D-130), `SchoolRole` enum, `RoleSynchronizer` / `spmb:roles:sync`
  (run after a module adds permissions). Check permissions only, never role names; a module's permissions grant
  nothing while it is switched off. `security.two_factor_required_roles` (default Super Admin) via `TwoFactorRoles`.
- Tests: `tests/Support/StaffAccounts` (staff with roles; only Super Admin gets two-step), `SignInSession`,
  `SupportFixtures`, `AuthProbeRoutes`; browser specs in `tests/Browser/specs` with fixtures in
  `tests/Browser/Fixtures` (`composer test:browser`, CI job `browser`). `TestCase` calls `withoutVite()`: CI runs the
  PHP suite without a build.
- Support access (D-209): `Central\Support\SupportAccess` (grant, plan check, roles), signed hand-over, support
  sessions with a "Mode bantuan" banner; audit actor `AuditActor::platformUser(..., supportSessionId)`.
- Pages: Pengguna (`/pengguna`, Keamanan and Akses dukungan), Profil (core module `app/Modules/Profil`, routes in
  `app/Auth/routes.php` so both hosts get them), Platform Admin accounts (`app/Central/Admins`, `/admin-platform`),
  platform home `/` (the central `GET /` 500 of S2 is gone). A platform page adds its item to
  `App\Central\PlatformMenu`; a school page adds a `MenuItem` in its module provider.
- Settings wiring: branding, languages, time zone and modules come from the settings store and `ModuleManager`;
  `App\Pdf\Contracts\EngineSettings` is `SchoolEngineSettings` (`pdf.engine.<document>`, `pdf.fallback`,
  `plan.pdf_engines`, `platform.pdf.gotenberg_url`); `AssignRequestId` sets `X-Request-Id`.
- Open: sessions of a deactivated account or after a new temporary password end on the next request only (no
  session sweep); `pengguna.delete` is unused (no hard delete); the Pengguna POST routes have no throttle (Admin
  Platform's have 20/min); `AccountActions`/`TempPassword` exist in Pengguna and AdminPlatform (one shared component
  later); AdminPlatform, Profil and ReferensiPlatform text is Indonesian only; guide pages for Pengguna, Keamanan and
  Profil (R20).

S2 result (PR #103, `igi/dazzling-albattani-uebmia`, D-215…D-218) — for R7/R8 and the server stages:
- Stack: `deploy/compose.yaml` (+ `compose.ops.yaml`), app image `:<sha12>` and SSR image `:ssr-<sha12>`
  (Dockerfile target `ssr`); server CLI `deploy/server/spmb` and `check-app`; template `deploy/app.env.example`;
  operator guide `docs/deployment.md`; server facts `docs/servers.md`; skill `spmb-deploy`.
- A new env key goes into `deploy/app.env.example` (generated secrets as `KEY=CHANGE_ME`) and, if a container needs
  it explicitly, into compose. A new service needs the hardening anchors and changes in `tests/deploy/stack.sh` and
  `tests/deploy/run.sh`. CI proves every change with `spmb check` against the CI images.
- `GET /kesehatan` (central, server-only) reports central, reference, valkey, valkey_cache, storage, ssr and
  gotenberg; extend it in `app/Http/Controllers/Health/KesehatanController.php` when a stage adds a required service.
- For the R7 prompt (D-216): install Horizon (the `horizon` container runs `queue:work` until then), add the
  `sentry/sentry-laravel` SDK with D-198's scrubbing and `POST /errors`. (The central `GET /` 500 is fixed by R5's
  platform home page.)
- Waiting on the owner: S1 pre-flight, then `docs/deployment.md` §4 (first staging deploy with demo schools and the
  reference data (`spmb reference`) behind Access). Open before go-live: separate migration-owner and runtime database roles (D-217); pgBackRest WAL to R2 in
  stage S4.
