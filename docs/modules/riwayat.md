# Module: Riwayat

Read-only viewer of the audit log (`audit_logs`, written by `AuditLogger` and the `Auditable` model trait).
Permission `audit.view` (Admin Sekolah, Super Admin; D-130). Pimpinan, Panitia and Petugas Tes are turned away.

## Routes

| Route | Purpose |
| --- | --- |
| `GET /admin/riwayat` | React page `Riwayat/Index`: server-paged table (TableParams), newest first (`sort` `waktu`/`-waktu`). Search `q` in the description; filters `filter[pengguna]` (user id or `sistem`), `filter[kegiatan]` (event), `filter[data]` (subject type); plain keys `dari`/`sampai` (YYYY-MM-DD; a reversed range is swapped, a wrong date is ignored with a notice) and `id` (one record, shown as a removable chip). Old `?pengguna=`/`kegiatan=`/`data=` addresses redirect to `filter[...]`. Each row links to its detail. |
| `GET /admin/riwayat/{id}` | React page `Riwayat/Detail`: field-by-field before/after, who, when, IP, device and page; links to all entries of the same record and, for a user record, to the user (with `pengguna.edit`). Unknown id: 404. |

## Presenting values (`Libraries/AuditPresenter.php`)

- Event labels and badge tones, subject labels ("Pengguna · Siti Aminah"), field labels (modules add their own in
  `Config/Audit.php`), and a short summary for the list.
- `format()` turns every value into readable text: booleans as Ya/Tidak, role keys as role titles, dates in Indonesian,
  redacted secrets as "(disembunyikan)", lists joined with commas. Keyed or nested values read as
  "Label: value; Label: value" (since overhaul stage 10); raw JSON is never shown.

## Pages

`app/Modules/Riwayat/Pages/`: `Index.tsx` (table, date fields, subject chip), `Detail.tsx` (table on wide screens,
list on phones), `date-range.ts`, `types.ts`; Vitest tests next to them. Guide: `Guide/admin-sekolah.md`.
