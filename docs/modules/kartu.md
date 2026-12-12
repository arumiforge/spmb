# Kartu (registration card)

> **Overhaul (D-144):** stage 3 points `card_tokens` at `registrations` (`registration_id`, audit subject `registrations`); the card adds the masked NISN, the class and the pending test schedule line. Stage 6 (D-148) prints the photo of the `show_on_card` document type (`CardPdf::photoPath()`, not when rejected) and turns the check page into React. Stage 8 replaces the PHP staff lookup with the React card list `Kartu/Daftar`.

Printable registration card with a QR code, a public card check page and a staff
card list. Requirements FR-CARD-01…04; decisions D-030 (FPDF), D-034 (applicant access),
D-035 (availability). Requires the Pendaftaran module.

## Routes

| Method | URL | Who | Purpose |
| --- | --- | --- | --- |
| GET | `/kartu/<token>` | public, throttled 30/min per IP | React `Kartu/Periksa` (stage 6): valid / cancelled / invalid / throttled with number, name, class and wave only. Staff signed in with `pendaftar.view` also get a link to the record. Unknown/revoked → 404, throttled → 429; `noindex`, `no-store`. |
| GET | `/cek-status/kartu` | applicant with a grant (`service('applicantAccess')`) | Downloads the own card PDF when `CardAvailability` allows it; otherwise back to `/cek-status/data` with a warning. No grant → redirect to `/cek-status`. |
| GET | `/admin/pendaftar/<id>/kartu` | `kartu.cetak` | Prints the card (inline PDF); event `card_printed`. Not for cancelled applicants. |
| POST | `/admin/pendaftar/<id>/kartu/baru` | `kartu.cetak` | Revokes the current token and issues a new one (lost or misused card); redirects back with a flash message. |
| GET | `/admin/kartu` (`kartu.cari`) | `kartu.cetak` | React `Kartu/Daftar` ("Daftar Kartu"): card list of the current academic year, see below. |
| GET/POST | `/admin/pengaturan/kartu` | `pengaturan.pendaftaran` | Settings below; audited as `settings_updated` (subject `Kartu`). |

## Card list (`Controllers\Daftar`, overhaul stage 8)

Registrations (not deleted) of the current academic year, cancelled ones included, each with its active card.
Props:

| Prop | Content |
| --- | --- |
| `cards` | TableParams result; rows `{id, number, name, className, wave, cancelled, statusLabel, card: {since, lastSeen} \| null, links: {detail, print, renew}}`. `detail` needs `pendaftar.view`; `print` and `renew` are null for cancelled registrations, `renew` also without an active card |
| `codeMatch` | `active`, `revoked`, `unknown` after a pasted card code, otherwise null |
| `filters` | `{classes, waves}` options (`value` = id) |

Table parameters: `q`, `filter[kelas]`, `filter[gelombang]`, `filter[kartu]` (`belum`, `aktif`), `sort` `nomor`
(default), `nama`, `kartu` (card created), `dipindai` (last scanned). A search that looks like a card code (a bare
token of 20–64 base64url characters, or any address containing `/kartu/<token>`, `Daftar::cardCode()`) is looked up by
token instead of the text search, revoked tokens included, and never records a scan (`findByToken`, no `touch`);
`meta.q` keeps the typed text. "Cetak" opens the PDF in a new tab; "Buat kartu baru" asks for confirmation first
(the old QR stops working). Pimpinan, Bendahara and Petugas Tes have no `kartu.cetak`.

## Tokens (`card_tokens`)

`Modules\Kartu\Services\CardTokenService`:

- `tokenFor(int $applicantId, ?int $staffId = null): string` — the active token, or a
  new one (32 random bytes, base64url, 43 characters). Concurrent first prints are
  serialised with `SELECT … FOR UPDATE` on the applicant row. Reprinting reuses the token.
- `renew(int $applicantId, int $staffId): string` — sets `revoked_at` on the old token, issues a new one.
- `resolve(string $token): ?array` — the applicant row, or null when unknown, revoked or
  the applicant is deleted; updates `last_seen_at`.
- `isRevoked(string $token): bool`, `generate(): string`.

Audit: token writes skip the generic `created`/`updated` callbacks and log one event on
the applicant (`subject_type = applicants`): `card_issued`, `card_revoked`, `card_printed`
(new values carry only the card row id, never the token). `last_seen_at` is written
without an audit entry (a technical scan timestamp; one entry per scan would drown Riwayat).

## Availability

`CardAvailability::allows(array $applicant): bool` reads `setting('Kartu.availableWhen')`:
`immediately` (default) or `verified` (applicant `status = verified`). Cancelled or
deleted applicants never get a card. Staff with `kartu.cetak` can always print (except
cancelled registrations).

## PDF

`CardPdf::render(array $applicant, string $token): string` draws the card with FPDF on the
top half of an A4 page (A5 landscape area) with a dashed cut line, black on white so it
prints cleanly on a black-and-white printer: school logo (re-encoded to PNG through GD;
WebP works) and name from `School.*`, `Kartu.headerText`, academic year, number, name,
wave, previous school (`ref_sekolah` name or free text), method, test schedule
("Belum dijadwalkan" until phase 3), a box to glue a 3 × 4 photo, the QR and
`Kartu.footerNote`. The QR (`chillerlan/php-qrcode`, ECC M) is drawn as vector squares
from the QR matrix — sharp at any printer resolution, no temporary files — and holds only
`site_url('kartu/<token>')`. Text is converted to windows-1252 (transliterated) for the
FPDF core fonts; long values shrink to 7 pt and are then shortened. Rendering never writes data.
`CardPdf::details()` returns the same facts for the check page.

## Settings (`setting('Kartu.*')`, defaults in `app/Config/Kartu.php`)

| Key | Default | Meaning |
| --- | --- | --- |
| `availableWhen` | `immediately` | `immediately` or `verified` |
| `headerText` | `Kartu Pendaftaran Murid Baru` | Title under the school name (max 80) |
| `footerNote` | `Bawa kartu ini saat tes dan daftar ulang.` | Note at the bottom (max 150, optional) |

## Guides

`Guide/panitia.md` (card list, print, renew, find a card by its code, scan the
QR), `Guide/calon-murid.md` (download and print), `Guide/admin-sekolah.md` (settings).

## Tests

`tests/database/KartuServicesTest.php`, `tests/feature/KartuTest.php`, `tests/feature/KartuDaftarTest.php`
(fixtures in `tests/_support/Kartu/KartuFixtures.php`); Vitest `Pages/Daftar.test.tsx`.
