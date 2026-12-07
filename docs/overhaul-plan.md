# Overhaul plan: React, the school's ERD and the new features (D-115…D-138)

> Stage 0 of the overhaul (written 2026-12-07). Decisions: D-115…D-130 (features), D-131 (no technical handover),
> D-132 (React via Inertia), D-133 (ERD), D-134 (wave 1 deadline), D-135 (isometric art), D-136 (`pro/`),
> D-137 (shadcn studio UI/UX, no Flowbite), D-138 (one stage per session). Proposed defaults and the open items:
> `docs/interview/round-03.md`. Each stage below is one session; `docs/next-session.md` always holds the prompt
> for the next one.

## 0. Summary

- **Target**: CodeIgniter 4.7 stays the backend; every page becomes a React 19 + TypeScript page served through an
  in-house Inertia adapter, built with Vite, styled with Tailwind v4 + shadcn/ui + shadcn studio blocks (Radix
  variants from `pro/shadcnstudio/`), icons compiled from `pro/hugeicons/`. Public pages are server-rendered by a
  Node 24 SSR container; the dashboard renders on the client.
- **Data**: the schema moves to the school's ERD (students, yearly registrations, academic years, waves, guardians,
  consent records, document versions, scores, announcements, re-registration, interviews, payments, equipment,
  notifications). Migrations convert the existing tables **in place**, applicants included, so both answers to the
  open "production data" question work and D-133's "moved by migrations" holds.
- **Branches**: integration branch `react` from `main`. Every stage works on its own session branch cut from
  `origin/react` and opens a PR into `react`; Arumi Studios merges it. `main` stays deployable and untouched (except
  urgent fixes, merged into `react` too) until the switch PR `react → main`.
- **Order**: foundation → shells → schema → the wave 1 path (settings, public registration, applicant access,
  admin review, tests, public site) → **go/no-go on 20 December** → the March features (scores, announcements,
  WhatsApp, re-registration, interview, payments, equipment, reports) → release candidate → switch.
- **Deadline**: D-134 wants everything by the opening of wave 1 (1 January 2027). With one stage per day that is
  just possible (19 stages, 8–28 December, buffer 29–31 December). Section 6 has the risks and the fallback.

## 1. Target architecture

### 1.1 Request flow

```
Browser ──► Cloudflare ──► nginx (spmb-web) ──► PHP-FPM (spmb-app, CodeIgniter 4)
                                                   │  controller → Inertia::render('Pendaftaran/Daftar', props)
                                                   │  first visit: HTML root view with the page object
                                                   │  public page: POST page object to spmb-ssr, embed the HTML
                                                   └─ later visits (X-Inertia: true): JSON page object
spmb-ssr (Node 24, public pages only) ◄────────────┘   on SSR failure: client-side render, logged, never a 500
```

### 1.2 Inertia adapter (in house, `app/Libraries/Inertia/`)

No maintained CodeIgniter 4 adapter exists, so we write a small one against the Inertia protocol (built in stage 1
against the v3 client; details and deviations from this table in D-140):

| Piece | Behaviour |
| --- | --- |
| `Inertia::render($component, $props)` | Returns the page object `{component, props, url, version, encryptHistory:false}`; JSON with `X-Inertia: true` and `Vary: X-Inertia`, otherwise `app/Views/inertia.php` with `<div id="app" data-page="…">`, the Vite tags and, for public pages, the SSR head and body |
| Props | Plain values, closures (evaluated only when sent), `Inertia::optional()` (only on partial reload), `Inertia::always()` |
| Partial reloads | `X-Inertia-Partial-Component`, `X-Inertia-Partial-Data`, `X-Inertia-Partial-Except` |
| Asset version | Hash of the Vite manifest; mismatch on a GET → `409` + `X-Inertia-Location` (full reload) |
| Redirects | A filter turns 302 after PUT/PATCH/DELETE into 303; `Inertia::location($url)` for external URLs and file downloads (PDF, XLSX stay normal responses) |
| Validation | Controllers keep CI4 validation; errors go to the session as `errors` (per field, Indonesian) and come back as a shared prop; `redirect()->back()->withInput()` keeps working |
| Shared props (`App\Libraries\Inertia\SharedProps`) | `auth.user` (name, roles, avatar), `can` (permission keys the page may use), `menu` (from `Menu` + `ModuleRegistry`, already permission-filtered), `school` (identity and brand from settings, white label), `flash`, `errors`, `locale`, `dir`, `t` (translations for the namespaces the page declares), `features` (modules switched on) |
| CSRF | CI4 CSRF in cookie mode with the header Inertia's axios sends (`XSRF-TOKEN` cookie, `X-XSRF-TOKEN` header); checked in stage 1 against CI4's `Security` config |
| Tests | `tests/_support/InertiaAssertions.php`: `assertInertia($result, 'Component', fn (props) …)` for feature tests |

The client uses `@inertiajs/react` (MIT). Page names map to files inside the module that owns them, so the module
stays self-contained (`spmb-module`) and sub-agents keep separate file lists:

