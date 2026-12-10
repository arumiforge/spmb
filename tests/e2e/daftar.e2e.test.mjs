// End to end: the public registration form /daftar and its success page (overhaul stage 5, D-107, D-115…D-121).
// Needs the app running with demo data (`php spark spmb:install --demo`): Kelas Reguler (code 1), Kelas Tahfidz
// (code 2, extra statement `siap_mondok`), an open wave and the in-form documents `foto` and `sk-aktif`.
// Run: node --test 'tests/e2e/*.test.mjs' (BASE_URL defaults to http://localhost:8080). See tests/e2e/README.md.
import assert from 'node:assert/strict';
import { rmSync } from 'node:fs';
import { after, before, test } from 'node:test';

import { writeFixtures } from './fixtures.mjs';
import {
    BASE_URL,
    DESKTOP,
    PHONE,
    assertServerUp,
    byTestId,
    chromium,
    expectDisabled,
    randomDigits,
    uniqueWord,
    withPage,
    yearsAgo,
} from './helpers.mjs';

/** The statement every class asks (stage 3 migration CreateClassStatements) and the Tahfidz one (demo seed). */
const GENERAL_STATEMENT = 'data_benar';
const TAHFIDZ_STATEMENT = 'siap_mondok';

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

/** Class choice, method question and "Mulai isi formulir". */
async function chooseClass(page, classCode) {
    const response = await page.goto(`${BASE_URL}/daftar`);
    assert.equal(response?.status(), 200, `GET /daftar answered ${response?.status()}`);
    await byTestId(page, `daftar-class-${classCode}`).click();
    await page.locator('label[for="method-mandiri"]').click();
    await byTestId(page, 'daftar-start').click();
    await page.locator('input[name="full_name"]').waitFor();
}

/** Presses "Lanjut" and waits for something of the next step. */
async function next(page, nextStep) {
    await byTestId(page, 'daftar-next').click();
    await nextStep.first().waitFor();
}

async function fillIdentity(page, name) {
    await page.locator('input[name="full_name"]').fill(name);
    await page.locator('label[for="gender-L"]').click();
    await page.locator('input[name="birth_place"]').fill('Kudus');
    await page.locator('input[name="birth_date"]').fill(yearsAgo(12));
    await page.locator('input[name="nisn"]').fill(randomDigits(10));
    await page.locator('[name="address"]').fill('Jl. Uji Coba No. 1');
}

/** Picks the first school the SD/MI search offers, or types the name when the list has none. */
async function fillSchool(page) {
    const search = byTestId(page, 'daftar-school-search');
    const isField = await search.evaluate((element) => element.matches('input, textarea'));
    const input = isField ? search : search.locator('input').first();
    await input.click();
    await input.pressSequentially('SD', { delay: 50 });

    const option = page.getByRole('option').first();
    const found = await option
        .waitFor({ state: 'visible', timeout: 5_000 })
        .then(() => true)
        .catch(() => false);

    if (found) {
        await option.click();
    } else {
        await byTestId(page, 'daftar-school-manual').click();
        await page.locator('input[name="origin_school_name"]').fill('SD Negeri Uji Coba');
    }
}

async function fillParents(page, family) {
    await page.locator('input[name="father_name"]').fill(`Bapak ${family}`);
    await page.locator('input[name="mother_name"]').fill(`Ibu ${family}`);
    // has_guardian stays "Tidak ada wali" (0), the default.
    await page.locator('input[name="contact_phone"]').fill(`0812${randomDigits(8)}`);
    await page.locator('label[for="contact_phone_owner-mother"]').click();
}

async function uploadDocuments(page) {
    for (const [code, file] of [
        ['foto', files.photo],
        ['sk-aktif', files.letter],
    ]) {
        await page.locator(`[data-testid="daftar-doc-${code}"] input[type="file"]`).setInputFiles(file);
        await byTestId(page, `daftar-doc-${code}-done`).waitFor({ timeout: 30_000 });
    }
}

