// End to end: admission results (overhaul stage 13, D-124, D-156). A Kelas Reguler child registers on /daftar;
// signed in as the demo Admin Sekolah, the child gets the result "Diterima" with a note on Hasil Seleksi (a draft),
// is approved, and is put into the demo result announcement "Hasil Seleksi Gelombang 1", which is already showing.
// The parent's status page (number + date of birth) shows no result while it is a draft or only approved, and
// shows the outcome, the class and the note once it is in the visible announcement. At 1280 and 360 px Hasil
// Seleksi, its settings page and the status page with the result open without browser errors and no wider than the
// screen (screenshots `hasil-seleksi-*.png`). Finally the demo Panitia gets "akses ditolak" (403) on Hasil Seleksi.
// Needs the demo install (`php spark spmb:install --demo`: accounts, an open wave and the published result
// announcement of DemoResultSeeder). Every run registers a new child, so it can run again on the same database. It
// uses 3 of the 5 status lookups a minute. Run: node --test tests/e2e/hasil-seleksi.e2e.test.mjs (BASE_URL defaults
// to http://localhost:8080).
import assert from 'node:assert/strict';
import { mkdirSync, rmSync } from 'node:fs';
import { join } from 'node:path';
import { after, before, test } from 'node:test';

import { DEMO_ADMIN, DEMO_STAFF, writeFixtures } from './fixtures.mjs';
import {
    BASE_URL,
    DESKTOP,
    OUTPUT_DIR,
    assertServerUp,
    byTestId,
    chromium,
    fitsTheScreen,
    open,
    signedInState,
    uniqueWord,
    withPage,
} from './helpers.mjs';
import { GENERAL_STATEMENT, chooseClass, fillForm, submitAndCheck, tick } from './register.mjs';

const SMALL_PHONE = { width: 360, height: 740 };
const ANNOUNCEMENT = 'Hasil Seleksi Gelombang 1';
const NOTE = 'Selamat, sampai jumpa di sekolah.';

let browser;
let files;
/** Signed-in cookies of the demo Admin Sekolah: one sign-in for the whole file (the sign-in form is rate limited). */
let admin;
/** The child of the main scenario; `access` keeps its status page open for the page checks (no new lookups). */
const child = { name: '', number: '', birthDate: '', access: null };

before(async () => {
    await assertServerUp();
    files = writeFixtures();
    browser = await chromium.launch();
    admin = { storageState: await signedInState(browser, DEMO_ADMIN) };
});

after(async () => {
    await browser?.close();

    if (files) {
        rmSync(files.dir, { recursive: true, force: true });
    }
});

async function shoot(page, name, viewport) {
    mkdirSync(OUTPUT_DIR, { recursive: true });
    await page.screenshot({ path: join(OUTPUT_DIR, `hasil-seleksi-${name}-${viewport.width}.png`), fullPage: true });
}

/** Opens a page, checks the answer and waits for its heading. */
async function visit(page, path) {
    const response = await open(page, path);
    assert.equal(response?.status(), 200, `GET ${path} answered ${response?.status()}`);
    await page.locator('main h1').first().waitFor();
}

/** Hasil Seleksi searched for the child, so only the child's row is listed. */
async function openList(page) {
    await visit(page, `/admin/hasil-seleksi?q=${encodeURIComponent(child.number)}`);
    await page.locator('main').getByText(child.name).locator('visible=true').first().waitFor();
}

/** The visible status text of the child's row (table on desktop, card on phones). */
async function rowStatus(page, status) {
    await page.locator('main table tbody tr').filter({ hasText: child.number }).getByText(status, { exact: true }).first().waitFor();
}

/** Ticks the child's row (the visible checkbox: phone cards repeat controls). */
async function pick(page) {
    const box = page.getByRole('checkbox', { name: `Pilih ${child.name}` }).locator('visible=true').first();

    if ((await box.getAttribute('aria-checked')) !== 'true') {
        await box.click();
    }
}

