# Progress

Shared working memory across sessions and Claude accounts. **Read first, update
last** (see `.claude/skills/spmb-session`). Keep it short: current state only —
history lives in git, `CHANGELOG.md` and `decisions.md`. No secrets, emails or
personal data.

## Current phase

**Rewrite (D-164…D-179)** — one multi-school application on Laravel 13, FrankenPHP/Octane, PostgreSQL 18 (central,
reference, one database per school), Valkey, React 19 + Inertia 3. Plan and stage table: `docs/rewrite-plan.md`.
No deadline: nothing goes live until the whole system is finished and tested (D-164).

- **Stage R0 (plan, decisions, cloud setup) done** (merged).
- **Stage R1 (foundation) done** and merged (PR #88): Laravel 13.48 + PHP 8.5 skeleton in place of the older
  code; Octane/FrankenPHP; central/reference/tenant PostgreSQL; Valkey; spatie multitenancy with `IdentifySchool`,
  switch tasks and template provisioning (`spmb:install --demo`, `spmb:school:create`, `spmb:school:migrate`);
  Pest parallel on template databases + isolation suite (47 tests); Larastan max, Pint, Rector; CI with image build,
  Trivy and GHCR publish; Renovate; Dockerfile + `compose.dev.yaml`; Laravel-only cloud setup with pnpm (D-175…D-179).
- **Stage R18 (Tanya Asisten) done** on PR #129 (D-278…D-282): widget in three languages on public and applicant pages
  (quick choices, Tanya Jawab search, AI last, then WhatsApp), limits per visitor and plan that count AI answers only,
  staff pages with sortable choices and the question log, and the Platform Admin page Koneksi AI with failover.
- **Stage R17 (announcements, results, scores for parents) done** and merged (PR #128; D-273…D-276): announcements with approval
  and a publish time, the public page in three languages, selection results decided by staff and shown on Cek Status
  through a visible announcement, outcomes as data of the school, and "Umumkan nilai" with a school option that shows
  scores to parents (default off).
- **Stage R15b (scores) done** and merged (PR #127; D-270…D-272): score components, entry per session, approval with
  "Buka lagi", totals by a formula strategy, version history and guides.
- **Stage R15a (attendance) done** and merged (PR #126; D-268, D-269): Kehadiran Tes and the session page with scanner,
  search, roster and photo; attendance sheet PDF; "Catat Hadir" on `/kartu/{token}`; Tes guides.
- **Stage R12 (Kartu + applicant access) done** on PR #112 (D-245…D-249), run in parallel with R13: Cek Status
  sign-in (registration number + date of birth, Turnstile, throttled) and the private link `/tautan/{token}` (rotated
  on request) open an applicant session for one registration that expires; status page with progress, missing
  documents (upload through `UploadService`), schedule, announcements and card; corrections while the school allows
  them (audited as guest); card PDF on every engine through R4's renderer; `/kartu/{token}` check page with a QR code
  that carries only a random token; staff print and new card; settings page "Kartu dan halaman status"; leak and
  isolation tests; Playwright `cek-status*` specs on `umum` and `demo`.
- **Stage R9 (central panel II) done** on PR #111, which replaces #109 (D-230…D-234): plans with every limit, one
  subscription per school with its history, daily lifecycle with the open-wave hold, subscription gate on school hosts
  (`SchoolAccess`), payment proofs and confirm/reject, invoice and receipt numbers and PDFs, reminders by email and
  WhatsApp (fake driver), trial at provisioning, billing overview on the Platform Admin home; a confirmed payment ends
  the trial; success messages after central actions that run code for a school are kept (`PrefixCacheTask` gives the
  request its session back).
- **Stage R16 (Situs admin, Riwayat, Statistik, Analitik admin, Panduan) done** on PR #114 (D-261…D-265), run in
  parallel with R14: website pages for staff (home, page texts, questions, news, popup with dates and preview, footer
  and menu) on new `site.*` settings that the public pages now use; read-only Riwayat of changes and of registrations;
  Statistik with protected small counts and CSV; visitor page with ranges; staff guides per role with search; browser
  specs on `umum` and `demo`. Next: R15 per `docs/next-session.md`.
- **Stage R13 (staff registrations + Berkas) done** on PR #113 (D-250…D-255), run in parallel with R12: Data
  Pendaftar list with filters, phone cards and the quiet duplicate badge, XLSX/CSV export without D-126 data (audited
  `exported` event), dashboard summary, registration detail with changes by reason (data, class/wave, cancel,
  restore, delete), backup form for staff (channel `admin`, D-047: no wave quota or online switch blocks staff; optional uploads),
  owner round 7 (D-255: class quotas, staff pass full waves and classes with a warning, NIK/NISN/KK in full, the plan
  limit leaves cancelled registrations out), Periksa
  Berkas (checks, paper receipts, replacements, receipt PDF), Playwright specs `petugas`/`petugas-tambah` on two
  presets.

- **Stage R14 (Tes I: scheduling) done** on PR #115 (D-256…D-260), run in parallel with R16: rooms, calendar with
  holidays, sessions and "Buat Banyak Sesi", automatic scheduling as a queued job per school, Peserta Tes, one
  applicant's seat with reasons, Riwayat Jadwal, Pengaturan Tes, the seat on the status page and the card. Next: R15
  (attendance and scores).
- **Stage R10 (public website + visit counting) done** on PR #110 (D-235…D-239), run in parallel with R9 and R11:
  site chrome, home, requirements, schedule, Q&A and guide pages in three languages, full SEO with sitemap, robots
  and a generated share image, visit counting without personal data (Valkey buffer, five-minute flush), Lighthouse
  mobile 95–99 on every public page, Playwright specs on two presets. Next: R12 ∥ R13.
- **Stage R11 (public registration form + Berkas upload service) done** on PR #108 (D-240…D-244), run in parallel
  with R9 and R10: applicant schema with encrypted NIK/NISN/KK and blind indexes, `/daftar` in three languages
  (class choice, steps from the published form, drafts with autosave), uploads with private storage and the plan's
  storage limit, race-safe numbers, quiet duplicate flag, closing rules, Turnstile, one-time finish page with a
  private access link. Next: R12 ∥ R13.
- **Stage R8 (Pengaturan + presets) done** on PR #105 (D-224…D-228): school settings pages (identity, look,
  languages and time zone, academic years, classes and statements, waves, number pattern, document types, form
  builder, flows, technical settings, PDF engines, feature switches), setup checklist on the dashboard, presets
  `umum`/`demo` and the client preset built from `clients/` with a reproduction test. Next: R9 ∥ R10.
- **Stage R7 (central panel I) done** and merged (PR #106, D-219…D-223): Sekolah pages and provisioning engine, Domain page
  with Cloudflare automation and checks, Kondisi server, Horizon, Sentry with scrubbing and `POST /errors`, platform
  settings page, portal front page and Platform Admin home.
- **Stage R3 (frontend foundation) done** and merged (PR #99, D-188…D-192); R4 (PR #101), R2 (PR #100), R6 (PR #102) and S2 (PR #103) merged.
- The previous system (overhaul stages 0–15) stays only on the read-only `react` branch as a reference for reuse; it
  is never merged into `main` and gets no tag. The owner deletes it after R20 (`docs/rewrite-plan.md` §8). The
  cancelled payments, equipment and reports come back as R21–R23.
- Old production server `spmb-prod` is not touched until the first school moves to the new system (D-166, stage S6).

- **Stage R4 (PDF service) done** on PR #101 (D-193…D-197): `App\Pdf` renderer with Gotenberg, mPDF and browser
  (pdfmake) engines, resolver and fallback (config stub until R2's settings), `pdf_archive` with SHA-256, pdftotext
  harness; Gotenberg in `compose.dev.yaml` and CI.

- **Stage R2 (platform core backend) done** on PR #100 (D-183…D-187): settings store (`SettingsCatalogue`,
  `SchoolSettings`, `PlatformSettings`, env > stored > default, encrypted secrets), append-only audit logs per school
  and central with the actor carried into jobs, modules as providers with Pennant per school and plan limits,
  presets (`umum`, `demo`, `spmb:preset:apply`), PostgreSQL conventions (UTF-8, `EnumCheck`, `AppendOnly`,
  translations cast, `maintenance` connection), data dictionary rewritten, `spmb-module` skill for Laravel 13.

- **Stage S2 (staging stack) done** on PR #103 (D-215…D-218): production compose (read-only containers, two
  Valkeys, SSR image, Gotenberg), `spmb` server CLI and `check-app`, `app.env` template, `GET /kesehatan`, CI stack
  test (`spmb check` green against the CI images), `docs/deployment.md`, `docs/servers.md`. The first staging deploy
  waits for S1's pre-flight and the owner's runbook steps (`docs/deployment.md` §4).
- **Stage R6 (Referensi) done** on PR #102 (D-211…D-214): reference database (regions, SD/MI) read-only for the app,
  `referensi:import` (91,599 regions and 177,421 schools match the manifests, about 14 s), trigram search and public
  lookups, the school's own origin schools (`origin_schools_local`, staff page), Platform Admin reference page,
  guest audit actor, `pdf_archive.created_by` convention.

- **Stage R5 (auth and accounts) done** on PR #104 (D-206…D-210): Fortify sign-in with email or username,
  two-step verification, forced password change, passkeys; guards `web` (staff) and `platform` (Platform Admins)
  per host; D-130 roles per school; Pengguna, Profil and Platform Admin pages; support access with a signed
  hand-over; settings-store wiring of R3's stubs and the PDF engine settings; `X-Request-Id`; Playwright browser
  tests and CI job `browser`.

- **Interview round 5 (2026-12-18)**: SIGRAK's server guide and light rules adapted (D-198…D-200): monitoring in S2,
  Debian image kept, read-only containers, fixed web workers, 200K/150K token limits, chat in Indonesian.
- **Interview round 6 (2026-12-18)**: reuse of the previous system settled (D-203…D-205): every old idea is rebuilt;
  server page moves to Platform Admin; school-specific art lives in presets.

## Active work

One row per open branch. Do not work on a branch claimed here by another session; create your own from `main`.

| Branch | Session label | Task | Status |
| --- | --- | --- | --- |
| `pw/elegant-cannon-k6m9h5` | session R18 | Rewrite R18: Tanya Asisten and Koneksi AI (D-278…D-282) | PR #129 open |
| `pw/amazing-goldberg-427bt6` | session R17 | Rewrite R17: announcements, results, publishing scores (D-273…D-276) | merged (PR #128) |
| `pw/confident-maxwell-fl5mup` | session R15b | Rewrite R15b: test scores (components, entry, approval), D-270…D-272 | merged (PR #127) |
| `pw/sleepy-fermi-os1skm` | session R15a | Rewrite R15a: attendance (Kehadiran Tes), D-268 and D-269; scores follow in R15b | merged (PR #126) |
| `pw/sleepy-ride-zk2ytd` | session R15 | R15 claimed, code read, split into R15a (attendance) and R15b (scores); docs only, no application code | merged (PR #125) |
| `igi/sleepy-euler-z13896` | session R16 | Rewrite R16: Situs admin, Riwayat, Statistik, Analitik admin, Panduan (D-261…D-265), parallel with R14 | merged (PR #114) |
| `igi/inspiring-lamport-rfkfjj` | session R14 | Rewrite R14: Tes I scheduling (D-256…D-260), parallel with R16 | merged (#115) |
| `igi/friendly-brahmagupta-6b535o` | session R13 | Rewrite R13: staff registrations + Berkas (D-250…D-255), parallel with R12 | merged (PR #113) |
| `igi/kind-franklin-jpplut` | session R12 | Rewrite R12: Kartu + applicant access (D-245…D-249), parallel with R13 | merged (PR #112) |
| `igi/brave-tesla-ojp5os` | session R9b | Rewrite R9 finished: flash fix, trial ends on payment, merge with R10 | merged (PR #111) |
| `igi/vigilant-gauss-ij6dlk` | session R9 | Rewrite R9: central panel II (Paket, Langganan, subscription payments, reminders) | replaced by `igi/brave-tesla-ojp5os` (PR #111); close #109 unmerged |
| `igi/relaxed-albattani-7ktxi5` | session R10 | Rewrite R10: Situs public pages + Analitik counting (parallel with R9, R11) | merged (PR #110) |
| `igi/affectionate-darwin-pp38xw` | session R11 | Rewrite R11: Pendaftaran public form + Berkas upload service (D-240…D-244), parallel with R9 and R10 | merged (PR #108) |
| `igi/epic-gates-d42tsx` | session R7 | Rewrite R7: central panel I (Sekolah, provisioning, Domain, Kondisi server, platform settings, landing, Horizon, Sentry) | merged (PR #106) |
| `igi/zen-cerf-ens5hk` | session R8 | Rewrite R8: Pengaturan + presets (settings pages, setup checklist, presets `umum`/`demo`/client) | merged (PR #105) |
| `igi/magical-mayer-dumeod` | session R5 | Rewrite R5: auth and accounts (Fortify, passkeys, roles, Pengguna, Profil, platform guard, support access); R7 ∥ R8 prompts | merged (PR #104) |
| `igi/serene-bohr-nj22lt` | session housekeeping-1 | Detailed R2 coordinator prompt, progress tidy-up | merged (PR #98) |
| `igi/optimistic-darwin-avek2a` | session R6 | Rewrite R6: Referensi (reference DB import, search, local origin schools, pages) | merged (PR #102) |
| `claude/r2-platform-core` | session R2 | Rewrite R2: settings, audit, modules, plans, presets, schema conventions; R5 ∥ R6 ∥ S2 prompts | merged (PR #100) |
| `claude/r3-frontend-foundation` | session rewrite-r3 | Stage R3 frontend foundation | merged (PR #99) |
| `claude/r4-pdf-service` | session R4 | Rewrite R4: PDF service (PdfRenderer, three engines, fallback, `pdf_archive`) | merged (PR #101) |
| `igi/dazzling-albattani-uebmia` | session S2 | Server stage S2: staging stack (Dockerfile, compose, `spmb` CLI, `app.env`, check-app, monitoring) | merged (PR #103) |
| `react` | previous system | read-only reference for reuse (§8 of the plan) | frozen; deleted by the owner after R20 |
| older session branches | — | already merged or superseded | may be deleted by the owner |

## Next steps

1. Owner: add the repository secret `RENOVATE_TOKEN` if it is not there yet (fine-grained PAT of `arumiforge`,
   `arumiforge/spmb` only, Contents + Pull requests + Workflows read/write).
2. R1–R17 and S2 are merged; R18 is PR #129. Owner: merge it, and try one scan with a real phone (see below).
3. Then R19 (Pesan) and R20 (Daftar Ulang + Wawancara) with the prompts in `docs/next-session.md`; S1 and the first staging deploy whenever the owner
   can run the server commands; then on through
   `docs/rewrite-plan.md` §13.

- From R2 (open points, D-184…D-187; the `PlatformUser` actor, `EngineSettings` binding, `X-Request-Id` and guest
  actor are done in R5/R6): rename `ContohIntiModule`'s key
  when the real `riwayat` module arrives; an `envOnly` flag on `SettingDefinition` if more env-only keys appear;
  mass/raw queries are not audited (review checklist); raw `Feature::active` skips the plan cap (use `ModuleManager`);
  presets: no default on `school:create`, no secrets, `fake` driver only for demo; data dictionary open points 4–12
  (`docs/data-dictionary.md`) go to their stages.
- From R4 (open points, D-195/D-196): add `resources/js/pdf/browser.js` to the Vite inputs and give
  `PDF_BROWSER_ENTRY` its default (frontend); (the `EngineSettings` binding is done in R5); the browser page route
  sends `no-store` and `X-Robots-Tag: noindex`; `pdf_archive.created_by` convention in R6; cleanup of archive files
  left by a rolled-back outer transaction and an archive retention setting later; browser payload (fonts as URLs)
  and bundle size (lazy load). New CSS in `resources/pdf/base.css` must be mirrored in `resources/js/pdf/render.js`.
- From S2 (open points, D-215…D-218):
  - Owner: run S1 (pre-flight), then the first staging deploy from `docs/deployment.md` §4. That covers the GHCR
    read-only token, deploy key, PORTS line, `spmb init/deploy/demo/check`, tunnel hostnames behind Access and
    `check-app` in `check.sh`. Monitoring registrations follow §7.
  - Before a school goes live: an owner role for migrations next to the runtime role (append-only `REVOKE`s do not
    bind the table owner `spmb_app`), a read-only role for the reference database, keeping `DB_ROOT_PASSWORD` out of
    the app containers, and the procedure for changing `DB_PASSWORD` (`ALTER ROLE`). Stage S4: pgBackRest
    WAL to R2 (D-165).
- From R6 (open points, D-211…D-214; `referensi.kelola` in the roles and `auth:platform` on `/referensi` are done
  in R5): a ModuleRegistry hook for central-host module routes could replace the provider's `booting` callback; the lookups'
  404/429 JSON bodies are Laravel's English ones, so forms show their own text (old text: "Terlalu banyak pencarian.
  Tunggu sebentar lalu coba lagi."); `SekolahWilayah.tsx` calls `/wilayah/daftar` by fixed URL and the Referensi pages
  use local prop interfaces: switch to Wayfinder and the generated types; the database role test
  (`ReferenceReadOnlyTest`) skips where the user cannot create roles (cloud session) and runs in CI; with
  `SESSION_DRIVER=array` validation errors do not survive a redirect after a school switch in tests, so refusals are
  tested over JSON 422; ReferensiPlatform text is Indonesian only (Platform Admin screen).
- From R5 (open points, D-206…D-210): sessions of a deactivated account or after a new temporary password end on
  the next request only (no session sweep); `pengguna.delete` is unused (no hard delete); the Pengguna POST routes
  have no throttle (Admin Platform's have 20/min); `AccountActions`/`TempPassword` are duplicated in Pengguna and
  AdminPlatform (one shared component later); AdminPlatform, Profil and ReferensiPlatform text is Indonesian only;
  guide pages for Pengguna, Keamanan and Profil (R20); the browser tests run on PHP's built-in server, not Octane.
- From R7 (open points, D-219…D-223): a provisioning run stuck in `running` (worker killed) cannot be retried (no
  timeout); Horizon's job timeout (80 s) is below the queue's `retry_after` (90 s), so long provisioning steps need
  their own queue connection; with several central hosts `/horizon` works only on the first, so its menu link 404s on
  the others; the fake Cloudflare client keeps no state between requests (the browser test cannot see a fully green
  checklist); the browser server uses the `sync` queue, so the log's polling is not exercised in the browser;
  `platform.identity.logo` needs an upload field and bank accounts/AI connections are edited as JSON; Sentry cannot
  detect free-text names inside exception messages; the trial lives on the subscription since R9 and the preset is
  not stored on `schools`; suspended/archived schools are gated since R9; the front page shows no contact details until
  `platform.identity.*` is filled in; Sekolah, Domain and platform pages are Indonesian only (Platform Admin screens).
- From R8 (open points, D-224…D-228): `school.branding.art_accent` has one choice (`hijau`) until more art exists; no
  Pengaturan overview page (the crumb is not a link); PDF fallback engines outside the plan are dropped without a
  message; reorder writes `sort_order` directly
  (audited); a class cannot be deleted while statements point at it; the number-pattern change warning shows only
  once registrations exist (R11); the public download of example files belongs to R11; `PresetResult->sections`
  keeps empty lists; worker worktrees can share hard-linked `vendor/` files with the main checkout, so
  `composer install` in one can break another (run it in each worktree after merging).
- From R9 (open points, D-230…D-234): R12 must name the applicant status-check routes `cek-status*` so they stay open in
  read_only (D-232); archiving a billing PDF happens after the central transaction, so a rollback around it can leave
  a harmless orphan row in the school's PDF archive; a status-change reminder goes out when the status changes (the
  00:15 tick), not at 07:05, and a status change on a day that already had a reminder is not announced; the
  not-ready `fonnte` driver logs a warning per reminder; `platform.mail.*` settings are not applied to the mailer
  yet; tests that need after-commit events set up a central-aware `DatabaseTransactionsManager` by hand (a shared
  `TestCase` helper would be cleaner); staff billing screens are Indonesian only; the `academic_year` period runs
  twelve months like `yearly`.
- From R13 (open points, D-250…D-255; round 7 decided the quota, plan-limit, read-only and masking points): backup-form
  uploads are stored inside the registration transaction, so large images lengthen its locks, and one request carries
  several files (check `post_max_size` and `upload_max_filesize` on the servers); the backup form has no staff-only fields (they are on the detail page); the DataTable kit
  cuts long search placeholders on narrow screens.
- From R14 (open points, D-256…D-260): the
  `kosong-riwayat-jadwal` picture has a prompt in `ai/prompts` but is not made, the page uses an icon; the mark "taken by
  automatic scheduling" on the list without a schedule reads all candidates of the year in one query, which grows with
  the school; a page number past the end of Peserta Tes shows the empty text; `composer test:affected` stops at Composer's
  300 s limit when everything is affected (set `COMPOSER_PROCESS_TIMEOUT=0`); dark mode was not looked at.
- From R18 (open points, D-278…D-282): no real AI service was called, so test one real connection on staging after the
  owner adds a key at Koneksi AI; the header menu reloads the page, so an open chat is lost there; the Tanya Jawab form
  cannot be prefilled from the question log (copy button and new tab instead); the last quick choice cannot be deleted
  (an empty list means the built-in one); a base address written as an IPv6 literal is refused.
- From R17 (open points, D-273…D-276): a school that saved its own website menu before this stage does not see
  "Pengumuman" there until it ticks it at Menu dan kaki halaman; nothing is sent when a result becomes visible (R19 can
  add an event for WhatsApp); only Admin Sekolah may open the announcement and result pages, so Panitia gets
  `pengumuman.kelola` only if the owner wants that; the groups Tes and Pengumuman stand below Pengaturan in the side menu; the English and Arabic texts should be read by a reader of those
  languages.
- From R15b (open points, D-270…D-272): a new academic year starts without score components, so somebody with
  `nilai.atur` sets them again; leaving the score sheet with unsaved values asks through the browser's own dialog, not
  the shared one.
- From R15a (open points, D-268, D-269): the camera scanner was tested without a real camera, so scan one card with a
  phone before the first test day; a child who turns up before their scheduled date needs someone with `tes.atur`; the
  photo code in `Tes\Attendance\CardPhoto` and `Kartu\Cards\CardDocument` could share one class; the buttons of the
  shared dialogs are about 36 px high.
- From R11 (open points, D-240…D-244; class quotas and the plan limit decided by D-255):
  `BLIND_INDEX_KEY` must be set on every server before the first applicant and never changed (`docs/deployment.md`);
  public tenant routes
  take ids as strings because `SubstituteBindings` runs before the `school` middleware (a middleware priority entry
  in `bootstrap/app.php` would fix it for every module); a controller must not take `DraftSession` or anything
  holding the session in its constructor (the `school` middleware replaces the session store); the finish page
  adds its own `noindex` while `app.blade.php` still writes `index, follow` for every public page (R10 owns the
  head; a per-route noindex flag would be cleaner); the Pengaturan `ContohDokumenController` docblock still says the
  public example download is not built (it is `berkas.contoh`); an invalid stored number pattern falls back to `PMB-{YEAR}-{0000}`; Cek Status, `/tautan/{token}` and the
  card are R12 (`AccessLink` builds the link until `pendaftaran.tautan` exists); a single browser spec runs with
  `pnpm run test:browser --trace off <file>` (no `--`).
- From R12 (open points, D-245…D-249; read_only keeps `cek-status*` corrections and uploads open, D-255):
  `SitePages::localizedPaths` calls `route($name, [])` and fails for public routes with parameters (the card check page
  sends no SEO block); promoting a file does not clear the reviewer note; `UploadService` accepts only document types shown in the form (`in_form`); the corrections PUT validates the
  whole form; no `status_checked` audit event; `central_audit_logs` CHECK has no card events (cards are tenant only);
  the settings page lives in the Kartu module, so `status_page.*` cannot be changed while `kartu` is off.
- From R10 (open points, D-235…D-239): the icon chunk is about 260 KB (212 icons, `scripts/icons.mjs`); hydrating
  inside `startTransition` in `app.tsx` and not sending the `App` translations (~7 KB) on public pages would help
  further; fallback font metrics; check compression and cache headers in production; the shadcn sheet close button
  is 16 px; hero photos have no stored size; no setting yet for quota visibility; `Publik.home.*`
  lang keys may be unused; the demo school has no popup or ticker (covered by Vitest and specs only). The finish
  page's own `noindex` in `Selesai.tsx` is now redundant (PageSeo gives `noindex, nofollow` to unlisted pages).
- From R16 (open points, D-261…D-265): the dashboard card of D-106 is not built; rows of `analytics_daily_breakdowns`
  have no retention period; applicant names in Riwayat show to everyone with `audit.view`; Riwayat repeats some
  formatting that is private to the staff detail page (R13/R14 code).
- Dependencies (D-202, D-266, D-267): Renovate runs daily at 03:17 WIB (normal updates on Mondays, security fixes any day;
  Dependency Dashboard issue) and `Security audit` checks `main` daily at 04:07 WIB; a scheduled session on Mondays at
  05:37 WIB tells the owner what is new and which PRs are ready, and may prepare one adjustment PR (D-267).
- Watch (D-201, D-267): PostgreSQL is the only held dependency. When 19.2 is out, remove its rule in `renovate.json`
  and plan the data move of every database.

## Blockers / waiting on

- **Owner action**: the repository secret `RENOVATE_TOKEN` (D-179); until then the Renovate workflow skips with a
  notice. GHCR is used by CI with the built-in token; each server needs a read-only pull token (`read:packages`), made
  by the owner and typed only on the server (`docs/deployment.md` §4).
- **Domains**: `portalspmb.com` must be in the Cloudflare account before S3; the staging hostnames are one level deep
  (`staging-<school>.portalspmb.com`, D-166).
- **Staging server**: details unknown until the S1 pre-flight; production is `sigrak-1` (D-172).
- **Cloud environment**: the environment's setup field only needs the bootstrap line (`docs/cloud-environment.md`);
  the script is Laravel-only since R1 and runs green twice in a row. The session proxy blocks GitHub zip downloads
  (handled by `scripts/composer-seed-github.php`, D-177), PECL and codeload; Docker in a session needs `dockerd`
  started by hand and Docker Hub may rate-limit.
- **WhatsApp (D-157)**: Fonnte account, device and token of the school are still unknown; entered per school in the
  new panel later (R19). No session calls the real Fonnte API.
- **Legal (D-164)**: UU PDP documents are handled by the owner with a lawyer outside the repository.
- Codex art: `ai/` is in `main` since R1 (copied from `react`); new briefs go there. PR #83 (art into `react`) is the
  owner's to merge or close.

## Session log (newest first, keep the last 10)

- 2026-12-26 · session R18 · `pw/elegant-cannon-k6m9h5` — rewrite stage R18: AI gateway, matcher, masking, limits,
  widget in three languages, staff pages, Koneksi AI, guides, browser specs on `umum` and `demo` (D-278…D-282; core and
  one wave a1–a3); PR #129; next: R19 and R20.
- 2026-12-25 · session R17 · `pw/amazing-goldberg-427bt6` — rewrite stage R17: announcements, results and outcomes,
  public pages, results and scores on Cek Status, "Umumkan nilai", guides, browser specs on `umum` and `demo`
  (D-273…D-276; waves 0, a1–a3); also a lock for role synchronisation; PR #128; next: R18.
- 2026-12-25 · session R15b · `pw/confident-maxwell-fl5mup` — rewrite stage R15b: score tables, components, entry,
  approval, totals, guides, privacy tests, browser spec on `umum` and `demo` (D-270…D-272; waves 0, a1–a2); PR #127;
  next: R17 and R18.
- 2026-12-25 · session R15a · `pw/sleepy-fermi-os1skm` — rewrite stage R15a: attendance in `SeatService`, Kehadiran Tes
  pages with scanner and search, attendance sheet PDF, "Catat Hadir" on the card check page, Tes guides, browser spec on
  `umum` and `demo` (D-268, D-269; waves 0, a1–a2); PR #126; next: R15b.
- 2026-12-25 · session R15 · `pw/sleepy-ride-zk2ytd` — read the code for R15 and split it into R15a (attendance) and
  R15b (scores) to keep sessions short (owner); docs only, no application code; PR #125; next: R15a.
- 2026-12-24 · session R16 · `igi/sleepy-euler-z13896` — rewrite stage R16 finished (started 2026-12-19): Situs admin,
  Riwayat, Statistik, visitor page, staff guides, new `site.*` settings on the public pages (D-261…D-265; waves b1–b3,
  c1); PR #114; next: R15.
- 2026-12-24 · session R14 · `igi/inspiring-lamport-rfkfjj` — rewrite stage R14 finished (started 2026-12-19): Tes
  module with rooms, calendar, sessions, generator, automatic scheduling, settings, Peserta Tes, one applicant's seat,
  Riwayat Jadwal, the seat on the status page and card, permission test over every Tes route, browser specs on `umum`
  and `demo` (D-256…D-260); R12/R13 leftovers (card buttons, document status); PR #115; next: R16, then R15.
- 2026-12-19 · session R13 · `igi/friendly-brahmagupta-6b535o` — rewrite stage R13: Data Pendaftar list, export,
  dashboard summary, registration detail with changes by reason, backup form, Periksa Berkas with receipts, browser
  specs on `umum` and `demo` (D-250…D-254; waves 0, a1–a3, b1–b2); PR #113 (merged `main` after #112); interview
  round 7 recorded as D-255 and built (workers q, b); next: R14 ∥ R16.
- 2026-12-19 · session R12 · `igi/kind-franklin-jpplut` — rewrite stage R12: Cek Status sign-in and private link,
  applicant session, status page with uploads and corrections, Kartu module (card PDF on every engine, QR check page,
  staff print), settings, leak and isolation tests, Playwright specs (D-245…D-249; waves a1–a3, b1); PR #112; next:
  per `docs/next-session.md`.
- 2026-12-19 · session R9b · `igi/brave-tesla-ojp5os` — R9 resumed: central session store kept after
  `School::execute()` (flash messages), a confirmed payment ends the trial (D-231 note), browser spec checks the
  toasts and the status again, isolation coverage checked; merged R10 and fixed the R9/R10 wiring clash (`CountVisit`
  now through the HTTP kernel); full suites green; next: per `docs/next-session.md`.
