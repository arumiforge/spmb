# Module: Berkas

> **Overhaul (D-144):** stage 3 replaced `applicant_documents` with `student_documents` + `student_document_versions` + `upload_drafts` (D-118, `DocumentService`); the in-form upload drafts are used by `/daftar` since stage 5 (section "Upload drafts" below); stage 8 brings back the staff side in React: the upload queue, the review dialog, paper receipt and staff uploads (section "Staff pages" below).

Applicant documents (FR-DOC-01…04, D-036): which documents are required, upload
by applicants or staff, safe storage, the committee's check, and the overall
document status of each applicant. Requires the Pendaftaran module.

## Routes

| Route | Permission | Purpose |
| --- | --- | --- |
| `GET/POST /admin/pengaturan/berkas` | `pengaturan.pendaftaran` | React `Berkas/Pengaturan` ("Daftar Berkas", stage 4): document types list (order, kind and due badges, edit, delete) and image settings `Berkas.imageMaxEdge`, `imageQuality`, `deadline` (audited `settings_updated`) |
| `GET/POST /admin/pengaturan/berkas/tambah`, `…/{id}/ubah` | `pengaturan.pendaftaran` | React `Berkas/JenisBerkas`: add / edit a document type (name, code, description, kind upload/paper, in the form, due for self-registered and assisted, photo on the card, required, may follow, size `max_size` + `size_unit` KB/MB, formats JPG/PNG/PDF, shown or hidden; D-118, D-145) and its example file (`template`, `remove_template`, `template_label`, `template_enabled`) |
| `GET /admin/pengaturan/berkas/{id}/contoh` | `pengaturan.pendaftaran` | The type's stored example file, also while it is switched off |
| `POST /admin/pengaturan/berkas/{id}/pindah` (`arah=naik\|turun`) | `pengaturan.pendaftaran` | Move a type up or down |
| `POST /admin/pengaturan/berkas/{id}/hapus` | `pengaturan.pendaftaran` | Soft delete; refused when any applicant ever uploaded that type (hide it instead) |
| `GET /admin/berkas` (`berkas.antrean`) | `pendaftar.verifikasi` | React `Berkas/Periksa`: uploads of the current academic year, oldest upload first; see "Staff pages" |
| `GET /admin/berkas/{docId}/lihat[?versi={versionId}]` (`berkas.lihat`) | `pendaftar.view` | The stored file (current version, or an earlier version of the same document), inline |
| `POST /admin/berkas/{docId}/periksa` (`berkas.periksa`) | `pendaftar.verifikasi` | `status=diterima\|perlu_diperbaiki\|ditolak`, `note` (required unless `diterima`, max 255, shown to the applicant); redirects back |
| `POST /admin/pendaftar/{id}/berkas/{typeId}/terima` (`berkas.terima-kertas`) | `pendaftar.verifikasi` | Paper receipt: `received_at` (YYYY-MM-DD, default today, not in the future), `note` (optional); officer = signed-in user. Refused for upload types; nothing changes when the document was received already or accepted in an earlier registration of the student |
| `POST /admin/pendaftar/{id}/berkas/{typeId}/unggah` (`berkas.unggah-petugas`) | `pendaftar.edit` | Staff upload on the applicant's behalf (multipart field `berkas`); the file waits for a check like any upload. Refused for paper types |
| `POST /cek-status/berkas` | applicant grant | Applicant upload from the status page (stage 6, `Pendaftaran\\Controllers\\CekStatus::upload`, JSON): only for documents that are `belum`, `ditolak` or `perlu_diperbaiki`. "Send later" (`menyusul`) and viewing the own file are not offered to applicants since the overhaul. |
| `GET /berkas/contoh/{code}` | none (public) | Example file of a type (`Contoh::download`); 404 unless the type is active (not deleted), `template_enabled = 1` and the file exists |

Files are sent with the stored `Content-Type` (only `image/jpeg`, `image/png` or `application/pdf`; anything else
falls back by extension), `Content-Disposition: inline; filename="<code>-<registration number>.<ext>"`,
`X-Content-Type-Options: nosniff` and `Cache-Control: private, no-store`; 404 for an unknown document, a deleted
registration, a version of another document or a missing file. Files stay in `writable/uploads/berkas/` (D-004).

## Staff pages (overhaul stage 8, `Controllers\Periksa`)