/** Number + date of birth on /cek-status; returns the page on /cek-status/data. */
async function statusPage(page) {
    const response = await open(page, '/cek-status');
    assert.equal(response?.status(), 200, `GET /cek-status answered ${response?.status()}`);
    await byTestId(page, 'cek-status-number').fill(child.number);
    await byTestId(page, 'cek-status-birth').fill(child.birthDate);
    await byTestId(page, 'cek-status-submit').click();
    await page.waitForURL(/\/cek-status\/data(?:[?#]|$)/);
    await page.locator('#app[data-ready="true"]').waitFor({ state: 'attached' });
    await byTestId(page, 'cek-status-areas').waitFor();
}

async function assertNoResult(page, state) {
    await statusPage(page);
    assert.equal(await byTestId(page, 'cek-status-result').count(), 0, `no result while ${state}`);
    assert.equal(await page.getByText(NOTE).count(), 0, `the note stays hidden while ${state}`);
    await byTestId(page, 'cek-status-areas').getByText('Belum diumumkan').waitFor();
}

test('a result reaches the parent only once approved and in a visible result announcement', { timeout: 300_000 }, async () => {
    child.name = `Anak Hasil ${uniqueWord()}`;

    await withPage(browser, 'hasil-seleksi-daftar', DESKTOP, async (page) => {
        await chooseClass(page, 1);
        child.birthDate = await fillForm(page, child.name, files);
        await tick(page, GENERAL_STATEMENT);
        child.number = await submitAndCheck(page);
    });

    // Decide: Diterima in the chosen class, with a note (a draft).
    await withPage(
        browser,
        'hasil-seleksi-tetapkan',
        DESKTOP,
        async (page) => {
            await openList(page);
            await page.getByRole('button', { name: `Tetapkan hasil ${child.name}` }).locator('visible=true').first().click();
            const form = byTestId(page, 'hasil-decide-form');
            await form.waitFor();
            await form.getByRole('radio', { name: 'Diterima', exact: true }).click();
            await form.getByRole('combobox').filter({ hasText: 'Reguler' }).waitFor();
            await form.locator('textarea').fill(NOTE);
            await byTestId(page, 'hasil-decide-save').click();
            await form.waitFor({ state: 'hidden' });
            await rowStatus(page, 'Draf');
        },
        admin,
    );

    await withPage(browser, 'hasil-seleksi-ortu-draf', DESKTOP, (page) => assertNoResult(page, 'a draft'));

    // Approve only this child.
    await withPage(
        browser,
        'hasil-seleksi-setujui',
        DESKTOP,
        async (page) => {
            await openList(page);
            await pick(page);
            await byTestId(page, 'hasil-approve-bulk').filter({ hasText: '(1)' }).waitFor();
            await byTestId(page, 'hasil-approve-bulk').click();
            const dialog = page.getByRole('alertdialog');
            await dialog.waitFor();
            assert.match(await dialog.innerText(), /Setujui hasil 1 calon murid\?/);
            await dialog.getByRole('button', { name: 'Setujui', exact: true }).click();
            await dialog.waitFor({ state: 'hidden' });
            await rowStatus(page, 'Disetujui');
        },
        admin,
    );

    await withPage(browser, 'hasil-seleksi-ortu-disetujui', DESKTOP, (page) => assertNoResult(page, 'only approved'));

    // Put it into the demo result announcement, which is already showing: the result shows at once.
    await withPage(
        browser,
        'hasil-seleksi-masukkan',
        DESKTOP,
        async (page) => {
            await openList(page);
            await pick(page);
            await byTestId(page, 'hasil-attach-bulk').filter({ hasText: '(1)' }).click();
            const form = byTestId(page, 'hasil-attach-form');
            await form.waitFor();
            await form.getByRole('radio', { name: new RegExp(ANNOUNCEMENT) }).click();
            await form.getByText('Hasil langsung terlihat oleh orang tua').waitFor();
            await byTestId(page, 'hasil-attach-save').click();
            await form.waitFor({ state: 'hidden' });
            await rowStatus(page, 'Diumumkan');
        },
        admin,
    );

    await withPage(browser, 'hasil-seleksi-ortu-diumumkan', DESKTOP, async (page) => {
        await statusPage(page);
        const result = byTestId(page, 'cek-status-result');
        await result.waitFor();
        const text = await result.innerText();
        assert.match(text, /Diterima/, 'the outcome is shown');
        assert.match(text, /Reguler/, 'the class is shown');
        assert.ok(text.includes(NOTE), 'the note is shown');
        assert.ok(text.includes(ANNOUNCEMENT), 'the announcement is named');
        await byTestId(page, 'cek-status-areas').getByText('Sudah diumumkan').waitFor();
        child.access = await page.context().storageState();
    });
});

for (const viewport of [DESKTOP, SMALL_PHONE]) {
    test(`result pages render cleanly at ${viewport.width}px`, { timeout: 120_000 }, async () => {
        const errors = [];
        const listen = (page) => {
            page.on('pageerror', (error) => errors.push(`page error: ${error.message}`));
            page.on('console', (message) => {
                if (message.type() === 'error') {
                    errors.push(`console error: ${message.text()}`);
                }
            });
        };

        await withPage(
            browser,
            `hasil-seleksi-halaman-${viewport.width}`,
            viewport,
            async (page) => {
                listen(page);

                for (const [slug, path] of [
                    ['daftar', '/admin/hasil-seleksi'],
                    ['pengaturan', '/admin/pengaturan/hasil-seleksi'],
                ]) {
                    await visit(page, path);
                    await shoot(page, slug, viewport);
                    await fitsTheScreen(page, path);
                }

                // The decide dialog for every row of the list.
                await visit(page, '/admin/hasil-seleksi');
                await byTestId(page, 'hasil-decide-bulk').click();
                await byTestId(page, 'hasil-decide-form').waitFor();
                await shoot(page, 'tetapkan', viewport);
                await page.keyboard.press('Escape');
            },
            admin,
        );

        if (child.access !== null) {
            await withPage(
                browser,
                `hasil-seleksi-status-${viewport.width}`,
                viewport,
                async (page) => {
                    listen(page);
                    const response = await open(page, '/cek-status/data');
                    assert.equal(response?.status(), 200, `GET /cek-status/data answered ${response?.status()}`);
                    await byTestId(page, 'cek-status-result').waitFor();
                    await shoot(page, 'cek-status', viewport);
                    await fitsTheScreen(page, '/cek-status/data');
                },
                { storageState: child.access },
            );
        }

        assert.deepEqual(errors, [], `browser errors at ${BASE_URL}`);
    });
}

test('Panitia may not open Hasil Seleksi', async () => {
    const staff = { storageState: await signedInState(browser, DEMO_STAFF) };

    await withPage(
        browser,
        'hasil-seleksi-panitia',
        DESKTOP,
        async (page) => {
            const response = await page.goto(new URL('/admin/hasil-seleksi', BASE_URL).toString());
            assert.equal(response?.status(), 403, `GET /admin/hasil-seleksi answered ${response?.status()} for the Panitia`);
            assert.match(page.url(), /\/admin\/akses-ditolak/);
        },
        staff,
    );
});
