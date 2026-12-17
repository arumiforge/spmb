# End-to-end tests (Playwright)

Browser tests that drive the real app. `daftar.e2e.test.mjs` registers one child in Kelas Reguler (at 1280×900 and
390×844) and one in Kelas Tahfidz (1280×900) through `/daftar` and checks the success page `/daftar/selesai`
(number and private link). The Tahfidz test also checks the statements rule of D-116: the send button stays off until
every required statement is ticked and turns off again after a value is changed.

`cek-status.e2e.test.mjs` (stage 6) registers a Kelas Reguler child (at 1280×900 and 390×844), then in a fresh
browser looks the child up on `/cek-status` with a wrong date (one generic message) and the right one, corrects the
address on `/cek-status/ubah`, downloads the card PDF, signs out, and opens the private link in another fresh
browser. It needs the default card rule `Kartu.availableWhen = immediately`.

`situs.e2e.test.mjs` (stage 7) fetches every public page (`/`, `/persyaratan`, `/jadwal`, `/tanya-jawab`,
`/panduan/calon-murid`, `/daftar`, `/cek-status`) in Indonesian, English and Arabic and checks that it is
server-rendered (`data-server-rendered`), `lang`/`dir`, one h1, robots and hreflang, plus the SEO head of one page.
At 390 and 1280 px it opens the first five pages without JavaScript (h1 and footer visible) and with JavaScript
(no browser errors, nothing wider than the screen) and saves screenshots to `tests/e2e/output/`. It needs SSR on.

`petugas.e2e.test.mjs` (stage 8) registers a Kelas Reguler child, signs in as the demo Panitia (`panitia` /
`Demo-SPMB-2027`, or `E2E_STAFF` and `E2E_STAFF_PASSWORD`), finds the child in Data Pendaftar, records the Kartu
Keluarga as received on paper (once: the button is gone afterwards) and accepts the uploaded photo on the Berkas tab.
At 1280 and 390 px it opens the dashboard, the list, the backup form, the Berkas queue, the card list and a detail
page (no browser errors, nothing wider than the screen) and saves screenshots to `tests/e2e/output/`.

