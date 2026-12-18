// Support access (D-209): a school switches support access on, a Platform Admin presses "Masuk" on the central host,
// lands signed in on the school's own host with the "Mode bantuan" banner, and is signed out as soon as the school
// switches access off.
import { DEMO_SCHOOLS, expect, fixture, gotoCentral, gotoSchool, HOSTS, test, url } from '../support/index.ts';

interface GrantFixture {
    grantId: number;
    schoolName: string;
    superAdminId: number;
}

interface PlatformSignInFixture {
    name: string;
    cookie: { name: string; value: string };
}

// The demo page uses the staff layout, which shows the banner; the real dashboard arrives with the staff pages.
const STAFF_PAGE = '/demo/dasbor';

test('a Platform Admin enters a school through support access until the school ends it', async ({ page, context }) => {
    const school = DEMO_SCHOOLS.satu;
    const grant = fixture<GrantFixture>('support-grant', { school });
    const admin = fixture<PlatformSignInFixture>('platform-sign-in');

    await context.addCookies([{ ...admin.cookie, url: url('central', '/') }]);

    const list = await gotoCentral(page, '/akses-dukungan');
    expect(list?.status()).toBe(200);
    await expect(page.getByRole('heading', { level: 1, name: 'Akses dukungan' })).toBeVisible();

    await page.getByRole('button', { name: `Masuk: ${grant.schoolName}` }).click();
    await page.waitForURL((target) => target.hostname === HOSTS.satu);

    await gotoSchool(page, 'satu', STAFF_PAGE);
    const banner = page.getByTestId('support-banner');
    await expect(banner).toContainText('Mode bantuan');
    await expect(banner).toContainText(admin.name);

    // The school switches support access off: the next request signs the support team out.
    fixture('support-grant-end', { school, data: { userId: grant.superAdminId } });

    await gotoSchool(page, 'satu', STAFF_PAGE);
    await expect(page).not.toHaveURL(new RegExp(`${STAFF_PAGE}$`));

    await gotoSchool(page, 'satu', STAFF_PAGE);
    await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
    await expect(page.getByTestId('support-banner')).toHaveCount(0);
});
