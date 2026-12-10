// Steps of the public registration form /daftar shared by the end-to-end tests (overhaul stages 5 and 6).
// `files` comes from writeFixtures() in fixtures.mjs.
import assert from 'node:assert/strict';

import { BASE_URL, byTestId, randomDigits, yearsAgo } from './helpers.mjs';

/** The statement every class asks (stage 3 migration CreateClassStatements) and the Tahfidz one (demo seed). */
export const GENERAL_STATEMENT = 'data_benar';
export const TAHFIDZ_STATEMENT = 'siap_mondok';

/** Class choice, method question and "Mulai isi formulir". */
export async function chooseClass(page, classCode) {
    const response = await page.goto(`${BASE_URL}/daftar`);
    assert.equal(response?.status(), 200, `GET /daftar answered ${response?.status()}`);
    await byTestId(page, `daftar-class-${classCode}`).click();
    await page.locator('label[for="method-mandiri"]').click();
    await byTestId(page, 'daftar-start').click();
    await page.locator('input[name="full_name"]').waitFor();
}

/** Presses "Lanjut" and waits for something of the next step. */
export async function next(page, nextStep) {
    await byTestId(page, 'daftar-next').click();
    await nextStep.first().waitFor();
}

export async function fillIdentity(page, name) {
    await page.locator('input[name="full_name"]').fill(name);
    await page.locator('label[for="gender-L"]').click();
    await page.locator('input[name="birth_place"]').fill('Kudus');
    const birthDate = yearsAgo(12);
    await page.locator('input[name="birth_date"]').fill(birthDate);
    await page.locator('input[name="nisn"]').fill(randomDigits(10));
    await page.locator('[name="address"]').fill('Jl. Uji Coba No. 1');

    return birthDate;
}

/** Picks the first school the SD/MI search offers, or types the name when the list has none. */
export async function fillSchool(page) {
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

export async function fillParents(page, family) {
    await page.locator('input[name="father_name"]').fill(`Bapak ${family}`);
    await page.locator('input[name="mother_name"]').fill(`Ibu ${family}`);
    // has_guardian stays "Tidak ada wali" (0), the default.
    await page.locator('input[name="contact_phone"]').fill(`0812${randomDigits(8)}`);
    await page.locator('label[for="contact_phone_owner-mother"]').click();
}

export async function uploadDocuments(page, files) {
    for (const [code, file] of [
        ['foto', files.photo],
        ['sk-aktif', files.letter],
    ]) {
        await page.locator(`[data-testid="daftar-doc-${code}"] input[type="file"]`).setInputFiles(file);
        await byTestId(page, `daftar-doc-${code}-done`).waitFor({ timeout: 30_000 });
    }
}

/** From step 1 to the confirmation step; returns the birth date typed in ('YYYY-MM-DD'). */
export async function fillForm(page, name, files) {
    const birthDate = await fillIdentity(page, name);
    await next(page, page.locator('[data-testid="daftar-school-search"], [data-testid="daftar-school-manual"]'));
    await fillSchool(page);
    await next(page, page.locator('input[name="father_name"]'));
    await fillParents(page, name.split(' ').pop());
    await next(page, page.locator('[data-testid^="daftar-doc-"]'));
    await uploadDocuments(page, files);
    await next(page, byTestId(page, 'daftar-submit'));

    return birthDate;
}

export async function tick(page, code) {
    await byTestId(page, `daftar-statement-${code}`).click();
}

/** Sends the form, checks the success page and returns the registration number. */
export async function submitAndCheck(page) {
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
