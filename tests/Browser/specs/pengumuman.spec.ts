// Announcements on both presets (R17, ported from pengumuman.e2e): Admin Sekolah writes a draft and approves it with a
// publish time; the website hides it in every language until that time and then shows it without any job. Every
// announcement page stays clean at desktop and phone width, and Panitia may not open them.
import { mkdirSync } from 'node:fs';
import type { Page } from '@playwright/test';

import { createAccount, submitSignIn, type TestAccount } from '../support/auth.ts';
import { expect, fixture, test, url } from '../support/index.ts';
import {
    horizontalOverflow,
    localized,
    ownTarget,
    prepareSchool,
    rawGet,
    watchErrors,
    type SitusTarget,
} from '../support/situs.ts';

/** Screenshots for the stage review land here when set (e.g. a scratchpad folder); none are taken otherwise. */
const SHOTS = process.env.PENGUMUMAN_SCREENSHOTS ?? '';

const WIDTHS = [
    { width: 1280, height: 800 },
    { width: 360, height: 780 },
] as const;

const LANGUAGES = ['id', 'en', 'ar'] as const;

async function signIn(page: Page, school: SitusTarget, account: TestAccount): Promise<void> {
    await submitSignIn(page, school.host, account.username, account.password);
    await expect(page).toHaveURL(/\/dasbor$/);
}

async function visit(page: Page, school: SitusTarget, path: string): Promise<void> {
    const response = await page.goto(url(school.host, path));
    expect(response?.status(), path).toBe(200);
    await expect(page.locator('main h1')).toBeVisible();
}

async function check(page: Page, school: SitusTarget, name: string): Promise<void> {
    const width = page.viewportSize()?.width ?? 0;

    if (SHOTS !== '') {
        mkdirSync(SHOTS, { recursive: true });
        await page.evaluate(() => Promise.all(document.getAnimations().map((animation) => animation.finished)));
        await page.screenshot({ path: `${SHOTS}/pengumuman-${school.preset}-${name}-${width}.png`, fullPage: true });
    }

    expect.soft((await horizontalOverflow(page)).over, `${name} at ${width}px`).toBeLessThanOrEqual(0);
}

/** Two days from now as the value of a date and time box. */
function inTwoDays(): string {
    return new Date(Date.now() + 2 * 86_400_000).toISOString().slice(0, 16);
}

for (const preset of ['umum', 'demo'] as const) {
    test.describe(`a school on the ${preset} preset`, () => {
        const school = ownTarget(preset, 'pengumuman');

        test.beforeAll(() => {
            prepareSchool(school);
            fixture('daftar-open', { school: school.slug, data: { languages: ['id', 'en', 'ar'] } });
        });

        for (const size of WIDTHS) {
            test(`an approved announcement stays hidden until its publish time, then appears at ${size.width}px`, async ({
                page,
            }) => {
                test.setTimeout(120_000);
                page.setDefaultTimeout(20_000);
                await page.setViewportSize(size);
                const staff = createAccount(school.slug, { role: 'admin-sekolah' });
                const title = `Pengumuman Uji ${Math.random().toString(36).slice(2, 8)}`;
                const errors = watchErrors(page);
                let id = 0;
                let slug = '';

                await signIn(page, school, staff);

                await test.step('the announcement is written as a draft', async () => {
                    await visit(page, school, '/admin/pengumuman/tambah');
                    await check(page, school, 'tulis');
                    await page.getByRole('radio', { name: /^Umum/ }).click();
                    await page.locator('[name="title.id"]').fill(title);
                    await page
                        .locator('[name="body.id"]')
                        .fill('Ini pengumuman uji otomatis.\n\nBawa **map biru** saat datang.');
                    await page.getByRole('button', { name: 'Simpan draf', exact: true }).click();
                    await expect(page).toHaveURL(/\/admin\/pengumuman\/\d+$/);
                    await expect(page.getByTestId('keadaan-pengumuman')).toContainText('masih draf');
                    id = Number(new URL(page.url()).pathname.split('/').pop());
                    slug = (
                        (await page
                            .getByText(/^\/pengumuman\//)
                            .first()
                            .textContent()) ?? ''
                    )
                        .replace('/pengumuman/', '')
                        .trim();
                    expect(slug).toMatch(/^pengumuman-uji-/);
                });

                await test.step('it is approved for a later time and still hidden in every language', async () => {
                    await page.getByRole('button', { name: 'Setujui dan jadwalkan', exact: true }).click();
                    const dialog = page.getByRole('dialog');
                    await dialog.getByLabel('Waktu terbit').fill(inTwoDays());
                    await dialog.getByRole('button', { name: 'Setujui', exact: true }).click();
                    await expect(dialog).toBeHidden();
                    await expect(page.getByTestId('keadaan-pengumuman')).toContainText('tampil otomatis');

                    expect((await rawGet(school, '/pengumuman')).body).not.toContain(title);

                    for (const language of LANGUAGES) {
                        const path = localized(`/pengumuman/${slug}`, language);
                        expect((await rawGet(school, path)).status, path).toBe(404);
                    }
                });

                await test.step('it appears once the time has passed, without any job', async () => {
                    const due = fixture<{ status: string }>('pengumuman-tayang', {
                        school: school.slug,
                        data: { due: id },
                    });
                    expect(due.status).toBe('approved');

                    await visit(page, school, '/pengumuman');
                    await check(page, school, 'publik');
                    await page
                        .getByTestId('announcements')
                        .getByRole('link', { name: new RegExp(title) })
                        .first()
                        .click();
                    await expect(page).toHaveURL(new RegExp(`/pengumuman/${slug}$`));
                    await expect(page.locator('main h1')).toHaveText(title);
                    await expect(page.locator('main strong', { hasText: 'map biru' })).toBeVisible();
                    await check(page, school, 'publik-isi');

                    await visit(page, school, '/ar/pengumuman');
                    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
                    await check(page, school, 'publik-ar');
                });

                await test.step('the staff pages say that it is public', async () => {
                    await visit(page, school, `/admin/pengumuman?q=${encodeURIComponent(title)}`);
                    await expect(
                        page.locator('main').getByText('Tayang', { exact: true }).locator('visible=true').first(),
                    ).toBeVisible();
                    await check(page, school, 'daftar');
                    await visit(page, school, `/admin/pengumuman/${id}`);
                    await check(page, school, 'isi');
                    await visit(page, school, `/admin/pengumuman/${id}/ubah`);
                    await expect(page.getByTestId('kembali-draf')).toBeVisible();
                    await check(page, school, 'ubah');
                });

                await test.step('going back to a draft needs a reason and hides it again', async () => {
                    await visit(page, school, `/admin/pengumuman/${id}`);
                    await page.getByRole('button', { name: 'Kembalikan ke draf', exact: true }).click();
                    const dialog = page.getByRole('dialog');
                    await dialog.getByLabel('Alasan').fill('Tanggalnya masih salah');
                    await dialog.getByRole('button', { name: 'Kembalikan ke draf', exact: true }).click();
                    await expect(dialog).toBeHidden();
                    await expect(page.getByTestId('riwayat-pengumuman')).toContainText('Tanggalnya masih salah');
                    expect((await rawGet(school, `/pengumuman/${slug}`)).status).toBe(404);
                });

                expect(errors).toEqual([]);
            });
        }

        test('Panitia may not open the announcement pages', async ({ page }) => {
            await signIn(page, school, createAccount(school.slug, { role: 'panitia' }));

            for (const path of ['/admin/pengumuman', '/admin/pengumuman/tambah']) {
                expect((await page.goto(url(school.host, path)))?.status(), path).toBe(403);
            }
        });
    });
}