`tes.e2e.test.mjs` (stage 9) signs in once as the demo Admin Sekolah (`admin` / `Demo-SPMB-2027`, or `E2E_ADMIN` and
`E2E_ADMIN_PASSWORD`; the accounts are in `fixtures.mjs`), adds a room `Ruang Uji <word>` and makes sessions
`Uji <word> 1`, `Uji <word> 2` in it with Buat Banyak Sesi on three days 60 to 359 days ahead (preview, then create).
It registers a Kelas Reguler child, runs Penjadwalan Otomatis from the first of those days (preview, then run) and
checks the child in Peserta Tes; when the child landed in another session (an earlier run's room on the same days)
or got no seat, it moves it or gives it a seat on its schedule page `/admin/pendaftar/<id>/tes`. On Kehadiran Tes it
types the registration number, records Hadir in the scan panel and Selesai on the roster, and checks both the roster
and Peserta Tes. At 1280 and 390 px it opens Ruang, Kalender, Sesi, Buat Banyak, Penjadwalan, Peserta, Riwayat
Jadwal, Kehadiran, the session's attendance page and the child's schedule page (no browser errors, nothing wider than
the screen; screenshots `tes-*.png`). Finally the demo Panitia opens Kehadiran and gets "akses ditolak" (403) on Ruang
Tes. Each run makes a new room, label and dates, so it can run again on the same database. The sign-in form allows 10
requests a minute per address (Shield `auth-rates`); `signedInState()` in `helpers.mjs` signs in once per account and
waits for a free slot after a 429. Alone: `BASE_URL=http://localhost:8080 node --test tests/e2e/tes.e2e.test.mjs`.

`situs-admin.e2e.test.mjs` (stage 10) signs in as the demo Admin Sekolah and opens Tanya Jawab, Berita Singkat,
Popup, Tautan Footer and the Tanya Asisten pages at 1280 and 390 px (no browser errors, nothing wider than the
screen). On each it does one real thing: a dialog save, a settings save or a new order by dragging. The AI
connections page needs a Super Admin (`E2E_SUPERADMIN`, `E2E_SUPERADMIN_PASSWORD`) and is skipped without one.

`referensi-riwayat.e2e.test.mjs` (stage 10) adds a school `SD Uji <word>` on Sekolah Asal, finds it, deactivates it,
imports a one-row CSV file, searches Sekolah Lain and its mapping page, opens the dry-run preview of Alamat pendaftar
(nothing is saved) and opens the new school's entries in Riwayat Perubahan, at 1280 and 390 px.

`statistik-panduan.e2e.test.mjs` (stage 10) opens Statistik, Pengunjung and the staff guides as the demo Admin
Sekolah and as the demo Pimpinan (`pimpinan` / `Demo-SPMB-2027`, or `E2E_PIMPINAN` and `E2E_PIMPINAN_PASSWORD`) at
1280 and 390 px. It applies a Statistik filter, opens a chart as a table, downloads a CSV as Pimpinan, switches the
Pengunjung range, saves the settings as Admin Sekolah (Pimpinan sees none), searches the guides and checks that
Pimpinan cannot open another role's guide. The three stage 10 files create nothing that a rerun trips over.

`ponsel-360.e2e.test.mjs` (stage 11) opens the wave 1 path on a small phone (360×740): `/`, `/persyaratan`,
`/jadwal`, `/tanya-jawab`, `/daftar` (class choice, then the first form step after choosing Kelas Reguler) and
`/cek-status`, then, signed in once as the demo Admin Sekolah, the dashboard, Data Pendaftar (cards, not the table),
the detail of the first applicant in the list, Periksa Berkas, Sesi Tes, Peserta Tes, Riwayat Jadwal and Kehadiran
Tes. Every page must load without browser errors and be no wider than the screen; all pages are checked before it
fails, and the failure names each page that is too wide with the elements that stick out. Screenshots
`ponsel-360-*.png`. It creates nothing.

`nilai.e2e.test.mjs` (stage 12) registers a Kelas Reguler child; signed in as the demo Admin Sekolah it gives the
child a seat in a session with a free seat (schedule page), records Hadir on Kehadiran Tes, fills every field of the
child's row on Isi Nilai (`/admin/tes/nilai/sesi/<id>`) and saves a draft, approves the row on Persetujuan Nilai and
checks the parent's status page (number + date of birth): no scores while approved, the scores after "Umumkan". At
1280 and 360 px it opens Komponen Nilai, Isi Nilai, the score sheet, Persetujuan Nilai and the review page (no browser
errors, nothing wider than the screen; screenshots `nilai-*.png`). The demo Panitia opens Isi Nilai but gets 403 on
Persetujuan Nilai. It uses 2 status lookups, so run it a minute apart from `cek-status.e2e.test.mjs`. Needs the five
demo score components (`spmb:install --demo`).

Pages are opened with `open(page, url)` from `helpers.mjs`, which waits for `#app[data-ready="true"]`: on a
server-rendered page a click before React has taken over is lost.

Playwright is installed globally on the development and CI machines, not in `package.json`; the tests load it with
`createRequire` (`NODE_PATH` must point at the global modules, check with `node -e "require('playwright')"`). They use
node's own test runner.

`pengumuman.e2e.test.mjs` (stage 13) signs in as the demo Admin Sekolah, writes a general announcement `Pengumuman Uji
<word>` on Tulis pengumuman and approves it for the start of the minute after next. Until then the admin list says
"Terjadwal …", `/pengumuman` does not list it and its address answers 404 in Indonesian, English and Arabic. Once the
time has passed (no command needed) it is on `/pengumuman` with its own page, the header menu shows "Pengumuman" and
the admin list says "Tayang". At 1280 and 360 px it opens the admin list, form, detail and edit page and the public
list, detail and `/ar/pengumuman` (no browser errors, nothing wider than the screen; screenshots `pengumuman-*.png`).
The demo Panitia gets "akses ditolak" (403) on Pengumuman. It waits up to three minutes and can run again on the same
database.

`hasil-seleksi.e2e.test.mjs` (stage 13) registers a Kelas Reguler child. Signed in as the demo Admin Sekolah, it gives
the child "Diterima" with a note on Hasil Seleksi, approves it, and puts it into the demo result announcement "Hasil
Seleksi Gelombang 1" (already showing; from `DemoResultSeeder`). The parent's status page shows no result while it is a
draft or only approved, and shows the outcome, class and note afterwards. At 1280 and 360 px it opens Hasil Seleksi, its
settings, the decide dialog and the status page with the result (no browser errors, nothing wider than the screen;
screenshots `hasil-seleksi-*.png`). Finally the demo Panitia gets "akses ditolak" (403) on Hasil Seleksi. It needs the
demo install, uses 3 of the 5 status lookups a minute, and registers a new child each run.

`pesan.e2e.test.mjs` (stage 14) registers a Kelas Reguler child. Signed in as the demo Admin Sekolah, it writes a
template `Uji <word>` on Templat Pesan with the "Sisipkan" buttons (`{nama}`, `{nomor}`), checks the live example and
saves it switched on. On Kirim Pesan it picks that template and the child (search by number), checks the preview (one
child, the child's own message) and sends now after the confirm dialog. The send-out page lists the message; after
`php spark pesan:kirim` (run by the test in the project root) it says "Terkirim", and so does the Pesan tab of the
registration. At 1280 and 360 px it opens Templat Pesan, its form, the four steps of Kirim Pesan, Riwayat Pesan, the
send-out page and the Pesan tab (no browser errors, nothing wider than the screen; screenshots `pesan-*.png`). The demo
Panitia opens Kirim Pesan but gets "akses ditolak" (403) on Templat Pesan. Its `before()` runs the Pesan demo seeder
(the "Uji coba" driver unless one is chosen, and the starting templates on), and it stops when Kirim Pesan does not
say "Mode uji coba", so it never sends a real message. When `php spark` cannot reach the app's database, set
`E2E_NO_SPARK=1`: the seeder and the worker step are skipped. Each run makes a new template and child.

`daftar-ulang.e2e.test.mjs` (stage 15) registers a Kelas Reguler child and, as the demo Admin Sekolah, makes it
eligible on Hasil Seleksi (Diterima, approved, in "Hasil Seleksi Gelombang 1"). On the desk (`/admin/daftar-ulang`) it
finds the child by registration number and again by the card QR: `qr.mjs` decodes the QR of the card PDF (the jsQR
decoder inside `qr-scanner`'s worker, run in a Node vm) and the test types the card address into the field, as a USB
scanner would; both open the same workspace. There it starts the re-registration, receives every required original
and gives one back (Berkas Asli), fills the father's interview partly with an income of 4500000, saves a draft, opens
the page again and finds the answers, finishes the interview, confirms on Ringkasan and downloads the PDF proof
(`application/pdf`, carries the proof number, never the income as 4500000, 4.500.000 or 4,500,000). At 1280 and
360 px it opens Data Daftar Ulang, the desk, the three workspace tabs and Pengaturan → Wawancara (no browser errors,
nothing wider than the screen; screenshots `daftar-ulang-*.png`). The demo `admin` needs `wawancara.view` and
`wawancara.edit` (DaftarUlang `DemoSeeder`; on an older database run
`php spark db:seed 'Modules\DaftarUlang\Database\Seeds\DemoSeeder'`). The page links come from `app.baseURL`, so
when serving on another port set `app.baseURL` in `.env` to that address. Each run registers a new child.

## Run locally

1. Demo data on the database the app uses (a scratch database or the development one):
   `php spark spmb:install --demo`. The tests need the demo classes (Reguler code 1, Tahfidz code 2 with the
   `siap_mondok` statement), an open wave and the in-form documents `foto` and `sk-aktif`.
2. Start the SSR service and the app: `npm run build`, `npm run ssr` (port 13714), then in `.env`
   `inertia.ssr.enabled = true` and `inertia.ssr.url = http://127.0.0.1:13714/render`, and
   `php spark serve --port 8080`. Take the two `inertia.ssr.*` lines out again before `composer test`.
3. In another terminal: `npm run test:e2e`, or `node --test 'tests/e2e/*.test.mjs'`.
   Another address: `BASE_URL=http://localhost:8093 npm run test:e2e`.

Every run registers new children with unique names, so it can run again on the same database. The status
lookups use 4 of the 5 attempts a minute per IP (`Pendaftaran.statusCheckAttempts`), so wait a minute before
running the suite again. When a test fails it
prints the page address, failed server answers and browser errors, and saves a screenshot to `tests/e2e/output/`
(not committed).

## CI

The CI job of overhaul stage 18 runs these tests against a fresh demo install.

## Files

- `daftar.e2e.test.mjs` — the registration scenarios.
- `cek-status.e2e.test.mjs` — register → check status → edit → card → private link.
- `situs.e2e.test.mjs` — every public page server-rendered in ID/EN/AR, no-JS reading and hydration at 390/1280 px.
- `petugas.e2e.test.mjs` — the staff registration flow (stage 8).
- `situs-admin.e2e.test.mjs`, `referensi-riwayat.e2e.test.mjs`, `statistik-panduan.e2e.test.mjs` — the stage 10
  admin pages.
- `tes.e2e.test.mjs` — rooms → bulk sessions → scheduling → attendance (Hadir, Selesai), Tes pages at 390/1280 px,
  Panitia access.
- `nilai.e2e.test.mjs` — seat → Hadir → Isi Nilai → Setujui → Umumkan → status page, score pages at 1280/360 px,
  Panitia access.
- `pengumuman.e2e.test.mjs` — write → approve for later → hidden → visible at its time, announcement pages at
  1280/360 px, Panitia access.
- `hasil-seleksi.e2e.test.mjs` — decide → approve → attach to a result announcement → status page, result pages
  at 1280/360 px, Panitia access.
- `pesan.e2e.test.mjs` — template → Kirim Pesan (picked child) → worker → Terkirim on the send-out page and the
  Pesan tab, message pages at 1280/360 px, Panitia access.
- `daftar-ulang.e2e.test.mjs` — eligible child → lookup by number and card QR → originals → interview draft and
  finish → confirm → PDF proof, re-registration pages at 1280/360 px.
- `qr.mjs` — reads the QR of a card PDF (for the card lookup).
- `register.mjs` — the steps of `/daftar` shared by both tests.
- `helpers.mjs` — Playwright loading, `BASE_URL`, page setup with failure output, small helpers.
- `fixtures.mjs` — writes a real JPEG photo and a minimal PDF letter to a temporary folder for the upload step, and
  names the demo accounts (`DEMO_ADMIN`, `DEMO_STAFF`).
