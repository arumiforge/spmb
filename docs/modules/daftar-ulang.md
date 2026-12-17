# Module DaftarUlang (re-registration and parent interview)

"Daftar Ulang dan Wawancara", built in overhaul stage 15 (D-126, D-127, D-160…D-163). Requires Pendaftaran and
Pengumuman. Sidebar group "Daftar Ulang"; interview lists under Pengaturan → Wawancara.

## Tables

| Table | Purpose |
| --- | --- |
| `reregistrations` | One per registration: status (mirrors `registrations.reregistration_status`), exception reason, started/confirmed at and by, proof number `DU-<year>-<NNNN>`, notes |
| `reregistration_documents` | Paper originals per document type of Daftar Berkas: received at/by, returned at/by, note |
| `interviews`, `interview_guardians` | The parent interview (from stage 3): status, interviewer, times, notes, exception reason; per guardian occupation, education, income status + amount or band, dependants |
| `occupations`, `education_levels`, `income_bands` | Lists kept on Pengaturan → Wawancara |

Area statuses on `registrations` (changed only through `RegistrationStatus::change`): `reregistration_status`,
`administration_status` (paper originals: lengkap when every required type is received), `interview_status`;
`payment_status` and `equipment_status` belong to stages 16 and 17.

## Who may re-register

`Libraries\Eligibility`: not cancelled or deleted, admission result with a placed outcome (`Pengumuman.placedOutcomes`)
that is visible to the applicant (attached to a visible result announcement). Used by the lookup, the workspace, the
list, the export and the dashboard.

## Pages and permissions

| Route (under `admin/`) | Page / action | Permission |
| --- | --- | --- |
| `daftar-ulang`, POST `daftar-ulang/cari` (`kode`) | Lookup by number or card QR (`QrScanner`), re-registrations in progress | `daftar-ulang.proses` |
| `daftar-ulang/<id>` | Workspace: Ringkasan, Berkas Asli, extension tabs | `daftar-ulang.proses` |
| POST `daftar-ulang/<id>/mulai`, `konfirmasi`, `mundur`, `batal`, `catatan` | Start, confirm (with open conditions: `daftar-ulang.setujui` + reason), withdraw, cancel (reason), notes | `daftar-ulang.proses` |
| POST `daftar-ulang/<id>/buka` | Reopen with a reason | `daftar-ulang.setujui` |
| POST `daftar-ulang/<id>/berkas/<type>/terima`, `kembalikan`, `batalkan`, `catatan` | Paper originals | `daftar-ulang.proses` |
| POST `daftar-ulang/<id>/wawancara`, `…/selesai`, `…/buka` | Interview draft, finish, reopen | `wawancara.edit` (per user) |
| POST `daftar-ulang/<id>/wawancara/pengecualian` | Exempt the interview (reason) | `daftar-ulang.setujui` |
| `daftar-ulang/<id>/bukti` | Proof PDF, only when "sudah"; no interview answers | `daftar-ulang.proses` |
| `daftar-ulang/data`, `daftar-ulang/data/unduh` | Data Daftar Ulang list and XLSX (no economic data) | `daftar-ulang.view` |
| `pengaturan/wawancara` | Occupation, education and income band lists | `pengaturan.pendaftaran` |

The dashboard shows a "Daftar ulang" card with `daftar-ulang.view` or `.proses`. The registration detail's
"Daftar ulang" tab links to the workspace.

## Workspace tabs (extension point)

Core tabs: Ringkasan (`#ringkasan`) and Berkas Asli (`#berkas-asli`). Every other area implements
`Modules\DaftarUlang\Libraries\WorkspaceTab` (`key`, `component`, `label`, `order`, `visible(user)`, `status(row)`,
`props(row, user)`, `blockers(row)`) and is listed in `Config/WorkspaceTabs.php`; its React component goes into
`Pages/workspace/registry.tsx` (props `WorkspaceTabProps` from `tab-types.ts`). Shipped: `wawancara` (order 30,
`InterviewTab`), placeholders `pembayaran` (40) and `perlengkapan` (50) for stages 16 and 17. Status and blockers
are shown to everyone in the workspace and the proof lists every tab's status, so they must hold no restricted data.

## Income (D-126, D-161)

Answers are sent and accepted only for users with `wawancara.view` / `wawancara.edit` (per user, no role). Income is
an amount or a band, never both (`Services\IncomeRules`). Interview audit entries hold only `diubah` markers. Exports,
lists, the dashboard, the proof and other users' props never contain answers (`DaftarUlangIncomeLeakTest`).

## Guides

Panitia, Admin Sekolah, Pimpinan, Pewawancara (users with `wawancara.*`, D-163) and one section in the applicant guide
(`Guide/`).
