# Rewrite plan (stage 0, 2026-12-17)

> The plan for rebuilding SPMB as one multi-school application on Laravel 13 (D-164…D-174, interview round 4).
> Order only, no dates (no deadline, D-164). One stage per session (D-138); the coordinator stays under 200K tokens and every
> sub-agent under 150K (D-200). A stage that turns out too big ends at a clean point and hands the rest to the next session.
> The behaviour to rebuild is specified by the decisions in force (`docs/decisions.md`), `docs/data-dictionary.md`
> and the previous code on the read-only `react` branch (§8); this plan says how and in which order.

Contents: 1 Stack and versions · 2 Architecture · 3 Tenancy package choice · 4 Central app · 5 Settings catalogue ·
6 Schema · 7 Modules and build order · 8 Frontend reuse · 9 Testing · 10 Servers and deploy · 11 Updates and CI
gates · 12 Risks · 13 Stage table · 14 Conventions for stage sessions.

## 1. Stack and versions

Checked against Packagist, npm, git tags, Docker Hub and the projects' own sites on 2026-12-17. `stack.env` holds the
runtime versions; `composer.lock` and `pnpm-lock.yaml` hold the rest; Renovate keeps both current (D-173).

| Part | Version (2026-12-17) | Licence | Note |
| --- | --- | --- | --- |
| Laravel framework | 13.48 | MIT | PHP ^8.3 |
| PHP | 8.6 (D-267) | PHP-3.01 | `stack.env` `PHP_VERSION` |
| FrankenPHP / laravel/octane | 1.14.2 / 2.28 | MIT | worker mode; Caddy auto-HTTPS off |
| PostgreSQL | 18.7 (19.0 GA 2026-11-19; move after 19.2) | PostgreSQL | |
| Valkey | 9.2.2 | BSD-3-Clause | Ubuntu 24.04 packages only 7.2; tarball or `valkey/valkey` image |
| laravel/horizon | 5.52 | MIT | |
| Node | 26.15 LTS (LTS since 2026-10-28) | MIT | SSR server, build |
| React / TypeScript | 19.3 / 7.1 (D-267) | MIT / Apache-2.0 | |
| inertia-laravel / @inertiajs/react | 3.8 / 3.11 | MIT | SSR for public pages |
| Vite / Tailwind CSS | 8.4 / 4.3 | MIT | laravel-vite-plugin 3.2 |
| laravel/wayfinder | 0.1.23 (pre-1.0) | MIT | pinned to minor, wrapped |
| spatie/laravel-data / typescript-transformer | 4.23 / 3.3 | MIT | |
| laravel/fortify / spatie/laravel-passkeys / spatie/laravel-permission | 1.45 / 1.8 / 8.6 | MIT | |
| laravel/pennant | 1.28 | MIT | scope = school |
| openspout/openspout | 5.16 | MIT | XLSX |
| prism-php/prism | 0.103 (pre-1.0) | MIT | pinned to minor, wrapped (`AiClient`) |
| spatie/laravel-multitenancy | 4.3 | MIT | §3 |
| mpdf/mpdf | 8.3 | GPL-2.0-only (approved, D-164) | server PDF engine |
| Gotenberg | 9.15 (not 8.x) | MIT | own container |
| pdfmake / html-to-pdfmake | 0.3.16 / 3.0 | MIT | browser PDF engine (D-170) |
| pdfjs-dist | 6.5 | Apache-2.0 | viewing only |
| Pest / Larastan / Pint / Rector | 5.4 / 3.16 / 1.33 / 2.9 | MIT | |
| Oxlint / Prettier / Vitest / Playwright Test | 1.99 / 3.10 / 5.1 / 1.66 (D-210, D-267) | MIT, Apache-2.0 | |
| pgBackRest | 2.60 | MIT | WAL to R2 (D-165) |
| Trivy / Renovate | 0.77 / 45.x | Apache-2.0 / AGPL-3.0 (CI tool only) | D-173 |

## 2. Architecture

### 2.1 Request flow

```text
browser ─► Cloudflare (DNS, TLS, WAF, Access on staging) ─► cloudflared (host) ─► 127.0.0.1:<port>
  ─► app container: FrankenPHP (Caddy, HTTP only) + Octane worker
       1. TrustProxies (Cloudflare) → host = Host header
       2. Tenancy: host in central `domains`?  central host → central app (no school)
                                               school domain → school found → SwitchSchool tasks
                                               unknown → neutral 404 page "Sekolah tidak ditemukan"
       3. Subscription gate (active / grace / read_only / suspended, D-168)
       4. Maintenance gate per school (failed migration, D-165)
       5. Locale (school languages + /en, /ar prefix, D-109) and time zone of the school
       6. Auth guard: `web` (school staff, tenant DB) or `platform` (central admins)
       7. Pennant module gate: route group of a switched-off module → 404 (D-147)
       8. Controller → Inertia response (public pages: SSR via the `ssr` container)
       9. Octane after-request: forget the current school, reset connections, cache prefix, Pennant scope, locale
```

### 2.2 Databases (one PostgreSQL 18 cluster per environment)

| Database | Connection | Holds | Access |
| --- | --- | --- | --- |
| `spmb_central` | `central` (default) | schools, domains, school_databases (host/port/name per school), plans, plan_limits, subscriptions, subscription_invoices, subscription_payments, platform_users (+ 2FA, passkeys), platform roles, support_grants, support_sessions, platform_settings, provisioning_runs, migration_runs, cloudflare_checks, central audit log, central jobs/failed jobs, Pennant (none) | central app only |
| `spmb_reference` | `reference` | regions (wilayah, 38/514/7,285/83,762), schools_reference (SD/MI, 177,422), data versions | read-only role `spmb_ref_ro` for tenants; the import command uses an owner role |
| `spmb_s_<slug>` | `tenant` (switched) | everything of one school (§6.4) | role `spmb_app` |
| `spmb_template` | — | the migrated tenant schema with no school data; `CREATE DATABASE spmb_s_<slug> TEMPLATE spmb_template` | provisioning only |

The application uses one login role per environment (`spmb_app`) that owns tenant databases; `spmb_reference` is
owned by `spmb_ref_owner` and granted `SELECT` only to `spmb_app`. A school's connection details come from
`school_databases` (host, port, database; credentials from env), so a big school can live on another cluster later.

### 2.3 Octane and state

- Octane worker mode, `--max-requests=500` per worker (configurable), workers per container from CPU.
- Every per-school singleton is registered as `scoped` (reset per request) or reset by `ForgetCurrentSchool`;
  a static-state lint test greps for `static $` caches in app code. Octane's `flush` list includes the settings
  repository, permission cache, Pennant manager, translator, Inertia shared props.
- Long-running code (queue workers, scheduler) goes through the same `SwitchSchool`/`ForgetCurrentSchool` tasks.
- Isolation tests (§9.3) run one Octane-like loop that serves school A then school B in the same worker and checks
  nothing leaks.

### 2.4 Queues, Horizon, scheduler

- Valkey connection `queue`; queues `default`, `messages` (WhatsApp, email), `pdf` (bulk PDFs), `provisioning`,
  `maintenance`. Horizon supervisors per queue with limits; Horizon dashboard on the central host for Platform Admin.
- spatie's `NotTenantAware`/`TenantAware` job contracts: school jobs are tenant-aware by default and carry the school
  id; the job switches school before `handle()` and refuses to run if the school is suspended or archived.
