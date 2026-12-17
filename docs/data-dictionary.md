# Data dictionary (overhaul schema, D-133)

> Column list for the overhaul schema of `docs/overhaul-plan.md` section 2. Written 2026-12-07 from D-115…D-133 and
> the current migrations; the school's own data dictionary is not in the repository. If it arrives, stage 3 aligns
> names with it where that does not break the conventions below. Stage 3 (schema) builds exactly this; a change
> to a table later updates this file in the same PR.
>
> Built in stage 3 (D-144): sections 1–3, the changed Tes and Kartu tables of section 4, the interview tables and
> lists of section 5 (they receive the old occupation and income answers) and the move of section 9. The other
> tables of sections 4–8 come with the stage that uses them.

## Conventions

- Engine InnoDB, `utf8mb4_unicode_ci`. Ids are `INT UNSIGNED AUTO_INCREMENT` like the current tables (and Shield's
  `users.id`). Foreign keys are declared (`ON UPDATE CASCADE`; the `ON DELETE` rule is given per column).
- **T** = `created_at`, `updated_at` DATETIME NULL. **S** = also `deleted_at` DATETIME NULL (soft delete).
  **C** = `created_at` only (append-only rows, never updated or deleted).
- Times are stored in Asia/Jakarta (WIB), as today. Money is `DECIMAL(14,2)`; scores `DECIMAL(6,2)`.
- Status values are lowercase English or Indonesian codes as listed; the labels shown to people come from
  language files. A `VARCHAR(20)` status never holds free text.
- Translated text: `<col>_en`, `<col>_ar` beside the Indonesian `<col>` (D-109), NULL = fall back to Indonesian.
- `→ table` = foreign key. Unique keys and indexes are listed under each table.
- Every change to applicant data (`students`, `guardians`, `registrations`, documents, results, interview,
  payments, equipment) is written to `audit_logs` by the service, as today.

## 1. Kept tables

Unchanged: `users` and Shield's `auth_*` tables, `settings`, `user_two_factor`, `audit_logs`, `ref_sekolah`,
`ref_wilayah`, `analytics_daily`, `analytics_daily_pages`, `analytics_visitors`, `asisten_providers`,
`asisten_questions`, `asisten_usage`, `site_questions`, `site_news`, `test_rooms`, `test_holidays`.

`registration_counters` (kept): `scope` VARCHAR(40) unique (registration numbers `year:<academic_year_id>`, or
`all` when numbers never restart; later `receipt:<year_id>`, `proof:<year_id>`, `invoice:<year_id>`), `last_number`
INT UNSIGNED, `updated_at`. Read and incremented with
`SELECT … FOR UPDATE` inside the transaction that issues the number.

## 2. Registration core

### `academic_years` (T)

| Column | Type | Null | Default | Note |
| --- | --- | --- | --- | --- |
| code | VARCHAR(9) | no | | `2027/2028`; unique |
| name | VARCHAR(40) | no | | "Tahun Ajaran 2027/2028" |
| starts_on | DATE | yes | | |
| ends_on | DATE | yes | | |
| status | VARCHAR(10) | no | `draft` | draft, active, archived |
| is_current | TINYINT(1) | no | 0 | exactly one row 1 (service rule) |

### `class_types` (S) — D-115

| Column | Type | Null | Default | Note |
| --- | --- | --- | --- | --- |
| code | TINYINT UNSIGNED | no | | 0–9, unique; the `{K}` number token |
| name, name_en, name_ar | VARCHAR(60) | no / yes | | "Kelas Reguler" |
| description, description_en, description_ar | TEXT | yes | | shown on the class choice |
| is_active | TINYINT(1) | no | 1 | |
| sort_order | SMALLINT UNSIGNED | no | 0 | |

### `class_statements` (S) — D-116

