// Cek Status when the card waits for the committee's check (D-247, `card.available_when` = after_check) and in the
// school's other languages (D-109): the status page shows the reason instead of a download, /en/cek-status and
// /ar/cek-status render (Arabic right to left) and signing in keeps the language. A demo school with all three
// languages; one registration serves the whole test, so the per-school sign-in limit (D-245) stays far away.
import { CEK, fetchInPage, gotoCekStatus, lookUp, pathPattern, prepareCekStatus } from '../support/cek-status.ts';
import { applicant, completeForm, gotoDaftar, openRegistration, uploadFiles } from '../support/daftar.ts';
import { DEMO_SCHOOLS, expect, HOSTS, test, url } from '../support/index.ts';

test.describe.configure({ timeout: 120_000 });

test('the card waits for the check, and Cek Status works in English and Arabic', async ({ browser, page }) => {
    const files = uploadFiles();
    const open = openRegistration(DEMO_SCHOOLS.dua, ['id', 'en', 'ar']);
    prepareCekStatus(DEMO_SCHOOLS.dua, 'after_check');

    const person = applicant();
    const birthDate = String(person.answers.student.birth_date);

    await gotoDaftar(page, HOSTS.dua);
    const number = await completeForm(page, open, files, person);

    // Not checked yet: no download, the reason instead.
    await page.goto(url(HOSTS.dua, '/cek-status'));
    await expect(page).toHaveURL(pathPattern('/cek-status/data'));
    await expect(page.getByTestId(CEK.area('card'))).toContainText('setelah berkas diperiksa panitia');
    await expect(page.getByTestId(CEK.card)).toHaveCount(0);

    // The card download itself refuses too (back to the status page, no PDF).
    const refused = await fetchInPage(page, url(HOSTS.dua, '/cek-status/kartu'));
    expect(refused.contentType).not.toMatch(/application\/pdf/);
    expect(refused.head).not.toBe('%PDF');

    for (const locale of ['en', 'ar'] as const) {
        const context = await browser.newContext();
        const other = await context.newPage();

        await gotoCekStatus(other, HOSTS.dua, locale);
        await expect(other.locator('html')).toHaveAttribute('lang', locale);
        await expect(other.locator('html')).toHaveAttribute('dir', locale === 'ar' ? 'rtl' : 'ltr');
        await expect(other.getByTestId(CEK.form)).toBeVisible();

        await lookUp(other, HOSTS.dua, number, birthDate, locale);
        await expect(other).toHaveURL(pathPattern('/cek-status/data', locale));
        await expect(other.locator('html')).toHaveAttribute('dir', locale === 'ar' ? 'rtl' : 'ltr');
        await expect(other.getByTestId(CEK.name)).toContainText(person.fullName);
        await expect(other.getByTestId(CEK.numberShown)).toHaveText(number);
        await expect(other.getByTestId(CEK.area('card'))).toBeVisible();
        await expect(other.getByTestId(CEK.card)).toHaveCount(0);

        await context.close();
    }
});
