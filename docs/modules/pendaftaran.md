# Pendaftaran (registration)

> **Overhaul:** stage 3 moved the module to the tables in `docs/data-dictionary.md` (`students`, `guardians`,
> `registrations`, `registration_waves`, `academic_years`, `class_types`, `class_statements`, `consent_records`,
> `registration_history`; D-133, D-144). Every page is React now: settings (stage 4, D-145), `/daftar` (stage 5,
> D-146), applicant access (stage 6, D-148) and the staff pages (stage 8, D-150, section "Staff pages" below).

Academic years, classes and statements, waves, registration numbers, the public and the staff backup form,
duplicate warnings, the status areas and their history, the public status check and the staff pages for
registrations. Requirements FR-REG-01…05, FR-REG-07; decisions D-008, D-031, D-032, D-034, D-115…D-121, D-127.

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
| `GET /admin/pendaftar?tahun=<id>` | `pendaftar.view` | React `Pendaftaran/Admin/Index`: DataTable (TableParams) of one academic year; search number, name, NIK, NISN, phones, origin school; filters `kelas`, `gelombang`, `cara`, `status`, `berkas`, `tes` (Tes on), `ganda`; sort `nomor`, `nama`, `daftar` (default `-daftar`) |
| `GET /admin/pendaftar/unduh` | `pendaftar.export` | XLSX of every row matching the list's year, filters, search and sort (`RegistrationExport`); audit `registrations_exported` |
| `GET /admin/pendaftar/<id>` | `pendaftar.view` | React `Pendaftaran/Admin/Detail`: header with area badges and `ChangeActions`; tabs Data, Berkas, Tes, Riwayat and placeholders Hasil, Daftar ulang, Pembayaran, Perlengkapan; duplicates, private link, WhatsApp, card; `Cache-Control: private, no-store` |
| `POST /admin/pendaftar/<id>/tautan` | `pendaftar.edit` | New private link (the old one stops working), shown once on the detail page (session key `pendaftar_tautan_baru`) |
| `POST /admin/pendaftar/<id>/data-ganda` | `pendaftar.edit` | Duplicate checked (note required), audit `duplicate_reviewed` |
| `GET/POST /admin/pendaftar/tambah` | `pendaftar.create` | React `Pendaftaran/Admin/Form` (create): Formulir Cadangan (D-119), staff-only fields included, any wave of the current year |
| `GET/POST /admin/pendaftar/<id>/ubah` | `pendaftar.edit` | Same page in edit mode: corrects the data; class and wave are changed with their own dialogs |
| `POST /admin/pendaftar/<id>/kelas`, `…/gelombang` | `pendaftar.edit` | Move to another class or wave with a required reason (history + audit; number unchanged) |
| `POST /admin/pendaftar/<id>/status` | `pendaftar.edit` | registered / verified / cancelled; a note is required to cancel |
| `POST /admin/pendaftar/<id>/hapus` | `pendaftar.delete` | Soft delete with a required reason, audit `registration_deleted`; the number is never reused |
| `GET/POST /admin/pengaturan/tahun-ajaran`, `POST …/<id>`, `…/<id>/jadikan-aktif`, `…/<id>/hapus` | `pengaturan.pendaftaran` | React `Pendaftaran/Pengaturan/TahunAjaran`: academic years (draft, active, archived), exactly one current; delete only while unused |
| `GET/POST /admin/pengaturan/kelas`, `POST …/<id>`, `…/<id>/urutan`, `…/<id>/hapus`; `POST …/kelas/pernyataan[/<id>[/urutan, /hapus]]` | `pengaturan.pendaftaran` | React `Pendaftaran/Pengaturan/Kelas`: classes (code 0–9 = `{K}`) and statements (every class or one; a text change bumps the version, D-116) |
| `GET/POST /admin/pengaturan/gelombang?tahun=<id>`, `POST …/<id>`, `…/<id>/hapus` | `pengaturan.pendaftaran` | React `Pendaftaran/Pengaturan/Gelombang`: waves with times (WaveRules: number 1–9, no overlap), dates, quota modes, status from WaveResolver; delete only while unused |
| `GET/POST /admin/pengaturan/pendaftaran` | `pengaturan.pendaftaran` | React `Pendaftaran/Pengaturan/Pendaftaran`: online switch, number format with live preview, usage and the 90% warning, number scope, field modes (`Pendaftaran.formFields`, registry `Libraries/FormFields`) |

Other modules add `admin/pendaftar/<id>/berkas/…` (Berkas), `admin/pendaftar/<id>/kartu…` (Kartu) and
`admin/pendaftar/<id>/tes` (Tes) in their own route files.

## Services and models (interfaces for other modules)

