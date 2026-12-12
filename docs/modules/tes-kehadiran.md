# Tes — Kehadiran (attendance, scanning, attendance sheet)

Part of the [Tes module](tes.md). Requirement FR-TEST-03, decisions D-061, D-064 (details), D-123 ("selesai").
Rebuilt in React in overhaul stage 9. Permission: `tes.kehadiran` on every route (Super Admin, Admin Sekolah,
Panitia, Petugas Tes; roles per D-130).

## Service: `Modules\Tes\Services\Attendance`

The only writer of `test_assignments.status` besides `Scheduler`. Refusals throw `DomainException` with a
friendly Indonesian message (`TesKehadiran.*`).

| Method | Behaviour |
| --- | --- |
| `resolve(string $input): ?array` | Card URL (`…/kartu/<token>`), bare card code, or registration number (exact; the collation ignores case) → `['applicant' => RegistrationModel::withStudent() row, 'schedule' => TestSchedule::forRegistration() ?: null]`. `null` when nothing matches; a revoked card throws (`scanRevoked`). Deleted registrations are not found. |
| `record(int $registrationId, string $status, int $staffId, ?int $sessionId = null): array` | `present` (sets `attended_at`, `recorded_by`), `absent` (`recorded_by`, clears `attended_at`), `finished` (`recorded_by`, keeps the arrival time or sets it now), `pending` = undo (clears both). With `$sessionId` the seat must be in that session (`otherSession`). Refuses unknown (`notApplicant`), deleted (`deleted`), cancelled (`cancelled`) and unseated (`notScheduled`) registrations. The seat row is locked (`FOR UPDATE`). The same status again changes and logs nothing (`changed` false). `registrations.test_status` follows (`AREA`: scheduled, present, absent, finished). |
| `markRemainingAbsent(int $sessionId, int $staffId): int` | Only after the session's end time (`notEnded`). `pending` and `rescheduled` participants become `absent`; one audit event per registration. |
| `roster(int $sessionId): array` | Participants in seat order (no seat last, then registration order) with number, name, gender and class name; cancelled and deleted registrations left out. Used by the roster page and the PDF. |
| `counts(array $roster): array` (static) | `seated`, `present`, `absent`, `finished`, `pending` (pending + rescheduled). |
| `findByName(string $query, int $yearId, int $limit = 10): array` | Seated participants of the year whose name contains the text (`%`/`_` literal), today's sessions first. |
| `hasEnded()`, `isRunning()` (static) | Server-time helpers. |

Audit: event `test_attendance` on `registrations/<id>`, old `{status}` → new `{status, session_id}`,
description "Kehadiran tes PMB-…: Belum tes → Hadir". The model's generic callbacks are off for these writes.

## Routes (`Config/Routes/kehadiran.php`)

| Method | URL | Name | Purpose |
| --- | --- | --- | --- |
| GET | `/admin/tes/kehadiran` | `tes.kehadiran` | React `Tes/Kehadiran`: today's sessions, upcoming and past days, "Cari peserta" |
| POST | `/admin/tes/kehadiran/cari` | `tes.kehadiran.cari` | `q`: card, number or name. One match → the session page with the participant in the scan panel; several names → flash `found` (list with links `…/sesi/<id>?peserta=<registration>`); refusals as `errors.q` |
| GET | `/admin/tes/kehadiran/sesi/{id}` | `tes.kehadiran.sesi` | React `Tes/KehadiranSesi` (also linked from the dashboard's sessions card) |
| POST | `…/sesi/{id}/pindai` | `tes.kehadiran.pindai` | `kode`: resolves only (no write); flash `pindai` = registration id, or flash `error` |
| POST | `…/sesi/{id}/catat` | `tes.kehadiran.catat` | `registration_id`, `status` (present, absent, finished, pending), `pindai=1` keeps the participant in the scan panel |
| POST | `…/sesi/{id}/sisa` | `tes.kehadiran.sisa` | `markRemainingAbsent()` |
| POST | `…/sesi/{id}/pindahkan` | `tes.kehadiran.pindah` | `registration_id`, `lebih_kuota`: `Scheduler::move()` (reason "Hadir di sesi lain") or `assign()` for someone without a seat, then `record(present)` in this session (D-061) |
| GET | `/admin/tes/sesi/{id}/daftar-hadir` | `tes.daftarHadir` | Attendance sheet PDF |

Every POST redirects to the session (or the list) with a flash `message` / `error` (toasts).

## Pages

**`Tes/Kehadiran`** props: `today {date, day}`, `sessions {today: SessionCard[], upcoming: Day[], past: Day[]}`
(past days newest first; current academic year only), `links.find`. A `SessionCard` is `Kehadiran::card()`: id,
label, date, day, time, room, location, wave name, quota, active, `state` (later/now/ended), `counts`, url.
`withStats()` has no "finished" count, so `card()` derives it (seated − present − absent − pending).

**`Tes/KehadiranSesi`** props: `session` (card + `endsAt`, `full`), `counts`, `roster` rows (`id` = registration
id, seat, number, name, className, status, attendedAt "HH.MM"), `scan` (or null), `links`. `scan` comes from the
flash `pindai` or `?peserta=`: `state` here / elsewhere / unscheduled, the applicant (number, name, class, seat,
status, arrival), a message, and `other {label, url}` for another session.

Phone first (390 px): the scan panel is on top (on wide screens a sticky column on the right), the camera
(`resources/js/components/spmb/QrScanner.tsx`: `qr-scanner`, loaded on demand, BarcodeDetector where
available, the same code ignored for 3 s, paused while a request runs) degrades to a friendly message when
there is no camera or no HTTPS; the text field stays focused on devices with a fine pointer (USB scanners).
A scan shows who it is with one large "Catat Hadir" button. The roster filters on the client (name, seat, or
registration number: anywhere from 4 characters, otherwise its last digits; status chips). Row buttons
Hadir / Tidak hadir / Selesai (current one pressed), "Batalkan" back to "Belum tes". "Tandai Sisanya Tidak
Hadir" is enabled after the end time and asks first.

## Attendance sheet PDF (`Libraries\AttendanceSheetPdf`)

FPDF, A4 portrait: school logo and name from settings (white label), "DAFTAR HADIR TES PENEMPATAN", academic
year, session / day / time / room and the wave when the session is for one wave; table no. / registration
number / name / L-P / class / signature (numbers alternate left and right) / note (Hadir, Tidak hadir or
Selesai once recorded); header repeated per page; totals and the supervisor's signature; footer with print
date and "Halaman x dari y". Rows come from `Attendance::roster()`. Printing writes nothing.

## Tests

`tests/database/TesKehadiranServiceTest.php` (service, PDF rendering), `tests/feature/TesKehadiranTest.php`
(pages, props, every action, audit rows, test_status, roles, guests), `tests/feature/TesDaftarHadirTest.php`
(PDF per role, content), Vitest `app/Modules/Tes/Pages/{Kehadiran,KehadiranSesi}.test.tsx`,
`Pages/kehadiran/roster.test.ts`, `resources/js/components/spmb/QrScanner.test.tsx`.
