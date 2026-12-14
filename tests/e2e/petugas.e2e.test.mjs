// End to end: the committee's work on a registration (overhaul stage 8, D-118). A parent registers a Kelas Reguler
// child on /daftar; the demo Panitia signs in, finds the child in Data Pendaftar, opens the detail page, records
// the Kartu Keluarga as received on paper and accepts the uploaded photo. The paper receipt is never asked again.
// Also opens the dashboard, the list, the backup form, the Berkas queue and the card list at 1280 and 390 px and
// saves screenshots to tests/e2e/output/ (no browser errors, nothing wider than the screen).
// Needs the demo install (`php spark spmb:install --demo`: account panitia / Demo-SPMB-2027) and an open wave.
// Run: node --test 'tests/e2e/*.test.mjs' (BASE_URL defaults to http://localhost:8080). See tests/e2e/README.md.
import assert from 'node:assert/strict';
import { mkdirSync, rmSync } from 'node:fs';
import { join } from 'node:path';
import { after, before, test } from 'node:test';

import { writeFixtures } from './fixtures.mjs';
import {
    BASE_URL,
    DESKTOP,
    OUTPUT_DIR,
    PHONE,
    assertServerUp,
    chromium,
    open,
    uniqueWord,
    withPage,
} from './helpers.mjs';
import { GENERAL_STATEMENT, chooseClass, fillForm, submitAndCheck, tick } from './register.mjs';

const STAFF = { login: process.env.E2E_STAFF ?? 'panitia', password: process.env.E2E_STAFF_PASSWORD ?? 'Demo-SPMB-2027' };

let browser;
let files;

before(async () => {
    await assertServerUp();
    files = writeFixtures();
    browser = await chromium.launch();
});

after(async () => {
    await browser?.close();

    if (files) {
        rmSync(files.dir, { recursive: true, force: true });
    }
});

async function signIn(page) {
    await open(page, '/masuk');
    await page.locator('#login').fill(STAFF.login);
    await page.locator('#password').fill(STAFF.password);
    await page.getByRole('button', { name: 'Masuk' }).click();
    await page.waitForURL((url) => url.pathname.replace(/\/+$/, '').endsWith('/admin'));
    await page.locator('#app[data-ready="true"]').waitFor({ state: 'attached' });
}

/** The page is no wider than the screen (a sideways scroll on a phone means something overflows). */
async function fitsTheScreen(page, label) {
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
    assert.ok(overflow <= 1, `${label}: the page is ${overflow}px wider than the screen`);
}

async function shoot(page, name, viewport) {
    mkdirSync(OUTPUT_DIR, { recursive: true });
    await page.screenshot({ path: join(OUTPUT_DIR, `petugas-${name}-${viewport.width}.png`), fullPage: true });
}

test('staff open an applicant from the list, record a paper document and accept an upload', async () => {
    const name = `Anak Petugas ${uniqueWord()}`;
    let number = '';

    await withPage(browser, 'petugas-daftar', DESKTOP, async (page) => {
        await open(page, '/daftar');
        await chooseClass(page, 1);
        await fillForm(page, name, files);
        await tick(page, GENERAL_STATEMENT);
        number = await submitAndCheck(page);
    });

    await withPage(browser, 'petugas-periksa', DESKTOP, async (page) => {
        await signIn(page);

        // Data Pendaftar: search by number, open the row.
        await open(page, `/admin/pendaftar?q=${encodeURIComponent(number)}`);
        await page.getByRole('link', { name }).first().click();
        await page.waitForURL(/\/admin\/pendaftar\/\d+/);
        await page.getByRole('heading', { name }).first().waitFor();

        // Berkas tab.
        await page.getByRole('tab', { name: 'Berkas' }).click();
        const kk = page.locator('li[data-document="kk"]');
        const foto = page.locator('li[data-document="foto"]');
        await kk.waitFor();

        // Paper: Kartu Keluarga received today.
        await kk.getByRole('button', { name: 'Catat diterima' }).click();
        const receipt = page.getByRole('dialog');
        await receipt.getByLabel(/Catatan/).fill('Fotokopi, terbaca jelas');
        await receipt.getByRole('button', { name: 'Simpan' }).click();
        await receipt.waitFor({ state: 'hidden' });
        await kk.getByText('Diterima', { exact: true }).waitFor();
        assert.equal(await kk.getByRole('button', { name: 'Catat diterima' }).count(), 0, 'a paper document is recorded once');

        // Upload: accept the photo sent with the form.
        await foto.getByRole('button', { name: 'Periksa' }).click();
        const review = page.getByRole('dialog');
        await review.getByRole('radio', { name: /Terima/ }).check();
        await review.getByRole('button', { name: 'Simpan hasil' }).click();
        await review.waitFor({ state: 'hidden' });
        await foto.getByText('Diterima', { exact: true }).waitFor();

        // History tab shows the document area change once the status was recomputed.
        await page.getByRole('tab', { name: 'Riwayat' }).click();
        await page.getByRole('tabpanel').waitFor();
    });
});

for (const viewport of [DESKTOP, PHONE]) {
    test(`staff pages render cleanly at ${viewport.width}px`, async () => {
        await withPage(browser, `petugas-halaman-${viewport.width}`, viewport, async (page) => {
            const errors = [];
            page.on('pageerror', (error) => errors.push(error.message));

            await signIn(page);
            await shoot(page, 'dasbor', viewport);
            await fitsTheScreen(page, 'Dasbor');

            for (const [slug, path] of [
                ['pendaftar', '/admin/pendaftar'],
                ['formulir-cadangan', '/admin/pendaftar/tambah'],
                ['berkas', '/admin/berkas'],
                ['kartu', '/admin/kartu'],
            ]) {
                const response = await open(page, path);
                assert.equal(response?.status(), 200, `GET ${path} answered ${response?.status()}`);
                await page.locator('main h1').first().waitFor();
                await shoot(page, slug, viewport);
                await fitsTheScreen(page, path);
            }

            // The detail page of the newest registration.
            await open(page, '/admin/pendaftar?sort=-daftar');
            await page.locator('main table tbody a, [data-slot="data-table-cards"] a').locator('visible=true').first().click();
            await page.waitForURL(/\/admin\/pendaftar\/\d+/);
            await page.locator('#app[data-ready="true"]').waitFor({ state: 'attached' });
            await shoot(page, 'detail', viewport);
            await fitsTheScreen(page, 'detail');

            assert.deepEqual(errors, [], `browser errors at ${BASE_URL}`);
        });
    });
}
