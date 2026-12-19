// Backup form for staff (R13, D-254): a committee member signs in, opens Data Pendaftar, adds a family through
// "Tambah pendaftar" with the same form families use online, and lands on the new registration with its number. The
// form also fits a 360px phone without sideways scrolling. A file attached on the optional upload step (D-255) is
// saved with the registration.
import { readFile } from 'node:fs/promises';

import { createAccount, submitSignIn } from '../support/auth.ts';
import {
    applicant,
    fillStep,
    numberPattern,
    type OpenRegistration,
    openRegistration,
    uploadFiles,
} from '../support/daftar.ts';
import { DEMO_SCHOOLS, expect, gotoSchool, HOSTS, test } from '../support/index.ts';

let open: OpenRegistration;

test.beforeAll(() => {
    open = openRegistration(DEMO_SCHOOLS.satu);
});

test('a committee member adds a family with the backup form and lands on the new registration', async ({ page }) => {
    const account = createAccount(DEMO_SCHOOLS.satu, { role: 'panitia' });
    const person = applicant();

    await submitSignIn(page, HOSTS.satu, account.username, account.password);
    await expect(page).toHaveURL(/\/dasbor$/);

    await gotoSchool(page, 'satu', '/admin/pendaftar');
    await page.getByTestId('pendaftar-tambah').click();
    await expect(page).toHaveURL(/\/admin\/pendaftar\/tambah$/);
    await expect(page.getByTestId('tambah-form')).toBeVisible();

    for (const key of ['student', 'parents', 'school'] as const) {
        await fillStep(page, person.answers[key]);
    }

    // The first class offered; then every statement it shows, or the "data benar" tick when it has none.
    await page.locator('[data-testid^="daftar-field-class_type_id-"]').first().click();
    const statements = page.getByTestId('tambah-statements');
    const ticks = statements.locator('[data-testid^="daftar-statement-"] button[role=checkbox]');

    if ((await ticks.count()) > 0) {
        for (const tick of await ticks.all()) {
            await tick.click();
        }
    } else {
        await statements.getByTestId('daftar-confirm').locator('button[role=checkbox]').click();
    }

    // The optional upload step: one file for the first document listed, a PDF where it takes one.
    await expect(page.getByTestId('tambah-documents')).toContainText('Unggah Berkas (boleh dilewati)');
    const input = page.locator('[data-testid^="tambah-document-"] input[type=file]').first();
    const files = uploadFiles();
    const file = ((await input.getAttribute('accept')) ?? '').includes('application/pdf') ? files.pdf : files.jpeg;
    await input.setInputFiles({ name: file.name, mimeType: file.mimeType, buffer: await readFile(file.path) });
    await expect(page.getByTestId('tambah-documents')).toContainText(file.name);

    await page.getByTestId('tambah-save').click();

    await expect(page.getByTestId('registration-detail')).toBeVisible({ timeout: 20_000 });
    await expect(page).toHaveURL(/\/admin\/pendaftar\/\d+$/);
    await expect(page.getByRole('heading', { level: 1, name: person.fullName })).toBeVisible();

    const summary = await page.getByTestId('detail-summary').innerText();
    const number = summary.match(new RegExp(numberPattern(open).source.replace(/^\^|\$$/g, '')))?.[0];

    expect(number).toBeTruthy();
    await expect(page.getByText(`Pendaftaran ${number} tersimpan.`)).toBeVisible();
});

test.describe('on a phone', () => {
    test.use({ viewport: { width: 360, height: 740 }, isMobile: true, hasTouch: true });

    test('the backup form fits a small screen', async ({ page }) => {
        const account = createAccount(DEMO_SCHOOLS.satu, { role: 'panitia' });

        await submitSignIn(page, HOSTS.satu, account.username, account.password);
        await expect(page).toHaveURL(/\/dasbor$/);

        await gotoSchool(page, 'satu', '/admin/pendaftar/tambah');
        await expect(page.getByTestId('tambah-form')).toBeVisible();
        await page.locator('[data-testid^="daftar-field-class_type_id-"]').first().click();

        expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(360);
    });
});