| Column | Type | Null | Default | Note |
| --- | --- | --- | --- | --- |
| class_type_id | INT UNSIGNED | yes | | → class_types, RESTRICT; NULL = every class |
| code | VARCHAR(40) | no | | `data_benar`, `siap_mondok`; unique with class_type_id |
| text, text_en, text_ar | TEXT | no / yes | | the sentence the applicant ticks |
| version | SMALLINT UNSIGNED | no | 1 | +1 whenever `text` changes |
| is_required | TINYINT(1) | no | 1 | |
| is_active | TINYINT(1) | no | 1 | |
| sort_order | SMALLINT UNSIGNED | no | 0 | |

### `registration_waves` (S) — D-121, replaces `waves`

| Column | Type | Null | Default | Note |
| --- | --- | --- | --- | --- |
| academic_year_id | INT UNSIGNED | no | | → academic_years, RESTRICT |
| number | TINYINT UNSIGNED | no | | 1–9, the `{G}` token; unique with academic_year_id |
| name, name_en, name_ar | VARCHAR(60) | no / yes | | "Gelombang 1" |
| opens_at, closes_at | DATETIME | no | | WIB; no overlap within a year (service) |
| quota | INT UNSIGNED | yes | | NULL = no limit |
| quota_mode | VARCHAR(12) | no | `none` | none, close, online_limit (D-047) |
| online_quota | INT UNSIGNED | yes | | |
| announcement_at | DATETIME | yes | | |
| reregistration_starts_at, reregistration_ends_at | DATETIME | yes | | |
| test_schedule_pending | TINYINT(1) | no | 0 | card prints "Jadwal tes pemetaan akan diinformasikan…" |
| description, description_en, description_ar | TEXT | yes | | |
| is_active | TINYINT(1) | no | 1 | |

Status (belum dibuka, aktif, ditutup, selesai) is derived, not stored.

### `students` (S) — master identity

| Column | Type | Null | Default | Note |
| --- | --- | --- | --- | --- |
| full_name | VARCHAR(100) | no | | |
| name_key | VARCHAR(100) | no | | normalised name for duplicate checks; index |
| gender | CHAR(1) | no | | L, P |
| birth_place | VARCHAR(60) | no | | |
| birth_date | DATE | no | | index (status check) |
| nik | VARCHAR(16) | yes | | index |
| nisn | VARCHAR(10) | yes | | index; masked on the card |
| kk_number | VARCHAR(16) | yes | | |
| religion | VARCHAR(20) | yes | | |
| address | VARCHAR(255) | yes | | street, house |
| rt, rw | VARCHAR(3) | yes | | D-120 |
| village, district, regency, province | VARCHAR(60) | yes | | names |
| village_code, district_code, regency_code, province_code | VARCHAR(13/8/5/2) | yes | | `ref_wilayah` codes |
| postal_code | VARCHAR(5) | yes | | D-120 |
| child_order | TINYINT UNSIGNED | yes | | D-120 |
| siblings_count | TINYINT UNSIGNED | yes | | D-120 |
| phone | VARCHAR(20) | yes | | the child's own number |
| achievements | TEXT | yes | | D-120 |

### `guardians` (T)

| Column | Type | Null | Default | Note |
| --- | --- | --- | --- | --- |
| student_id | INT UNSIGNED | no | | → students, CASCADE |
| relation | VARCHAR(10) | no | | father, mother, guardian; unique with student_id |
| name | VARCHAR(100) | yes | | |
| guardian_relation | VARCHAR(30) | yes | | for `guardian`: "kakek", "paman", … |
| is_alive | TINYINT(1) | yes | | NULL = not asked |
| nik | VARCHAR(16) | yes | | optional field (setting) |
| phone | VARCHAR(20) | yes | | |
| email | VARCHAR(100) | yes | | |
| address | VARCHAR(255) | yes | | only when different from the student's |

No occupation, education or income here (D-126: `interview_guardians`).

### `registrations` (S) — replaces `applicants` (ids kept)

