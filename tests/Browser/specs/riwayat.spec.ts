// Riwayat perubahan and Riwayat pendaftaran on both presets (R16, ported from the Riwayat part of the old
// referensi-riwayat.e2e): the school admin finds an applicant's changes, opens one record and reads it in plain
// words (no JSON, no class names), then finds the registration in Riwayat pendaftaran and opens its Riwayat tab; a
// committee member is refused; both pages and the opened record fit 1280, 390 and 360 px without errors. Every
// scenario makes its own registration (`petugas-registration`), so the tests run in any order.
import type { Locator, Page } from '@playwright/test';

import { createAccount, submitSignIn, type TestAccount } from '../support/auth.ts';
import { umumSchool } from '../support/daftar.ts';
import { DEMO_SCHOOLS, expect, fixture, HOSTS, test, url } from '../support/index.ts';
import { horizontalOverflow, watchErrors } from '../support/situs.ts';

interface School {
    slug: string;
    host: string;
}

interface Person {
    id: number;
    number: string;
    name: string;
}

/** Screenshots for the stage review land here when set (e.g. a scratchpad folder); none are taken otherwise. */
const SHOTS = process.env.RIWAYAT_SCREENSHOTS ?? '';

const WIDTHS = [
    { width: 1280, height: 800 },
    { width: 390, height: 844 },
    { width: 360, height: 780 },
] as const;

/** Stored data as it must never be shown: JSON, class names and column names. */
const RAW = /\{"|\["|App\\|[a-z]+_[a-z]+/;

async function signIn(page: Page, school: School, account: TestAccount): Promise<void> {
    await submitSignIn(page, school.host, account.username, account.password);
    await expect(page).toHaveURL(/\/dasbor$/);
}

async function openPage(page: Page, school: School, path: string, title: string): Promise<void> {
    await page.goto(url(school.host, path));
    await expect(page.locator('main h1')).toHaveText(title);
}

async function search(page: Page, text: string): Promise<void> {
    await page.getByRole('searchbox').fill(text);
    await expect(page).toHaveURL(/[?&]q=/);
}

async function openRecord(page: Page): Promise<Locator> {
    await page
        .getByRole('button', { name: /^Lihat catatan / })
        .filter({ visible: true })
        .last()
        .click();

    const sheet = page.getByRole('dialog');
    await expect(sheet).toBeVisible();
    await expect(sheet.getByText('Nama lengkap')).toBeVisible();

    return sheet;
}

async function shoot(page: Page, school: School, name: string, fullPage = true): Promise<void> {
    if (SHOTS === '') {
        return;
    }

    await page.evaluate(() => Promise.all(document.getAnimations().map((animation) => animation.finished)));
    await page.screenshot({
        path: `${SHOTS}/${school.slug}-${name}-${page.viewportSize()?.width ?? 0}.png`,
        fullPage,
    });
}

function scenarios(label: string, resolveSchool: () => School): void {
    test.describe(label, () => {
        let school: School;
        let admin: TestAccount;
        let person: Person;

        test.beforeAll(() => {
            school = resolveSchool();
            admin = createAccount(school.slug, { role: 'admin-sekolah' });
            person = fixture<Person>('petugas-registration', { school: school.slug });
        });

        test('the admin finds a change, reads it in plain words and closes it', async ({ page }) => {
            await signIn(page, school, admin);
            await openPage(page, school, '/admin/riwayat', 'Riwayat perubahan');
            await search(page, person.name);
            await expect(page.getByText(person.number).filter({ visible: true }).first()).toBeVisible();

            const sheet = await openRecord(page);
            await expect(sheet.getByText(person.name).first()).toBeVisible();
            expect(await sheet.innerText()).not.toMatch(RAW);

            await page.keyboard.press('Escape');
            await expect(sheet).toHaveCount(0);

            await page.goto(url(school.host, '/admin/riwayat?filter[sampai]=2001-01-01'));
            await expect(page.getByText('Tidak ada yang cocok').filter({ visible: true })).toBeVisible();
            await expect(page.getByLabel('Sampai tanggal')).toHaveValue('2001-01-01');
        });

        test('the admin finds a registration and opens its own history', async ({ page }) => {
            await signIn(page, school, admin);
            await openPage(page, school, '/admin/riwayat/pendaftaran', 'Riwayat pendaftaran');
            await search(page, person.number);

            await page
                .getByRole('link', { name: `Buka riwayat pendaftaran ${person.name}` })
                .filter({ visible: true })
                .first()
                .click();
            await expect(page).toHaveURL(new RegExp(`/admin/pendaftar/${person.id}\\?tab=riwayat$`));
            await expect(page.getByRole('tab', { name: /^Riwayat/ })).toHaveAttribute('aria-selected', 'true');
        });

        test('a committee member without the permission is refused', async ({ page }) => {
            await signIn(page, school, createAccount(school.slug, { role: 'panitia' }));

            for (const path of ['/admin/riwayat', '/admin/riwayat/pendaftaran']) {
                const response = await page.goto(url(school.host, path));
                expect(response?.status()).toBe(403);
            }
        });

        for (const viewport of WIDTHS) {
            test(`both pages fit ${viewport.width} px without errors`, async ({ page }) => {
                await page.setViewportSize(viewport);
                const errors = watchErrors(page);
                await signIn(page, school, admin);

                await openPage(page, school, '/admin/riwayat/pendaftaran', 'Riwayat pendaftaran');
                expect(await horizontalOverflow(page)).toEqual({ over: 0, wide: [] });
                await shoot(page, school, 'riwayat-pendaftaran');

                await openPage(page, school, '/admin/riwayat', 'Riwayat perubahan');
                expect(await horizontalOverflow(page)).toEqual({ over: 0, wide: [] });
                await shoot(page, school, 'riwayat');

                await search(page, person.name);
                await expect(page.getByText(person.number).filter({ visible: true }).first()).toBeVisible();
                await openRecord(page);
                expect(await horizontalOverflow(page)).toEqual({ over: 0, wide: [] });
                await shoot(page, school, 'riwayat-catatan', false);

                expect(errors).toEqual([]);
            });
        }
    });
}

scenarios('a school on the umum preset', () => {
    const school = umumSchool();

    return { slug: school.slug, host: school.hosts[0] ?? '' };
});

scenarios('a demo school', () => ({ slug: DEMO_SCHOOLS.satu, host: HOSTS.satu }));
