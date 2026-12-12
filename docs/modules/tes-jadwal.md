# Tes — Jadwal (rooms, calendar, sessions, settings)

Work package A of phase 3 (`docs/phase-3-plan.md`), requirement FR-TEST-01, decision D-059.
Module overview: [`tes.md`](tes.md). Everything here needs `tes.atur` (Super Admin, Admin Sekolah).

## Pages

All four pages are React (Inertia) pages in `app/Modules/Tes/Pages/` with shared pieces in
`Pages/jadwal/` (types, dialogs, forms with zod schemas, calendar grid, generator logic). Every page
gets `title`, `description` and `breadcrumbs` (Dasbor › Tes › page) and has an empty state. Actions
POST and redirect back with flash `message`, `error` or `errors`.

| URL | Controller → page | What it does |
| --- | --- | --- |
| `/admin/tes/ruang` (GET and POST `/tambah`, `/{id}/ubah`; POST `/{id}/nonaktifkan`, `/{id}/aktifkan`, `/{id}/hapus`) | `Ruang` → `Tes/Ruang` | Rooms: name (unique, case-insensitive), capacity 1…999, location, order, active, session count. Add/edit in a dialog; `/tambah` and `/{id}/ubah` render the list with `editing` set, so the dialog opens on load and after a failed save. Delete is a soft delete, offered (and allowed) only when no session uses the room. |
| `/admin/tes/kalender?bulan=YYYY-MM` | `Kalender` → `Tes/Kalender` | Month grid (Monday first; session chips on ≥ sm, dots on phones) with sessions and seats per day and holidays, plus the upcoming holidays. A click on a day opens its sessions, with links to the session list filtered on that date (`?filter[tanggal]=`) and to add a session there. |
| POST `/admin/tes/kalender/libur`, `/libur/{id}/hapus` | `Kalender` | Add a holiday: `date`, optional `date_to` (range up to 60 days), `note` (required). Dates that already are holidays are skipped; refused when any date has sessions. One audited insert per day. |
| `/admin/tes/sesi` | `Sesi` → `Tes/Sesi` | DataTable (TableParams) over `TestSessionModel::statsBuilder()`: sort `tanggal`/`jam`, search on name and room, filters `tanggal`, `gelombang` (id or `semua` = sessions for every wave), `ruang`, `status` (`aktif`/`nonaktif`), `waktu` (default from today, `lewat`, `semua`). |
| GET and POST `/admin/tes/sesi/tambah`, `/{id}/ubah`; POST `/{id}/nonaktifkan`, `/aktifkan`, `/hapus` | `Sesi` | One session in a dialog. Empty quota = room capacity. Changing date, time or room of a session with participants is refused with `errors.confirm` until the form is posted again with `confirm=1`; participants keep their seat. After saving, the list opens filtered on the session's date. Delete is soft and only when no assignment row exists at all (cancelled applicants included). |
| GET `/admin/tes/sesi/buat-banyak`, POST `/buat-banyak/pratinjau`, POST `/buat-banyak` | `Sesi` → `Tes/SesiBuatBanyak` | Session generator, see below. |
| `/admin/pengaturan/tes` | `Pengaturan` | `Tes.scheduleVisible`, `eligibleStatuses` (every applicant status except cancelled, at least one), `requireCompleteDocuments`, `instructions` (≤ 500), `defaultDurationMinutes` (30…480). One `settings_updated` audit event with old/new values. |

### Generator preview flow

1. The form (dates, weekdays, up to `SessionGenerator::MAX_SLOTS` slots, rooms, wave, label
   pattern) posts to `pratinjau`. Invalid input redirects back with field `errors`.
2. Valid input is stored in the one-time session key `tes_generator_input` (not flash data, so it
   never reaches the page props) and the browser is redirected to GET `buat-banyak`, which takes
   the key, runs `SessionGenerator::preview()` (read only) and renders the form filled in plus
   `preview`: totals, the days with their sessions (first 40 days), skipped holidays and overlaps,
   and the normalised `input`.
3. "Buat N Sesi" (after a confirm dialog) posts that normalised input to `buat-banyak`, which calls
   `SessionGenerator::create()` (audited). On success the session list opens; when the input no
   longer works (for example someone else took a slot) the input is stored again and the page shows
   a fresh preview with the error.
4. The page marks the preview stale and disables "Buat" as soon as the form differs from the
   previewed input; a reload of the page without a new preview shows the empty form.

## Session rules — `TestSessionModel::validateSession(array $data, ?array $existing): array`

Returns friendly messages keyed by field (empty = valid): valid date and times, end after
start, quota 1…999 (`QUOTA_MAX`) and not below `seatsTaken()` when editing, room exists and is
active (an inactive room may stay on a session that already uses it), wave of the same academic
year, date not a holiday, and no overlap (`starts_at < other.ends_at AND ends_at > other.starts_at`)
with another session (active or not) in the same room on the same date. Back-to-back sessions are fine.

Other methods added by package A: `TestSessionModel::seatsTaken()`, `assignmentCount()`,
`overlapping()`, `countOnDate()`, `statsBuilder()` (the unordered query behind `withStats()`,
with `filled`, `present`, `absent`, `pending` and `assigned` = every assignment row),
static `statsRow()`, `datesOfYear()`, static `time()`, `isTime()`, `isDate()`;
`TestRoomModel::withSessionCounts()`, `sessionCount()`, `findByName()`;
`TestHolidayModel::upcoming()`.

## Session generator — `Modules\Tes\Libraries\SessionGenerator`

- `preview(array $input): array` — input `date_from`, `date_to` (≤ 366 days), `weekdays`
  (ISO 1…7, default Mon–Sat), `slots` (`start`, `end`; empty end = start +
  `Tes.defaultDurationMinutes`; at most 8, no overlap between slots), `rooms` (active),
  `wave_id`, `label` (pattern, `{n}` = slot number of the day by start time; default "Sesi {n}").
  Returns `errors`, normalised `input`, `sessions` (rows + `room_name`), `days`, `count`,
  `seats`, `skippedHolidays`, `skippedOverlaps`. At most 1000 sessions per run.
- `create(array $input, int $staffId): int` — locks the chosen rooms (`SELECT … FOR UPDATE`),
  re-runs the preview inside one transaction, inserts with a batch (model callbacks off, D-042)
  and logs one `sessions_generated` audit event (count, dates, rooms, slots, wave). Throws
  `InvalidArgumentException` with a friendly message when the input is invalid or nothing
  would be created. Running it twice creates nothing new (every slot is taken).

## Demo data — `Database/Seeds/DemoSeeder.php`

Four rooms (Ruang 1, Ruang 2, Lab Komputer, Aula), two holidays just after the test days, and
2 slots × 4 rooms on the six Monday–Saturday dates starting 30 days from today (48 sessions,
made with `SessionGenerator`). Idempotent. Ends with `DemoAllocationSeeder` (package B) when it exists.

## Tests

Inertia feature tests `tests/feature/TesJadwal{Ruang,Sesi,Kalender,Pengaturan}Test.php` (component,
props, every action, audit rows, Admin allowed; Panitia, Petugas Tes denied; guest → `/masuk`),
Vitest tests next to each page and in `Pages/jadwal/` (calendar grid, generator logic),
`tests/database/TesJadwal{Generator,DemoSeeder}Test.php`, helpers in
`tests/_support/Tes/TesJadwalHelpers.php`.