Every staff action on a cancelled registration is refused (flash `error`), and every action redirects back to the
page it came from with a flash `message` (validation problems as `errors` per field: `status`, `note`,
`received_at`, `berkas`). Changes go through `DocumentService`, which audits them on `student_documents` and
recomputes `registrations.document_status`.

**Queue `Berkas/Periksa`** (`/admin/berkas`), props:

| Prop | Content |
| --- | --- |
| `documents` | TableParams result; rows `{id, registration: {id, number, name, url}, type: {id, name}, status, statusLabel, note, file, review}` (`file` as in `AdminDocument`, `review` = `berkas.periksa` or null for a cancelled registration) |
| `filters` | `{types, classes, waves}` options (`value` = id) |

Table parameters: `q` (number, name), `filter[status]` (absent = `diunggah` "Menunggu diperiksa"; `semua`,
`diterima`, `perlu_diperbaiki`, `ditolak`), `filter[jenis]` (upload types), `filter[kelas]`, `filter[gelombang]`
(waves of the current year), `sort` `dikirim` (default, oldest first), `nama`, `nomor`. Only documents with a file
of non-deleted registrations of the current academic year. "Periksa" opens the shared review dialog; with "Lanjut ke
berkas berikutnya" ticked (default) the next waiting row opens after a verdict.

**Registration page** (`Pendaftaran/Admin/Detail`, built by Pendaftaran): its `documents` prop is
`Services\AdminDocuments::forRegistration($registration, $user)`, typed `AdminDocument` in
`app/Modules/Pendaftaran/Pages/Admin/types.ts`, drawn by `Pages/components/DocumentsPanel.tsx`
(`{documents, registration: {number, name}}`; the page must load the `Berkas` and `Status` language files). One
entry per active type, in two groups ("Diunggah lewat formulir", "Berkas kertas"). Links, each null when not allowed:

| Link | When |
| --- | --- |
| `review` | `pendaftar.verifikasi`, the upload has a file (waiting or already checked: a verdict may change) |
| `receive` | `pendaftar.verifikasi`, a paper type not received yet and not accepted in an earlier registration of the same student (`acceptedBefore`, never asked again, D-118) |
| `upload` | `pendaftar.edit`, an upload type |

A type accepted in an earlier registration shows `acceptedBefore = true` and status `diterima` (unless a new upload
of it waits here). Dialogs: viewer ("Lihat": image inline or PDF in a frame, "Buka di tab baru"), review
(`ReviewDialog`, exported for the queue: Terima / Minta perbaiki / Tolak, note required for the last two), paper
receipt (date defaulting to today, optional note) and staff upload (`FileDrop`, accept and size from the type).
Pure helpers (targets, next row, today) are in `Pages/components/documents.ts`.

Roles (D-130): Admin Sekolah and Panitia do everything above; Pimpinan and Bendahara (`pendaftar.view`) may open
files but get no queue and no action; Petugas Tes gets nothing.

## Example files ("Unduh contoh", `Services\TemplateStorage`)

A document type can carry an example or blank form, e.g. the letter the primary
school fills in for "Surat Keterangan Aktif". Columns on `document_types`
(migration `AddTemplateToDocumentTypes`):

| Column | Meaning |
| --- | --- |
| `template_path` | Stored file name `<32 hex>.<pdf\|doc\|docx\|jpg\|png>` in `writable/uploads/berkas-contoh/` (null = none) |
| `template_name` | The school's file name, offered on download (label only; path parts and control characters removed) |
| `template_enabled` | 1 = shown to applicants ("Tampilkan contoh untuk pendaftar"), default 0 |
| `template_label` | Link text (max 60); empty = "Unduh contoh" |

- Accepted: PDF, DOC, DOCX, JPG/JPEG, PNG, at most 5 MB (`TemplateStorage::MAX_KB`). The
  extension and the real MIME type (`finfo`) must match; a `.docx` must also contain
  `word/document.xml`. Files are kept as uploaded (no re-encoding).
- A new file replaces the old one (the old file is removed after the row is saved);
  "Hapus file contoh ini" removes it and switches the example off. Switching it on
  without a file is refused with a message under the file field. Deleting a type
  removes its file.
- Changes go through `DocumentTypeModel` and are audited as `updated` on
  `document_types` (field labels in `Config/Audit.php`).
