// Selection results on both presets (R17, ported from hasil-seleksi.e2e): Admin Sekolah decides a result, approves it
// and puts it into an announcement parents can see. Cek Status shows nothing about it until that last step, and nothing
// again after the result is opened with a reason. The result pages stay clean at desktop and phone width, and Panitia
// may not open them.
import { mkdirSync } from 'node:fs';
import type { Locator, Page } from '@playwright/test';

import { createAccount, submitSignIn, type TestAccount } from '../support/auth.ts';
import { lookUp, prepareCekStatus } from '../support/cek-status.ts';
import { expect, fixture, test, url } from '../support/index.ts';
import { horizontalOverflow, ownTarget, prepareSchool, watchErrors, type SitusTarget } from '../support/situs.ts';

interface Child {
    id: number;
    number: string;
    name: string;
}

/** Screenshots for the stage review land here when set (e.g. a scratchpad folder); none are taken otherwise. */
const SHOTS = process.env.PENGUMUMAN_SCREENSHOTS ?? '';

const WIDTHS = [
    { width: 1280, height: 800 },
    { width: 360, height: 780 },
] as const;

/** The date of birth of every child of the `petugas-registration` fixture. */
const BIRTH_DATE = '2014-05-17';
const NOTE = 'Selamat, sampai jumpa di sekolah.';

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
        await page.screenshot({ path: `${SHOTS}/hasil-${school.preset}-${name}-${width}.png`, fullPage: true });
    }

    expect.soft((await horizontalOverflow(page)).over, `${name} at ${width}px`).toBeLessThanOrEqual(0);
}

/** The result list with only this child in it. */
async function openList(page: Page, school: SitusTarget, child: Child): Promise<void> {
    await visit(page, school, `/admin/hasil-seleksi?q=${encodeURIComponent(child.number)}`);
    await expect(shown(page.locator('main').getByText(child.name, { exact: true }))).toBeVisible();
}

/** Phone cards repeat what the table holds; only one of the two is visible. */
function shown(locator: Locator): Locator {
    return locator.locator('visible=true').first();
}

async function choose(page: Page, box: Locator, option: string): Promise<void> {
    await box.click();
    await page.getByRole('option', { name: option, exact: true }).click();
}

