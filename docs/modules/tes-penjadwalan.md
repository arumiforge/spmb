# Tes — Penjadwalan (package B)

> **Overhaul (D-144):** stage 3 points seats and the change log at `registrations` and sessions at `academic_years`. Stage 9 rebuilt the four pages in React (Inertia); the old PHP views and the "sedang diperbarui" handlers are gone.

Allocation of test seats, moving and removing a seat, the schedule change log and the
applicant's schedule (FR-TEST-02, FR-TEST-04, D-060, D-062). Part of the `Tes` module
([`tes.md`](tes.md)); plan in `docs/phase-3-plan.md` → B. Routes in
`Config/Routes/penjadwalan.php`, pages in `Pages/` with shared helpers in `Pages/penjadwalan/`
(`types.ts`, `logic.ts`, `SeatForms.tsx`, `ChangeLine.tsx`).

## Pages

| URL (route name) | Permission | Page / purpose |
| --- | --- | --- |
| `GET /admin/tes/penjadwalan` (`tes.penjadwalan`) | `tes.atur` | `Tes/Penjadwalan`: waiting per wave, free seats, open sessions; form (`gelombang`, `mulai`); `?lihat=1` adds the dry-run `preview` prop (per-session table, unplaced numbers) |
| `POST /admin/tes/penjadwalan` (`tes.penjadwalan.run`) | `tes.atur` | Runs the allocation after the confirm dialog; flash `message`, `warning` (seats ran out) or `error` |
| `GET /admin/tes/peserta` (`tes.peserta`) | `tes.kehadiran` | `Tes/Peserta` DataTable: search number/name; filters `jadwal` (default seated, `belum` = no seat, `semua`), `sesi`, `tanggal`, `gelombang`, `kelas`, `kehadiran`; sort `nomor`, `nama`, `jadwal` (default), `kursi`. Current year, cancelled and deleted registrations left out. Detail link only with `pendaftar.view` |
| `GET /admin/tes/riwayat-jadwal` (`tes.riwayat-jadwal`) | `tes.kehadiran` | `Tes/RiwayatJadwal` DataTable of `test_schedule_changes`: search, `jenis` filter, sort `waktu` (default newest); `dari`/`sampai` dates are plain query params outside `TableParams` |
| `GET /admin/pendaftar/{id}/tes` (`tes.jadwal-pendaftar`) | `tes.kehadiran` | `Tes/JadwalPendaftar`: current seat, session choices with free seats (`Scheduler::choicesFor`, past sessions only for `tes.atur`), give/move/remove forms, the applicant's last 50 changes |
| `POST …/tes/beri` (`tes.jadwal-pendaftar.assign`) | `tes.kehadiran` | `session_id`, optional `reason`, `over_quota` |
| `POST …/tes/pindah` (`tes.jadwal-pendaftar.move`) | `tes.kehadiran` | `session_id`, `reason` (≥ `Scheduler::MIN_REASON`, ≤ 255), `over_quota` |
| `POST …/tes/keluarkan` (`tes.jadwal-pendaftar.remove`) | `tes.kehadiran` | `reason` required; refused when the applicant is already present |

Rules on the applicant page:

- `over_quota` is honoured only for `tes.atur` (admin) and only when ticked. Without `tes.atur`, a
  full session cannot be chosen; the server refuses it with `err.sessionFullNoRight`.
- Cancelled or deleted registrations are refused (404 for deleted, a friendly flash error for
  cancelled; the page shows a notice and no actions).
- Scheduler refusals come back as a field error on `session_id` (give/move) or as a flash
  error (remove).

The registration detail page (`Pendaftaran/Detail`, Tes tab) links here: the `test` prop
carries `manageUrl` and `manageLabel` ("Beri jadwal tes" / "Ubah jadwal tes") for staff with
`tes.kehadiran` when the registration is not cancelled.

## `Modules\Tes\Services\Scheduler`

The only writer of seats. Every change runs in one transaction, locks the rows it reads
(`SELECT … FOR UPDATE` on the target sessions, the applicant and their assignment), adds a
`test_schedule_changes` row and logs one semantic audit event with model callbacks off.