- Download: `Content-Type` from the stored extension, `Content-Disposition: attachment;
  filename="…"; filename*=UTF-8''…` with the school's file name, `X-Content-Type-Options:
  nosniff`, `Cache-Control: no-cache`.
- Links: partial `Views/partials/template_link.php` (`['link' => ['type' => row, 'class' => ?]]`,
  Lucide `download` icon, prints nothing unless `DocumentTypeModel::templateShown()`). Shown
  in each row of the applicant panel (`partials/document_row`, so also on the staff panel)
  and on `/persyaratan`. The settings list shows a badge "Contoh ditampilkan" /
  "Contoh disembunyikan" for types with a file. The registration form itself lists no
  documents; applicants see them on `/cek-status/data` after registering.
- Client packs: `spmb:branding <pack>` installs `berkas-contoh/<code>.<ext>` found next to
  `branding.json` or in its parent (the client folder, e.g.
  `clients/smp-nu-al-maruf-kudus/berkas-contoh/sk-aktif.doc`) as the example of the type with
  that code and switches it on — only when the type has no example yet. The same file again
  changes nothing (a school that switched it off keeps it off); a different file the school
  uploaded itself is kept. Unknown codes and other formats are skipped with a note. Generic
  installations ship no example files.
- The same command sets the kind and due dates of existing types from the client's `setup.json`
  (`documentTypes`, D-118), only for fields that still hold the install default; see
  `docs/modules/pendaftaran.md`, "School setup from the client pack".

## Storage and checks (`Services\DocumentStorage`)

- Path `writable/uploads/berkas/<yyyy>/<32 hex>.<jpg|pdf>`; the client file name
  is only kept as a label (`original_name`, path parts and control characters removed).
- Extension (from the type's list) **and** real MIME type (`finfo`) must match the type.
  `.heic` gets a dedicated message (iPhone "Most Compatible" setting).
- Images (JPEG/PNG): accepted up to `Berkas.imageUploadLimitKb` (10 MB) so phone
  camera photos work, refused above 50 megapixels; turned upright from the EXIF
  orientation, scaled so the longest side is at most `imageMaxEdge`, drawn on white
  (transparent PNG) and saved as JPEG at `imageQuality` with plain GD — no EXIF or
  other metadata survives. The result must fit the type's `max_size_kb`.
- PDFs: copied unchanged; must fit `max_size_kb`.
- PHP upload errors become friendly messages (`UploadInput`); `UPLOAD_ERR_INI_SIZE`
  reports the server's own limit.

## Document actions (`Services\DocumentService`)

| Action | Rules | Audit event |
| --- | --- | --- |
| `upload()` | New version (`student_document_versions`, append-only), status `diunggah`, note and check cleared. Applicants cannot replace an accepted document or change anything when their registration is `cancelled`; staff can (staff id in `uploaded_by`). | `document_uploaded` (first file) or `document_replaced` |
| `verify()` | `diterima`, `perlu_diperbaiki` or `ditolak` (note required for the last two); stores `verified_by/at` | `document_verified` |
| `receivePaper()` | Paper types only; status `diterima`, `received_at/by`, `receipt_note`; nothing changes when already received | `document_received` |

The model writes of these actions run with callbacks off and log one semantic
event each (old/new values), so Riwayat shows "Berkas diunggah" instead of a
generic "created" next to it.

## Upload drafts in the registration form (`Services\UploadDrafts`, D-118)

The public form `/daftar` asks the document types with `kind = upload` and `in_form = 1` in its Berkas step (demo:
`foto` JPG/PNG ≤ 2 MB and `sk-aktif` PDF/JPG/PNG ≤ 5 MB, both required); paper types are never in the form. Each
file is uploaded on its own before the form is sent, as an upload draft of that form:

| Piece | Notes |
| --- | --- |
| `POST /daftar/berkas` | Multipart `document_type_id` + `berkas` → 200 `{upload: {documentTypeId, name, size}}`, or 422 `{message}` (wrong type, too large, unreadable, not an in-form type) / 429 `{message}` (throttled). Checks and storage as every upload (`DocumentStorage`) |
| `POST /daftar/berkas/hapus` | `document_type_id` → 200 `{ok: true}`; removes the draft and its file |
| `UploadDrafts::newToken()` / `hash()` | Each form gets a random 64-hex draft token; `upload_drafts.draft_token` stores only its SHA-256 |
| `store($token, $type, $tmp, $name)` | Stores the file and one draft per type and token (a new file replaces the earlier draft); refuses types that are not in the form |
| `forToken()` / `missing()` | Drafts still valid, keyed by type id (the page gets them back as `uploads` after a reload); required in-form types without a draft. While `missing()` is not empty the registration is refused (`documents.<typeId>`) and no number is issued |
| `attach($token, $registration)` | Once the registration is saved: each draft becomes the registration's document (`DocumentService::adopt()`, status uploaded) and the draft row is removed |
| `purgeExpired()` | Drafts live 24 hours (`LIFETIME`, `expires_at`); `php spark spmb:bersihkan-draf` deletes expired rows and files (cron) |

The form shows the type's example file ("Unduh contoh surat", `templateShown()`) with the notice that the SD/MI's own
format is accepted too. Paper documents and when they are due (`due_self` for self-registered children, usually at
re-registration; `due_assisted` at registration) are listed on the success page `/daftar/selesai`.

## Document status (`Services\DocumentStatus`)

`DocumentStatus::refresh(int $applicantId): string` recomputes
`applicants.document_status` (through `ApplicantModel`, audited only when it
changes) after every action, from the active types:

1. `incomplete` — a required type has no document, or it is `invalid`, or it is
   `to_follow` while the type no longer allows that;
2. `pending` — otherwise, any current document (also optional ones) waits for a check;
3. `to_follow` — otherwise, a required type is "menyusul";
4. `complete` — every required document is valid.

`DocumentStatus::compute()` is the pure function behind it.

## Interfaces for other modules

- `DocumentTypeModel::active(): list<array>` — active types in display order (for `/persyaratan`).
  Helpers: `extensionsOf()`, `mimesOf()`, `acceptOf()`, `formatLabel()`, `hasTemplate()`,
  `templateShown()`, `templateLabel()`.
- Partial `Views/partials/template_link.php` — the "Unduh contoh" link of a type row.
- `StudentDocumentModel::forRegistration()`, `of()`, `findWithFile()`, `acceptedTypesOfStudent()`.
- `PanelData::rows($registration)` (one row per active type with its document, due moment and `accepted_before`).
- `AdminDocuments::forRegistration($registration, $user)` and the React `DocumentsPanel` / `ReviewDialog`
  (section "Staff pages").
- `DocumentStatus::refresh()`.

## Seeds

- `InstallSeeder`: Kartu Keluarga (`kk`), Akta Kelahiran (`akta`), Pas Foto (`foto`,
  images only, 1 MB; recent face photo, plain background) required; Surat Keterangan
  Aktif dari SD/MI (`sk-aktif`, 2 MB, stamped and signed by the SD/MI principal) and
  Rapor / Surat Keterangan Lulus (`rapor-skl`, 5 MB) required but may follow.
  Idempotent by `code` (also deleted ones). Defaults until the school answers.
- Migration `AddSkAktifDocumentType` adds `sk-aktif` to installations seeded before it
  existed, with the same rule (no row with that code, deleted ones included; an empty
  table is left to the seeder), just before `rapor-skl` (later types move down one
  place) or at the end when `rapor-skl` is gone. `down()` keeps the row.
- `DemoSeeder`: for up to 12 applicants without documents, generated sample images
  with mixed statuses. Does nothing when there are no applicants yet.

## Deployment note

Phone photos are larger than PHP's default 2 MB upload limit. Set
`upload_max_filesize = 10M`, `post_max_size = 12M` (php-fpm) and
`client_max_body_size 12m;` (nginx), matching `Berkas.imageUploadLimitKb`.

## Languages (D-109)

The applicant's documents panel and the requirements page follow the page language
(`Language/{en,ar}/Berkas.php`, [../i18n.md](../i18n.md)). Document types have optional `name_en/_ar`,
`description_en/_ar` and `template_label_en/_ar` (migration `AddTranslationsToDocumentTypes`, type form →
"Terjemahan (tidak wajib)"), read with `localized($type, 'name')` and `DocumentTypeModel::templateLabel()`.
Example downloads (`berkas/contoh/<code>`) and file addresses never carry a language prefix.

## Guides

`Guide/calon-murid.md` (uploaded vs paper documents, example letter, uploading again, menyusul, statuses, problems; the in-form upload is in Pendaftaran's guide),
`Guide/panitia.md` (queue, checking, paper receipt, uploading for applicants),
`Guide/admin-sekolah.md` (document list, example files, image settings, who may check).

## Tests

`tests/feature/BerkasPeriksaTest.php` (queue, viewer, check, paper receipt, staff upload, links, roles),
`tests/database/BerkasDocumentServiceTest.php`; Vitest next to the pages (`Periksa.test.tsx`,
`components/DocumentsPanel.test.tsx`, `components/ReviewDialog.test.tsx`).
