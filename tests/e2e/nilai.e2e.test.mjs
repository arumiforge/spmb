// End to end: test scores (overhaul stage 12, D-123, D-155). A Kelas Reguler child registers on /daftar; signed in
// as the demo Admin Sekolah, the child gets a seat in a session with a free seat (its schedule page) and is recorded
// present on Kehadiran Tes. On Isi Nilai the child's row is filled (every score and grade component) and saved as a
// draft; on Persetujuan Nilai the child's row is approved and then announced. The parent's status page (number +
// date of birth) shows no scores while they are drafts or approved, and shows them after "Umumkan". At 1280 and
// 360 px the score pages open without browser errors and no wider than the screen (screenshots `nilai-*.png`).
// Finally the demo Panitia opens Isi Nilai but gets "akses ditolak" (403) on Persetujuan Nilai.
// Needs the demo install (`php spark spmb:install --demo`: accounts, an open wave, test sessions and the five demo
// score components). Every run registers a new child, so it can run again on the same database. It uses 2 of the 5
// status lookups a minute. Run: node --test tests/e2e/nilai.e2e.test.mjs (BASE_URL defaults to http://localhost:8080).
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

let browser;
let files;
/** Signed-in cookies of the demo Admin Sekolah: one sign-in for the whole file (the sign-in form is rate limited). */
let admin;
/** Filled by the main scenario, used by the page checks (they fall back to the first session otherwise). */
const found = { sessionId: '' };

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
    await page.screenshot({ path: join(OUTPUT_DIR, `nilai-${name}-${viewport.width}.png`), fullPage: true });
}

/** Opens a page, checks the answer and waits for its heading. */
async function visit(page, path) {
    const response = await open(page, path);
    assert.equal(response?.status(), 200, `GET ${path} answered ${response?.status()}`);
    await page.locator('main h1').first().waitFor();
}

/** Confirms the open AlertDialog with its button. */
async function confirmDialog(page, button) {
    const dialog = page.getByRole('alertdialog');
    await dialog.waitFor();
    await dialog.getByRole('button', { name: button, exact: true }).click();
    await dialog.waitFor({ state: 'hidden' });
}

