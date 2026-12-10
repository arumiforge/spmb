# Pendaftaran (registration)

> **Overhaul (D-144):** stage 3 replaced `applicants` and `waves` with the tables in `docs/data-dictionary.md` and removed the pages below; the settings pages came back in React in stage 4 (D-145, routes below); the public form `/daftar` came back in stage 5 (section "Public form" below); applicant access (`/cek-status`, the private link, the status page and the correction form) came back in stage 6 (section "Applicant access" below, D-148); the staff pages return in stage 8. Services: `RegistrationService`, `RegistrationNumber`, `WaveResolver`, `WaveRules`, `RegistrationStatus`, `RegistrationHistory`.

Waves, registration numbers, the online and offline form, duplicate warnings,
the public status check and the applicant's own page. Requirements FR-REG-01…05,
FR-REG-07; decisions D-008, D-031, D-032, D-034, D-037.

## Routes

| URL | Who | What |
| --- | --- | --- |
| `GET /daftar` | public | React `Pendaftaran/daftar` (SSR, ID/EN/AR): class choice, method question and the five steps, or the closed state (see "Public form" below) |
| `POST /daftar` | public | Sends the form (Inertia visit); validation problems come back in the shared `errors` prop, success redirects to `/daftar/selesai` |
| `POST /daftar/berkas` | public | Upload draft: multipart `document_type_id` + `berkas` → 200 `{upload}` or 422/429 `{message}` |
| `POST /daftar/berkas/hapus` | public | Removes this form's upload draft of `document_type_id` → 200 `{ok: true}` |
| `GET /daftar/selesai` | public (once) | Success page: number, private link (shown once), next steps |
| `GET /cek-status` | public | React `Pendaftaran/CekStatus` (SSR, ID/EN/AR); with a grant it redirects to `/cek-status/data` |
| `POST /cek-status` | public | Number + date of birth, throttled per IP (`statusCheckAttempts` per minute, also with the right data); one message for every miss (flash `check_error`) |
| `GET /tautan/<token>` | public | Private link → grant + audit `status_checked`, then `/cek-status/data`; own throttle bucket (2 × `statusCheckAttempts`) |
| `GET /cek-status/data` | applicant grant | React `Pendaftaran/CekStatusData`: facts, status per area, card, test schedule, documents, contact; `Cache-Control: private, no-store` |
| `POST /cek-status/berkas` | applicant grant | JSON upload (`document_type_id` + `berkas`) for an upload type that is `belum`, `ditolak` or `perlu_diperbaiki` → 200 `{message}` or 401/422/429 `{message}` |
| `GET/POST /cek-status/ubah` | applicant grant | React `Pendaftaran/CekStatusUbah`: address and contact fields (`RegistrationForm::SELF_EDITABLE`), audited by the models; refused for cancelled registrations |
| `POST /cek-status/keluar` | applicant grant | Ends the grant |
| `GET /admin/pendaftar` | `pendaftar.view` | List; search (name, number, NISN, NIK) and filters `gelombang`, `cara`, `status`, `berkas`, `ganda` in the query string; NIK masked |
| `GET/POST /admin/pendaftar/tambah` | `pendaftar.create` | Offline form; staff confirm when duplicates are found |
| `GET /admin/pendaftar/<id>` | `pendaftar.view` | Detail + `module_panels('applicant_admin', ['applicant' => $row])` |
| `GET/POST /admin/pendaftar/<id>/ubah` | `pendaftar.edit` | Edit all fields, wave and staff notes |
| `POST /admin/pendaftar/<id>/status` | `pendaftar.edit` | registered / verified / cancelled (+ note) |
| `POST /admin/pendaftar/<id>/data-ganda` | `pendaftar.edit` | Duplicate reviewed (note required) |
| `POST /admin/pendaftar/<id>/tautan` | `pendaftar.edit` | New private link (old one stops working), shown once to staff with a WhatsApp button |
| `POST /admin/pendaftar/<id>/hapus` | `pendaftar.delete` | Soft delete; the number is never reused |
| `GET/POST /admin/pengaturan/tahun-ajaran`, `POST …/<id>`, `…/<id>/jadikan-aktif`, `…/<id>/hapus` | `pengaturan.pendaftaran` | React `Pendaftaran/Pengaturan/TahunAjaran`: academic years (draft, active, archived), exactly one current; delete only while unused |
| `GET/POST /admin/pengaturan/kelas`, `POST …/<id>`, `…/<id>/urutan`, `…/<id>/hapus`; `POST …/kelas/pernyataan[/<id>[/urutan, /hapus]]` | `pengaturan.pendaftaran` | React `Pendaftaran/Pengaturan/Kelas`: classes (code 0–9 = `{K}`) and statements (every class or one; a text change bumps the version, D-116) |
| `GET/POST /admin/pengaturan/gelombang?tahun=<id>`, `POST …/<id>`, `…/<id>/hapus` | `pengaturan.pendaftaran` | React `Pendaftaran/Pengaturan/Gelombang`: waves with times (WaveRules: number 1–9, no overlap), dates, quota modes, status from WaveResolver; delete only while unused |
| `GET/POST /admin/pengaturan/pendaftaran` | `pengaturan.pendaftaran` | React `Pendaftaran/Pengaturan/Pendaftaran`: online switch, number format with live preview, usage and the 90% warning, number scope, field modes (`Pendaftaran.formFields`, registry `Libraries/FormFields`) |