| Column | Type | Null | Default | Note |
| --- | --- | --- | --- | --- |
| student_id | INT UNSIGNED | no | | → students, RESTRICT |
| academic_year_id | INT UNSIGNED | no | | → academic_years, RESTRICT; unique with student_id |
| registration_number | VARCHAR(30) | no | | unique; never reused or changed (D-117) |
| wave_id | INT UNSIGNED | no | | → registration_waves, RESTRICT; current wave |
| initial_wave_number | TINYINT UNSIGNED | no | | frozen at issue |
| class_type_id | INT UNSIGNED | no | | → class_types, RESTRICT; current class |
| initial_class_code | TINYINT UNSIGNED | no | | frozen at issue |
| method | VARCHAR(10) | no | `mandiri` | mandiri, dibantu (information only, D-119) |
| channel | VARCHAR(10) | no | `public` | public, admin (backup form) |
| origin_school_id | INT UNSIGNED | yes | | → ref_sekolah, SET NULL |
| origin_school_name | VARCHAR(150) | yes | | free text when not in the list |
| origin_school_npsn | VARCHAR(8) | yes | | copied from the list |
| origin_school_type | VARCHAR(10) | yes | | SD, MI, other |
| graduation_year | SMALLINT UNSIGNED | yes | | |
| has_guardian | TINYINT(1) | no | 0 | D-107 |
| contact_phone | VARCHAR(20) | no | | main WhatsApp number |
| contact_phone_owner | VARCHAR(10) | no | | father, mother, guardian, other (D-120) |
| alt_phone | VARCHAR(20) | yes | | D-120 |
| contact_email | VARCHAR(100) | yes | | |
| status | VARCHAR(20) | no | `registered` | registered, verified, cancelled |
| document_status | VARCHAR(20) | no | `incomplete` | incomplete, pending, to_follow, complete |
| test_status | VARCHAR(20) | no | `unscheduled` | unscheduled, scheduled, present, absent, finished |
| result_status | VARCHAR(20) | no | `none` | none, published |
| reregistration_status | VARCHAR(20) | no | `belum` | belum, dalam_proses, sudah, mengundurkan_diri, batal |
| payment_status | VARCHAR(20) | no | `belum_bayar` | belum_bayar, cicilan, lunas, lebih_bayar, bebas_biaya |
| equipment_status | VARCHAR(20) | no | `belum` | belum, sebagian, lengkap |
| administration_status | VARCHAR(20) | no | `belum_lengkap` | belum_lengkap, lengkap, ditutup |
| interview_status | VARCHAR(30) | no | `belum` | belum, dalam_proses, selesai, pengecualian_disetujui |
| possible_duplicate | TINYINT(1) | no | 0 | |
| access_token_hash | CHAR(64) | yes | | sha256 of the private link token (D-008) |
| notes | TEXT | yes | | staff only |
| created_by | INT UNSIGNED | yes | | → users, SET NULL; staff on the backup form |
| registered_at | DATETIME | no | | decides the wave (server time) |

Indexes: (academic_year_id, status), (academic_year_id, wave_id), (academic_year_id, class_type_id), (contact_phone).
The area statuses are kept in step by the services that own each area; `registration_history` records every change.

### `registration_history` (C)

| Column | Type | Null | Default | Note |
| --- | --- | --- | --- | --- |
| registration_id | INT UNSIGNED | no | | → registrations, CASCADE |
| area | VARCHAR(30) | no | | class, wave, status, document_status, … |
| from_value, to_value | VARCHAR(60) | yes | | codes or ids |
| reason | VARCHAR(255) | yes | | required for class and wave changes and exceptions |
| changed_by | INT UNSIGNED | yes | | → users, SET NULL; NULL = applicant or system |

Index: (registration_id, created_at).

### `consent_records` (C) — D-116, never deleted

