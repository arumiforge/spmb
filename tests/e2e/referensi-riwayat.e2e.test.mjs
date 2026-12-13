// End to end: Sekolah Asal (Referensi) and Riwayat Perubahan, ported to React in overhaul stage 10. Signed in as the
// demo Admin Sekolah: add a school "SD Uji <word>" in the list's dialog, find it by search, deactivate it (after the
// question) and see it marked Nonaktif; import a one-row CSV file and read the report; search the Sekolah Lain list
// and, when a typed name waits, search on its mapping page (nothing is mapped); open the dry-run preview of Alamat
// pendaftar (nothing is saved); find the new school's entries in Riwayat Perubahan and open the detail. At 1280 and
// 390 px every page opens without browser errors and no wider than the screen (screenshots referensi-*.png and
// riwayat-*.png in tests/e2e/output/). Each run uses a new word, so it can run again on the same database.
// Needs the demo install (`php spark spmb:install --demo`: account admin / Demo-SPMB-2027).
// Run: node --test tests/e2e/referensi-riwayat.e2e.test.mjs (BASE_URL defaults to http://localhost:8080).
import assert from 'node:assert/strict';
import { mkdirSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { after, before, test } from 'node:test';

import { DEMO_ADMIN } from './fixtures.mjs';
import {
    BASE_URL,
    DESKTOP,
    OUTPUT_DIR,
    PHONE,
    assertServerUp,
    chromium,
    fitsTheScreen,
    open,
    randomDigits,
    signedInState,
    uniqueWord,
    withPage,
} from './helpers.mjs';

const WORD = uniqueWord();
const SCHOOL = `SD Uji ${WORD}`;
const IMPORTED = `MI Impor ${WORD}`;

let browser;
let admin;
let dir;

before(async () => {
    await assertServerUp();
    browser = await chromium.launch();
    admin = { storageState: await signedInState(browser, DEMO_ADMIN) };
    dir = mkdtempSync(join(tmpdir(), 'spmb-referensi-'));
});

after(async () => {
    await browser?.close();

    if (dir) {
        rmSync(dir, { recursive: true, force: true });
    }
});

async function shoot(page, name, viewport) {
    mkdirSync(OUTPUT_DIR, { recursive: true });
    await page.screenshot({ path: join(OUTPUT_DIR, `${name}-${viewport.width}.png`), fullPage: true });
}

/** Opens a page, checks the answer and waits for its heading. */
async function visit(page, path) {
    const response = await open(page, path);
    assert.equal(response?.status(), 200, `GET ${path} answered ${response?.status()}`);
    await page.locator('main h1').first().waitFor();
}

/** The search box of the page's DataTable; typing reloads the rows from the server. */
async function search(page, text) {
    const box = page.locator('main input[type="search"]').first();
    await box.fill(text);
    await page.waitForURL((url) => url.searchParams.get('q') === text);
}

test('Sekolah Asal: add, find and deactivate a school', async () => {
    await withPage(
        browser,
        'referensi-sekolah',
        DESKTOP,
        async (page) => {
            await visit(page, '/admin/referensi/sekolah');
            await page.getByRole('button', { name: 'Tambah Sekolah' }).click();
            const dialog = page.getByRole('dialog');
            await dialog.locator('input[name="name"]').fill(SCHOOL);
            await dialog.locator('input[name="district"]').fill('Jati');
            await dialog.locator('input[name="regency"]').fill('Kab. Kudus');
            await dialog.getByRole('button', { name: 'Simpan Sekolah' }).click();
            await dialog.waitFor({ state: 'hidden' });

            await search(page, `uji ${WORD}`);
            const row = page.locator('main table tbody tr').filter({ hasText: SCHOOL });
            await row.first().waitFor();
            assert.equal(await row.count(), 1, 'the new school is listed once');
            await row.getByText('Aktif', { exact: true }).waitFor();

            await row.getByRole('button', { name: SCHOOL, exact: true }).click();
            const edit = page.getByRole('dialog');
            await edit.getByRole('button', { name: 'Nonaktifkan' }).click();
            const ask = page.getByRole('alertdialog');
            await ask.getByRole('button', { name: 'Nonaktifkan' }).click();
            await ask.waitFor({ state: 'hidden' });
            await page
                .locator('main table tbody tr')
                .filter({ hasText: SCHOOL })
                .getByText('Nonaktif', { exact: true })
                .waitFor();
            assert.equal(new URL(page.url()).searchParams.get('q'), `uji ${WORD}`, 'back on the same search');
        },
        admin,
    );
});

test('Impor: a one-row file makes a school and shows the report', async () => {
    const file = join(dir, 'sekolah.csv');
    writeFileSync(
        file,
        `NPSN,Nama Sekolah,Jenjang,Status,Provinsi,Kabupaten/Kota,Kecamatan,Desa/Kelurahan,Alamat\n` +
            `9${randomDigits(7)},${IMPORTED},MI,Swasta,Jawa Tengah,Kab. Kudus,Jati,,\n`,
    );

    await withPage(
        browser,
        'referensi-impor',
        DESKTOP,
        async (page) => {
            await visit(page, '/admin/referensi/sekolah/impor');
            await page.locator('main input[type="file"]').setInputFiles(file);
            await page.getByRole('button', { name: 'Unggah dan Impor' }).click();
            await page.getByText('sekolah.csv').first().waitFor();

            await visit(page, `/admin/referensi/sekolah?q=${encodeURIComponent(`impor ${WORD}`)}`);
            await page.locator('main table tbody tr').filter({ hasText: IMPORTED }).first().waitFor();
        },
        admin,
    );
});

test('Sekolah Lain, Alamat pendaftar and Riwayat: search, preview and detail', async () => {
    await withPage(
        browser,
        'referensi-lain',
        DESKTOP,
        async (page) => {
            // Sekolah Lain: when a typed name waits, search the list on its mapping page (nothing is saved).
            await visit(page, '/admin/referensi/sekolah-lain');
            const map = page.locator('main table tbody a[href*="petakan"]').first();

            if ((await map.count()) > 0) {
                await map.click();
                await page.waitForURL(/petakan/);
                await page.locator('#app[data-ready="true"]').waitFor({ state: 'attached' });
                const box = page.getByLabel('Cari di daftar sekolah');
                await box.fill('sd negeri');
                await page.getByRole('status').filter({ hasText: /sekolah|Belum ada/ }).first().waitFor();
            }

            // Alamat pendaftar: the dry-run preview only shows what would change.
            await visit(page, '/admin/referensi/alamat');
            const preview = page.getByRole('link', { name: /Lihat hasil pencocokan|Periksa ulang/ });

            if ((await preview.count()) > 0) {
                await preview.first().click();
                await page.waitForURL(/pratinjau=1/);
            }

            // Riwayat: the new school's entries, then the detail with readable values.
            await visit(page, '/admin/riwayat?filter%5Bdata%5D=ref_sekolah');
            const first = page.locator('main table tbody tr a[href*="/admin/riwayat/"]').first();
            await first.waitFor();
            await first.click();
            await page.waitForURL(/\/admin\/riwayat\/\d+$/);
            await page.locator('main h1').first().waitFor();
            await page.getByText('Yang berubah', { exact: false }).first().waitFor();
            const text = await page.locator('main').innerText();
            assert.ok(!text.includes('{"'), 'no raw JSON on the detail page');
        },
        admin,
    );
});

test('Referensi and Riwayat pages fit the screen at 1280 and 390 px', async () => {
    for (const viewport of [DESKTOP, PHONE]) {
        await withPage(
            browser,
            `referensi-halaman-${viewport.width}`,
            viewport,
            async (page) => {
                const errors = [];
                page.on('pageerror', (error) => errors.push(`page error: ${error.message}`));
                page.on('console', (message) => {
                    if (message.type() === 'error') {
                        errors.push(`console error: ${message.text()}`);
                    }
                });

                const pages = [
                    ['referensi-sekolah', '/admin/referensi/sekolah'],
                    ['referensi-impor', '/admin/referensi/sekolah/impor'],
                    ['referensi-lain', '/admin/referensi/sekolah-lain'],
                    ['referensi-alamat', '/admin/referensi/alamat?pratinjau=1'],
                    ['riwayat-daftar', '/admin/riwayat'],
                ];

                for (const [name, path] of pages) {
                    await visit(page, path);
                    await fitsTheScreen(page, path);
                    await shoot(page, name, viewport);
                }

                // The add dialog, a mapping page and a detail page.
                await visit(page, '/admin/referensi/sekolah/tambah');
                await page.getByRole('dialog').waitFor();
                await shoot(page, 'referensi-tambah', viewport);

                await visit(page, '/admin/referensi/sekolah-lain');
                const map = page.locator('main a[href*="petakan"]').first();

                if ((await map.count()) > 0) {
                    await visit(page, (await map.getAttribute('href')) ?? '');
                    await fitsTheScreen(page, 'petakan');
                    await shoot(page, 'referensi-petakan', viewport);
                }

                await visit(page, '/admin/riwayat');
                const detail = page.locator('main a[href*="/admin/riwayat/"]').first();
                await visit(page, (await detail.getAttribute('href')) ?? '');
                await fitsTheScreen(page, 'riwayat detail');
                await shoot(page, 'riwayat-detail', viewport);

                assert.deepEqual(errors, [], `browser errors at ${BASE_URL}`);
            },
            admin,
        );
    }
});