```
'Pendaftaran/Admin/Index'  →  app/Modules/Pendaftaran/Pages/Admin/Index.tsx
'App/Dashboard'            →  resources/js/pages/Dashboard.tsx      (pages that belong to no module)
```

### 1.3 Frontend source layout

```
resources/js/
├── app.tsx, ssr.tsx            client and SSR entries (createInertiaApp, page resolver via import.meta.glob)
├── components/ui/              shadcn/ui primitives, copied from pro/shadcnstudio …/registry/radix/ui and adapted
├── components/blocks/          shadcn studio blocks adapted to SPMB (hero, faq, datatable, multi-step form, …)
├── components/spmb/            our own: PageHeader, Breadcrumbs, EmptyState, StatusBadge, DataTable, FormField,
│                               FileDrop, QrScanner, DatePicker, MoneyInput, ConfirmDialog, Art (isometric SVG)
├── layouts/                    AdminLayout (sidebar shell), PublicLayout (navbar + footer), AuthLayout
├── icons/                      icons.generated.tsx (from resources/icons.json, committed) + Icon component
├── lib/                        utils (cn), i18n (useT, plural, RTL), format (dates in Asia/Jakarta, money), routes
└── types/                      shared prop types (generated by hand at first; see stage 1)
resources/css/app.css           Tailwind v4 + shadcn theme variables; brand colour injected from settings
resources/icons.json            Hugeicons names used ({"name": "user-add-01", "style": "rounded-stroke"})
scripts/icons.mjs               rewritten: reads pro/hugeicons/<Family>/<Style>/**.svg, writes icons.generated.tsx
```

- Tooling: Vite 7 + `@vitejs/plugin-react`, TypeScript strict, `@tailwindcss/vite`, ESLint + Prettier, Vitest +
  React Testing Library, Playwright (pre-installed in cloud sessions). `npm run build` writes `public/build/`
  (manifest) and `build/ssr/ssr.js`; `npm run typecheck`, `npm run test:js`.
- Libraries (all MIT): react-hook-form + zod, TanStack Table, Sonner, date-fns (+ `date-fns-tz`), Recharts (shadcn
  charts), Motion, cmdk, `qr-scanner` (kept), vaul (drawer). Removed at the switch: flowbite, apexcharts, three,
  lucide-static, esbuild CLI build, `app/Helpers/lucide_icons.php`, all PHP views except PDFs, emails and
  `inertia.php`.
- shadcn studio themes in `pro/shadcnstudio/ss-themes` are a reference; SPMB's theme is generated from the brand
  colour setting (white label, D-075) with the light theme as default (D-078).
- Rules kept: D-070 (no eyebrows, no accent bars or borders; icons without backgrounds), full-width admin with
  breadcrumbs, web first and phones follow (D-137: sidebar becomes a sheet; no bottom bar or right drawer).
- Hugeicons: Rounded Stroke by default, Rounded Bulk or Duotone for emphasis (empty states, feature cards).

### 1.4 Languages (D-109)

CI4 language files stay the single source (PDF, email and React all read them). A page declares the namespaces it
needs (`Inertia::render('…', $props, lang: ['Pendaftaran', 'Umum'])`, D-140); the shared prop `t` carries only those keys.
`useT('Pendaftaran.form.nama')` with `{placeholder}` replacement. Arabic sets `dir="rtl"` on `<html>`; components
use logical classes (`ms-`, `pe-`, `start-`, `end-`), checked by a lint rule. Slugs stay Indonesian; the admin
dashboard stays Indonesian only, as today.

### 1.5 Server rendering and deployment

- New image `spmb-ssr` (node:24-alpine, runs `build/ssr/ssr.js`, listens on the internal network only) as a third
  service in `deploy/compose.yaml` per environment; nginx unchanged. `docker/Dockerfile` gains a Node build stage
  for the Vite build (the PHP image no longer needs Node at run time; the SSR image does).
- The PHP side calls SSR with a 1.5 s timeout and falls back to client rendering. Only public routes (`/`,
  `/persyaratan`, `/jadwal`, `/tanya-jawab`, `/pengumuman…`, `/panduan…`, `/daftar`) ask for SSR.
- `spmb deploy staging origin/react` already exists (the `ref` argument), so staging can run `react` during the
  overhaul while production stays on `main`.
- PDFs (card, attendance sheet, re-registration proof, receipts) stay FPDF on the server.

### 1.6 Tests

| Layer | Tool | Scope |
| --- | --- | --- |
| Backend | PHPUnit (parallel, D-113) | Models, services, migrations (in-place move), permissions, controller feature tests asserting component + props via `assertInertia` |
| Components | Vitest + React Testing Library | Form kit, data table, multi-step form, statements logic, money and date formatting, RTL |
| Flows | Playwright | Register (both classes, uploads, statements), status check + card, staff review + paper receipt, attendance by QR, score entry → publish → result visible, re-registration with payment and equipment |

CI (`.github/workflows/ci.yml`): the "Frontend build" job runs `npm ci`, `npm run typecheck`, `npm run lint:js`,
`npm run test:js`, `npm run build`; a new "E2E" job runs Playwright against `php spark serve` + the SSR server
with a demo install (added in stage 18, required before the switch).