| Column | Type | Null | Default | Note |
| --- | --- | --- | --- | --- |
| registration_id | INT UNSIGNED | no | | → registrations, RESTRICT |
| statement_id | INT UNSIGNED | yes | | → class_statements, SET NULL |
| statement_code | VARCHAR(40) | no | | snapshot |
| text | TEXT | no | | snapshot of the sentence shown |
| version | SMALLINT UNSIGNED | no | | snapshot |
| answer | TINYINT(1) | no | | 1 = ticked |
| answered_at | DATETIME | no | | |
| ip_address | VARCHAR(45) | yes | | |
| user_agent | VARCHAR(255) | yes | | |

## 3. Documents — D-118

### `document_types` (kept; new columns)

Existing: code, name (+en, ar), description (+en, ar), is_required, may_follow, max_size_kb, extensions,
template_path, template_name, template_enabled, template_label (+en, ar), sort_order, is_active, T, S. New:

| Column | Type | Null | Default | Note |
| --- | --- | --- | --- | --- |
| kind | VARCHAR(6) | no | `upload` | upload, paper |
| in_form | TINYINT(1) | no | 0 | asked inside the registration form (letter, photo) |
| due_self | VARCHAR(16) | no | `registration` | registration, reregistration, none (self-registered) |
| due_assisted | VARCHAR(16) | no | `registration` | same, for "dibantu" |
| show_on_card | TINYINT(1) | no | 0 | the photo type prints on the card |

### `student_documents` (T) — replaces `applicant_documents`

| Column | Type | Null | Default | Note |
| --- | --- | --- | --- | --- |
| registration_id | INT UNSIGNED | no | | → registrations, CASCADE |
| student_id | INT UNSIGNED | no | | → students, CASCADE; "never asked again" lookup |
| document_type_id | INT UNSIGNED | no | | → document_types, RESTRICT; unique with registration_id |
| status | VARCHAR(20) | no | `belum` | belum, diunggah, diterima, ditolak, perlu_diperbaiki |
| current_version_id | INT UNSIGNED | yes | | → student_document_versions, SET NULL |
| received_at | DATETIME | yes | | paper received |
| received_by | INT UNSIGNED | yes | | → users, SET NULL |
| receipt_note | VARCHAR(255) | yes | | |
| verified_by | INT UNSIGNED | yes | | → users, SET NULL |
| verified_at | DATETIME | yes | | |
| note | VARCHAR(255) | yes | | reason shown to the applicant when rejected |

### `student_document_versions` (C)

| Column | Type | Null | Default | Note |
| --- | --- | --- | --- | --- |
| student_document_id | INT UNSIGNED | no | | → student_documents, CASCADE |
| file_path | VARCHAR(255) | no | | under `writable/uploads/`, never public |
| original_name | VARCHAR(200) | no | | |
| mime | VARCHAR(100) | no | | |
| size_bytes | INT UNSIGNED | no | | |
| sha256 | CHAR(64) | yes | | NULL only for files moved from `applicant_documents` that could not be read |
| uploaded_by | INT UNSIGNED | yes | | → users, SET NULL; NULL = applicant |

### `upload_drafts` (C)

| Column | Type | Null | Default | Note |
| --- | --- | --- | --- | --- |
| draft_token | CHAR(64) | no | | sha256 of the form's draft token; index |
| document_type_id | INT UNSIGNED | no | | → document_types, CASCADE |
| file_path, original_name, mime | VARCHAR | no | | as above |
| size_bytes | INT UNSIGNED | no | | |
| expires_at | DATETIME | no | | +24 h; `spmb:bersihkan-draf` deletes file and row |

## 4. Tests, scores and results — D-123, D-124

Changed tables: `test_sessions.academic_year` (VARCHAR) → `academic_year_id` INT UNSIGNED → academic_years;
`test_sessions.wave_id` → registration_waves; `test_assignments.applicant_id` and
`test_schedule_changes.applicant_id` → `registration_id` → registrations; `test_assignments.status` adds `finished`.
`card_tokens.applicant_id` → `registration_id`.

### `test_components` (S)