/** Number + date of birth on /cek-status; returns the text of the status page's test section. */
async function statusPageScores(page, number, birthDate) {
    const response = await open(page, '/cek-status');
    assert.equal(response?.status(), 200, `GET /cek-status answered ${response?.status()}`);
    await byTestId(page, 'cek-status-number').fill(number);
    await byTestId(page, 'cek-status-birth').fill(birthDate);
    await byTestId(page, 'cek-status-submit').click();
    await page.waitForURL(/\/cek-status\/data(?:[?#]|$)/);
    await page.locator('#app[data-ready="true"]').waitFor({ state: 'attached' });

    return byTestId(page, 'cek-status-scores');
}

/** Ticks the row checkbox of one child on the approval page (the visible one: phone cards repeat controls). */
async function pick(page, name) {
    const box = page.getByRole('checkbox', { name: `Pilih ${name}` }).locator('visible=true').first();

    if ((await box.getAttribute('aria-checked')) !== 'true') {
        await box.click();
    }
}

test('scores go from entry to approval to the parent only after "Umumkan"', { timeout: 300_000 }, async () => {
    const name = `Anak Nilai ${uniqueWord()}`;
    let number = '';
    let birthDate = '';

    await withPage(browser, 'nilai-daftar', DESKTOP, async (page) => {
        await chooseClass(page, 1);
        birthDate = await fillForm(page, name, files);
        await tick(page, GENERAL_STATEMENT);
        number = await submitAndCheck(page);
    });

    await withPage(
        browser,
        'nilai-staf',
        DESKTOP,
        async (page) => {
            // A seat in any session with a free seat, on the child's schedule page.
            await visit(page, `/admin/tes/peserta?q=${encodeURIComponent(number)}&filter%5Bjadwal%5D=semua`);
            const row = page.locator('main table tbody tr').filter({ hasText: number });
            await row.first().waitFor();
            const scheduleUrl = (await row.getByRole('link', { name: /jadwal/i }).first().getAttribute('href')) ?? '';
            assert.match(scheduleUrl, /\/admin\/pendaftar\/\d+\/tes$/, 'the row links to the schedule page');

            await visit(page, scheduleUrl);
            await page.getByRole('combobox', { name: /Sesi tes/ }).click();
            await page.getByRole('option', { name: /· sisa/ }).first().click();
            await page.locator('textarea[name="reason"]').fill('Uji otomatis: jadwal untuk uji nilai');
            await page.getByRole('button', { name: 'Simpan Jadwal' }).click();
            await page.getByRole('button', { name: 'Pindah jadwal' }).waitFor();

            // Kehadiran Tes: present.
            await visit(page, '/admin/tes/kehadiran');
            await page.locator('#cari-peserta').fill(number);
            await page.locator('#cari-peserta').press('Enter');
            await page.waitForURL(/\/admin\/tes\/kehadiran\/sesi\/\d+/);
            found.sessionId = new URL(page.url()).pathname.match(/sesi\/(\d+)/)[1];
            await page.getByRole('region', { name }).getByRole('button', { name: 'Catat Hadir' }).click();
            await page
                .locator('li[data-registration]')
                .filter({ hasText: number })
                .locator(`button[aria-pressed="true"][aria-label="Hadir: ${name}"]`)
                .waitFor();

            // Isi Nilai: every field of the child's row, then "Simpan draf".
            await visit(page, '/admin/tes/nilai');
            await visit(page, `/admin/tes/nilai/sesi/${found.sessionId}`);
            const inputs = page.locator(`input[aria-label$=" untuk ${name}"]:visible, select[aria-label$=" untuk ${name}"]:visible`);
            const count = await inputs.count();
            assert.ok(count >= 2, `the score sheet has ${count} fields for the child`);

            for (let index = 0; index < count; index++) {
                const field = inputs.nth(index);
                const label = (await field.getAttribute('aria-label')) ?? '';

                if (label.startsWith('Catatan ')) {
                    continue;
                }

                if ((await field.evaluate((element) => element.tagName)) === 'SELECT') {
                    const values = await field.locator('option').evaluateAll((options) =>
                        options.map((option) => option.value).filter((value) => value !== ''),
                    );
                    await field.selectOption(values[0]);
                } else {
                    await field.fill(String(70 + index));
                }
            }

            await page.getByRole('button', { name: 'Simpan draf' }).first().click();
            await page.getByText(/nilai tersimpan sebagai draf/).first().waitFor();
            await page.getByText('Semua perubahan sudah tersimpan.').first().waitFor();

            // Persetujuan Nilai: approve only this child's row.
            await visit(page, '/admin/tes/nilai/persetujuan');
            await visit(page, `/admin/tes/nilai/persetujuan/sesi/${found.sessionId}`);
            await pick(page, name);
            await byTestId(page, 'nilai-setujui').locator('visible=true').first().click();
            await confirmDialog(page, 'Setujui');
            await page.locator(`tr[data-registration]`).filter({ hasText: name }).getByText('Disetujui').first().waitFor();
        },
        admin,
    );

    // Approved is not announced: the parent sees no scores.
    await withPage(browser, 'nilai-ortu-sebelum', DESKTOP, async (page) => {
        const scores = await statusPageScores(page, number, birthDate);
        assert.equal(await scores.count(), 0, 'no scores before "Umumkan"');
        assert.equal(await page.getByText('Nilai tes', { exact: true }).count(), 0, 'no score heading before "Umumkan"');
    });

    await withPage(
        browser,
        'nilai-umumkan',
        DESKTOP,
        async (page) => {
            await visit(page, `/admin/tes/nilai/persetujuan/sesi/${found.sessionId}`);
            await pick(page, name);
            await byTestId(page, 'nilai-umumkan').locator('visible=true').first().click();
            await confirmDialog(page, 'Umumkan');
            await page.locator(`tr[data-registration]`).filter({ hasText: name }).getByText('Diumumkan').first().waitFor();
        },
        admin,
    );

    // Announced: the parent sees the scores and the final score.
    await withPage(browser, 'nilai-ortu-sesudah', DESKTOP, async (page) => {
        const scores = await statusPageScores(page, number, birthDate);
        await scores.waitFor();
        await scores.getByText('Nilai tes').first().waitFor();
        const text = await scores.innerText();
        assert.match(text, /7\d/, 'an entered score is shown');
    });
});

for (const viewport of [DESKTOP, SMALL_PHONE]) {
    test(`score pages render cleanly at ${viewport.width}px`, async () => {
        await withPage(
            browser,
            `nilai-halaman-${viewport.width}`,
            viewport,
            async (page) => {
                const errors = [];
                page.on('pageerror', (error) => errors.push(`page error: ${error.message}`));
                page.on('console', (message) => {
                    if (message.type() === 'error') {
                        errors.push(`console error: ${message.text()}`);
                    }
                });

                if (found.sessionId === '') {
                    await visit(page, '/admin/tes/nilai');
                    const href = (await page.locator('main a[href*="/admin/tes/nilai/sesi/"]').first().getAttribute('href')) ?? '';
                    found.sessionId = href.match(/sesi\/(\d+)/)?.[1] ?? '';
                }

                const pages = [
                    ['komponen', '/admin/pengaturan/nilai'],
                    ['isi', '/admin/tes/nilai'],
                    ['isi-sesi', `/admin/tes/nilai/sesi/${found.sessionId}`],
                    ['persetujuan', '/admin/tes/nilai/persetujuan'],
                    ['persetujuan-sesi', `/admin/tes/nilai/persetujuan/sesi/${found.sessionId}`],
                ];

                for (const [slug, path] of pages) {
                    assert.ok(!path.endsWith('/'), `no session for ${slug}`);
                    await visit(page, path);
                    await shoot(page, slug, viewport);
                    await fitsTheScreen(page, path);
                }

                assert.deepEqual(errors, [], `browser errors at ${BASE_URL}`);
            },
            admin,
        );
    });
}

test('Panitia enters scores but may not approve them', async () => {
    const staff = { storageState: await signedInState(browser, DEMO_STAFF) };

    await withPage(
        browser,
        'nilai-panitia',
        DESKTOP,
        async (page) => {
            await visit(page, '/admin/tes/nilai');

            const response = await page.goto(new URL('/admin/tes/nilai/persetujuan', BASE_URL).toString());
            assert.equal(response?.status(), 403, `GET /admin/tes/nilai/persetujuan answered ${response?.status()} for the Panitia`);
            assert.match(page.url(), /\/admin\/akses-ditolak/);
        },
        staff,
    );
});
