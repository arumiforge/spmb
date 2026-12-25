// The staff guide on both presets (R16, D-263, ported from the old panduan scenario): School Admin searches every
// guide of their roles, follows a result to its anchor and filters the role page; Pimpinan sees only their own guide
// (another role's guide is not found); the pages show their breadcrumbs and fit 360 and 1280 px without errors.
import type { Page } from '@playwright/test';

import { createAccount, submitSignIn, type TestAccount } from '../support/auth.ts';
import { umumSchool } from '../support/daftar.ts';
import { DEMO_SCHOOLS, expect, HOSTS, test, url } from '../support/index.ts';
import { horizontalOverflow, watchErrors } from '../support/situs.ts';

interface School {
    slug: string;
    host: string;
}

const WIDTHS = [
    { width: 1280, height: 800 },
    { width: 360, height: 780 },
] as const;

async function signIn(page: Page, school: School, account: TestAccount): Promise<void> {
    await submitSignIn(page, school.host, account.username, account.password);
    await expect(page).toHaveURL(/\/dasbor$/);
}

function scenarios(label: string, resolveSchool: () => School): void {
    test.describe(label, () => {
        let school: School;
        let admin: TestAccount;
        let pimpinan: TestAccount;

        test.beforeAll(() => {
            school = resolveSchool();
            admin = createAccount(school.slug, { role: 'admin-sekolah' });
            pimpinan = createAccount(school.slug, { role: 'pimpinan' });
        });

        test('School Admin finds a topic in every guide and filters the role page', async ({ page }) => {
            await signIn(page, school, admin);
            await page.goto(url(school.host, '/admin/panduan'));

            await expect(page.locator('main h1')).toHaveText('Panduan');
            await expect(page.getByTestId('panduan-saya').getByTestId('panduan-admin-sekolah')).toBeVisible();
            await expect(page.getByTestId('panduan-terkunci')).toBeVisible();

            await page.getByRole('searchbox', { name: 'Cari di semua panduan Anda' }).fill('kata sandi');
            const results = page.getByTestId('panduan-hasil');
            await expect(results).toBeVisible();
            await expect(page).toHaveURL(/[?&]cari=kata(\+|%20)sandi/);

            await results.getByRole('link').first().click();
            await expect(page).toHaveURL(/\/admin\/panduan\/admin-sekolah#[a-z0-9-]+$/);
            await expect(page.locator('main h1')).toHaveText('Panduan Admin Sekolah');

            const breadcrumbs = page.getByRole('navigation', { name: 'Lokasi halaman' });
            await expect(breadcrumbs.getByRole('link', { name: 'Panduan' })).toHaveAttribute(
                'href',
                /\/admin\/panduan$/,
            );
            await expect(breadcrumbs).toContainText('Admin Sekolah');

            const articles = page.locator('main article');
            const all = await articles.count();
            await page.getByRole('searchbox', { name: 'Cari di panduan ini' }).fill('pengguna');
            await expect(page.getByText(/bagian cocok/)).toBeVisible();
            await expect.poll(() => articles.count()).toBeLessThan(all);
            expect(await articles.count()).toBeGreaterThan(0);

            await page.getByRole('button', { name: 'Hapus pencarian' }).click();
            await expect.poll(() => articles.count()).toBe(all);
        });

        test('Pimpinan reads their own guide and no other', async ({ page }) => {
            await signIn(page, school, pimpinan);
            await page.goto(url(school.host, '/admin/panduan'));

            await expect(page.getByTestId('panduan-terkunci')).toBeVisible();
            await expect(page.getByTestId('panduan-saya').getByRole('link')).toHaveCount(1);
            await page.getByTestId('panduan-pimpinan').click();

            await expect(page).toHaveURL(/\/admin\/panduan\/pimpinan$/);
            await expect(page.locator('main h1')).toHaveText('Panduan Pimpinan');
            await expect(page.getByRole('heading', { name: 'Apa yang bisa Anda lakukan' })).toBeVisible();

            const response = await page.goto(url(school.host, '/admin/panduan/panitia'));
            expect(response?.status()).toBe(404);
        });

        for (const viewport of WIDTHS) {
            test(`the guide pages fit ${viewport.width} px without errors`, async ({ page }) => {
                await page.setViewportSize(viewport);
                const errors = watchErrors(page);

                await signIn(page, school, admin);

                for (const path of ['/admin/panduan', '/admin/panduan?cari=kartu', '/admin/panduan/admin-sekolah']) {
                    await page.goto(url(school.host, path));
                    await expect(page.locator('main h1')).toBeVisible();
                    expect(await horizontalOverflow(page), path).toEqual({ over: 0, wide: [] });
                }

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