| Column | Type | Null | Default | Note |
| --- | --- | --- | --- | --- |
| academic_year_id | INT UNSIGNED | no | | → academic_years, RESTRICT |
| code | VARCHAR(30) | no | | unique with academic_year_id |
| name | VARCHAR(80) | no | | "Baca Al-Qur'an" |
| kind | VARCHAR(6) | no | `score` | score, grade |
| min_score, max_score | DECIMAL(6,2) | yes | | for score |
| weight | DECIMAL(5,2) | yes | | NULL = not in the weighted total |
| grade_options | JSON | yes | | for grade: ["A","B","C"] |
| sort_order | SMALLINT UNSIGNED | no | 0 | |
| is_active | TINYINT(1) | no | 1 | |

### `test_results` (T)

| Column | Type | Null | Default | Note |
| --- | --- | --- | --- | --- |
| registration_id | INT UNSIGNED | no | | → registrations, CASCADE |
| component_id | INT UNSIGNED | no | | → test_components, RESTRICT; unique with registration_id |
| session_id | INT UNSIGNED | yes | | → test_sessions, SET NULL; roster the value was entered from (stage 12) |
| score | DECIMAL(6,2) | yes | | |
| grade | VARCHAR(10) | yes | | |
| note | VARCHAR(255) | yes | | |
| status | VARCHAR(10) | no | `draft` | draft, approved, published |
| version | SMALLINT UNSIGNED | no | 1 | |
| entered_by, approved_by | INT UNSIGNED | yes | | → users, SET NULL |
| approved_at, published_at | DATETIME | yes | | |

### `test_result_versions` (C)

test_result_id (→ test_results, CASCADE), version (unique with test_result_id), score, grade, status, note, reason
(why an approved or published value was reopened; stage 12), changed_by (→ users, SET NULL). Insert-only.

### `test_summaries` (T)

| Column | Type | Null | Default | Note |
| --- | --- | --- | --- | --- |
| registration_id | INT UNSIGNED | no | | → registrations, CASCADE; unique |
| total | DECIMAL(8,2) | yes | | |
| weighted_total | DECIMAL(8,2) | yes | | |
| recommendation | VARCHAR(255) | yes | | committee note; never decides admission alone |
| status | VARCHAR(10) | no | `draft` | draft, approved, published |
| published_at | DATETIME | yes | | |

### `announcements` (S)

| Column | Type | Null | Default | Note |
| --- | --- | --- | --- | --- |
| academic_year_id | INT UNSIGNED | no | | → academic_years, RESTRICT |
| wave_id | INT UNSIGNED | yes | | → registration_waves, SET NULL |
| kind | VARCHAR(10) | no | `general` | general, result |
| slug | VARCHAR(120) | no | | unique; Indonesian |
| title, title_en, title_ar | VARCHAR(200) | no / yes | | |
| body, body_en, body_ar | MEDIUMTEXT | no / yes | | Markdown |
| audience | JSON | yes | | result announcements: filter (wave, class, session, ids) |
| status | VARCHAR(10) | no | `draft` | draft, approved, published |
| approved_by | INT UNSIGNED | yes | | → users, SET NULL |
| approved_at | DATETIME | yes | | |
| publish_at | DATETIME | yes | | visible from this time when approved (checked at query time) |
| published_at | DATETIME | yes | | set by `pengumuman:terbitkan` |
| created_by | INT UNSIGNED | yes | | → users, SET NULL |
| deleted_at | DATETIME | yes | | soft delete |

### `admission_results` (T)

| Column | Type | Null | Default | Note |
| --- | --- | --- | --- | --- |
| registration_id | INT UNSIGNED | no | | → registrations, CASCADE; unique |
| announcement_id | INT UNSIGNED | yes | | → announcements, SET NULL |
| outcome | VARCHAR(20) | no | | codes from settings (e.g. diterima, cadangan, tidak_diterima) |
| class_type_id | INT UNSIGNED | yes | | → class_types, SET NULL; class placed in |
| note | VARCHAR(255) | yes | | shown to the applicant |
| status | VARCHAR(10) | no | `draft` | draft, approved, published |
| publish_at | DATETIME | yes | | copied from the announcement when attached |
| decided_by | INT UNSIGNED | yes | | → users, SET NULL |
| approved_by | INT UNSIGNED | yes | | → users, SET NULL |
| approved_at, published_at | DATETIME | yes | | |

