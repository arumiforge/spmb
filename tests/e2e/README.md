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

Pages are opened with `open(page, url)` from `helpers.mjs`, which waits for `#app[data-ready="true"]`: on a
server-rendered page a click before React has taken over is lost.

Playwright is installed globally on the development and CI machines, not in `package.json`; the tests load it with
`createRequire` (`NODE_PATH` must point at the global modules, check with `node -e "require('playwright')"`). They use
node's own test runner.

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
- `register.mjs` — the steps of `/daftar` shared by both tests.
- `helpers.mjs` — Playwright loading, `BASE_URL`, page setup with failure output, small helpers.
- `fixtures.mjs` — writes a real JPEG photo and a minimal PDF letter to a temporary folder for the upload step.