## 2. New schema (D-133)

The school's specification describes the ERD by table groups (D-133, `project-brief.md` Source 3); its full data
dictionary is not in the repository. Names below follow those groups and our conventions (English snake_case,
`id` INT unsigned like the current tables, `created_at`/`updated_at`, `deleted_at` where rows can be withdrawn, audit trail on every
change to applicant data, permissions, settings). The full column list (types, keys, defaults) is in
[data-dictionary.md](data-dictionary.md); if the school's own data dictionary arrives, stage 3 aligns names with it.

### 2.1 Kept as they are

`users` and Shield tables (`auth_*`), `settings`, `user_two_factor`, `audit_logs`, `ref_sekolah` (the ERD's origin
schools: national SD/MI list, D-058), `ref_wilayah`, `analytics_*`, `asisten_*`, `site_questions`, `site_news`,
`test_rooms`, `test_holidays`, `registration_counters` (scope becomes `year:<academic_year_id>`; also used for
receipt and proof numbers).

### 2.2 Registration core

| Table | Main columns | Replaces |
| --- | --- | --- |
| `academic_years` | code (`2027/2028`), name, starts_on, ends_on, status (draft/active/archived), is_current | setting `Pendaftaran.academicYear` and every `academic_year` string column |
| `class_types` (D-115) | code TINYINT 0–9 unique, name, name_en, name_ar, description (+en, ar), is_active, sort_order | new |
| `class_statements` (D-116) | class_type_id NULL = every class, code, text (+en, ar), version, is_required, sort_order, is_active; editing the text bumps the version | single consent box (D-107) |
| `registration_waves` (D-121) | academic_year_id, number TINYINT (number token), name (+en, ar), opens_at, closes_at (DATETIME, Asia/Jakarta), quota, quota_mode, online_quota, announcement_at, reregistration_starts_at, reregistration_ends_at, test_schedule_pending, description (+en, ar), is_active; unique (academic_year_id, number); overlap refused by the service | `waves` |
| `students` (master identity) | full_name, name_key, gender, birth_place, birth_date, nik, nisn, kk_number, religion, address, rt, rw, village/district/regency/province (+ codes), postal_code, child_order, siblings_count, phone, achievements | identity part of `applicants` |
| `guardians` | student_id, relation (father/mother/guardian), name, is_alive, phone, email, address (when different), sort_order; economic data **not** here (D-126) | parent columns of `applicants` |
| `registrations` | student_id, academic_year_id, registration_number unique, wave_id (current), initial_wave_number, class_type_id (current), initial_class_code, method (mandiri/dibantu, information only, D-119), channel (public/admin backup), origin_school_id, origin_school_name, origin_school_npsn, origin_school_type, graduation_year, has_guardian, contact_phone, contact_phone_owner (D-120), alt_phone, contact_email, possible_duplicate, access_token_hash, notes, created_by, registered_at; **status per area (D-127)**: status, document_status, test_status, result_status, reregistration_status, payment_status, equipment_status, administration_status, interview_status | registration part of `applicants` |
| `registration_history` | registration_id, area (class, wave, status areas), from_value, to_value, reason (required for class/wave changes), changed_by, created_at | new (audit log stays as well) |
| `consent_records` (D-116) | registration_id, statement_id, statement_code, text, version, answer, answered_at, ip, user_agent; never deleted | new |

Number generator (D-117): format tokens `{YY}`, `{G}` (initial wave number), `{K}` (initial class code), `{NNN}`
(sequence digits from the token length), `{ACAK}` kept; first client `{YY}{G}{K}{NNN}` → `2711001`. One counter per
academic year, row-locked; at the last sequence the service refuses with a clear message; a warning at 90%.

### 2.3 Documents (D-118)

| Table | Main columns | Replaces |
| --- | --- | --- |
| `document_types` (kept, new columns) | kind (upload/paper), in_form (asked inside the form), due_self, due_assisted (registration/reregistration/none), existing template and translation columns | — |
| `student_documents` | registration_id, student_id, document_type_id, status (belum/diunggah/diterima/ditolak/perlu_diperbaiki), current_version_id, received_at, received_by, receipt_note, verified_by, verified_at, note | `applicant_documents` |
| `student_document_versions` | student_document_id, file_path, original_name, mime, size_bytes, uploaded_by (NULL = applicant), created_at | file columns of `applicant_documents` |
| `upload_drafts` | draft_token (form session), document_type_id, file_path, mime, size_bytes, expires_at; cleaned by `spmb:bersihkan-draf` (cron, 24 h) | new |

A paper document already marked received on the student is never asked again (lookup by student, any year).

### 2.4 Tests, scores, results (D-123, D-124)