## 5. Re-registration and interview — D-126, D-127

### `reregistrations` (T)

| Column | Type | Null | Default | Note |
| --- | --- | --- | --- | --- |
| registration_id | INT UNSIGNED | no | | → registrations, CASCADE; unique |
| status | VARCHAR(20) | no | `belum` | mirrors `registrations.reregistration_status` |
| exception_reason | VARCHAR(255) | yes | | |
| started_at, confirmed_at | DATETIME | yes | | |
| started_by, confirmed_by | INT UNSIGNED | yes | | → users, SET NULL |
| proof_number | VARCHAR(30) | yes | | unique; `DU-<start year>-<NNNN>`, counter `proof:<year_id>` (D-160) |
| notes | TEXT | yes | | |

### `reregistration_documents` (T) — paper originals (D-160, stage 15)

| Column | Type | Null | Default | Note |
| --- | --- | --- | --- | --- |
| registration_id | INT UNSIGNED | no | | → registrations, CASCADE |
| document_type_id | INT UNSIGNED | no | | → document_types, RESTRICT; unique with registration_id |
| received_at / received_by | DATETIME / INT UNSIGNED | yes | | original received; → users, SET NULL |
| returned_at / returned_by | DATETIME / INT UNSIGNED | yes | | original given back; → users, SET NULL |
| note | VARCHAR(255) | yes | | |

### `interviews` (T) — permission `wawancara.view` / `wawancara.edit`

| Column | Type | Null | Default | Note |
| --- | --- | --- | --- | --- |
| registration_id | INT UNSIGNED | no | | → registrations, CASCADE; unique |
| status | VARCHAR(30) | no | `belum` | belum, dalam_proses, selesai, pengecualian_disetujui |
| interviewer_id | INT UNSIGNED | yes | | → users, SET NULL |
| started_at, finished_at | DATETIME | yes | | |
| notes | TEXT | yes | | |
| exception_reason | VARCHAR(255) | yes | | |

### `interview_guardians` (T)

| Column | Type | Null | Default | Note |
| --- | --- | --- | --- | --- |
| interview_id | INT UNSIGNED | no | | → interviews, CASCADE |
| guardian_id | INT UNSIGNED | no | | → guardians, CASCADE; unique with interview_id |
| occupation_id | INT UNSIGNED | yes | | → occupations, SET NULL |
| occupation_other | VARCHAR(60) | yes | | |
| education_level_id | INT UNSIGNED | yes | | → education_levels, SET NULL |
| income_status | VARCHAR(16) | no | `unknown` | known, no_income, unknown, not_applicable |
| income_amount | DECIMAL(14,2) | yes | | per month; never with a band |
| income_band_id | INT UNSIGNED | yes | | → income_bands, SET NULL; never with an amount |
| dependants | TINYINT UNSIGNED | yes | | |

### Lists: `occupations`, `education_levels`, `income_bands` (S)

label VARCHAR(80), label_en, label_ar, sort_order, is_active; `income_bands` also min_amount, max_amount DECIMAL(14,2) NULL.

## 6. Payments — D-128

### `fee_components` (S)

academic_year_id (→ academic_years, RESTRICT), name VARCHAR(100), amount DECIMAL(14,2), class_type_id (→ class_types,
SET NULL; NULL = every class), is_required TINYINT(1) default 1, sort_order, is_active.

### `fee_discounts` (S)

academic_year_id (→ academic_years, RESTRICT), name VARCHAR(100), kind VARCHAR(7) (percent, amount), value
DECIMAL(14,2), is_scholarship TINYINT(1), is_active.

### `invoices` (T)