| Method | Notes |
| --- | --- |
| `allocate(array $options, bool $dryRun = false): array` | Options `academic_year`, `wave_id` (null = all), `from_date` (default tomorrow), `staff_id` (audit user). Report `placed`, `unplaced`, `eligible`, `sessions` (`session_id`, `label`, `session_label`, `count`, `first_number`, `last_number`), `unplacedNumbers` |
| `assign(int $applicantId, int $sessionId, int $staffId, ?string $reason = null, bool $allowOverQuota = false): array` | First seat, status `pending`, kind `assigned`. `$allowOverQuota` added for walk-ins (package C) |
| `move(int $applicantId, int $sessionId, int $staffId, string $reason, bool $allowOverQuota = false): array` | Reason ≥ 5 characters; status `rescheduled`; `attended_at`/`recorded_by` cleared; kind `moved` |
| `remove(int $applicantId, int $staffId, string $reason): void` | Row deleted, kind `removed`; refused when the applicant is already marked present |
| `eligibleCounts(?string $year)`, `openSessions(...)`, `choicesFor(...)` | Read helpers for the pages |

`assign()`/`move()` return `TestAssignmentModel::forApplicant()` after the change.
Refusals throw `SchedulerException` with a friendly message (`lang('TesPenjadwalan.err.*')`):
cancelled/deleted applicant, already scheduled / not scheduled, same session, missing or
inactive session, other academic year, other wave, holiday, past session (`test_date` before
today; `move()` allows it for staff with `tes.atur`), full session, missing reason.

### Allocation order (D-060)

1. Eligible: applicants of the year, not deleted, status in `Tes.eligibleStatuses` (never
   `cancelled`), without an assignment row, `document_status = complete` when
   `Tes.requireCompleteDocuments`. Optional wave filter.
2. Sessions: active, not deleted, same year, `test_date >= from_date`, not on a holiday,
   accepting the wave; ordered by date, start time, room `sort_order`, room name, id.
3. Applicants in `applicants.id` order (= registration order, online and offline equal) take
   the first session with a free seat whose wave fits (a wave session takes only its wave;
   applicants without a wave go only to sessions for every wave).
4. Free seats = quota − assignments of non-cancelled, non-deleted applicants; `seat_number`
   continues after the session's highest number (cancelled rows keep theirs).
5. Nobody already scheduled is moved, so re-runs only place new applicants.

Allocated seats have `assigned_by` and `changed_by` null ("Sistem"); the run logs one
`test_allocated` event (subject `test_sessions`, user = staff who ran it). Seat events
(`test_assigned`, `test_moved`, `test_removed`) use subject `applicants` + applicant id,
like the card events (D-042).

## Model additions

`TestScheduleChangeModel::KINDS`, `withDetails(array $filters)` (joins registration, from/to
session and room, staff name; filters without ordering, used by the DataTable),
`detailed(array $filters)` (the same, newest first) and `latestForApplicant(int $id, int $limit = 5)`.
`Controllers\RiwayatJadwal::changeRow()` shapes one change for both the log and the applicant page.

## Demo data

`Database/Seeds/DemoAllocationSeeder` (called by package A's `DemoSeeder`) runs
`allocate()` for the demo applicants and moves one applicant once, so the change log has an
example. Idempotent.

## Guides

`Guide/admin-sekolah/20-penjadwalan.md`, `Guide/panitia/20-jadwal-tes.md`,
`Guide/calon-murid.md`.

## Tests

`tests/database/TesPenjadwalanSchedulerTest.php` (allocation order, waves, holidays, full
sessions, re-runs, cancelled applicants, eligibility, dry run, logging; assign/move/remove and
refusals); feature tests `TesPenjadwalanTest`, `TesPesertaTest`, `TesRiwayatJadwalTest`,
`TesJadwalPendaftarTest` (permissions, props, actions, refusals); Vitest next to each page and
`Pages/penjadwalan/logic.test.ts`.