- Horizon tags every job with `school:<slug>`. Failed jobs record the school id.
- Scheduler (one `schedule:work` container): platform jobs (subscription lifecycle, reminders, backups status,
  domain checks) run once; school jobs run per active school through `SchoolScheduler`, which dispatches one queued
  job per school (`pengumuman:terbitkan`, draft clean-up, analytics prune, message queue sweep, WhatsApp sending)
  so one slow school never blocks another.
- Cache, sessions, locks and rate limiters use Valkey with the prefix `spmb:<env>:<school uuid>:` (central uses
  `spmb:<env>:central:`).

### 2.5 Files

- Disk `school` = S3-compatible (R2 in staging and production, F-006) with root `schools/<school uuid>/`; local disk
  with the same layout in development and tests. Public school assets (logo, hero photos) on a separate public
  prefix served through the app with caching headers; personal files (documents, photos, proofs) only through
  authorised controllers or pre-signed URLs valid ≤ 5 minutes.
- Upload rules of D-036/D-043/D-118 stay (MIME sniffing, re-encode images, random names).

### 2.6 SSR

- `ssr` container: Node 26 runs `bootstrap/ssr/ssr.js` (Inertia SSR server). Only public pages request SSR (D-142);
  the app times out after 1.5 s and renders on the client instead. The SSR server is school-agnostic: everything
  comes in the page props.

### 2.7 PDF engines (D-170)

`App\Pdf\PdfRenderer` → `GotenbergDriver` (HTTP to the `gotenberg` container, Chromium), `MpdfDriver` (in-process),
`BrowserDriver` (returns the HTML + a marker; the page renders with pdfmake + html-to-pdfmake). `PdfManager` picks
the engine from the school's setting for the document type, filtered by the plan's allowed engines, and walks the
fallback chain (`pdf.fallback`, default gotenberg → mpdf). Templates: `resources/pdf/<document>.blade.php`, CSS
subset in `resources/pdf/base.css` (block and table layout, no flex/grid, embedded fonts). Server-only contexts
(bulk, email, archived proof) never pick `browser`. Archived proofs are stored with a SHA-256.

## 3. Tenancy package choice

| Need | spatie/laravel-multitenancy 4.3 | stancl/tenancy 3.10 (v4 not stable) |
| --- | --- | --- |
| Database per school on PostgreSQL | `SwitchTenantDatabaseTask`; databases created by the app (we clone a template) | bootstrappers + automatic database creation (we would bypass it for templates) |
| Octane | documented ("Using Laravel Octane") | not clearly documented for v3 |
| Queues | tenant-aware jobs by default | tenant id in the payload |
| Cache prefix | `PrefixCacheTask` | cache tags (needs tag support), prefixing only in v4 |
| Filesystem prefix | none (SPMB writes `PrefixStorageTask`) | path suffix |
| Horizon, scheduler | own code (tags, per-school dispatch) | own code |
| Licence, activity | MIT, Laravel 13 release 2026-11 | MIT, last stable 2026-08; v4 branch WIP |

