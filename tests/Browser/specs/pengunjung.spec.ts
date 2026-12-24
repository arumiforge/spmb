// Pengunjung situs on both presets (R16, ported from the Pengunjung part of the old statistik-panduan.e2e): the
// school admin changes the range, opens the chart as a table and switches the counter in the public footer; the
// leadership sees the numbers without the settings; a committee member is refused; the page fits 1280 and 360 px
// without errors. `pengunjung-visits` writes the same numbers every time, so the tests can run again.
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
const SHOTS = process.env.PENGUNJUNG_SCREENSHOTS ?? '';

const WIDTHS = [
    { width: 1280, height: 800 },
    { width: 360, height: 780 },
] as const;

async function open(page: Page, school: School, account: TestAccount): Promise<void> {
    await submitSignIn(page, school.host, account.username, account.password);
    await expect(page).toHaveURL(/\/dasbor$/);
    await page.goto(url(school.host, '/admin/pengunjung'));
    await expect(page.locator('main h1')).toHaveText('Pengunjung situs');
    await expect(page.getByTestId('tile-visitorsToday')).toBeVisible();
}

function scenarios(label: string, resolveSchool: () => School): void {
    test.describe(label, () => {
        // One after the other: the settings tests switch the same school's counter.
        test.describe.configure({ mode: 'default' });

        let school: School;
        let admin: TestAccount;
        let today: string;

        test.beforeAll(() => {
            school = resolveSchool();
            admin = createAccount(school.slug, { role: 'admin-sekolah' });
            today = fixture<{ today: string }>('pengunjung-visits', { school: school.slug }).today;
        });

        for (const viewport of WIDTHS) {
            test(`the admin changes the range and the settings at ${viewport.width} px`, async ({ page }) => {
                await page.setViewportSize(viewport);
                const errors = watchErrors(page);
                await open(page, school, admin);

                const range = page.getByTestId('pengunjung-rentang');
                const chart = page.getByTestId('pengunjung-grafik');
                await expect(range.getByRole('link', { name: '30 hari' })).toHaveAttribute('aria-current', 'true');
                await expect(page.getByTestId('banding-visitors')).toContainText('30 hari sebelumnya');
                await expect(page.getByTestId('pengunjung-page')).toContainText('Beranda');
                expect(await horizontalOverflow(page)).toEqual({ over: 0, wide: [] });

                if (SHOTS !== '') {
                    await page.screenshot({
                        path: `${SHOTS}/${school.slug}-pengunjung-${viewport.width}.png`,
                        fullPage: true,
                    });
                }

                await range.getByRole('link', { name: '7 hari' }).click();
                await expect(page).toHaveURL(/\?rentang=7$/);
                await expect(page.getByTestId('pengunjung-tampil')).toContainText('(7 hari)');
                await chart.getByRole('button', { name: 'Lihat sebagai tabel' }).click();
                await expect(chart.getByRole('row')).toHaveCount(8);
                expect(await horizontalOverflow(page)).toEqual({ over: 0, wide: [] });

                // Turned around: a message, the typed dates stay, the page still shows numbers.
                await range.getByLabel('Dari tanggal').fill(today);
                await range.getByLabel('Sampai tanggal').fill('2026-01-01');
                await range.getByRole('button', { name: 'Tampilkan' }).click();
                await expect(range.getByRole('alert')).toContainText('Tanggal awal harus sebelum');
                await expect(range.getByLabel('Sampai tanggal')).toHaveValue('2026-01-01');
                expect(await horizontalOverflow(page)).toEqual({ over: 0, wide: [] });

                await range.getByLabel('Sampai tanggal').fill(today);
                await range.getByRole('button', { name: 'Tampilkan' }).click();
                await expect(page.getByTestId('pengunjung-tampil')).toContainText('(1 hari)');
                await expect(range.getByRole('alert')).toHaveCount(0);

                // The switch is saved: it is still off after a reload. Then it goes back on for the other tests.
                const settings = page.getByTestId('pengunjung-pengaturan');
                const counter = settings.getByRole('switch', { name: /Tampilkan jumlah pengunjung/ });

                for (const on of [false, true]) {
                    await counter.setChecked(on);
                    await settings.getByRole('button', { name: 'Simpan pengaturan' }).click();
                    await expect(
                        page.getByText('Pengaturan penghitung pengunjung berhasil disimpan.').first(),
                    ).toBeVisible();
                    await page.reload();
                    await expect(counter).toBeChecked({ checked: on });
                }

                expect(errors).toEqual([]);
            });

            test(`the leadership reads the numbers without the settings at ${viewport.width} px`, async ({ page }) => {
                await page.setViewportSize(viewport);
                await open(page, school, createAccount(school.slug, { role: 'pimpinan' }));

                await expect(page.getByTestId('pengunjung-grafik')).toBeVisible();
                await expect(page.getByTestId('pengunjung-pengaturan')).toHaveCount(0);
                expect(await horizontalOverflow(page)).toEqual({ over: 0, wide: [] });
            });
        }

        test('a committee member is refused', async ({ page }) => {
            const panitia = createAccount(school.slug, { role: 'panitia' });
            await submitSignIn(page, school.host, panitia.username, panitia.password);
            await expect(page).toHaveURL(/\/dasbor$/);
            const response = await page.goto(url(school.host, '/admin/pengunjung'));

            expect(response?.status()).toBe(403);
        });
    });
}

scenarios('a school on the umum preset', () => {
    const school = umumSchool();

    return { slug: school.slug, host: school.hosts[0] ?? '' };
});

scenarios('a demo school', () => ({ slug: DEMO_SCHOOLS.satu, host: HOSTS.satu }));
