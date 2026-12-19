// Statistik pendaftar on both presets (R16, ported from the Statistik part of the old statistik-panduan.e2e): the
// school admin reads the tiles, picks the year with "Tampilkan", opens a chart as a table and sees the CSV links;
// the leadership downloads a CSV; a committee member without the report permission is refused; the page fits 1280
// and 360 px without errors. Every scenario first makes its own registrations (`petugas-registration`), so the
// page is never empty and the tests run in any order.
import type { Page } from '@playwright/test';

import { createAccount, submitSignIn, type TestAccount } from '../support/auth.ts';
import { umumSchool } from '../support/daftar.ts';
import { DEMO_SCHOOLS, expect, fixture, HOSTS, test, url } from '../support/index.ts';
import { horizontalOverflow, watchErrors } from '../support/situs.ts';

interface School {
    slug: string;
    host: string;
}

/** Screenshots for the stage review land here when set (e.g. a scratchpad folder); none are taken otherwise. */
const SHOTS = process.env.STATISTIK_SCREENSHOTS ?? '';

const WIDTHS = [
    { width: 1280, height: 800 },
    { width: 360, height: 780 },
] as const;

async function signIn(page: Page, school: School, account: TestAccount): Promise<void> {
    await submitSignIn(page, school.host, account.username, account.password);
    await expect(page).toHaveURL(/\/dasbor$/);
}

async function openStatistik(page: Page, school: School): Promise<void> {
    await page.goto(url(school.host, '/admin/statistik'));
    await expect(page.locator('main h1')).toHaveText('Statistik pendaftar');
    await expect(page.getByTestId('tile-total')).toBeVisible();
}

function scenarios(label: string, resolveSchool: () => School): void {
    test.describe(label, () => {
        let school: School;
        let admin: TestAccount;

        test.beforeAll(() => {
            school = resolveSchool();
            admin = createAccount(school.slug, { role: 'admin-sekolah' });

            for (let index = 0; index < 3; index++) {
                fixture('petugas-registration', { school: school.slug });
            }
        });

        test('the admin picks the year, reads a chart as a table and sees the downloads', async ({ page }) => {
            await signIn(page, school, admin);
            await openStatistik(page, school);

            const filter = page.getByTestId('statistik-filter');
            await filter.getByRole('button', { name: 'Tampilkan' }).click();
            await expect(page).toHaveURL(/[?&]tahun=\d+/);
            await expect(page.getByTestId('statistik-filter')).toBeVisible();
            await expect(page.getByTestId('statistik-empty')).toHaveCount(0);

            const wave = page.getByTestId('statistik-gelombang');
            await wave.getByRole('button', { name: 'Lihat sebagai tabel' }).click();
            await expect(wave.getByRole('button', { name: 'Sembunyikan tabel' })).toBeVisible();
            await expect(wave.getByRole('columnheader', { name: 'Jumlah' })).toBeVisible();
            await expect(page.locator('[data-testid^="unduh-"]')).toHaveCount(5);

            // Nothing on the page names a child (the fixture's names start with "Anak Petugas").
            await expect(page.getByText(/Anak Petugas/)).toHaveCount(0);
        });

        test('the leadership downloads a breakdown as CSV', async ({ page }) => {
            const pimpinan = createAccount(school.slug, { role: 'pimpinan' });

            await signIn(page, school, pimpinan);
            await openStatistik(page, school);

            const href = await page.locator('[data-testid^="unduh-"]').first().getAttribute('href');
            expect(href).not.toBeNull();

            // Fetched inside the page (Node cannot resolve *.localhost), with the signed-in session.
            const response = await page.evaluate(async (path) => {
                const answer = await fetch(path, { credentials: 'same-origin' });

                return {
                    status: answer.status,
                    type: answer.headers.get('content-type') ?? '',
                    body: await answer.text(),
                };
            }, href ?? '');
            expect(response.status).toBe(200);
            expect(response.type).toMatch(/csv/);
            expect(response.body).toMatch(/Jumlah/);

            const download = page.waitForEvent('download');
            await page.locator('[data-testid^="unduh-"]').first().click();
            expect((await download).suggestedFilename()).toMatch(/^statistik-[a-z-]+-[a-z0-9-]+\.csv$/);
        });

        test('a committee member without the report permission is refused', async ({ page }) => {
            const panitia = createAccount(school.slug, { role: 'panitia' });

            await signIn(page, school, panitia);
            const response = await page.goto(url(school.host, '/admin/statistik'));

            expect(response?.status()).toBe(403);
        });

        for (const viewport of WIDTHS) {
            test(`the page fits ${viewport.width} px without errors`, async ({ page }) => {
                await page.setViewportSize(viewport);
                const errors = watchErrors(page);

                await signIn(page, school, admin);
                await openStatistik(page, school);
                await expect(page.getByRole('navigation', { name: 'Lokasi halaman' })).toBeVisible();
                await page
                    .getByTestId('statistik-gelombang')
                    .getByRole('button', { name: 'Lihat sebagai tabel' })
                    .click();

                expect(await horizontalOverflow(page)).toEqual({ over: 0, wide: [] });
                expect(errors).toEqual([]);

                if (SHOTS !== '') {
                    await page.screenshot({
                        path: `${SHOTS}/${school.slug}-statistik-${viewport.width}.png`,
                        fullPage: true,
                    });
                }
            });
        }
    });
}

scenarios('a school on the umum preset', () => {
    const school = umumSchool();

    return { slug: school.slug, host: school.hosts[0] ?? '' };
});

scenarios('a demo school', () => ({ slug: DEMO_SCHOOLS.satu, host: HOSTS.satu }));
