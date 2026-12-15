# Module: Tes (placement test)

Placement test for applicants (FR-TEST-01…04): rooms, test calendar with holidays,
sessions with quotas, automatic allocation by registration order, attendance by QR
scan or search, and a log of every schedule change. Built in phase 3
(`docs/phase-3-plan.md`, decisions D-059…D-062); moved to the ERD tables in overhaul stage 3 (D-144) and rebuilt
as React pages in overhaul stage 9 (D-151). Requires Pendaftaran.

Package pages: [`tes-nilai.md`](tes-nilai.md) (scores: components, entry, approval, announcement; stage 12, D-155),
[`tes-jadwal.md`](tes-jadwal.md) (rooms, calendar, sessions, settings),
[`tes-penjadwalan.md`](tes-penjadwalan.md) (allocation, moves, change log, applicant
schedule), [`tes-kehadiran.md`](tes-kehadiran.md) (attendance, scanning, attendance sheet).

## Tables

| Table | Purpose |
| --- | --- |
| `test_rooms` | Rooms with capacity and location |
| `test_holidays` | Days without tests |
| `test_sessions` | Room × date × time with a quota; optional wave |
| `test_assignments` | One row per scheduled registration: session, seat number, attendance status |
| `test_schedule_changes` | Insert-only log: from → to session, kind, reason, staff |
| `test_components`, `test_results`, `test_result_versions`, `test_summaries` | Scores (see `tes-nilai.md`) |

Attendance status (`test_assignments.status`, labels `lang('Status.test.*')`):
`pending` Belum tes · `present` Hadir · `absent` Tidak hadir · `finished` Selesai · `rescheduled` Dijadwalkan
ulang. No row = "Belum dijadwalkan". `registrations.test_status` follows every change (D-127).

## Interface for other modules

- `Modules\Tes\Libraries\TestSchedule`: `forRegistration(int $registrationId): ?array` (day, time, room,
  location, status, one-line label), `isVisibleToApplicants()`, `cardLine(int $registrationId, bool
  $schedulePending)` — the card's "Jadwal Tes" line ("Belum dijadwalkan" while hidden or not scheduled).
- The registration detail's Tes tab (Pendaftaran) carries `manageUrl`/`manageLabel` to the applicant's schedule
  page when the user has `tes.kehadiran` and the registration is not cancelled.
- Writers: `Services\Scheduler` (seats, moves, removals, automatic scheduling) and `Services\Attendance`
  (attendance); both audit one event per registration. Nothing else writes `test_assignments`.
- Today's test sessions on the dashboard home come from `App\Controllers\Admin\Dashboard` (overhaul stage 8); the PHP panel slots of Tes are gone with the PHP pages they sat on.

## Permissions

`tes.atur` — rooms, calendar, sessions, allocation, settings, a seat in a full session (Super Admin, Admin
Sekolah; D-130, D-151).
`tes.kehadiran` — attendance, participant list, schedule history, one applicant's seat (also Panitia and Petugas
Tes, D-130).
`nilai.atur` — score components; `nilai.setujui` — approve, announce, reopen, committee note (Super Admin, Admin
Sekolah); `nilai.input` — score entry (also Panitia and Petugas Tes). See `tes-nilai.md`.

## Settings (`app/Config/Tes.php`, Pengaturan → Tes)

| Key | Default | Meaning |
| --- | --- | --- |
| `scheduleVisible` | true | Applicants see their schedule (page and card) |
| `eligibleStatuses` | registered, verified | Applicant statuses that get a seat automatically |
| `requireCompleteDocuments` | false | Only applicants with complete documents get a seat automatically |
| `instructions` | "Datang 30 menit …" | Shown to applicants with their schedule |
| `defaultDurationMinutes` | 120 | Session length suggested by the session generator |

## Pages (React, details in the package pages)

| Page | Component | Permission | Package page |
| --- | --- | --- | --- |
| `/admin/tes/ruang` (+ `tambah`, `{id}/ubah` open the dialog) | `Tes/Ruang` | `tes.atur` | `tes-jadwal.md` |
| `/admin/tes/kalender?bulan=YYYY-MM` | `Tes/Kalender` | `tes.atur` | `tes-jadwal.md` |
| `/admin/tes/sesi` (+ `tambah`, `{id}/ubah`) | `Tes/Sesi` | `tes.atur` | `tes-jadwal.md` |
| `/admin/tes/sesi/buat-banyak` (POST `pratinjau`, then POST to create) | `Tes/SesiBuatBanyak` | `tes.atur` | `tes-jadwal.md` |
| `/admin/pengaturan/tes` | `Tes/Pengaturan` | `tes.atur` | `tes-jadwal.md` |
| `/admin/tes/penjadwalan` | `Tes/Penjadwalan` | `tes.atur` | `tes-penjadwalan.md` |
| `/admin/tes/peserta` | `Tes/Peserta` | `tes.kehadiran` | `tes-penjadwalan.md` |
| `/admin/tes/riwayat-jadwal` | `Tes/RiwayatJadwal` | `tes.kehadiran` | `tes-penjadwalan.md` |
| `/admin/pendaftar/{id}/tes` (POST `beri`, `pindah`, `keluarkan`) | `Tes/JadwalPendaftar` | `tes.kehadiran` | `tes-penjadwalan.md` |
| `/admin/tes/kehadiran` (POST `cari`) | `Tes/Kehadiran` | `tes.kehadiran` | `tes-kehadiran.md` |
| `/admin/tes/kehadiran/sesi/{id}` (POST `pindai`, `catat`, `sisa`, `pindahkan`) | `Tes/KehadiranSesi` | `tes.kehadiran` | `tes-kehadiran.md` |
| `/admin/tes/sesi/{id}/daftar-hadir` (PDF) | — | `tes.kehadiran` | `tes-kehadiran.md` |

Demo data (`spmb:install --demo`): 4 rooms, 2 holidays, 48 sessions, demo applicants seated automatically.