| Piece | Notes |
| --- | --- |
| `Services\RegistrationService::register(array $data, array $options)` | `['registration', 'token', 'duplicates']`. One transaction: number, student, guardians, registration, upload drafts (`draft_token`), consent records, first history row, audit `registration_created`. Options `channel` (`public`/`admin`), `staff_id`, `wave_id` (admin only), `at`, `ip`, `user_agent`. Throws `RegistrationClosed` (`switched_off`, `no_wave`, `full`, `sequence_full`), `StatementsMissing`, `NumberSequenceFull` |
| `RegistrationService::update()`, `changeClass()`, `changeWave()`, `changeStatus()`, `reviewDuplicate()`, `renewPrivateLink()`, `publicClosedReason()` | Writes through audited models; class/wave changes need a reason and keep the number (D-115, D-117, D-121) |
| `Services\RegistrationStatus::change($id, $area, $value, $reason, $by)` | The only writer of the status areas (D-127, `AREAS`, `NEEDS_REASON`); history + event `registration_status_changed` |
| `Services\RegistrationHistory::record()` | `registration_history` rows (the Riwayat tab) |
| `Services\RegistrationNumber` | Tokens `{YEAR}`, `{YY}`, `{G}`, `{K}`, `{NNN}`/`{0…0}`, `{ACAK}`; counter per `year:<id>` (or `all`), row-locked; `usage()` for the 90% warning |
| `Services\WaveResolver`, `WaveRules` | Wave open at a time and its status (belum dibuka, aktif, ditutup, selesai); number 1–9 and no overlap |
| `Services\DuplicateChecker::find(array $data, int $yearId, ?int $exceptId)` | NIK, NISN, `name_key` + birth date in one year, not deleted; rows carry `reasons` |
| `Services\RegistrationStats::summary()`, `breakdown()` | Dashboard counts: totals, per wave, per class, per value of the registration, document and test areas |
| `Services\RegistrationExport` | Rows and XLSX sheet of the staff list (text cells; never income, occupation, interview data or tokens) |
| `Services\WhatsAppLinks` | `wa.me` links with prepared messages (D-125 step 1): number, documents to fix, private link |
| `Services\AdminChanges::props()` | The `changes` prop of the detail page (`AdminChanges` in `Pages/Admin/types.ts`) |
| `Models\RegistrationModel::listing()`, `withStudent()`, `findByNumber()`, `findByNumberAndBirthDate()`, `findByAccessToken()` | Registrations joined with student, year, wave and class |
| `Libraries\FormFields`, `Libraries\RegistrationForm` | Field modes (required, optional, staff, hidden) and the checks of the public form; `new RegistrationForm(null, true)` is the staff mode of the backup form (staff-only fields shown, never required) |

Events (`CodeIgniter\Events\Events`): `registration_created(array $registration)`,
`registration_status_changed(int $id, string $area, string $from, string $to)`.

Audit events: `registration_created`, `duplicate_reviewed`, `private_link_created`, `status_checked`,
`registrations_exported`, `registration_deleted`, `settings_updated` (subject `Pendaftaran`), plus
`created/updated/deleted` from the models.

## Settings (`setting('Pendaftaran.*')`, defaults in `app/Config/Pendaftaran.php`)

`numberFormat` (tokens above, max 30 characters), `numberScope` (`year` | `never`), `onlineOpen`, `formFields`
(field → required, optional, staff, hidden; D-145), `statusCheckAttempts`, `applicantSessionMinutes`. The academic
year is the current row of `academic_years` (the old `academicYear` setting is retired). Waves carry `quota`,
`quota_mode` (`none` | `close` | `online_limit`) and `online_quota` (D-047).

## School setup from the client pack (`setup.json`)

`php spark spmb:branding <pack>` also loads `setup.json` from the pack folder or its parent (the client folder),
through `App\Libraries\Branding\SetupLoader`: `classes` (code, name/name_en/name_ar, descriptions, `is_active`,
`sort_order`, nested `statements`), `statements` for every class, `registration` (`numberFormat`, `numberScope`),
`documentTypes` (by code: `kind`, `in_form`, `due_self`, `due_assisted`, `show_on_card`, `is_required`,
`may_follow`, `max_size_kb`) and `waves` per academic year code (`{"2027/2028": [{"number": 1, "opens_at":
"2027-01-01 00:00", "closes_at": "2027-02-28 23:59", …}]}`; a closing time without seconds ends at `:59`). Keys
starting with `_` are notes; unknown keys are refused.

- A class (by code), statement (by class + code) or wave (by year + number) is added only when missing; deleted
  rows count as present. An existing row is left as it is ("sudah ada, tidak diubah").
- Document types are never created or deleted: a missing code is skipped with a note, and a field changes only
  while it still holds the install default (`Berkas\Database\Seeds\InstallSeeder`). D-145's rules apply (paper
  types never in the form or on the card, form types due at registration, one JPG/PNG card photo).
- `numberFormat` and `numberScope` change only while they still hold the config default.
- `--perbarui-setup` lets the file change existing rows and settings (changed fields only; waves through
  `WaveRules`).
- The whole file is checked first and written in one transaction, settings last; any problem (bad value, wave
  overlap, missing academic year) refuses the file with "setup.json ditolak: … Tidak ada yang diubah." Rows are
  written through the audited models, settings with `settings_updated` like the settings page.

## Guardian question ("Ada wali?")

The parents section is grouped (Ayah, Ibu, Wali, Kontak orang tua atau wali). Before the guardian fields
the form asks "Apakah calon murid tinggal bersama atau diasuh oleh wali?" with two large radio cards,
**Tidak ada wali** (default) and **Ada wali** (`has_guardian` = 0 / 1).