Other modules add `admin/pendaftar/<id>/berkas/…` and `admin/pendaftar/<id>/kartu…` in their own route files.

## Services and models (interfaces for other modules)

| Piece | Notes |
| --- | --- |
| `Services\RegistrationNumber::next(string $academicYear): string` | Locks `registration_counters` (`SELECT … FOR UPDATE`, row inserted if missing); skips numbers that exist (also deleted). `format()`, `isValidFormat()`, `scope()` are static helpers |
| `Services\ApplicantService::register(array $data, string $method, ?int $staffId): array` | `['applicant', 'token', 'duplicates']`; number + insert in one transaction; wave from `WaveModel::current()` (offline: chosen `wave_id`, else today's, else none); throws `Exceptions\RegistrationClosed` (`switched_off`, `no_wave`, `full`) online |
| `ApplicantService::update()`, `changeStatus()`, `reviewDuplicate()`, `renewPrivateLink()`, `onlineClosedReason()` | All writes through `ApplicantModel` (audited) |
| `Services\DuplicateChecker::find(array $data, ?int $exceptId = null)` | NIK, NISN, `name_key` + `birth_date`, same academic year, not deleted; rows carry `reasons` (`nik`, `nisn`, `name`). `nameKey()` normalises names |
| `Services\ApplicantStats::summary()` | Dashboard counts (cancelled and deleted excluded) |
| `Models\ApplicantModel::findByNumberAndBirthDate()`, `findByAccessToken()`, `maskNik()` | |
| `Models\WaveModel::current(?DateTimeInterface)`, `forYear()`, `overlapping()`, `isFull()`, `applicantCount()`, `years()` | |
| `Libraries\ApplicantForm` | Field modes (core / configurable / hidden), cleaning, validation rules and messages; `SECTIONS` + `sections()` / `sectionOf()` (form sections = wizard steps), `GUARDIAN`, `asksGuardian()`, `fieldsToCheck()` (guardian answer) |

Events (`CodeIgniter\Events\Events`): `applicant_registered(array $applicant)`,
`applicant_status_changed(array $applicant, string $oldStatus)`.

Audit events: `applicant_registered`, `applicant_status_changed`, `duplicate_reviewed`,
`status_checked` (number + birth date or private link), `private_link_created`,
`settings_updated` (subject `Pendaftaran`), plus `created/updated/deleted` from the models.

## Settings (`setting('Pendaftaran.*')`, defaults in `app/Config/Pendaftaran.php`)

`academicYear`, `numberFormat` (`{YEAR}`, `{YY}`, `{0…0}`, optional `{ACAK}`/`{ACAK:1…5}` random
characters without look-alikes; one sequence token, at most one random token, max 30 characters, D-049),
`numberScope` (`year` default, restarts each academic year | `never` → counter scope `all`), `onlineOpen`,
`requiredFields`, `hiddenFields`, `staffOnlyFields` (not on the public form, filled by staff), `occupationOptions`,
`incomeOptions` (dropdown lists, Dapodik categories by default, D-048), `statusCheckAttempts`, `applicantSessionMinutes`.

Waves carry `quota`, `quota_mode` (`none` information only | `close` online closes at the quota | `online_limit`
online closes at `online_quota`; D-047) and `online_quota`.

Always required: full name, gender, birth place and date, address, parent WhatsApp
number, previous school (list entry or free text) and at least one of father,
mother or guardian name (one of the three always stays on the form).

## Guardian question ("Ada wali?")

The parents section is grouped (Ayah, Ibu, Wali, Kontak orang tua atau wali). Before the guardian fields
the form asks "Apakah calon murid tinggal bersama atau diasuh oleh wali?" with two large radio cards,
**Tidak ada wali** (default) and **Ada wali** (`has_guardian` = 0 / 1).

- With JavaScript the guardian fields show (and are enabled) only after "Ada wali"; without JavaScript all fields show
  with a note to fill them only for "Ada wali".
- Server side (`ApplicantForm::clean()` + `fieldsToCheck()`, used by the public form and the staff forms): "Tidak ada
  wali" clears the guardian fields (null) and skips their validation, even when the school marked them required.
  "Ada wali" checks the guardian fields the school marked required (`requiredFields`) **and always the guardian's
  name**. When no answer is posted but a guardian field is filled in, the answer counts as "Ada wali".
- Column `applicants.has_guardian` (TINYINT, nullable: null = not asked because no guardian field is on the form).
  Migration `AddHasGuardianToApplicants` backfills existing rows: 1 when any guardian field holds a value, else 0.
- The applicant's own page and the staff detail page show "Wali: Ada wali / Tidak ada wali"; with "Tidak ada wali"
  the (empty) guardian rows are left out. Audited like every applicant field (label "Ada wali").

## Public form `/daftar` (overhaul stage 5)

One React page (`Pages/daftar`, props contract in `Pages/daftar/types.ts`, texts in `Language/{id,en,ar}/Daftar.php`),
server-rendered, controller `Controllers\Daftar`. Decisions D-107, D-115…D-121, D-145.

**Before the steps.** The visitor picks a class (D-115; cards from the active `class_types` in order, each with
"Pilih kelas ini") and answers "Siapa yang mengisi formulir ini?" (`method` = `mandiri` | `dibantu`, D-119; stored
as information only, never a permission, and it does not mark paper documents as received). "Mulai isi formulir"
opens step 1; "Ganti kelas" goes back to the class choice.

**Steps** (stepper "Langkah N dari 5" on phones; "Lanjut" checks the current step before moving on):

| # | Step (`steps.*`) | FormFields sections | Notes |
| --- | --- | --- | --- |
| 1 | Data calon murid (`identitas`) | `student`, `address` | Region selects province → regency → district → village when the region list is loaded (`links.regionChildren`) |
| 2 | Sekolah asal (`sekolah`) | `school` | SD/MI search (`links.schoolSearch`, ≥ 2 letters) or the typed name (`origin_school_id` empty); NPSN and school type are copied from the list |
| 3 | Orang tua atau wali (`ortu`) | `parents`, `contact` | Guardian question `has_guardian` 0/1 (D-107, see above); main WhatsApp number and its owner |
| 4 | Berkas (`berkas`) | — | In-form documents as upload drafts (below) |
| 5 | Periksa dan kirim (`konfirmasi`) | — | Summary with "Ubah" per step, the statements and "Kirim Pendaftaran" |

**Field modes.** The page receives `fields` = the FormFields keys whose mode (`Pendaftaran.formFields`, D-145) is
`required` or `optional`; `staff` and `hidden` fields are never sent, shown or accepted. Core fields are always
required; at least one of father, mother or guardian name is needed ("Isi nama salah satu: ayah, ibu, atau wali.");
with "Ada wali" the guardian's name is required. The server validates with the same modes.

**Statements (D-116).** The last step lists every active statement with `classTypeId` null plus those of the chosen
class (demo: `data_benar` for every class, `siap_mondok` for Kelas Tahfidz). All start unticked; "Kirim Pendaftaran"
stays disabled until every required statement is ticked and turns off again when one is unticked. Changing the class
or any value clears the ticks and shows `statements.reset`. The server applies the same rule (`statements` = ids of
the ticked statements): a missing required tick answers with the `statements` error and **no number is issued**.
Each answer is stored in `consent_records` with text, version and time. The privacy and WhatsApp notes are
information, not ticks.

**Upload drafts (D-118).** Step 4 shows each active document type with `in_form = 1` (kind upload; demo: `foto`
JPG/PNG ≤ 2 MB and `sk-aktif` PDF/JPG/PNG ≤ 5 MB, both required) as a FileDrop with its formats and size, the
template download ("Unduh contoh surat") and the notice "Surat dengan format dari SD/MI juga diterima." when the type
has an example file. Each file is posted on its own to `POST /daftar/berkas` and kept by `Berkas\Services\UploadDrafts`
under the form's random draft token (only its SHA-256 is stored); a new file of the same type replaces the draft,
`POST /daftar/berkas/hapus` removes it. Drafts already held come back as `uploads` after a reload. Drafts expire after
24 hours (`UploadDrafts::LIFETIME`; `php spark spmb:bersihkan-draf` removes expired ones). On send, a required
in-form type without a draft answers with `documents.<documentTypeId>` and **no number is issued**; on success
`UploadDrafts::attach()` turns the drafts into the registration's documents. Paper documents are never in the form.

**Browser draft.** Typed values (not files) are kept in the browser until the form is sent ("Isian disimpan
sementara di perangkat ini sampai dikirim."); a later visit restores them with a notice; "Kosongkan formulir" clears
them after a confirmation (uploaded files stay).

**Closed states** (`closed` prop, every other prop may then be empty): `switched_off` (online switch
`Pendaftaran.onlineOpen` off), `no_wave` (no wave open now; `nextWave` names the next wave of the year with its
opening time), `full` (the wave's quota closes online registration, D-047), `sequence_full` (the number sequence
reached its last number, D-117). The page shows the reason, "Lihat jadwal pendaftaran" and "Kembali ke beranda".
A form sent after the wave closed answers with `errors.closed`.

**Saving.** `RegistrationService` issues the number (D-117) and sets the wave from the server time of saving
(D-121) and saves the student, guardians and consent records; then the drafts are attached. Other answers:
`errors.tooMany` (throttled), `errors.expired` (the page's security token is too old).

**Success page `/daftar/selesai`** (`DaftarSelesaiProps`): the registration number, name, class and wave; the private
link (D-008), shown once, with "Jangan bagikan ke orang lain"; next steps: check the status, the paper documents to
bring with their due time by method (`due_self` / `due_assisted`: "secepatnya" at registration, "saat daftar ulang"),
the "Jadwal tes pemetaan akan diinformasikan …" line when the wave's `test_schedule_pending` flag is on, and "hubungi
panitia" for wrong data. "Salin" copies the number and link; "Cetak halaman ini" prints.

**End-to-end test.** `tests/e2e/daftar.e2e.test.mjs` (Playwright, `tests/e2e/README.md`) registers one Reguler and one
Tahfidz child through the page above on the demo data; the stable hooks are the `data-testid` attributes
`daftar-class-<code>`, `daftar-start`, `daftar-next`, `daftar-school-search`, `daftar-school-manual`,
`daftar-doc-<code>` (+ `-done`), `daftar-statement-<code>`, `daftar-submit`, `daftar-number` and `daftar-link`.

## Address from the region list (D-111)

When the Referensi module is on and the national region list is loaded, the address section of the public form,
the offline add/edit form and the correction page shows the Referensi address picker
(`Modules\Referensi\Views\partials\region_picker`, rendered by `partials/applicant_fields.php`): a
"Cari desa atau kelurahan" search plus province → regency/city → district → village selects, with the old text fields
as the fallback without JavaScript and for places not in the list. Details in [referensi.md](referensi.md).

- Columns `applicants.province_code`, `regency_code`, `district_code`, `village_code` (nullable, migration
  `AddRegionCodesToApplicants`; indexes on the last three). `ApplicantForm::REGION_CODES` lists them; they are not
  form fields of their own and follow the modes of `province`, `regency`, `district`, `village`.
- `HandlesApplicantForm::validateApplicant()` runs `Referensi\Libraries\RegionInput::resolve()` before the field
  rules: posted codes must exist and belong together (errors on the text field of that level), and the text columns
  get the official display names ("Kab. Kudus"); with only text posted the text is kept and exact names get their
  codes. `ApplicantService::register()`/`update()` accept the code columns. Changes are audited like every field.
- **Contract with Statistik**: the code columns and the text columns keep these names; the text columns hold display
  names when a region was chosen, otherwise the text as typed.
- `HandlesApplicantForm::regionPickerAvailable()` = module on + list loaded. Without the list the form is unchanged.
- Earlier typed addresses are matched once with `php spark referensi:cocokkan-alamat` or Sekolah Asal → Alamat
  pendaftar (preview, then save).
- `School.regionCode` (Identitas Sekolah) preselects the school's province and regency on a fresh form.

## Rules worth knowing

- Online registration closes per the wave's `quota_mode` (D-047); staff can always register offline.
- The public form never shows another applicant's data: a possible duplicate is only flagged (`possible_duplicate`) and every success page carries the same neutral hint (D-032).
- The private-link token (32 random bytes, base64url) is shown once; only its SHA-256 is stored. Staff can issue a new one.
- Applicants see NIK and KK numbers masked on their own page; staff lists mask NIK, the detail page shows it (`pendaftar.view`).
- The previous school uses the Referensi picker (`Modules\Referensi\Views\partials\school_picker`) when that module is on and the view exists; otherwise free text.
- `Database/Seeds/DemoSeeder`: three waves (first open today), 30 applicants and one complete example applicant
  **"Contoh Lengkap - Aisyah Putri Ramadhani"** (`DemoSeeder::EXAMPLE_NAME`): every field filled in (optional ones,
  guardian, occupations, incomes, staff note), a school from the SD/MI list (a Kudus school first), status verified and,
  when Berkas is on, every active document type uploaded as a generated sample (a portrait for the photo) and marked
  valid. `spmb:install --demo` prints its registration number, date of birth and private link. Idempotent: the 30 only
  for a year without applicants, the example only when no applicant has that name. Addresses use real villages of
  Kudus, Pati, Jepara and Demak with their region codes (`DemoSeeder::VILLAGES`, D-111; the example lives in
  Glantengan, Kota Kudus); three of the 30 have an address typed by hand without codes, to try Alamat pendaftar.

## Languages (D-109)

The registration form, success page, status check and applicant page also answer at `/en/…` and `/ar/…`
([../i18n.md](../i18n.md)): labels, help, steps, summary, consent and validation messages come from
`Language/{en,ar}/Pendaftaran.php` (public keys only), framework validation messages from
`codeigniter4/translations`. Forms post to the prefixed address and redirect back to it; the private link
shown after registering keeps the language. Data the applicant types is stored as typed (school lists such
as occupations and incomes stay as the school wrote them). Waves have optional `name_en/_ar` and
`description_en/_ar` (migration `AddTranslationsToWaves`, Gelombang form → "Terjemahan (tidak wajib)"),
read with `localized($wave, 'name')`. The staff pages stay Indonesian.

## Guides

`Guide/calon-murid.md`, `Guide/panitia.md`, `Guide/admin-sekolah.md`.

## Applicant access (stage 6, D-148)

`Modules\Pendaftaran\Controllers\CekStatus`. Applicants have no account (D-008): a successful lookup, the private
link or a finished registration puts a grant in the PHP session (`service('applicantAccess')`, key
`applicant_access`). Every lookup and link open is audited as `status_checked` on the registration.

- **Lookup**: `RegistrationModel::findByNumberAndBirthDate()`; the number is compared without spaces and in upper
  case. Wrong number, wrong date or both give the same message (`CekStatus.failed`).
- **Throttle**: lookups `cek-status-<md5(ip)>` at `statusCheckAttempts` per minute; private link
  `cek-status-tautan-<md5(ip)>` at twice that; uploads `cek-status-berkas-<md5(ip)>`.
- **Areas**: registration (`applicant` status), documents (Berkas on), test (Tes on), and placeholders for result,
  payment and equipment (group `later`, status null) until stages 13, 16 and 17.
- **Documents**: `PanelData::rows` of the Berkas module. The applicant may upload an upload type when the
  document is missing (`belum`) or the committee asked for a new file (`ditolak`, `perlu_diperbaiki`, shown as
  "Perlu diganti"); other files stay as they are so the committee checks the same file.
- **Test**: the schedule when the wave shows it, otherwise the wave's "akan diinformasikan" flag (D-121).
- **Card**: null without Kartu; `available` with the download link, `waits` (`CardAvailability`) or `cancelled`.
- **Correction form**: `RegistrationForm::SELF_EDITABLE` (address, RT/RW, village … postal code, phones, phone
  owner, email) intersected with the fields visible on the public form, checked with
  `RegistrationForm::checkFields()`. A changed region name clears its `*_code`, because the code no longer
  matches. Saved through `RegistrationService::update()`, so the model audit logs the change.
- Pages and their pure helpers: `Pages/CekStatus*.tsx`, `Pages/cek-status/` (`logic.ts`, `types.ts`); Vitest tests
  next to them; Playwright: `tests/e2e/cek-status.e2e.test.mjs`.

