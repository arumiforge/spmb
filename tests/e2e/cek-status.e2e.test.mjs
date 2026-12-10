// End to end: register, check the status with number + date of birth, edit the contact data, download the card and
// open the private link (overhaul stage 6, D-008, D-148). Needs the same demo data as daftar.e2e.test.mjs and the
// default card rule (Kartu.availableWhen = immediately).
// Run: node --test 'tests/e2e/*.test.mjs' (BASE_URL defaults to http://localhost:8080). See tests/e2e/README.md.
import assert from 'node:assert/strict';
import { rmSync } from 'node:fs';
import { after, before, test } from 'node:test';

import { writeFixtures } from './fixtures.mjs';
import { BASE_URL, DESKTOP, PHONE, assertServerUp, byTestId, chromium, uniqueWord, withPage } from './helpers.mjs';
import { GENERAL_STATEMENT, chooseClass, fillForm, submitAndCheck, tick } from './register.mjs';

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

/** Registers a Kelas Reguler child and returns what the parent would note down. */
async function register(page, name) {
    await chooseClass(page, 1);
    const birthDate = await fillForm(page, name, files);
    await tick(page, GENERAL_STATEMENT);
    const number = await submitAndCheck(page);
    const link = await byTestId(page, 'daftar-link')
        .first()
        .evaluate((element) => element.getAttribute('href') || element.value || element.textContent || '');

    return { number, birthDate, link: link.trim() };
}

/** Fills /cek-status and sends it. */
async function lookUp(page, number, birthDate) {
    const response = await page.goto(`${BASE_URL}/cek-status`);
    assert.equal(response?.status(), 200, `GET /cek-status answered ${response?.status()}`);
    await byTestId(page, 'cek-status-number').fill(number);
    await byTestId(page, 'cek-status-birth').fill(birthDate);
    await byTestId(page, 'cek-status-submit').click();
}

/** A different date of birth, same format, so the server must refuse it. */
function otherDate(birthDate) {
    const [year, month, day] = birthDate.split('-');

    return `${Number(year) - 1}-${month}-${day}`;
}

for (const viewport of [DESKTOP, PHONE]) {
    test(
        `register, check status, edit contact and download the card (${viewport.width}×${viewport.height})`,
        { timeout: 240_000 },
        async () => {
            const name = `Uji Status ${uniqueWord()}`;
            let applicant;

            // Registering opens the status page in the same browser right away (no number needed).
            await withPage(browser, 'cek-status-daftar', viewport, async (page) => {
                applicant = await register(page, name);
                await page.goto(`${BASE_URL}/cek-status`);
                await page.waitForURL(/\/cek-status\/data(?:[?#]|$)/);
            });

            // Another device: number + date of birth.
            await withPage(browser, 'cek-status', viewport, async (page) => {
                // A wrong date gets the one message that does not say which field was wrong.
                await lookUp(page, applicant.number, otherDate(applicant.birthDate));
                await byTestId(page, 'cek-status-error').waitFor();
                assert.match(page.url(), /\/cek-status(?:[?#]|$)/);

                await lookUp(page, applicant.number, applicant.birthDate);
                await page.waitForURL(/\/cek-status\/data(?:[?#]|$)/);
                assert.match(await byTestId(page, 'cek-status-name').innerText(), new RegExp(name));
                assert.equal((await byTestId(page, 'cek-status-number-shown').innerText()).trim(), applicant.number);
                await byTestId(page, 'cek-status-areas').waitFor();

                // Edit the address; the status page says it was saved.
                await byTestId(page, 'cek-status-edit').click();
                await page.waitForURL(/\/cek-status\/ubah(?:[?#]|$)/);
                await byTestId(page, 'cek-status-ubah-address').fill('Jl. Uji Coba No. 2');
                await byTestId(page, 'cek-status-ubah-save').click();
                await page.waitForURL(/\/cek-status\/data(?:[?#]|$)/);
                await page.getByText('Perubahan data sudah disimpan.').first().waitFor();

                // The card is a PDF, fetched with the same session.
                const href = await byTestId(page, 'cek-status-card').getAttribute('href');
                assert.ok(href, 'the card link has no address');
                const card = await page.request.get(new URL(href, BASE_URL).toString());
                assert.equal(card.status(), 200, `the card answered ${card.status()}`);
                assert.match(card.headers()['content-type'] ?? '', /application\/pdf/);
                assert.equal((await card.body()).subarray(0, 4).toString(), '%PDF');

                // Signing out ends the access.
                await byTestId(page, 'cek-status-sign-out').click();
                await page.waitForURL(/\/cek-status(?:[?#]|$)/);
                await byTestId(page, 'cek-status-form').waitFor();
            });

            // The private link opens the status page in a fresh browser, without number or date.
            await withPage(browser, 'tautan', viewport, async (page) => {
                const { link } = applicant;
                assert.match(link, /tautan\//, `the private link "${link}" does not point at /tautan/<token>`);
                await page.goto(new URL(link, BASE_URL).toString());
                await page.waitForURL(/\/cek-status\/data(?:[?#]|$)/);
                assert.match(await byTestId(page, 'cek-status-name').innerText(), new RegExp(name));
            });
        },
    );
}