for (const preset of ['umum', 'demo'] as const) {
    test.describe(`a school on the ${preset} preset`, () => {
        const school = ownTarget(preset, 'hasil');

        test.beforeAll(() => {
            prepareSchool(school);
        });

        for (const size of WIDTHS) {
            test(`a result reaches the parent only in a visible announcement at ${size.width}px`, async ({
                page,
                browser,
            }) => {
                test.setTimeout(120_000);
                page.setDefaultTimeout(20_000);
                await page.setViewportSize(size);
                prepareCekStatus(school.slug);
                const staff = createAccount(school.slug, { role: 'admin-sekolah' });
                const word = Math.random().toString(36).slice(2, 8);
                const child = fixture<Child>('petugas-registration', {
                    school: school.slug,
                    data: { name: `Anak Hasil ${word}` },
                });
                const announcement = `Hasil Seleksi ${word}`;
                fixture('pengumuman-tayang', {
                    school: school.slug,
                    data: { title: announcement, staff: staff.username },
                });
                const errors = watchErrors(page);

                // The parent has a browser of their own.
                const parent = await (await browser.newContext({ viewport: size, locale: 'id-ID' })).newPage();
                const parentErrors = watchErrors(parent);
                const nothingShown = async (): Promise<void> => {
                    await parent.reload();
                    await expect(parent.getByTestId('cek-status-announcements-empty')).toBeVisible();
                    await expect(parent.getByTestId('cek-status-result')).toHaveCount(0);
                    await expect(parent.getByText(NOTE)).toHaveCount(0);
                };

                await lookUp(parent, school.host, child.number, BIRTH_DATE);
                await expect(parent).toHaveURL(/\/cek-status\/data/);
                await signIn(page, school, staff);

                await test.step('a decided result is a draft the parent does not see', async () => {
                    await openList(page, school, child);
                    await shown(
                        page.getByRole('button', { name: `Tetapkan hasil ${child.name}`, exact: true }),
                    ).click();
                    const dialog = page.getByRole('dialog', { name: `Hasil seleksi ${child.name}` });
                    await choose(page, dialog.getByLabel('Hasil seleksi', { exact: true }), 'Diterima');
                    await expect(dialog.getByLabel('Diterima di kelas')).toBeVisible();
                    await dialog.getByLabel('Catatan untuk orang tua').fill(NOTE);
                    await check(page, school, 'tetapkan');
                    await dialog.getByRole('button', { name: 'Simpan sebagai draf', exact: true }).click();
                    await expect(dialog).toBeHidden();
                    await expect(page.getByText('Hasil 1 pendaftar disimpan sebagai draf.')).toBeVisible();
                    await nothingShown();
                });

                await test.step('an approved result stays hidden while it is in no announcement', async () => {
                    await openList(page, school, child);
                    await shown(page.getByRole('checkbox', { name: `Pilih ${child.name}`, exact: true })).click();
                    await page.getByTestId('hasil-bulk').getByRole('button', { name: 'Setujui', exact: true }).click();
                    const dialog = page.getByRole('alertdialog', { name: 'Setujui hasil 1 pendaftar?' });
                    await dialog.getByRole('button', { name: 'Setujui hasil', exact: true }).click();
                    await expect(page.getByText('Hasil 1 pendaftar disetujui.')).toBeVisible();
                    await nothingShown();
                });

                await test.step('in a visible announcement the parent sees the result at once', async () => {
                    await openList(page, school, child);
                    await shown(page.getByRole('checkbox', { name: `Pilih ${child.name}`, exact: true })).click();
                    await page
                        .getByTestId('hasil-bulk')
                        .getByRole('button', { name: 'Masukkan ke pengumuman' })
                        .click();
                    const dialog = page.getByRole('dialog', { name: 'Masukkan hasil ke pengumuman' });
                    await choose(page, dialog.getByLabel('Pengumuman hasil'), announcement);
                    await expect(dialog.getByText('Pengumuman ini sudah tayang.')).toBeVisible();
                    await dialog.getByRole('button', { name: 'Masukkan dan tampilkan', exact: true }).click();
                    await expect(page.getByText('sekarang terlihat oleh orang tua')).toBeVisible();

                    await parent.reload();
                    const result = parent.getByTestId('cek-status-result');
                    await expect(result.getByTestId('cek-status-result-label')).toContainText('Diterima');
                    await expect(result.getByTestId('cek-status-result-class')).toBeVisible();
                    await expect(result).toContainText(NOTE);
                    await expect(result).toContainText(announcement);
                    // Scores are off by default (D-273).
                    await expect(parent.getByTestId('cek-status-scores')).toHaveCount(0);
                    await check(parent, school, 'cek-status');
                });

                await test.step('the announcement itself names no child', async () => {
                    await visit(parent, school, '/pengumuman');
                    await expect(parent.getByText(announcement).first()).toBeVisible();
                    await expect(parent.getByText(child.name)).toHaveCount(0);
                    await expect(parent.getByText(child.number)).toHaveCount(0);
                    await parent.goto(url(school.host, '/cek-status/data'));
                });

                await test.step('opening the result again needs a reason and hides it', async () => {
                    await openList(page, school, child);
                    await shown(
                        page.getByRole('button', { name: `Buka lagi hasil ${child.name}`, exact: true }),
                    ).click();
                    const dialog = page.getByRole('dialog', { name: `Buka lagi hasil ${child.name}?` });
                    await dialog.getByLabel('Alasan').fill('Kelas salah dipilih');
                    await dialog.getByRole('button', { name: 'Buka lagi', exact: true }).click();
                    await expect(dialog).toBeHidden();
                    await nothingShown();
                });

                await test.step('the list and the settings fit the screen', async () => {
                    await visit(page, school, '/admin/hasil-seleksi');
                    await check(page, school, 'daftar');
                    await visit(page, school, '/pengaturan/hasil-seleksi');
                    await expect(page.getByText('Diterima', { exact: true }).first()).toBeVisible();
                    await check(page, school, 'pengaturan');
                });

                expect(errors).toEqual([]);
                expect(parentErrors).toEqual([]);
                await parent.context().close();
            });
        }

        test('Panitia may not open the result pages', async ({ page }) => {
            await signIn(page, school, createAccount(school.slug, { role: 'panitia' }));

            for (const path of ['/admin/hasil-seleksi', '/pengaturan/hasil-seleksi']) {
                expect((await page.goto(url(school.host, path)))?.status(), path).toBe(403);
            }
        });
    });
}