| Column | Type | Null | Default | Note |
| --- | --- | --- | --- | --- |
| registration_id | INT UNSIGNED | no | | → registrations, RESTRICT; unique |
| number | VARCHAR(30) | no | | unique; counter `invoice:<year_id>` |
| total, discount_total, net_total | DECIMAL(14,2) | no | 0 | from the lines |
| paid_total | DECIMAL(14,2) | no | 0 | payments − refunds ± corrections |
| status | VARCHAR(20) | no | `belum_bayar` | from the balance; mirrors `registrations.payment_status` |
| issued_at | DATETIME | no | | |
| issued_by | INT UNSIGNED | yes | | → users, SET NULL |

### `invoice_lines` (C)

invoice_id (→ invoices, CASCADE), fee_component_id (→ fee_components, SET NULL), name VARCHAR(100) and amount
DECIMAL(14,2) as a snapshot, discount_id (→ fee_discounts, SET NULL), discount_amount DECIMAL(14,2) default 0.

### `invoice_installments` (T)

invoice_id (→ invoices, CASCADE), sequence TINYINT UNSIGNED (unique with invoice_id), amount DECIMAL(14,2), due_on DATE.

### `payments` (C)

| Column | Type | Null | Default | Note |
| --- | --- | --- | --- | --- |
| invoice_id | INT UNSIGNED | no | | → invoices, RESTRICT |
| number | VARCHAR(30) | no | | receipt number, unique; counter `receipt:<year_id>` |
| amount | DECIMAL(14,2) | no | | > 0 |
| method | VARCHAR(10) | no | | cash, transfer |
| reference | VARCHAR(100) | yes | | bank reference |
| proof_path | VARCHAR(255) | yes | | private upload |
| paid_at | DATETIME | no | | |
| received_by | INT UNSIGNED | no | | → users, RESTRICT |
| verified_by | INT UNSIGNED | yes | | → users, SET NULL |
| verified_at | DATETIME | yes | | |
| idempotency_key | CHAR(36) | no | | unique; from the form, stops double posting |

### `payment_adjustments` (T) — corrections and refunds, never deletes

invoice_id (→ invoices, RESTRICT), payment_id (→ payments, SET NULL), kind VARCHAR(10) (correction, refund),
amount DECIMAL(14,2) (signed for corrections), reason VARCHAR(255), status VARCHAR(10) (pending, approved,
rejected), requested_by, approved_by (→ users), approved_at.

## 7. Equipment — D-129

### `equipment_items` (S)