/** From step 1 to the confirmation step. */
async function fillForm(page, name) {
    await fillIdentity(page, name);
    await next(page, page.locator('[data-testid="daftar-school-search"], [data-testid="daftar-school-manual"]'));
    await fillSchool(page);
    await next(page, page.locator('input[name="father_name"]'));
    await fillParents(page, name.split(' ').pop());
    await next(page, page.locator('[data-testid^="daftar-doc-"]'));
    await uploadDocuments(page);
    await next(page, byTestId(page, 'daftar-submit'));
}

async function tick(page, code) {
    await byTestId(page, `daftar-statement-${code}`).click();
}

/** Sends the form and checks the success page. */
async function submitAndCheck(page) {
    await byTestId(page, 'daftar-submit').click();
    await page.waitForURL(/\/daftar\/selesai(?:[?#]|$)/, { timeout: 30_000 });

    const number = (await byTestId(page, 'daftar-number').innerText()).trim();
    assert.ok(number.length > 0, 'the registration number is empty');
    assert.match(number, /\d/, `the registration number "${number}" holds no digit`);

    const link = byTestId(page, 'daftar-link');
    await link.first().waitFor();
    const address = await link
        .first()
        .evaluate((element) => element.getAttribute('href') || element.value || element.textContent || '');
    assert.match(address, /tautan\//, `the private link "${address}" does not point at /tautan/<token>`);

    return number;
}

/** Back to the parents step from the confirmation step ("Kembali" twice), change a value, forward again. */
async function editParentsAndReturn(page) {
    const back = page
        .locator('[data-testid="daftar-back"]')
        .or(page.getByRole('button', { name: 'Kembali', exact: true }));

    await back.first().click();
    await page.locator('[data-testid^="daftar-doc-"]').first().waitFor();
    await back.first().click();
    const father = page.locator('input[name="father_name"]');
    await father.waitFor();
    await father.fill(`${await father.inputValue()} Diubah`);
    await next(page, page.locator('[data-testid^="daftar-doc-"]'));
    await next(page, byTestId(page, 'daftar-submit'));
}

for (const viewport of [DESKTOP, PHONE]) {
    test(
        `Kelas Reguler registers end to end (${viewport.width}×${viewport.height})`,
        { timeout: 180_000 },
        async () => {
            await withPage(browser, 'reguler', viewport, async (page) => {
                await chooseClass(page, 1);
                await fillForm(page, `Uji Reguler ${uniqueWord()}`);

                const submit = byTestId(page, 'daftar-submit');
                await expectDisabled(submit, true, 'Kirim Pendaftaran must be disabled before the statement is ticked');
                await tick(page, GENERAL_STATEMENT);
                await expectDisabled(submit, false, 'Kirim Pendaftaran must be enabled once every statement is ticked');

                await submitAndCheck(page);
            });
        },
    );
}

test(
    `Kelas Tahfidz asks its own statement and clears the ticks after a change (${DESKTOP.width}×${DESKTOP.height})`,
    { timeout: 180_000 },
    async () => {
        await withPage(browser, 'tahfidz', DESKTOP, async (page) => {
            await chooseClass(page, 2);
            await fillForm(page, `Uji Tahfidz ${uniqueWord()}`);

            const submit = byTestId(page, 'daftar-submit');
            await expectDisabled(submit, true, 'Kirim Pendaftaran must be disabled before any statement is ticked');
            await tick(page, GENERAL_STATEMENT);
            await expectDisabled(submit, true, 'Kirim Pendaftaran must stay disabled while siap_mondok is not ticked');
            await tick(page, TAHFIDZ_STATEMENT);
            await expectDisabled(submit, false, 'Kirim Pendaftaran must be enabled once both statements are ticked');

            // D-116: changing data before sending clears the ticks, so the button is off again.
            await editParentsAndReturn(page);
            await expectDisabled(submit, true, 'Kirim Pendaftaran must be disabled again after a value was changed');

            await tick(page, GENERAL_STATEMENT);
            await tick(page, TAHFIDZ_STATEMENT);
            await expectDisabled(submit, false, 'Kirim Pendaftaran must be enabled after ticking again');

            await submitAndCheck(page);
        });
    },
);
