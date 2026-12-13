// End to end: Statistik, Pengunjung (Analitik) and the staff guides in the dashboard (overhaul stage 10, D-097,
// D-106, D-111, D-130). As the demo Admin Sekolah and as a Pimpinan account, at 1280 and 390 px, every page opens
// without browser errors and no wider than the screen (screenshots in tests/e2e/output/statistik-*, analitik-*,
// panduan-*). Actions: Statistik applies the filter and opens a chart's table, and Pimpinan downloads a CSV;
// Pengunjung switches the range, Admin Sekolah saves the settings unchanged and Pimpinan sees no settings; the guide
// list searches across the guides and opens a matching section, and Pimpinan cannot open another role's guide.
// Needs the demo install (`php spark spmb:install --demo`: account admin / Demo-SPMB-2027) and an account in the
// Shield group `pimpinan` (E2E_PIMPINAN / E2E_PIMPINAN_PASSWORD, default pimpinan / Demo-SPMB-2027). Nothing is
// created, so it can run again on the same database.
// Run: node --test tests/e2e/statistik-panduan.e2e.test.mjs (BASE_URL defaults to http://localhost:8080).
import assert from 'node:assert/strict';
import { mkdirSync } from 'node:fs';
import { join } from 'node:path';
import { after, before, test } from 'node:test';

import { DEMO_ADMIN } from './fixtures.mjs';
import {
    BASE_URL,
    DESKTOP,
    OUTPUT_DIR,
    PHONE,
    assertServerUp,
    byTestId,
    chromium,
    fitsTheScreen,
    open,
    signedInState,
    withPage,
} from './helpers.mjs';

const PIMPINAN = {
    login: process.env.E2E_PIMPINAN ?? 'pimpinan',
    password: process.env.E2E_PIMPINAN_PASSWORD ?? 'Demo-SPMB-2027',
};

let browser;
/** Signed-in cookies, one sign-in per account for the whole file (the sign-in form is rate limited). */
let admin;
let pimpinan;

before(async () => {
    await assertServerUp();
    browser = await chromium.launch();
    admin = { storageState: await signedInState(browser, DEMO_ADMIN) };
    pimpinan = { storageState: await signedInState(browser, PIMPINAN) };
});

after(async () => {
    await browser?.close();
});

async function shoot(page, name, viewport) {
    mkdirSync(OUTPUT_DIR, { recursive: true });
    await page.screenshot({ path: join(OUTPUT_DIR, `${name}-${viewport.width}.png`), fullPage: true });
}

/**
 * Runs a scenario in withPage() and fails on any browser error (script errors, console errors, failed requests).
 * Requests made with page.request (the CSV, another role's guide) are not page requests and are checked by hand.
 */
function run(name, viewport, account, scenario) {
    return withPage(
        browser,
        name,
        viewport,
        async (page) => {
            const problems = [];
            page.on('pageerror', (error) => problems.push(`page error: ${error.message}`));
            page.on('console', (message) => message.type() === 'error' && problems.push(message.text()));
            page.on('response', (response) => response.status() >= 400 && problems.push(`HTTP ${response.status()} ${response.url()}`));
            await scenario(page);
            assert.deepEqual(problems, [], `${name}: browser errors`);
        },
        account,
    );
}

/** Opens a page, checks the answer and waits for its heading. */
async function visit(page, path) {
    const response = await open(page, path);
    assert.equal(response?.status(), 200, `GET ${path} answered ${response?.status()}`);
    await page.locator('main h1').first().waitFor();
}