| Table | Main columns | Replaces |
| --- | --- | --- |
| `test_sessions` | academic_year_id (was string), wave_id → `registration_waves` | changed |
| `test_assignments` | registration_id (was applicant_id); status gains `finished` | changed |
| `test_schedule_changes` | registration_id | changed |
| `test_components` | academic_year_id, code, name, kind (score/grade), min_score, max_score, weight, grade_options JSON, sort_order, is_active | new |
| `test_results` | registration_id, component_id, score DECIMAL(6,2), grade, note, status (draft/approved/published), version, entered_by, approved_by, approved_at; unique (registration_id, component_id) | new |
| `test_result_versions` | test_result_id, version, score, grade, status, changed_by, created_at | new |
| `test_summaries` | registration_id, total, weighted_total, recommendation, status, published_at | new |
| `announcements` | academic_year_id, wave_id NULL, kind (general/result), title (+en, ar), body (+en, ar), audience JSON (wave 3 group filter), status (draft/approved/published), approved_by, approved_at, publish_at, created_by | new (`site_news` stays the ticker) |
| `admission_results` | registration_id unique per year, announcement_id, outcome (labels in settings), class_type_id (placed in), note, status, publish_at, decided_by | new |

### 2.5 Re-registration and interview (D-126, D-127)

| Table | Main columns |
| --- | --- |
| `reregistrations` | registration_id unique, status (belum/dalam_proses/sudah/mengundurkan_diri/batal), exception_reason, started_at, confirmed_at, confirmed_by, proof_number, notes |
| `interviews` | registration_id unique, status (belum/dalam_proses/selesai/pengecualian_disetujui), interviewer_id, started_at, finished_at, notes, exception_reason |
| `interview_guardians` | interview_id, guardian_id, occupation, education, income_status (known/no_income/unknown/not_applicable), income_amount DECIMAL(14,2) NULL, income_band_id NULL (never both), dependants |
| `income_bands`, `education_levels`, `occupations` | label, sort_order, is_active (settings lists; occupation list moves here from settings) |

The old `father_occupation`…`guardian_income` columns move into `interview_guardians` (status `unknown` when empty).

### 2.6 Payments (D-128)

| Table | Main columns |
| --- | --- |
| `fee_components` | academic_year_id, name, amount DECIMAL(14,2), class_type_id NULL, is_required, sort_order, is_active |
| `fee_discounts` | academic_year_id, name, kind (percent/amount), value, is_scholarship, is_active |
| `invoices` | registration_id unique per year, number, total, discount_total, net_total, status (belum_bayar/cicilan/lunas/lebih_bayar/bebas_biaya, from the balance), issued_at |
| `invoice_lines` | invoice_id, fee_component_id, name, amount (snapshot), discount_id, discount_amount |
| `invoice_installments` | invoice_id, sequence, amount, due_on |
| `payments` | invoice_id, number (receipt), amount, method (cash/transfer), reference, proof_path, paid_at, received_by, verified_by, verified_at, idempotency_key unique |
| `payment_adjustments` | invoice_id, kind (correction/refund), amount, reason, requested_by, approved_by, approved_at (never deletes) |

### 2.7 Equipment (D-129)