**Chosen: spatie/laravel-multitenancy** (D-165). It is small and explicit, its tasks map one-to-one to the isolation
list of D-165, and it does not fight the template-database provisioning. SPMB's own tasks: `PrefixStorageTask`,
`ScopePennantTask`, `SetLocaleAndTimezoneTask`, `ForgetPermissionCacheTask`, `TagHorizonTask`. The school model is
`App\Central\Models\School` (extends spatie's `Tenant`); the finder is `DomainSchoolFinder` (host → `domains`).

## 4. Central app (`portalspmb.com`)

Platform Admin pages (guard `platform`, Fortify 2FA required, passkeys allowed; Indonesian UI, technical terms
allowed). No children's data anywhere (D-167).

| Page | What it does |
| --- | --- |
| Landing (public) | What SPMB is, contact, sign-in link; Indonesian; SSR |
| Dasbor | Schools by status, subscriptions ending, unpaid invoices, failed migrations, domain problems, queue health |
| Sekolah | List, detail (identity summary, plan, subscription, domains, database, usage: applicants this year, staff, storage, WhatsApp this month), actions: suspend/restore (respecting open waves, D-168), export, archive |
| Domain | Per school: domains, checklist (bought, in Cloudflare account, DNS to the tunnel, ingress hostname, HTTPS, school found), optional automation with the scoped Cloudflare token, "Periksa sekarang" status check, history |
| Provisioning | New school wizard: name, slug, preset, plan, trial, first domain, Super Admin name + email → run (create DB from template, migrate, preset, invite) with a live step log; retry a failed step |
| Paket | Plans: name, price, period, limits (§5.2), allowed modules, allowed PDF engines; versioned (a change applies at the next period unless forced) |
| Langganan | Per school: plan, dates, status lifecycle, history of changes; manual status change with reason |
| Pembayaran | Proofs uploaded by schools, payments recorded by the Platform Admin, confirm/reject, invoice and receipt PDFs, reminders sent |
| Akses dukungan | Active grants from schools (school, until when, scope), "Masuk" (signed one-time hand-over), session log |
| Migrasi | Per deploy: per-school migration status, failed schools, retry, maintenance flag |
| Pengaturan platform | Platform identity (for invoices), email, WhatsApp of the platform, trial/grace/read-only days, reminder schedule, AI providers (Prism) and global limits, Cloudflare token status (env only), backup status |
| Admin platform | Platform admin accounts (invite, 2FA, deactivate); audit log of the central app |

## 5. Settings catalogue

Scopes: **platform** (`platform_settings` in central, Platform Admin), **plan** (`plan_limits`, per plan),
**school** (`settings` in the school DB, school staff with the named permission). Environment variables win over the
panel for integrations (F-005, shown "Diatur oleh server"). Secrets are encrypted and never sent to the browser
(last 4 characters only). Every school setting change is audited. A setting is added here in the PR that adds it.
The code catalogue is `App\Platform\Settings\SettingsCatalogue` (D-183): only its keys can be stored; environment
variable names are mapped in `config/spmb-settings.php`; rows that are tables or Pennant features are listed in its
`EXCLUDED` constant (marked "table" below) and are not settings.
Defaults below are the "Umum" preset; the "SMP NU Al Ma'ruf" preset differences are in §5.4.

### 5.1 Platform

| Key | Default | Note |
| --- | --- | --- |
| `platform.identity.*` (name, address, email, phone, bank accounts, logo, invoice footer) | Arumi Studios values entered in the panel | invoices, receipts, emails |
| `platform.subscription.trial_days` | 30 | |
| `platform.subscription.grace_days` | 14 | after the end date |
| `platform.subscription.read_only_days` | 30 | then suspended |
| `platform.subscription.archive_after_days` | 180 | suspended → archived |
| `platform.subscription.reminder_days` | [30, 14, 7, 3, 1] | before the end date, email + WhatsApp |
| `platform.subscription.hold_during_open_wave` | true | D-168 |
| `platform.subscription.invoice_due_days` | 14 | days from issue to the invoice's due date (D-233) |
| `platform.subscription.proof_max_kb` | 5120 | largest payment proof a school may upload, image or PDF (D-233) |
| `platform.support.max_grant_days` | 7 | D-167 |
| `platform.support.handover_seconds` | 60 | signed link lifetime |
| `platform.ai.enabled` | false | env `AI_ENABLED=false` wins; the connections are the table `ai_connections` (D-278) |
| `platform.mail.{mailer,scheme,host,port,username,password,from_address,from_name}` | env `MAIL_*` (mailer smtp, port 587) | F-005; password encrypted |
| `platform.whatsapp.{driver,fonnte_token,device}` | none | platform's own Fonnte device for subscription reminders; token encrypted |
| `platform.cloudflare.{token,account_id,tunnel_id}` | env `CLOUDFLARE_*`; token env only | D-166 |
| `platform.storage.{driver,endpoint,region,bucket,access_key_id,secret_access_key}` | env `STORAGE_*` (driver local) | F-006; keys encrypted |
| `platform.turnstile.{site_key,secret_key}` | env `TURNSTILE_*` | F-005 |
| `platform.pdf.gotenberg_url` | env `PDF_GOTENBERG_URL` | |
| `platform.backup.{stanza,bucket}` | env only (`BACKUP_PGBACKREST_STANZA`, `BACKUP_R2_BUCKET`) | status shown only |
| `platform.locale.default_timezone` | `Asia/Jakarta` | new schools |

### 5.2 Plan limits

Rows of `plan_limits` keyed by `App\Platform\Plans\PlanLimitKey` (D-185); a missing row uses the default below;
`App\Platform\Plans\PlanLimits` applies them (modules outside `plan.modules` read as off).

| Key | Default ("Dasar" plan) | Note |
| --- | --- | --- |
| `plan.price`, `plan.period` | set per plan | columns of `plans`; period: monthly, yearly, per academic year |
| `plan.modules` | all modules | Pennant features a school may switch on |
| `plan.applicants_per_year` | null (no limit) | counted per academic year, cancelled ones included |
| `plan.staff_accounts` | null | active staff accounts |
| `plan.whatsapp_per_month` | 2000 | sending pauses with a plain message when reached |
| `plan.storage_mb` | 10240 | uploads refused politely when full |
| `plan.pdf_engines` | [gotenberg, mpdf, browser] | allowed engines |
| `plan.ai_answers_per_day` | 300 | site-wide per school (D-110) |
| `plan.domains` | 1 | custom domains per school |
| `plan.languages` | [id, en, ar] | public languages allowed |
| `plan.support_access` | true | whether support access can be granted |

### 5.3 School

| Key | Default | Permission | From |
| --- | --- | --- | --- |
| `school.identity.*` (name, short name, NPSN, address, region code, phone, WhatsApp, email, map embed, social links, motto, tagline, website, parent organisation name + logo) | empty | `pengaturan.sekolah` | D-054, D-085, D-087 |
| `school.branding.*` (brand colour, logos square/landscape/dark, app icon, share image, favicon, hero photos ≤ 6, art accent) | neutral blue, none | `pengaturan.sekolah` | D-019, D-054, D-084 |
| `school.timezone` | `Asia/Jakarta` (WIB; WITA `Asia/Makassar`, WIT `Asia/Jayapura`) | `pengaturan.sekolah` | D-169 |
| `school.languages` | [id] (en, ar optional, within the plan) | `pengaturan.sekolah` | D-109 |
| `school.modules` (not a setting: Pennant features, `ModuleManager`) | per preset, within the plan | Super Admin (`sistem.modul`) | D-169, D-185 |
| `school.academic_years` (table) | table; one current year | `pengaturan.pendaftaran` | D-145 |
| `school.classes`, `school.class_statements` (table; a class may have a quota per academic year) | one class "Reguler" without a quota, statement `data_benar` | `pengaturan.pendaftaran` | D-115, D-116, D-255 |
| `school.waves` (table) | table | `pengaturan.pendaftaran` | D-121, D-047 |
| `registration.online_open` | true | `pengaturan.pendaftaran` | D-047 |
| `registration.number.strategy` | `pattern` | `pengaturan.pendaftaran` | D-169 layer 4 |
| `registration.number.format` | `PMB-{YEAR}-{0000}` | `pengaturan.pendaftaran` | D-031, D-049, D-117 |
| `registration.number.scope` | per academic year | `pengaturan.pendaftaran` | D-144 |
| `registration.form` (fields: mode required/optional/staff/hidden, order, steps) (table `form_definitions`, versioned, D-228) | standard five steps | `pengaturan.pendaftaran` | D-037, D-107, D-120, D-145, D-228 |
| `registration.flow` (stages registration, documents, test, interview, announcement, re-registration with options; equipment later) (table `flows`, key `applicant`, D-228) | all on except interview; registration and announcement cannot be switched off | `pengaturan.pendaftaran` | D-169 layer 2, D-228 |
| `registration.method_question` | true | `pengaturan.pendaftaran` | D-119 |
| `registration.duplicate_scope` | academic year | — (fixed) | D-045 |
| `registration.applicant_session_minutes` | 30 | `pengaturan.pendaftaran` | D-034 |
| `registration.draft_retention_hours` | 24 (1–168) | `pengaturan.pendaftaran` | D-146, D-241 |
| `staff.list_page_size` | 25 (10–100) | `pengaturan.pendaftaran` | D-250 |
| `staff.receipt_note` | empty (no note) | `pengaturan.pendaftaran` | D-253 |
| `registration.turnstile` | true when keys exist | Super Admin (`sistem.pengaturan`) | F-005 |
| `documents.types` (table) | Pas Foto (upload, card), Surat Keterangan Aktif (upload), KK, Akta (paper) | `pengaturan.pendaftaran` | D-098, D-118 |
| `documents.image_max_edge`, `image_quality`, `image_upload_limit_kb` | 1600, 80, 10240 | Super Admin (`sistem.pengaturan`) | D-036, D-043 |
| `card.available_when` | immediately | `pengaturan.pendaftaran` | D-035 |
| `card.note` (one line printed under the card's details) | empty | `pengaturan.pendaftaran` | D-035, D-248 |
| `status_page.corrections_enabled` (applicants correct contact and address on Cek Status) | true | `pengaturan.pendaftaran` | D-148, D-246 |
| `status_page.uploads_enabled` (applicants upload missing documents on Cek Status) | true | `pengaturan.pendaftaran` | D-148, D-246 |
| `tes.eligible_statuses`, `tes.require_complete_documents`, `tes.schedule_visible`, `tes.instructions` | registered+verified, false, true, empty | `tes.atur` | D-060, D-062 |
| `scores.components` (table) | per academic year (table) | `nilai.atur` | D-123, D-155 |
| `scores.formula.strategy` | `weighted_average` | `nilai.atur` | D-169 layer 4 |
| `selection.strategy` | `manual` (staff decide, scores as advice) | `pengumuman.setujui` | D-123, D-169 |
| `results.outcomes` (table) | diterima, cadangan, tidak_diterima ("Belum diterima"); placed outcomes need a class | `pengumuman.setujui` | D-156 |
| `results.note` | "Simpan halaman ini. Langkah berikutnya bagi yang diterima akan diumumkan oleh panitia." (id/en/ar) | `pengumuman.setujui` | D-124, D-274 |
| `reregistration.allow_done_with_open_installments` | false | `daftar-ulang.setujui` | D-127 |
| `interview.lists` (occupations, education levels, income bands) (table) | Dapodik lists | `pengaturan.pendaftaran` | D-126, D-161 |
| `payments.fees`, `payments.discounts` (tables), `payments.fee.strategy` | none, none, `per_class` | Bendahara (`pembayaran.atur`) | D-128, D-169 |
| `equipment.items`, `equipment.packages` (table) | none | `perlengkapan.atur` | D-129 |
| `messages.driver` (none / fake / fonnte), `messages.fonnte_token` (encrypted), `messages.device`, `messages.webhook_secret`, `messages.batch_size`, `pause_seconds`, `max_attempts` | none, —, —, random (generated when a preset is applied), 20, 3, 5 | Super Admin (`sistem.pengaturan`) | D-157…D-159 |
| `messages.templates` (table) | three starter templates, off | `pesan.atur` | D-158 |
| `mail.sender_name`, `mail.reply_to` | empty = school name, school email | `pengaturan.sekolah` | D-169 |
| `pdf.engine.{card,attendance,proof,receipt,invoice,report}` | gotenberg | Super Admin (`sistem.pengaturan`) | D-170 |
| `pdf.fallback` (server engines only, within `plan.pdf_engines`) | [gotenberg, mpdf] | Super Admin (`sistem.pengaturan`) | D-194 |
| `site.ticker.enabled` (messages: table `site_news_items`), `site.popup.{enabled,title,body,image,link_url}`, `site.footer_links`, `site.qna.enabled` (items: table `site_qna_items`), `site.home_sections` (shape in D-237), `site.seo.{title,description}` | off / defaults | `situs.kelola` | D-103…D-105, D-072, D-235, D-237 |
| `asisten.{widget_enabled,greeting,quick_choices,picture}`; `asisten.ai_enabled` (within plan) | off | `asisten.atur`; AI: `asisten.ai` | D-110 |
| `asisten.visitor_daily_limit` (1–100, AI answers), `asisten.retention_days` (7–730) | 10, 180 | `asisten.atur` | D-279 |
| `site.ticker.interval_seconds` (3–30), `site.popup.{frequency,button_label,starts_at,ends_at}` (frequency once / daily / always), `site.footer_text`, `site.requirements.intro`, `site.schedule.intro`, `site.menu` (pages shown: persyaratan, jadwal, tanya-jawab, panduan) | 5, once, empty, all pages | `situs.kelola` | D-264 |
| `analytics.footer_counter` | true | `situs.kelola` | D-106, D-265 |
| `security.two_factor_required_roles` | [Super Admin] | `sistem.keamanan` | D-022 |
| `support.access.{enabled,until}` | off | `sistem.keamanan` | D-167 |

### 5.4 Presets

`database/presets/<code>/preset.json` (+ assets): settings values, form, flows, modules, document types, lists,
message templates, Q&A starters. Loading adds only what is missing; with `--overwrite` the preset file wins.

| Preset | Differences from "Umum" |
| --- | --- |
| `umum` | the defaults above |
| `smp-nu-al-maruf` | from `clients/smp-nu-al-maruf-kudus/`: identity and branding (green `#005c2f`, logos, LP Ma'arif NU), motto, classes Reguler (code 1) and Tahfidz (code 2, "siap dan bersedia untuk mondok"), number format `{YY}{G}{K}{NNN}`, document kinds of D-118 + example letter, waves 2027/2028 from `setup.json`, Q&A starters, the ten equipment items of D-129, every module on, languages id/en/ar |
| `demo` | `umum` + invented demo data (staging demo schools only, D-076) |

## 6. Schema (PostgreSQL)

### 6.1 Conventions

- Ids `bigserial` (Laravel `id()` on PostgreSQL; audit logs use `generated always as identity`); central `schools.id` is a UUID v7 (used in
  storage prefixes, cache prefixes and job payloads). Foreign keys declared as in the data dictionary.
- `VARCHAR(n)` only where the length is a real rule (codes, NIK 16, NISN 10, NPSN 8); free text is `text` with
  validation in the app. `TINYINT(1)` → `boolean`. `DECIMAL(14,2)` → `numeric(14,2)`; scores `numeric(6,2)`.
  `JSON` → `jsonb`. `MEDIUMTEXT` → `text`.
- Times: `timestamptz` (stored UTC, shown in the school's time zone, D-169). Dates stay `date`. Wave open/close
  times are entered in the school's time zone and stored as instants.
- Status codes: `text` + `CHECK (status IN (…))` generated from PHP backed enums (`App\Enums\…`); changing the list
  is a migration. Native PostgreSQL enums are not used (hard to change). User-editable lists are lookup tables
  (classes, document types, occupations, education levels, income bands, outcomes, equipment items).
- Soft deletes (`deleted_at`) as in the dictionary (S); append-only tables (C) get `REVOKE UPDATE, DELETE, TRUNCATE` for the
  app role where practical.
- Translated text: `<col>_en`, `<col>_ar` stay (D-109), or `jsonb` `{id,en,ar}` for new tables — decided in
  stage 2 and recorded there.
- Search: extensions `pg_trgm` and `unaccent` in every tenant and the reference DB; GIN trigram indexes on
  `students.name_key`, `registrations.registration_number`, reference `schools_reference.name`, `regions.name`.
- Counters: `registration_counters` with `SELECT … FOR UPDATE` (D-031) stays, not PostgreSQL sequences: a
  sequence would lose numbers on rolled-back registrations. Gaps from deleted registrations are intended (D-031).

### 6.2 Encrypted columns and blind indexes

| Column | Stored as | Lookup |
| --- | --- | --- |
| `students.nik`, `students.kk_number`, `guardians.nik` | Laravel `encrypted` cast (AES-256-GCM, `APP_KEY` + key rotation list) | `nik_bidx` / `kk_bidx`: HMAC-SHA256 of the normalised value with a per-school key derived from `BLIND_INDEX_KEY` and the school uuid, first 32 hex chars, indexed; used for duplicate checks (D-032) |
| `students.nisn` | encrypted | `nisn_bidx` (same scheme); lists show a masked value computed on decrypt |
| `interview_guardians.income_amount` | encrypted | none (Statistik decrypts in the app and reports bands only, groups < 3 hidden, D-111/D-152) |
| 2FA secrets, Fonnte token, AI keys, webhook secret | encrypted | — |
| `registrations.access_token_hash`, card tokens | SHA-256 / random token as today (D-034) | exact |

Phone numbers stay plain (sending, search) and are masked in lists and exports that do not need them (F-013).

### 6.3 Central and reference

Central: `schools` (uuid, slug, name, status, preset, group_id null, created_at), `domains` (school_id, host unique,
is_primary, status, checked_at), `school_databases` (school_id, host, port, database, cluster label), `plans`,
`plan_limits`, `subscriptions` (school_id, plan_id, starts_on, ends_on, status, hold_reason), `subscription_events`,
`subscription_invoices`, `subscription_payments` (proof path, amount, method, confirmed_by…), `platform_users`,
`platform_settings`, `support_grants` (school_id, granted_by_school_user_id, until, scope), `support_sessions`,
`provisioning_runs` + `provisioning_steps`, `migration_runs` + `migration_run_schools`, `cloudflare_checks`,
`central_audit_logs`, jobs tables.

Reference: `regions` (code, level, name, parent_code, version) from `ref_wilayah`; `schools_reference` (npsn, name,
level SD/MI, status, village/district/regency/province codes and names, source, version) from `ref_sekolah` and the
bundled list (D-058); `reference_versions`. Imported by `php artisan referensi:import` from
`database/reference/…` files (the gzipped lists from `react`, or a Fondasi sync per F-003). A school's own extra
origin schools (not in the national list) live in the tenant table `origin_schools_local`.

### 6.4 Tenant (per school)

Every table of `docs/data-dictionary.md` sections 1–8 with the type mapping above, plus: `users` (school staff;
Fortify columns, passkeys table), laravel-permission tables, `settings` (key, value jsonb, encrypted flag,
updated_by), `features` (Pennant), `audit_logs`, `form_definitions` (versioned form builder JSON), `flows`,
`origin_schools_local`, `pdf_archive` (document type, subject, engine, sha256, path), `analytics_*`, `asisten_*`,
`site_*`, `notifications*`, `jobs` metadata only (jobs live in Valkey). Columns renamed from the dictionary:
`ref_sekolah` references → `origin_school_npsn` + `origin_school_reference_id` (no cross-database foreign key; the
app checks it), `ref_wilayah` codes stay codes (no FK).

`docs/data-dictionary.md` is rewritten for PostgreSQL in stage 2 (one file, sections central / reference / tenant)
and every later stage updates it in the PR that changes a table.

## 7. Modules and build order

PHP: `app/Modules/<Name>/` with `Providers/<Name>ServiceProvider.php` (routes, menu, permissions, Pennant feature,
scheduled jobs, guide sections), `Http/`, `Models/`, `Data/` (laravel-data DTOs → TypeScript), `Actions/`,
`Policies/`, `Database/Migrations/{tenant,central,reference}/`, `Lang/{id,en,ar}/`, `Guide/<peran>.md`,
`Pages/*.tsx` (Inertia pages resolved by glob), `Tests/`. Core modules cannot be switched off: Pengaturan, Pengguna,
Profil, Panduan, Riwayat, Pendaftaran and Berkas (D-240).

| Order | Module (UI name) | Depends on | Spec |
| --- | --- | --- | --- |
| 1 | Platform core (tenancy, settings, modules, audit, plan limits) | — | D-165, D-167…D-169 |
| 2 | Pengguna, Profil, auth (Fortify, passkeys, roles) | 1 | D-021…D-024, D-080, D-130, D-145 |
| 3 | Central panel: Sekolah, Domain, Provisioning, Paket, Langganan, Pembayaran, Akses dukungan | 1, 2, PDF | D-166…D-168 |
| 4 | PDF (shared service, not a module) | 1 | D-170 |
| 5 | Referensi (reference DB + local origin schools) | 1 | D-057, D-058, D-111, D-152 |
| 6 | Pengaturan (identity, branding, years, classes, waves, numbers, documents, form builder, flows) + presets | 1, 2 | D-115…D-121, D-145, D-169 |
| 7 | Situs public (home, persyaratan, jadwal, tanya jawab, panduan, pengumuman list later) + Analitik counting | 6 | D-072, D-081…D-109, D-149 |
| 8 | Pendaftaran public form | 5, 6 | D-107, D-115…D-120, D-146 |
| 9 | Kartu + applicant access (Cek Status, private link, status page, corrections) | 8, 4 | D-034, D-035, D-041, D-148 |
| 10 | Pendaftaran staff (dashboard, Data Pendaftar, detail, backup form, changes, export) + Berkas | 8 | D-032, D-150 |
| 11 | Tes (rooms, calendar, sessions, scheduling, attendance, sheet) | 10 | D-059…D-064, D-151 |
| 12 | Nilai (inside Tes) | 11 | D-123, D-155 |
| 13 | Pengumuman + Hasil Seleksi | 12 | D-124, D-156 |
| 14 | Pesan (WhatsApp, Fonnte) | 10, 13 | D-125, D-157…D-159 |
| 15 | Daftar Ulang + Wawancara | 13 | D-126, D-127, D-160…D-163 |
| 16 | Situs admin, Asisten (Prism), Riwayat, Statistik, Analitik, Panduan per role | 7, 10 | D-097, D-110, D-111, D-152 |
| 17 | Pembayaran (school fees, Bendahara) | 15 | D-128 |
| 18 | Perlengkapan | 15 | D-129 |
| 19 | Laporan | 17, 18 | D-130, D-111 |

Permission keys keep the names used on `react` (`pendaftar.view`, `tes.atur`, `wawancara.edit`, …) so guides and
specs stay valid; they are declared per module and collected in one tested list (`PermissionRegistry`).

## 8. Frontend reuse from the `react` branch

About 58k lines in 436 files (`resources/js`, `app/Modules/*/…tsx`), plus language files, e2e scenarios and art.

| From `react` | To | How |
| --- | --- | --- |
| `resources/js/components/ui` (shadcn primitives), `components/spmb` (kits: form, DataTable, SettingsSection, SortableList, status tones, EmptyState/Art) | same paths | copy first (stage 3), then fix imports; keep `data-testid`s |
| `resources/js/layouts` (Admin, Public, Auth) | same | shared props from `HandleInertiaRequests` (school, user, permissions, modules, languages, flash, ziggy-free links via Wayfinder) |
| Module pages `app/Modules/*/Pages/*.tsx` | `app/Modules/<Name>/Pages` | moved with their module's stage; hand-written prop types replaced by generated `App.Data.*` types; `links`/`action` props replaced by Wayfinder route functions; forms keep react-hook-form + zod and submit through Inertia's router |
| `resources/js/ssr.tsx`, `app.tsx` | same | Inertia 3 SSR entry, glob over `app/Modules/*/Pages/**/*.tsx` |
| Language files `app/Modules/*/Language/{id,en,ar}/*.php`, `app/Language/*` | `app/Modules/<Name>/Lang/{id,en,ar}/*.php`, `lang/` | keys kept; a page receives only the language groups it needs |
| `resources/icons.json` + `scripts/icons.mjs` (Hugeicons from `pro/`) | same | unchanged |
| Codex art `public/assets`, `resources/img`, `ai/` | same | unchanged (D-141 tokens); school-specific pieces move to their preset (D-204) |
| `tests/e2e/*.e2e.test.mjs` | Pest browser tests / Playwright specs | each scenario becomes a spec of its module's stage ("done when" lists them) |
| Vitest tests `resources/js/**/__tests__` | same | run unchanged where the component moved unchanged |
| Guides `app/Modules/*/Guide/*.md` | same path in the new module | text kept, URLs checked |
| `clients/smp-nu-al-maruf-kudus/` | preset `smp-nu-al-maruf` (D-169) | converted in stage 8 |

The `react` branch holds the previous system (CodeIgniter 4 + React). It is a temporary, read-only reference: never
merged into `main`, never tagged, never pushed to. Stages read it with `git show origin/react:<path>` or a worktree
(`git worktree add ../spmb-react origin/react`), including its module notes (`docs/modules/*.md`) and e2e scenarios
as specifications. Nothing that describes the previous stack is copied into `main`'s docs. After the last stage that
reuses it (R20) is merged, the owner deletes the `react` branch and the old session branches.

## 9. Testing strategy

### 9.1 Layers

- **Pest unit and feature** (PHP): `tests/Unit`, `tests/Feature/<Module>`, module tests in `app/Modules/*/Tests`.
- **Isolation (tenant leak) suite** `tests/Isolation`: runs in every CI run (§9.3).
- **Browser**: Playwright Test (`tests/Browser/specs`, D-210) against a demo install with two demo schools on two hosts;
  scenarios ported from `react`'s e2e files. A 360 px phone pass per public page (`ponsel-360`).
- **Vitest** for components, hooks and kits; **typecheck**, Oxlint, Prettier.
- **Static**: Larastan max level, Pint, Rector (dry run in CI).
- **PDF**: each template renders with every engine; a text check of the output (pdftotext) for key fields.

### 9.2 Databases in tests (fast and parallel)

- One PostgreSQL 18 cluster tuned for tests (cloud session and CI: `fsync`, `synchronous_commit`,
  `full_page_writes` off; CI data on tmpfs).
- `spmb_test_template`: the tenant schema, migrated once per run when the migrations' hash changed
  (`tests/bootstrap` keeps the hash in a comment on the database). `spmb_test_reference`: a small fixed reference
  set (a few regions and schools), migrated and seeded once.
- Pest `--parallel`: worker `n` uses `spmb_test_<n>` as its central database (made by the setup script and the CI
  job, or `CREATE DATABASE` when missing) and creates the school databases it needs as
  `spmb_test_<n>_s_<slug> TEMPLATE spmb_test_template` (≈ 50–100 ms each), reused across tests of that worker.
- Each test runs inside transactions on `central` and `tenant` (`$connectionsToTransact`); tests that need real
  commits (provisioning, migrations, queue) use a fresh cloned database and drop it after.
- Valkey: database index per worker (`REDIS_DB = n`), prefix per run; flushed at the start of a run.
- `composer test` = Pest parallel on all cores; `composer test:affected` = tests of changed modules; target: full
  suite well under 5 minutes in CI.

### 9.3 Tenant leak tests

Two schools A and B with data. Signed in as A's staff (and as A's applicant session), every route of every module is
hit with B's ids; queries through models, raw `DB::table` on the tenant connection, files on the `school` disk,
cache keys, session data, queued jobs (dispatched in A, run while B is current), Pennant values, permission cache,
settings cache, Inertia shared props, SSR payloads and an Octane-style loop serving A then B in one process — all must
never return B's data. A route list test fails when a new route has no isolation case. Platform Admin without a
support grant gets nothing from any school route.

### 9.4 CI services

GitHub Actions: `postgres:18` service (command `-c fsync=off -c synchronous_commit=off -c full_page_writes=off`,
tmpfs), `valkey/valkey:9.2` service, PHP from `stack.env` via setup-php, Node from `stack.env`. Jobs: lint (Pint,
Larastan, Rector dry run, Oxlint, Prettier, typecheck), test (Pest parallel + isolation), js (Vitest, build incl. SSR), browser (Playwright Test on a built app, D-210), audit (composer
audit, pnpm audit --prod), image (build the Docker image, Trivy scan high/critical fail, push to GHCR on `main`
only), commit policy.

## 10. Servers and deploy (D-172)

### 10.1 Containers per environment (`/opt/apps/spmb/<env>`, compose project `spmb-<env>`)

| Service | Image | Limits (production start values) | Health |
| --- | --- | --- | --- |
| `web` | `ghcr.io/arumiforge/spmb:<sha12>` (FrankenPHP + Octane, PHP 8.6) | no CPU limit, 2 GB | `/up`; `/kesehatan` (D-215) |
| `horizon` | same image, `php artisan horizon` (`queue:work` until Horizon is installed) | 1 CPU, 1 GB | process check |
| `scheduler` | same image, `php artisan schedule:work` | 0.5 CPU, 512 MB | process check |
| `migrate` | same image, one-off on deploy (central, reference, every school) | — | — |
| `ssr` | `…:ssr-<sha12>` (Node 26, Dockerfile target `ssr`, D-217) | 768 MB | `/health` |
| `gotenberg` | `gotenberg/gotenberg` (`GOTENBERG_VERSION`) | 1 GB | `/health` |
| `postgres` | `postgres` (`POSTGRES_VERSION`); pgBackRest added in S4 | no CPU limit, 4 GB (shared_buffers 1 GB) | `pg_isready` |
| `valkey` | `valkey/valkey` (AOF on, `noeviction`, queues and sessions) | no CPU limit, 768 MB | `valkey-cli ping` |
| `valkey-cache` | `valkey/valkey` (`allkeys-lru`, no persistence) | no CPU limit | `valkey-cli ping` |

As built in S2: `deploy/compose.yaml`; the memory figures above are production start values. The compose defaults are
smaller (web 768M, horizon 512M, scheduler 256M, ssr 256M, gotenberg 1G, postgres 1G, valkey 256M, valkey-cache
128M) and are raised per environment in `app.env`; operator guide `docs/deployment.md`.

Runtime rules from SIGRAK's server guide (D-199, `docs/reference/app-on-sigrak-servers.md`): `app`, `postgres`
and Valkey get no CPU limit (users first), `horizon`/`scheduler` keep theirs with `cpu_shares: 512`; fixed
`OCTANE_WORKERS`; Valkey split into a persistent queue/session instance and an evicting cache instance; read-only
containers; secrets in `app.env`; monitoring through SIGRAK's ops panels (D-198). Staging uses about half of these. Only `web` publishes `127.0.0.1:<port from /opt/apps/PORTS>`. Volumes:
`postgres-data`, `valkey-data`, `storage` (a pgBackRest spool comes with S4). Logs json-file 10 MB × 5. `restart: unless-stopped`.

### 10.2 Deploy

1. CI builds the image from the commit, scans it (Trivy), pushes `ghcr.io/arumiforge/spmb:<sha12>`.
2. On the server: `spmb deploy <env> <sha12>`: pull, `spmb backup <env> --quick` (per-school dumps of changed
   schools not needed: WAL covers it; a named restore point is created), run central migrations, then tenant
   migrations for every school in parallel (`--parallel=4`), each recorded in `migration_runs`; a failed school is put
   in maintenance alone; start the new containers with `up --wait`; health check; on failure roll back to the
   previous image (migrations are two-step: add first, remove in a later release, so the previous image still runs).
   As built in S2 (D-216): pull, a pre-deploy backup in production, the `migrate` one-off (schools one after the
   other; `--parallel`, `migration_runs` and per-school maintenance come later), `up --wait`, `/up` probe, previous
   release started again on failure. Backups are `pg_dump` runs until S4.
3. `spmb check` (Fondasi `check-app` adapter): containers, health, backups age, pending migrations, schools in
   maintenance, certificate/DNS status of domains.

### 10.3 Server stages

| Stage | Goal |
| --- | --- |
| S1 Pre-flight (read-only) | owner runs `check.sh` and a read-only SPMB script on `sigrak-1` and the staging server; the session records resources, Docker/Compose versions, PORTS, tunnel, existing PostgreSQL/WAL tooling, conventions, free ports in `docs/servers.md`; no change on any server |
| S2 Staging stack | compose, `spmb` CLI, `app.env` template, GHCR pull token, first deploy to staging with 2–3 demo schools |
| S3 Domains + ingress | `staging.portalspmb.com`, `staging-<school>.portalspmb.com`, Access policy, the domain checklist + Cloudflare automation tested on staging |
| S4 Backups + restore drill | pgBackRest to R2 (staging bucket first), nightly per-school dumps, single-school restore and PITR drill, monthly drill job |
| S5 Production stack | `sigrak-1`: port, limits, `app.env`, backups on, `portalspmb.com` live (landing + platform sign-in only) |
| S6 First school | after the release candidate passes: Al Ma'ruf provisioned from its preset, domain moved from `spmb-prod` (DNS + tunnel ingress), acceptance by the school, old server retired later |

## 11. Updates and CI gates (D-173)

- Renovate runs every day (early morning WIB; D-266) from `.github/workflows/renovate.yml` with
  `renovatebot/github-action`, token `RENOVATE_TOKEN` (fine-grained PAT of the `arumiforge` account, repository
  contents + pull requests + workflows), `gitAuthor: "Arumi Studios <arumiforge@gmail.com>"`, `platformCommit`
  off. `renovate.json`: group all non-major updates into one weekly PR; one PR per major; Docker digests pinned;
  regex manager for `stack.env` and `ARG …_VERSION` lines; `postUpgradeTasks` none; Dependency Dashboard issue
  on (D-202). Normal updates are opened and refreshed on Mondays and only for versions at least 1 day old; security
  fixes (OSV, direct packages) may come any day and do not wait.
- `.github/workflows/audit.yml` checks the packages in both lock files, direct and indirect, each day on `main` (PHP:
  every advisory; JavaScript: production packages, high and critical); it is also the `audit` job of CI. A red run means a known problem without a merged fix (D-266).
- A Renovate PR is merged by Arumi Studios only after CI is green; majors get a short session that reads the upgrade
  guide and records a decision when behaviour changes.
- Gates in CI (§9.4): composer audit and pnpm audit (high/critical fail), Trivy (high/critical fail, `.trivyignore`
  with a reason and an expiry date per entry), Larastan max, tests, isolation suite, commit policy.
- A new PHP minor is its own Renovate PR ("PHP runtime"), and every CI job runs on it before the merge (D-267).

## 12. Risks

| Risk | Mitigation |
| --- | --- |
| Data leaking between schools (cache, files, jobs, Octane state) | §9.3 isolation suite in CI, scoped singletons, per-school prefixes, code review checklist per stage |
| Octane memory leaks / stale state | `max-requests`, Octane flush list, a soak test in the release-candidate stage |
| Many schools × migrations slow down deploys | parallel tenant migrations, two-step migrations, per-school maintenance |
| One cluster for all schools: a heavy school slows others | limits per container, statement timeout per school role, the option to move a school to its own cluster (§2.2) |
| Pre-1.0 packages (Wayfinder, Prism) break on a minor | pinned minors, wrappers, Renovate PRs reviewed |
| GPL mPDF | approved for service use only (D-164); never distribute the app; Gotenberg is the default engine |
| Browser PDF quality differs from server output | browser engine only for single on-screen downloads; templates tested on all engines |
| Shared production server (`sigrak-1`) with other apps | memory/CPU limits, own compose project, never restart Docker, pre-flight before any change |
| Unknown staging server | read-only pre-flight first (S1) |
| Scope size (parity + new platform) | small stages, parallel coordinator sessions where files are disjoint, specs reused from `react` |
| Renovate noise | weekly grouping, majors separate, no dashboard issue |
| Losing reusable code too early | the `react` branch stays read-only until R20 is merged; only then the owner deletes it |

## 13. Stage table

Stage ids: `R` = application, `S` = server. "Parallel with" names stages that may run at the same time as separate
coordinator sessions (2–3 at once, D-173) because their files are disjoint; the coordinator that starts later merges
`origin/main` first. Each stage reserves 5 D-numbers in `docs/next-session.md` when it is handed out. Migration
timestamps: stage R*n* uses `2027_01_<nn>_HHMMSS` (n = 1…31, two digits; sub-agents get disjoint hours), so files sort
by stage and parallel stages never collide.

| Stage | Goal and scope | Done when | Owns (files) | Parallel with |
| --- | --- | --- | --- | --- |
| R0 | Plan, decisions D-164…D-174, cloud setup (this stage) | this PR merged | docs, `stack.env`, `.claude/cloud` | — |
| R1 | **Foundation**: delete the previous code (keep `docs/`, `pro/`, `clients/`, `.claude/`, `scripts/agent-worktree.sh`, `scripts/ci-wait.sh`, `.githooks`; replace `ai/` with the `react` branch's copy; art, icons and frontend kits come from `react` in R3); Laravel 13 skeleton; Octane/FrankenPHP config; central/reference/tenant connections; spatie multitenancy with `DomainSchoolFinder` and the switch tasks; `spmb:school:create` provisioning command (template DB, migrate, invite stub); first leak tests; Pest parallel on template DBs; CI with PostgreSQL + Valkey services, PHP 8.6 job, audits, Trivy; Renovate workflow + `renovate.json`; Dockerfile skeleton (FrankenPHP, reads `stack.env`) + compose for local; cloud setup verified on the Laravel path | `composer test` green on PostgreSQL (incl. isolation tests for DB, cache, files, jobs); CI green; image builds and answers `/up`; a fresh cloud session sets up the Laravel path with no manual step | whole repository (no other stage runs) | S1 |
| S1 | Server pre-flight, read-only (owner runs the commands, the session reads the output) | `docs/servers.md` (SPMB) lists both servers' facts, free ports, existing PostgreSQL/WAL tools and the conventions to follow; open points asked | `docs/servers.md`, `scripts/server-preflight.sh` | R1 |
| R2 | **Platform core backend**: settings store (typed catalogue §5, scopes, env-wins, encryption, audit), Pennant per school + plan limits (`PlanLimits`), audit log (observers, Riwayat model), `PermissionRegistry`, module service provider contract, presets loader (format only), data dictionary rewritten for PostgreSQL | unit + feature + isolation tests for settings, modules, limits, audit | `app/Platform`, `app/Support`, `database/migrations/{central,tenant}` (2027_01_02), `docs/data-dictionary.md` | R3, R4 |
| R3 | **Frontend foundation**: Vite 8, Tailwind v4 theme, shadcn kits, layouts, art (`public/assets`, `resources/img`) and `resources/icons.json` copied from `react`, Hugeicons build, Inertia 3 + SSR entry and container, Wayfinder, laravel-data → TypeScript generation, i18n ID/EN/AR + RTL, error pages (with a "Baca Panduan" link), DataTable card layout on phones, ESLint/Prettier/Vitest | a demo public page (SSR, three languages) and a demo admin page render; Vitest + typecheck + build green | `resources/js`, `resources/css`, `vite.config.ts`, `package.json`, `app/Http/Middleware/HandleInertiaRequests.php`, `lang/` | R2, R4 |
| R4 | **PDF service**: `PdfRenderer`, Gotenberg/mPDF/pdfmake drivers, CSS-subset base, fallback chain, engine choice resolver, `pdf_archive`, test harness; Gotenberg in local compose and CI | a sample document renders identically enough on all three engines (text check); fallback test; licences noted | `app/Pdf`, `resources/pdf`, `resources/js/pdf` | R2, R3 |
| R5 | **Auth and accounts**: Fortify (email or username, 2FA, recovery codes, forced password change), passkeys, roles of D-130 per school, Pengguna + Profil pages (D-021, D-024, D-145), platform guard + platform admins, support access (grant, signed hand-over, marked sessions, audit) | browser tests for sign-in, 2FA, passkey (virtual authenticator), support hand-over; isolation tests for guards | `app/Modules/{Pengguna,Profil}`, `app/Auth`, `app/Central/Support` | R6, S2 |
| R6 | **Referensi**: reference DB import (regions, SD/MI) from the bundled lists, search endpoints with pg_trgm, local origin schools per school, Referensi pages (platform: reference; school: local list) | import counts match the manifests; search tests; school cannot write reference | `app/Modules/Referensi`, `database/reference` | R5, S2 |
| S2 | **Staging stack**: production Dockerfile + compose (§10.1), `spmb` CLI (deploy, backup, check, logs), `app.env` template, GHCR pull, first staging deploy with demo schools | staging answers through the tunnel behind Access; `spmb check` green | `deploy/`, `docker/` | R5, R6 |
| R7 | **Central panel I**: Sekolah, Domain (checklist, Cloudflare automation with a mocked API, status check), Provisioning wizard (live log, retry, provisioning checklist), "Kondisi server" page for Platform Admin (D-203), platform settings, landing page | provisioning a school end to end in a browser test; domain checks with a fake Cloudflare client | `app/Central`, `app/Modules/Platform*` pages | R8 |
| R8 | **Pengaturan + presets**: identity, branding, languages, academic years, classes/statements, waves, number strategy, document types, form builder, flows, module switches, setup checklist on the school dashboard (D-203); presets `umum`, `smp-nu-al-maruf`, `demo` (demo data of D-205) | a school set up from each preset passes the settings tests; Al Ma'ruf preset reproduces `setup.json` | `app/Modules/Pengaturan`, `database/presets` | R7 |
| R9 | **Central panel II**: Paket, Langganan (lifecycle scheduler, wave hold), Pembayaran (proofs, confirm, invoice/receipt PDFs), reminders (email + WhatsApp of the platform) | lifecycle tests incl. "hold during open wave"; PDFs on all allowed engines | `app/Central/Billing` | R10 |
| R10 | **Situs public + Analitik counting**: home, persyaratan, jadwal, tanya jawab, public guide, news ticker, popup, footer, SEO, three languages + RTL, visitor counting | ported `situs.e2e` + `ponsel-360` scenarios green; Lighthouse mobile ≥ 95 on home | `app/Modules/{Situs,Analitik}` (public parts) | R9, R11 |
| R11 | **Pendaftaran public form**: class choice, five steps from the form builder, uploads with drafts, consent records, number strategy, duplicates (blind index), Turnstile, closing rules | ported `daftar.e2e` green on both presets; number format tests | `app/Modules/Pendaftaran` (public), `app/Modules/Berkas` (upload service) | R10 |
| R12 | **Kartu + applicant access**: Cek Status, private link, status page areas, corrections, card PDF (engine per setting), `/kartu/<token>` | ported `cek-status.e2e` green; leak tests on applicant sessions | `app/Modules/Kartu`, `app/Modules/Pendaftaran/Applicant*` | R13 |
| R13 | **Staff registrations + Berkas**: dashboard, Data Pendaftar, detail, backup form, changes, export (OpenSpout), Berkas queue and paper receipts | ported `petugas.e2e` green; export never holds D-126 data | `app/Modules/Pendaftaran` (staff), `app/Modules/Berkas` (staff) | R12 |
| R14 | **Tes I**: rooms, calendar, holidays, sessions, generator, automatic scheduling, participants, history, one applicant's seat | ported `tes.e2e` (scheduling part) green | `app/Modules/Tes` (scheduling) | R16 |
| R15 | **Tes II + Nilai**: attendance (QR scanner, search), attendance sheet PDF, score components, entry, approval, summaries, score strategy | ported `tes.e2e` (attendance) + `nilai.e2e` green | `app/Modules/Tes` (attendance, scores) | R16 |
| R16 | **Situs admin, Riwayat, Statistik, Analitik admin, Panduan per role** | ported `situs-admin`, `referensi-riwayat`, `statistik-panduan` e2e green | `app/Modules/{Situs (admin),Riwayat,Statistik,Analitik,Panduan}` | R14 or R15 |
| R17 | **Pengumuman + Hasil Seleksi**, selection strategy | ported `pengumuman.e2e` + `hasil-seleksi.e2e` green | `app/Modules/Pengumuman` | R18 |
| R18 | **Asisten** (Prism providers at platform level, limits per plan, Q&A first) | widget tests; AI mocked; limits enforced | `app/Modules/Asisten` | R17 |
| R19 | **Pesan (WhatsApp)**: templates, Fonnte + fake drivers, Horizon queue, webhook, send-outs, hooks, plan message limit | ported `pesan.e2e` green; Fonnte with mocked HTTP only | `app/Modules/Pesan` | R20 |
| R20 | **Daftar Ulang + Wawancara**: eligibility, workspace tabs, originals, interview (income rules, encryption), proof PDF, Data Daftar Ulang | ported `daftar-ulang.e2e` + income leak test green; afterwards the owner deletes the `react` branch (§8) | `app/Modules/DaftarUlang` | R19 |
| R21 | **Pembayaran** (D-128): fees, discounts, invoices, instalments, payments, receipts, adjustments, fee strategy, workspace tab | payment flows + receipt PDFs; Bendahara permissions | `app/Modules/Pembayaran` | R22 |
| R22 | **Perlengkapan** (D-129): items, variants, packages, entitlements, hand-overs, stock, workspace tab | stock never negative under concurrency; lists | `app/Modules/Perlengkapan` | R21 |
| R23 | **Laporan**: report pages and exports for Admin Sekolah, Pimpinan, Bendahara | report tests; no D-126 data | `app/Modules/Laporan` | S3 |
| S3 | Domains + ingress on staging, Access, Cloudflare automation tested for real on staging domains | three staging hosts answer; checklist green | `deploy/`, `docs/servers.md` | R23, S4 |
| S4 | Backups + restore drill (pgBackRest WAL to R2, per-school dumps, single-school restore, PITR) | drill report in `docs/servers.md`; monthly drill job | `deploy/backup`, `docker/postgres` | S3 |
| R24 | **Release candidate**: full e2e on both presets, isolation suite review, soak test under Octane, security review, accessibility pass, performance budget, guides checked, skills rewritten for the new stack | everything green; owner's acceptance list ticked | fixes anywhere (coordinator only) | — |
| S5 | Production stack on `sigrak-1`, `portalspmb.com` live (landing + platform) | `spmb check` green on production; backups running | `deploy/` | — |
| S6 | First school: Al Ma'ruf provisioned from its preset, domain moved from `spmb-prod`, school acceptance | the school's site answers on its domain; old server kept stopped until the owner retires it | docs | — |

Skills (`spmb-module`, `spmb-ui`, `spmb-deploy`, `spmb-docs`, …) are rewritten in the stage that first needs the new
version (R1: `spmb-session`, `spmb-commit`; R2: `spmb-module`; R3: `spmb-ui`; S2: `spmb-deploy`), and the rest in R24.

## 14. Conventions for stage sessions

- Start with `spmb-session`; read `docs/next-session.md`, this plan's row, the decisions it names and the module's
  previous code and notes on the `react` branch (§8).
- One coordinator per session; sub-agents in waves of at most 3 with disjoint files, or a workflow coordinator mode
  when a stage needs more fan-out (D-173). Coordinator under 200K tokens, sub-agents under 150K (D-200): split by sub-module (e.g.
  public vs staff pages) rather than by layer.
- Only the coordinator edits shared files (`docs/progress.md`, `CHANGELOG.md`, `docs/decisions.md`,
  `docs/next-session.md`, `composer.json`/`package.json` and lock files, `PermissionRegistry`, `.github/`, `.claude/`,
  `stack.env`).
- Every stage: tests for the behaviour of the decisions it implements, isolation cases for every new route and job,
  settings added to §5, the data dictionary updated, guides updated, `CHANGELOG.md`, Conventional Commits as Arumi
  Studios, PR into `main`, CI green, handoff in `docs/next-session.md`.