for (const viewport of [DESKTOP, PHONE]) {
    test(`Statistik for Admin Sekolah at ${viewport.width}px: filter and table view`, async () => {
        await run(`statistik-admin-${viewport.width}`, viewport, admin, async (page) => {
                await visit(page, '/admin/statistik');
                await byTestId(page, 'tile-total').waitFor();
                await fitsTheScreen(page, 'Statistik');

                await page.getByRole('button', { name: 'Tampilkan' }).click();
                await page.waitForURL((url) => url.searchParams.has('tahun'));
                await byTestId(page, 'statistik-filter').waitFor();

                const empty = await byTestId(page, 'statistik-empty').count();
                if (empty === 0) {
                    const toggle = page.getByRole('button', { name: 'Lihat sebagai tabel' }).first();
                    await toggle.click();
                    assert.equal(await page.getByRole('button', { name: 'Sembunyikan tabel' }).count() > 0, true);
                    assert.ok((await page.locator('[data-testid^="unduh-"]').count()) > 0, 'download buttons');
                }

                await fitsTheScreen(page, 'Statistik with a table open');
                await shoot(page, 'statistik-admin', viewport);
            });
    });

    test(`Statistik for Pimpinan at ${viewport.width}px: read only, downloads a CSV`, async () => {
        await run(`statistik-pimpinan-${viewport.width}`, viewport, pimpinan, async (page) => {
                await visit(page, '/admin/statistik');
                await fitsTheScreen(page, 'Statistik (Pimpinan)');

                const downloads = page.locator('[data-testid^="unduh-"]');
                if ((await downloads.count()) > 0) {
                    const href = await downloads.first().getAttribute('href');
                    const csv = await page.request.get(new URL(href, BASE_URL).toString());
                    assert.equal(csv.status(), 200);
                    assert.match(csv.headers()['content-type'] ?? '', /csv/);
                    assert.match(await csv.text(), /Jumlah/);
                }

                await shoot(page, 'statistik-pimpinan', viewport);
            });
    });

    test(`Pengunjung for Admin Sekolah at ${viewport.width}px: range and settings`, async () => {
        await run(`analitik-admin-${viewport.width}`, viewport, admin, async (page) => {
                await visit(page, '/admin/pengunjung');
                await byTestId(page, 'pengunjung-pengaturan').waitFor();

                if ((await byTestId(page, 'pengunjung-grafik').count()) > 0) {
                    await page.getByRole('link', { name: '7 hari' }).click();
                    await page.waitForURL((url) => url.searchParams.get('rentang') === '7');
                    await page.getByRole('button', { name: 'Lihat sebagai tabel' }).click();
                    await byTestId(page, 'pengunjung-grafik').getByRole('table').waitFor();
                }

                if (viewport === DESKTOP) {
                    const saved = page.waitForResponse(
                        (response) =>
                            response.request().method() === 'POST' &&
                            new URL(response.url()).pathname === '/admin/pengunjung/pengaturan',
                    );
                    await page.getByRole('button', { name: 'Simpan pengaturan' }).click();
                    assert.ok((await saved).status() < 400, 'saving the settings');
                    await page.waitForLoadState('networkidle');
                    assert.equal(await page.locator('[aria-invalid="true"]').count(), 0);
                }

                await fitsTheScreen(page, 'Pengunjung');
                await shoot(page, 'analitik-admin', viewport);
            });
    });

    test(`Pengunjung for Pimpinan at ${viewport.width}px: no settings`, async () => {
        await run(`analitik-pimpinan-${viewport.width}`, viewport, pimpinan, async (page) => {
                await visit(page, '/admin/pengunjung');
                await byTestId(page, 'tile-total').waitFor();
                assert.equal(await byTestId(page, 'pengunjung-pengaturan').count(), 0);
                assert.equal(await page.getByRole('button', { name: 'Simpan pengaturan' }).count(), 0);
                await fitsTheScreen(page, 'Pengunjung (Pimpinan)');
                await shoot(page, 'analitik-pimpinan', viewport);
            });
    });

    test(`Panduan for Admin Sekolah at ${viewport.width}px: search across the guides`, async () => {
        await run(`panduan-admin-${viewport.width}`, viewport, admin, async (page) => {
                await visit(page, '/admin/panduan');
                await byTestId(page, 'panduan-saya').waitFor();
                await fitsTheScreen(page, 'Panduan list');
                await shoot(page, 'panduan-admin-daftar', viewport);

                await page.getByRole('searchbox', { name: 'Cari di semua panduan Anda' }).fill('kata sandi');
                const results = byTestId(page, 'panduan-hasil');
                await results.waitFor();
                await results.getByRole('link').first().click();
                await page.waitForURL((url) => url.pathname === '/admin/panduan/admin-sekolah' && url.hash !== '');
                await page.locator('main h1').first().waitFor();
                assert.match((await page.locator('main h1').first().textContent()) ?? '', /Panduan Admin Sekolah/);

                await page.getByRole('searchbox', { name: 'Cari di panduan ini' }).fill('pengguna');
                await fitsTheScreen(page, 'Panduan Admin Sekolah');
                await shoot(page, 'panduan-admin-isi', viewport);
            });
    });

    test(`Panduan for Pimpinan at ${viewport.width}px: own guide only`, async () => {
        await run(`panduan-pimpinan-${viewport.width}`, viewport, pimpinan, async (page) => {
                await visit(page, '/admin/panduan');
                await byTestId(page, 'panduan-terkunci').waitFor();
                await byTestId(page, 'panduan-pimpinan').click();
                await page.waitForURL((url) => url.pathname === '/admin/panduan/pimpinan');
                await page.getByRole('heading', { name: 'Apa yang bisa Anda lakukan' }).waitFor();
                await fitsTheScreen(page, 'Panduan Pimpinan');
                await shoot(page, 'panduan-pimpinan', viewport);

                const other = await page.request.get(new URL('/admin/panduan/panitia', BASE_URL).toString());
                assert.equal(other.status(), 404);
            });
    });
}
