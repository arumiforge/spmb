// The registration form in the school's languages (R11, D-109): Arabic renders right to left, and a language the
// school has switched off falls back to Indonesian.
import { DAFTAR, gotoDaftar, openRegistration, umumSchool } from '../support/daftar.ts';
import { DEMO_SCHOOLS, expect, HOSTS, test, url } from '../support/index.ts';

test('the Arabic form renders right to left', async ({ page }) => {
    const open = openRegistration(DEMO_SCHOOLS.dua, ['id', 'en', 'ar']);

    await gotoDaftar(page, HOSTS.dua, 'ar');

    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    await expect(page.locator('html')).toHaveAttribute('lang', 'ar');
    await expect(page.getByTestId(DAFTAR.class(open.classes[0]?.code ?? '1'))).toBeVisible();
});

test('a language the school does not offer goes to the Indonesian form', async ({ page }) => {
    const school = umumSchool();
    openRegistration(school.slug);
    const host = school.hosts[0] ?? '';

    await gotoDaftar(page, host, 'ar');

    await expect(page).toHaveURL(url(host, '/daftar'));
    await expect(page.locator('html')).toHaveAttribute('dir', 'ltr');
    await expect(page.locator('html')).toHaveAttribute('lang', 'id');
});