name VARCHAR(80) (+en, ar), unit VARCHAR(20) ("potong", "pasang", "meter"), has_variants TINYINT(1), sort_order,
is_active. Seeded by the branding pack (first client's ten items), not by code.

### `equipment_variants` (S)

item_id (→ equipment_items, CASCADE), label VARCHAR(30) ("S", "M", "36"; one variant "Standar" when the item has
no sizes), stock INT (cached sum of `stock_movements`, never below 0), sort_order, is_active.

### `equipment_packages` (S) and `equipment_package_items` (T)

Packages: academic_year_id (→ academic_years), name VARCHAR(80), class_type_id (→ class_types, SET NULL), gender
CHAR(1) NULL (L, P, NULL = both), is_active. Package items: package_id (→ equipment_packages, CASCADE), item_id
(→ equipment_items, RESTRICT), quantity SMALLINT UNSIGNED.

### `equipment_entitlements` (T)

registration_id (→ registrations, CASCADE), item_id (→ equipment_items, RESTRICT), variant_id (→ equipment_variants,
SET NULL; chosen size), quantity SMALLINT UNSIGNED, received_quantity SMALLINT UNSIGNED default 0, is_extra
TINYINT(1) (extra item for this student), status VARCHAR(10) (belum, sebagian, lengkap). Unique (registration_id,
item_id, is_extra).

### `equipment_movements` (C)

entitlement_id (→ equipment_entitlements, RESTRICT), kind VARCHAR(10) (handover, return, exchange), quantity
SMALLINT UNSIGNED, variant_id (→ equipment_variants, RESTRICT), officer_id (→ users, RESTRICT), note VARCHAR(255).

### `stock_movements` (C)

variant_id (→ equipment_variants, RESTRICT), kind VARCHAR(10) (in, out, correction), quantity INT (signed),
equipment_movement_id (→ equipment_movements, SET NULL), reason VARCHAR(255), officer_id (→ users, RESTRICT).
Written in the same transaction as the hand-over, with the variant row locked.

## 8. Notifications — D-125

### `notification_templates` (S)

code VARCHAR(40) unique (fixed slug), channel VARCHAR(10) (whatsapp), name VARCHAR(100), body TEXT with `{nama}`-style
placeholders (closed list, D-158), event VARCHAR(30) NULL (`registration_received`, `result_published`; null = picked
on Kirim Pesan), provider_template_name VARCHAR(100) NULL, is_active, timestamps, deleted_at.

### `notification_batches` (T) — stage 14, D-158

template_id (→ notification_templates, SET NULL), kind VARCHAR(10) (`manual` | `event`), event VARCHAR(30) NULL,
title VARCHAR(150), audience JSON NULL (filters or picked registration ids, one-time key), total, skipped INT
UNSIGNED, scheduled_at DATETIME NULL, created_by (→ users, SET NULL), timestamps.

### `notifications` (T)

| Column | Type | Null | Default | Note |
| --- | --- | --- | --- | --- |
| batch_id | INT UNSIGNED | yes | | → notification_batches, SET NULL |
| template_id | INT UNSIGNED | yes | | → notification_templates, SET NULL |
| registration_id | INT UNSIGNED | yes | | → registrations, SET NULL |
| recipient_phone | VARCHAR(20) | no | | digits with country code (628…) |
| payload | JSON | no | | values for the placeholders (whitelist only) |
| body | TEXT | no | | rendered text, as sent |
| status | VARCHAR(10) | no | `queued` | queued, sending, sent, delivered, read, failed |
| attempts | TINYINT UNSIGNED | no | 0 | |
| dedupe_key | CHAR(64) | no | | unique (template + registration + event or `batch:<id>`) |
| driver | VARCHAR(20) | yes | | `fake`, `fonnte` |
| provider_message_id | VARCHAR(100) | yes | | index |
| error | VARCHAR(255) | yes | | |
| scheduled_at, next_attempt_at, locked_at, sent_at, delivered_at, read_at | DATETIME | yes | | not before, backoff, worker claim, times |
| created_by | INT UNSIGNED | yes | | → users, SET NULL |

### `notification_events` (C)

notification_id (→ notifications, SET NULL), provider VARCHAR(30), event VARCHAR(30), raw JSON, received_at
DATETIME (webhook log).

## 9. Old → new

| Old | New |
| --- | --- |
| `applicants` identity columns | `students` |
| `applicants.father_*`, `mother_*`, `guardian_*` names | `guardians` |
| `applicants.*_occupation`, `*_income` | `interview_guardians` (status `unknown` when empty) |
| `applicants.parent_phone`, `parent_email` | `registrations.contact_phone` (owner `other` until known), `contact_email` |
| `applicants.previous_school_*` | `registrations.origin_school_*` |
| `applicants.method` online/offline | `registrations.channel` public/admin; `method` = mandiri (online) or dibantu (offline) |
| `applicants` rest | `registrations` (same id) |
| `waves` | `registration_waves` (dates → 00:00 / 23:59 WIB) |
| `applicant_documents` | `student_documents` (one per child and type, with the id of its current row) + one `student_document_versions` row per stored file; status pending → diunggah, valid → diterima, invalid → perlu_diperbaiki, to_follow → belum |
| `registration_counters.scope` = year code | `year:<academic_year_id>` (`all` unchanged) |
| `audit_logs.subject_type` applicants, applicant_documents, waves | registrations, student_documents, registration_waves (ids unchanged) |
| setting `Pendaftaran.academicYear`, `*.academic_year` strings | `academic_years` |