- With JavaScript the guardian fields show (and are enabled) only after "Ada wali"; without JavaScript all fields show
  with a note to fill them only for "Ada wali".
- Server side (`RegistrationForm::check()`, used by the public form and the staff backup form): "Tidak ada
  wali" clears the guardian fields (null) and skips their validation, even when the school marked them required.
  "Ada wali" checks the guardian fields the school marked required (`requiredFields`) **and always the guardian's
  name**. When no answer is posted but a guardian field is filled in, the answer counts as "Ada wali".
- Column `registrations.has_guardian` (moved from the old `applicants.has_guardian`); the guardian itself is a row
  of `guardians` with relation `guardian`, removed when the answer becomes "Tidak ada wali".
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
the staff backup form and the correction page shows the region picker (`Pages/daftar/RegionPicker.tsx`): a
"Cari desa atau kelurahan" search plus province → regency/city → district → village selects, with the old text fields
as the fallback without JavaScript and for places not in the list. Details in [referensi.md](referensi.md).

- Columns `students.province_code`, `regency_code`, `district_code`, `village_code` (nullable). They are not
  form fields of their own and follow the modes of `province`, `regency`, `district`, `village`.
- `RegistrationForm::check()` runs `Referensi\Libraries\RegionInput::resolve()` before the field
  rules: posted codes must exist and belong together (errors on the text field of that level), and the text columns
  get the official display names ("Kab. Kudus"); with only text posted the text is kept and exact names get their
  codes. `RegistrationService::register()`/`update()` accept the code columns. Changes are audited like every field.
- **Contract with Statistik**: the code columns and the text columns keep these names; the text columns hold display
  names when a region was chosen, otherwise the text as typed.
- The picker shows only when Referensi is on and the list is loaded; without it the fields stay typed text.
- Earlier typed addresses are matched once with `php spark referensi:cocokkan-alamat` or Sekolah Asal → Alamat
  pendaftar (preview, then save).
- `School.regionCode` (Identitas Sekolah) preselects the school's province and regency on a fresh form.

## Rules worth knowing

- Online registration closes per the wave's `quota_mode` (D-047); staff can always register with the backup form, in any wave of the current year.
- The public form never shows another applicant's data: a possible duplicate is only flagged (`possible_duplicate`) and every success page carries the same neutral hint (D-032).
- The private-link token (32 random bytes, base64url) is shown once; only its SHA-256 is stored. Staff can issue a new one.
- Applicants see NIK and KK numbers masked on their own page. Staff lists show a masked NISN; the detail page shows NIK, NISN and KK in full only with `pendaftar.edit`.
- The previous school uses the React `SchoolPicker` (search in the SD/MI list through `/sekolah-asal/cari`) when Referensi is on; otherwise free text.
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


## Staff pages (stage 8, D-150)

- **Data Pendaftar** (`Controllers/Admin/Pendaftar.php`, `Pages/Admin/Index.tsx`, `Pages/Admin/list/`): one academic
  year at a time; the second line of a row is the masked NISN or the birth date. "Unduh Excel" keeps the year,
  filters, search and sort.
- **Detail** (`Pages/Admin/Detail.tsx`, `Pages/Admin/detail/`): the Data tab is built on the server (`sections`), the
  Berkas tab is Berkas' `DocumentsPanel` fed by `AdminDocuments::forRegistration()`, the Tes tab shows the seat and
  attendance (also while `Tes.scheduleVisible` hides it from applicants), Riwayat resolves class and wave names. The
  open tab is kept in the address hash; saves on the Berkas tab keep the page state. A new private link (renewed here
  or made by the backup form) is passed once through the session key `pendaftar_tautan_baru` and wiped from the
  browser history after showing.
- **WhatsApp** (D-125 step 1): buttons open `wa.me/<62…>` with a prepared message; messages start with "Halo
  Bapak/Ibu" and use the school name from settings (white label).
- **Formulir Cadangan** (`Controllers/Admin/PendaftarForm.php`, `Pages/Admin/Form.tsx`, `Pages/Admin/form/`): one page
  with sections, reusing the public form's field components; class, wave, method, the class statements (confirmed by
  the parent) and notes; no uploads (staff upload from the Berkas tab). Changing the class clears the ticks (D-116).
- **Changes** (`Pages/Admin/components/ChangeActions.tsx`, `ChangeDialog.tsx`): Ubah Data, Pindah Kelas, Pindah
  Gelombang, Ubah Status, Hapus, each by permission; every action redirects back to the detail page with a flash.
- Shared prop contracts: `Pages/Admin/types.ts` (`AdminDocument`, `AdminChanges`).
- Tests: `tests/feature/PendaftarListTest.php`, `PendaftarDetailTest.php`, `PendaftarFormTest.php`,
  `PendaftarChangesTest.php`, `tests/database/RegistrationExportTest.php`, `tests/unit/WhatsAppLinksTest.php`, Vitest
  next to the pages, Playwright `tests/e2e/petugas.e2e.test.mjs`.