| Table | Main columns |
| --- | --- |
| `equipment_items` | name, unit, has_variants, sort_order, is_active (first client's ten defaults seeded) |
| `equipment_variants` | item_id, label (size), stock (cached; movements are the truth) |
| `equipment_packages`, `equipment_package_items` | academic_year_id, name, class_type_id NULL; item_id, variant rule, quantity |
| `equipment_entitlements` | registration_id, item_id, variant_id, quantity, is_extra, status (belum/sebagian/lengkap) |
| `equipment_movements` | entitlement_id, kind (handover/return), quantity, variant_id, officer_id, at, note |
| `stock_movements` | variant_id, kind (in/out/correction), quantity, reference (equipment_movement_id), reason, officer_id; one transaction with the hand-over, stock never negative |

### 2.8 Notifications (D-125)

| Table | Main columns |
| --- | --- |
| `notification_templates` | code, channel (whatsapp), name, body with placeholders, provider_template_name, is_active |
| `notifications` | template_id, registration_id NULL, recipient_phone, payload JSON, status (queued/sending/sent/delivered/read/failed), attempts, dedupe_key unique, provider_message_id, error, scheduled_at, sent_at |
| `notification_events` | notification_id NULL, provider, raw JSON, received_at (webhook log) |

Provider settings (driver, keys) live in `settings`, keys encrypted as Asisten does today. OTP access (D-122) is a
later option once a provider is connected.

### 2.9 Data move (migrations, in place)

1. Create `academic_years` from the distinct `academic_year` values and the setting; mark the setting's year current.
2. `waves` → `registration_waves` (dates → 00:00 / 23:59 WIB, number by start order per year); repoint
   `test_sessions.wave_id`.
3. Seed `class_types` (one "Reguler", code 1) and the base statement "data yang diisikan benar"; the first client's
   Tahfidz class and statement come from the branding pack (`clients/…`, `spmb:branding`), not from code.
4. `applicants` → `students` + `guardians` + `registrations` (same ids for registrations, so card tokens, test
   assignments and audit links keep working); economic columns → `interviews` + `interview_guardians`.
5. `applicant_documents` → `student_documents` + `student_document_versions`; set `kind` on document types (KK,
   Akta, KTP, KIA, certificates → paper; SK Aktif/letter and photo → upload in form).
6. Repoint `card_tokens`, `test_assignments`, `test_schedule_changes`, `audit_logs.subject_type`.
7. Drop `applicants`, `waves`, `applicant_documents` in a separate last migration (down() recreates them empty).
   Before deploying the switch: `spmb backup production`; rollback = previous image + restore.

Rehearsed in stage 18 on a copy of the production database.

### 2.10 Roles (D-130)

`AuthGroups`: superadmin, admin (Admin Sekolah), panitia, bendahara, pimpinan, petugas_perlengkapan, petugas_tes;
users may hold several. Permission `wawancara.view` / `wawancara.edit` granted per user, in no role. Migration maps
current users unchanged (they keep admin/panitia).

## 3. Page inventory

Block names refer to `pro/shadcnstudio/ss-blocks/src/registry/radix/blocks/<category>/<block>` and the 32
ready pages in `pro/shadcnstudio/shadcn-studio/`. "Shell" means the admin shell (`dashboard-shell` +
`dashboard-sidebar` + `dashboard-header`) with breadcrumbs. Every page needs its empty state and phone check.

### 3.1 Public site (SSR)

| Page (slug) | Module | Block | Stage |
| --- | --- | --- | --- |
| `/` Beranda: hero, steps, wave timeline, requirements teaser, FAQ teaser, map + contact, news ticker, popup | Situs | navbar-component, hero-section, features-section, timeline-component, faq-component, map-blocks, contact-us-page, cta-section, footer-component, announcement-banner, offer-modal | 7 |
| `/persyaratan` | Situs | features-section, faq-component | 7 |
| `/jadwal` (wave status, test and announcement dates) | Situs | timeline-component | 7 |
| `/tanya-jawab` (search) | Situs | faq-page | 7 |
| `/pengumuman`, `/pengumuman/<slug>` (new) | Pengumuman | blog-component | 13 |
| `/panduan`, `/panduan/<halaman>` | Panduan | docs page (own), search | 7 |
| `/daftar` (5 steps: class + identity, previous school, parents/guardian, documents, confirmation with statements) | Pendaftaran | multi-step-form, form-layout, file-upload, register | 5 |
| `/daftar/selesai` | Pendaftaran | own success page | 5 |
| `/cek-status` (number + birth date), `/tautan/<token>` | Pendaftaran | login-page | 6 |
| `/cek-status/data` (statuses per area, documents, schedule, result, payments, equipment, card) | Pendaftaran | application-block, tracker, timeline | 6 (result 13, payment 16, equipment 17) |
| `/cek-status/ubah` | Pendaftaran | form-layout | 6 |
| `/cek-status/kartu` (PDF), `/kartu/<token>` (QR check) | Kartu | PDF; small verify page | 6 |
| Asisten widget | Asisten | ai-chat-bubble-component | 7 |
| `/login`, two-step code, forced password change | Auth | login-page, two-factor-authentication, reset-password | 2 |
| 404, 500, maintenance, registration closed, access denied | App | error-page | 2 |

### 3.2 Dashboard (shell, client-rendered)

| Area | Pages | Block | Stage |
| --- | --- | --- | --- |
| Beranda dasbor | Per-role home: counts per class/wave/status, today's sessions, setup checklist | statistics-component, widgets-component, charts-component | 8 |
| Pendaftar | List (filters class, wave, method, status per area; export), detail with tabs (data, documents, test, result, re-registration, payment, equipment, history), backup form (D-119), class/wave change with reason, duplicates, private link, WhatsApp buttons (D-125 step 1) | datatable-filtering, datatable-export, multi-view, form-layout, dashboard-dialog | 8 |
| Berkas | Upload queue and review (viewer dialog), paper receipt per document (new) | datatable-advanced, dashboard-dialog | 8 |
| Kartu | Card list, re-issue link | datatable-example | 8 |
| Pengaturan | Sekolah, keamanan, fitur, kondisi server, tahun ajaran (new), kelas + pernyataan (new), gelombang (times, dates), pendaftaran (number format, fields incl. D-120), berkas (kind, due), kartu, tes | account-settings (section rail), form-layout | 4 |
| Pengguna | List, add/edit with several roles, deactivate, reset password, switch off 2FA; interview permission per user | datatable-example, form-layout | 4 |
| Profil | Profile, password, 2FA, backup codes | account-settings, two-factor-authentication | 4 |
| Tes | Rooms, calendar + holidays, sessions + bulk generator with preview, automatic scheduling, participants, schedule history, attendance (QR scanner + roster, "selesai"), attendance PDF, per-applicant schedule | event-calendar, datatable-*, dashboard-dialog | 9 |
| Nilai (new) | Components per year, entry per session roster, approval, summaries | datatable-editing, form-layout | 12 |
| Pengumuman (new) | Announcements (draft → approval → scheduled publish), results per applicant or group, bulk decide | datatable-advanced, form-layout | 13 |
| Notifikasi (new) | Templates, compose with recipient filters (wave, session, class, status, instalment, equipment, individual), queue and delivery log, provider settings | form-layout, datatable-filtering | 14 |
| Daftar ulang (new) | Lookup by number or QR, workspace tabs: paper documents, interview, payment, equipment, confirm + PDF proof | application-block, multi-step-form | 15 |
| Wawancara (new) | Interview tab with draft/resume, restricted by `wawancara.*` | form-layout | 15 |
| Pembayaran (new) | Fee components, discounts/scholarships, invoices, instalments, payments + receipt PDF, corrections/refunds with approval, balances | order-summary, datatable-expansion, form-layout | 16 |
| Perlengkapan (new) | Items/variants, packages, stock movements, hand-over checklist (partial, returns), "belum terima" list | datatable-grouping, form-layout | 17 |
| Laporan (new) | XLSX/PDF per year, wave, class, method, SD/MI, region, gender; documents, attendance, results, re-registration, payments, equipment and stock (FR-RPT-03) | datatable-export | 18 |
| Statistik, Analitik | Charts, downloads; Pimpinan read-only view | charts-component, statistics-component | 10 |
| Situs | Tanya jawab (drag to order), berita singkat, popup, tautan footer | datatable-drag-and-drop, form-layout | 10 |
| Referensi | SD/MI list, import (file-upload), other schools mapping, address matching | datatable-filtering, file-upload | 10 |
| Riwayat | Audit log list and detail | datatable-expansion | 10 |
| Asisten | Widget settings, choices, questions, AI connections | form-layout, datatable-drag-and-drop | 10 |
| Panduan (dashboard) | Staff guides with search, per role incl. the four new roles | own docs page | 10 (texts for new modules in their stages) |

## 4. Stages (one session each)

Every stage: start from `docs/next-session.md`, branch from `origin/react` (or from the previous stage's branch
while its PR is open), PR into `react`, `composer test` + `composer lint` + `npm run build` + `npm run typecheck`
+ `npm run test:js` green, docs and `CHANGELOG.md` updated, `docs/progress.md` and `docs/next-session.md` rewritten.
"Agents" = sub-agents per D-114 (max 3, own worktrees, own file lists; shared files by the coordinator first).
Old PHP views of a module are deleted in the stage that rebuilds it, with their view tests (replaced, not skipped).

| # | Stage (target date) | Scope | Agents | Done when |
| --- | --- | --- | --- | --- |
| 1 | **Foundation** (8 Dec) | Vite + React 19 + TS strict + Tailwind v4 + shadcn base (`components/ui` from `pro/`); Inertia adapter with tests (render, partial, version 409, 303, errors, shared props, CSRF); `inertia.php` root view; i18n prop + `useT`; Hugeicons compiler + `resources/icons.json`; one page (`App/Dashboard` placeholder) via Inertia; CI frontend job; licence notes (`THIRD_PARTY_NOTICES.md`). Agent 1: rewrite `ai/style-guide.md` for isometric art + rewrite briefs (section 5), `ai/` only | 1 (art) | Placeholder dashboard renders through Inertia locally and in tests; adapter tests green; build and typecheck in CI |
| 2 | **Shells and kits** (9 Dec) | AdminLayout (sidebar from `Menu`, sheet on phones, header, breadcrumbs, user menu, theme, language), PublicLayout (navbar, footer, ticker, popup, language switch, RTL), AuthLayout + login, 2FA, password change, error pages; kits: DataTable (server pagination/sort/filter params helper in PHP + React), Form kit (react-hook-form + zod + server errors), EmptyState, StatusBadge, Toaster, ConfirmDialog, FileDrop; SSR entry + `spmb-ssr` image + compose service | 3 (admin shell / public shell + SSR + Docker / kits) | Login → dashboard works in React; `/` placeholder is server-rendered; kits have Vitest tests |
| 3 | **Schema** (10 Dec) | All migrations of 2.2–2.4 (columns: `docs/data-dictionary.md`) and the in-place move (2.9), models, `AuthGroups` (2.10, coordinator), number generator tokens, wave resolver from time, overlap check, status areas, registration history; delete the old Pendaftaran/Berkas/Kartu/Tes controllers+views+view tests that the schema breaks; service and migration tests (incl. moving demo data) | 2 (documents + upload drafts / tests repoint + counters) after the coordinator's migrations | `php spark migrate` on a copy of the demo DB moves everything; all backend tests green |
| 4 | **Settings and users** (11 Dec) | Pengaturan pages incl. academic years, classes + statements, waves with times, registration (number format with new tokens, fields D-120), document types (kind, due), card, tes; Pengguna with several roles and the interview permission; Profil + 2FA | 3 (school/security/features/server + users/profile / registration settings: years, classes, statements, waves, fields / documents + card + tes settings) | Every settings page works in React with tests; demo install seeds the new settings |
| 5 | **Public registration** (12 Dec) | `/daftar` 5 steps (class first, D-115), fields D-120, method question (D-119), upload drafts in step 4 (D-118, template download + notice), statements (D-116: unticked, button off, reset on change, server check), number issued (D-117), success page; browser-side draft (FR item 13); SSR | 3 (form UI / registration + upload-draft services and controller / Playwright flow + Vitest for statements logic) | A Reguler and a Tahfidz registration complete end to end (Playwright); server refuses missing ticks or files without issuing a number. User: `spmb deploy staging origin/react` |
| 6 | **Applicant access and card** (13 Dec) | `/cek-status` (number + birth date, private link), status page with areas, documents (re-upload when asked), schedule or "akan diinformasikan" (D-121), edit data; card PDF with photo, class, masked NISN; `/kartu/<token>` verify page | 2 (status pages / card PDF + verify) | Playwright: register → check status → download card |
| 7 | **Public site** (14 Dec) | Beranda, persyaratan, jadwal (wave statuses), tanya jawab, public guides, Asisten widget, languages + RTL, SEO meta, share image | 3 (home / info pages + guides / Asisten widget + language/RTL pass) | All public pages SSR, Lighthouse mobile ≥ 85 on `/` and `/daftar` |
| 8 | **Admin registrations** (15 Dec) | Dashboard home per role, Pendaftar list/detail/backup form/class-wave change/duplicates/link, Berkas review + paper receipt (never asked again), Kartu list, WhatsApp buttons (D-125 step 1) | 3 (list + detail / backup form + changes / Berkas + paper + Kartu) | Staff can review, correct and record papers for both classes |
| 9 | **Tes** (16 Dec) | Rooms, calendar, sessions + generator, scheduling, participants, history, attendance with QR and `finished`, attendance PDF, per-applicant schedule | 3 (rooms/calendar/sessions / scheduling + participants + history / attendance + PDF) | Phase 3 flows pass again on the ERD |
| 10 | **Remaining ports** (17 Dec) | Situs admin, Referensi, Riwayat, Analitik, Statistik (incl. Pimpinan read-only), Asisten admin, Panduan dashboard incl. guides for the new roles | 3 | No page left on the old views (except PDFs/emails) |
| 11 | **Wave 1 hardening + go/no-go** (18–20 Dec) | Deploy `react` to staging, rehearse the migration on a production copy, Playwright for the wave 1 path on staging, phone checks at 360 px, fixes; install delivered isometric art. **Go/no-go on 20 Dec** (section 6) | 2 (fixes split by module) | Wave 1 path works on staging with migrated real setup data; user decides go/no-go |
| 12 | **Scores** (21 Dec) | Test components, entry per roster, draft → approved → published with versions, summaries (D-123) | 2 | Entry and approval tested; nothing visible to applicants before publish |
| 13 | **Announcements and results** (22 Dec) | Announcements with approval and scheduled publish, public `/pengumuman`, personal results on the status page after publish, wave 3 per group/applicant (D-124) | 2 | Drafts never leak (tests for every route); scheduled publish by cron |
| 14 | **WhatsApp sending** (23 Dec) | Provider-neutral notifications module: templates, recipient filters, queue + cron worker, dedupe, retries, delivery log, webhook; first driver per the school's provider (fake driver for tests) (D-125) | 2 | Messages queue and "send" via the fake driver; failures never undo registration |
| 15 | **Re-registration and interview** (24 Dec) | Lookup by number/QR, workspace, paper documents, interview with draft/resume and restricted permission, separate statuses, exceptions, PDF proof without income (D-126, D-127) | 3 | Full re-registration without payment/equipment tabs passes; income never in exports or proof |
| 16 | **Payments** (26 Dec) | Fee components, discounts, invoices with snapshot lines, instalments, payments with receipt PDF and idempotency, corrections/refunds with approval, balance status, Bendahara role (D-128) | 3 | Money math in DECIMAL tested; re-registration "sudah" rule per setting |
| 17 | **Equipment** (27 Dec) | Items/variants/packages, entitlements, hand-over/returns, stock movements in one transaction, lists (D-129) | 2 | Stock never negative under concurrent hand-overs (test) |
| 18 | **Reports and release candidate** (28 Dec) | XLSX/PDF reports, E2E CI job, remove Flowbite/Lucide/three/apexcharts and old helpers, rewrite `docs/architecture.md`, `docs/development.md`, `spmb-ui` skill, `CLAUDE.md` stack line; final migration rehearsal | 3 | CI green incl. E2E; staging runs the RC |
| 19 | **Switch** (29–30 Dec) | User merges `react → main`; `spmb backup production`; `spmb deploy staging`, checks; `spmb deploy production`; smoke tests; first client's branding pack (classes, statements, number format, waves 2027 with times, document kinds, ten equipment items) loaded | 0 | Production on the new system before 1 January |

Buffer: 31 December. Stages 12–17 are the March features (tests 20–21 March, re-registration from 23 March);
D-134 asks for them before wave 1 and D-139 says every module is switched on at the switch: none ships switched
off, so the switch waits until stages 12–18 are done (see 6).

## 5. Isometric art (D-135)

### 5.1 New `ai/style-guide.md` outline (written in stage 1 by the art agent)

1. Identity (D-073) and respect rules: kept unchanged (santri, Islamic, NU, Indonesian, Bhinneka; no figurative
   depiction issues, modest dress, no text in art).
2. Look: 3D isometric vector, true 2:1 isometric grid (30°), clean geometric shapes, flat shading with three face
   tones (top light, left mid, right dark), soft contact shadows, no outlines or a single thin outline colour, no
   gradients beyond a soft two-stop on large faces, no textures, no noise.
3. Figures: default "places + simple faceless santri figures" (open item, round 3); same cast proportions across
   images; boys in koko + peci + sarung, girls in long dress + jilbab; never a face with features.
4. Colour: brand shades as CSS variables (`--art-brand-50…900`), warm neutrals, one gold accent; light and dark
   variants (default answer of the open item); recoloured per school by the variables (white label).
5. Format: SVG with `currentColor`/CSS variables, viewBox on the isometric grid, budget per class (hero ≤ 60 KB,
   step art ≤ 25 KB, empty state ≤ 15 KB, icon ≤ 6 KB minified); WebP only when an SVG exceeds its budget.
6. Areas and sizes: hero scenes, home sections, step art (`langkah`), empty states (`kosong-*`), errors, auth,
   guides, share image (1200×630 PNG/WebP), feature icons (isometric objects).
7. Motion: none in the art itself; a CSS hover lift replaces the three.js icons (D-082 dropped).
8. Base prompt block, dark-variant block, checklist for Codex; `tools/check_assets.py` checks SVG budget, colour
   variables and viewBox.

### 5.2 Briefs

All painted briefs 001–079 are superseded (status `superseded`, kept for history) and replaced by new briefs from
100 onwards, same slots, isometric:

| Group | Old briefs | New |
| --- | --- | --- |
| Home scenes and slides | 001, 019, 020, 021, 050, 051 | 100–104: school gate + courtyard, classroom, Qur'an study circle, family at registration desk, mosque/boarding (Tahfidz) |
| Steps (`langkah`) and background | 046–048, 072 | 105–109: five steps of the new form (class, identity, school, parents, documents+confirm) |
| Page art | 002, 003, 006, 012, 011, 022–027, 035 | 110–121: daftar, login, success, guides ×2, persyaratan, jadwal, tanya jawab, cek status, kartu, tes, share image |
| Feature icons | 036–045 | 122–131 isometric objects (requirements, schedule, status, Q&A, guide, register, address, phone, message, email) |
| Errors and states | 007, 008, 028–031, 034, 068, 069 | 132–140 |
| Empty states | 004, 005, 009, 032, 033, 052–067, 070, 071, 076–079 | 141–170 (one per current empty state) |
| Asisten | 073–075 | 171–173 |
| New modules | — | 174–185: announcements, results, scores, WhatsApp queue, re-registration, interview, payments, receipts, equipment, stock, reports, classes |
| Kept (not paintings) | 013–017, 049 (accent, dark variant, patterns, divider, special buttons), 018 (loader) | Reviewed against the new style; 015/016/018 redrawn isometric only if they clash |

## 6. Risks, checkpoint and fallback (D-134)

| Risk | Mitigation |
| --- | --- |
| 19 sessions in 23 days; one missed day pushes everything; no module may ship switched off (D-139) | Stages are ordered so the wave 1 path is complete by stage 11; the 20 December checkpoint also checks that stages 12–18 still fit before 30 December |
| In-house Inertia adapter has gaps | Small protocol; full adapter test suite in stage 1; client is the official `@inertiajs/react` |
| SSR container adds an operational part | Client-render fallback on timeout; SSR only for public pages |
| ERD move breaks live data | In-place migrations tested on demo data (stage 3) and a production copy (stages 11, 18); backup before the switch; rollback = previous image + restore |
| Licensed sources leak | `pro/` excluded from Docker context and builds (D-136); only adapted components and the used icons are committed outside `pro/` |
| Codex art not delivered in time | Pages ship with neutral placeholders (shadcn empty states, no broken images); art is installed as it arrives |
| Open items unanswered (production data, figures, colours, opening hour) | Defaults of round 3 are built; the migration covers both data answers; the opening time is a wave setting |
| School committee items (quotas per class, fees, equipment sizes, interview lists) | Everything is a setting; the branding pack is filled when the school answers |

**Checkpoint (20 December, end of stage 11)**: go when the wave 1 path (settings, `/daftar` both classes with
uploads and statements, number `YYGCNNN`, status check + card, staff review + paper receipt, test scheduling and
attendance, public site) works on staging from `react` with migrated setup data **and** the stages are no more than
one day behind, so stages 12–18 (all modules on, D-139) can still land by 28 December with the 29–31 December
buffer. After a go there is no later fallback: the switch waits for every module.

**Fallback (no-go)**: wave 1 opens on the current system (`main`). Two extra sessions on `main` (21–22 Dec) add
the minimum the school needs on the old views: class choice + statements (D-115, D-116), number tokens (D-117),
the two uploads inside the form (D-118) and wave times (D-121); the rest of the old system is unchanged. The React
work continues on `react` and switches before the tests (target end of January), with a migration that also
moves the applicants registered meanwhile (2.9 step 4 already does this).

## 7. Open questions for Arumi Studios (asked in the stage 0 handoff)

- Who creates the `react` branch: done 2026-12-07 at the user's request, from `main` after PR #64.
- D-134 "one release": answered 2026-12-07, every module is on at the switch, none ships switched off (D-139).
- The school's data dictionary: not available; our column list is `docs/data-dictionary.md` (answered 2026-12-07).
- Round 3's four open items still use their defaults.
