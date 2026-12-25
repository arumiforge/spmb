// Test scores on both presets (R15b, ported from the staff part of the old nilai.e2e): Admin Sekolah fills in the values
// of a session, saves the draft, approves one child and opens the values again with a reason; Panitia fills in but cannot
// approve. Every score page stays clean at desktop and phone width. That parents never see a score is proven on every
// public page in tests/Feature/Tes/Nilai/ScorePrivacyTest.php.
import { mkdirSync } from 'node:fs';
import type { Locator, Page } from '@playwright/test';

import { createAccount, submitSignIn, type TestAccount } from '../support/auth.ts';
import { expect, fixture, test, url } from '../support/index.ts';
import { horizontalOverflow, ownTarget, prepareSchool, watchErrors, type SitusTarget } from '../support/situs.ts';

interface Child {
    id: number;
    number: string;
    name: string;
}

interface ScoreDay {
    /** Today, already ended. */
    session: { id: number; label: string };
    /** Name of the component with a number, 0 to 100. */
    score: string;
    /** Name of the component with a choice: Lancar, Cukup or Belum. */
    grade: string;
    first: Child;
    second: Child;
    /** Marked absent, so no values. */
    absent: Child;
}

/** Screenshots for the stage review land here when set (e.g. a scratchpad folder); none are taken otherwise. */
const SHOTS = process.env.TES_SCREENSHOTS ?? '';

const WIDTHS = [
    { width: 1280, height: 800 },
    { width: 360, height: 780 },
] as const;

/** Its own session, components and children for each test, so a retry never meets values of the run before. */
function scoreDay(school: SitusTarget, staff: TestAccount): ScoreDay {
    return fixture<ScoreDay>('tes-nilai', {
        school: school.slug,
        data: { word: Math.random().toString(36).slice(2, 7), staff: staff.username },
    });
}

async function signIn(page: Page, school: SitusTarget, account: TestAccount): Promise<void> {
    await submitSignIn(page, school.host, account.username, account.password);
    await expect(page).toHaveURL(/\/dasbor$/);
}

async function visit(page: Page, school: SitusTarget, path: string): Promise<void> {
    const response = await page.goto(url(school.host, path));
    expect(response?.status(), path).toBe(200);
    await expect(page.locator('main h1')).toBeVisible();
}

async function shoot(page: Page, school: SitusTarget, name: string): Promise<void> {
    if (SHOTS === '') {
        return;
    }

    mkdirSync(SHOTS, { recursive: true });
    await page.evaluate(() => Promise.all(document.getAnimations().map((animation) => animation.finished)));
    const width = page.viewportSize()?.width ?? 0;
    await page.screenshot({ path: `${SHOTS}/nilai-${school.preset}-${name}-${width}.png`, fullPage: true });
}

async function confirmDialog(page: Page, title: string, button: string): Promise<void> {
    const dialog = page.getByRole('alertdialog', { name: title });
    await dialog.getByRole('button', { name: button, exact: true }).click();
    await expect(dialog).toBeHidden();
}

/** The box of one child for one component. */
function box(page: Page, component: string, child: Child): Locator {
    return page.getByLabel(`${component} untuk ${child.name}`, { exact: true });
}

for (const preset of ['umum', 'demo'] as const) {
    test.describe(`a school on the ${preset} preset`, () => {
        const school = ownTarget(preset, 'nilai');

        test.beforeAll(() => {
            prepareSchool(school);
        });

        for (const size of WIDTHS) {
            test(`values are filled in, approved and opened again with a reason at ${size.width}px`, async ({
                page,
            }) => {
                test.setTimeout(120_000);
                await page.setViewportSize(size);
                const staff = createAccount(school.slug, { role: 'admin-sekolah' });
                const day = scoreDay(school, staff);
                const errors = watchErrors(page);
                const entryPath = `/admin/tes/nilai/sesi/${day.session.id}`;
                const approvalPath = `/admin/tes/nilai/persetujuan/sesi/${day.session.id}`;

                await signIn(page, school, staff);

                await test.step('the values of two children are saved as a draft, the absent child has no boxes', async () => {
                    await visit(page, school, entryPath);
                    await expect(box(page, day.score, day.absent)).toHaveCount(0);
                    await box(page, day.score, day.first).fill('80,5');
                    await box(page, day.grade, day.first).selectOption('Lancar');
                    await box(page, day.score, day.second).fill('70');
                    await page.getByRole('button', { name: 'Simpan draf', exact: true }).click();
                    await expect(page.getByText('3 nilai tersimpan sebagai draf')).toBeVisible();
                    await page.reload();
                    await expect(box(page, day.score, day.first)).toHaveValue('80,5');
                    await expect(box(page, day.grade, day.first)).toHaveValue('Lancar');
                });

                await test.step('a value outside the range is refused and nothing changes', async () => {
                    await box(page, day.score, day.second).fill('101');
                    await page.getByRole('button', { name: 'Simpan draf', exact: true }).click();
                    await expect(box(page, day.score, day.second)).toHaveAttribute('aria-invalid', 'true');
                    // The typed value stays next to its message; the right one takes its place.
                    await box(page, day.score, day.second).fill('70');
                    await expect(page.getByText('Semua perubahan sudah tersimpan.')).toBeVisible();
                    await page.reload();
                    await expect(box(page, day.score, day.second)).toHaveValue('70');
                });

                await test.step('the values of the first child are approved and locked', async () => {
                    await visit(page, school, approvalPath);
                    await expect(page.getByTestId('nilai-setujui')).toBeDisabled();
                    await page.getByRole('checkbox', { name: `Pilih ${day.first.name}`, exact: true }).click();
                    await page.getByRole('button', { name: 'Setujui 2 nilai', exact: true }).click();
                    await confirmDialog(page, 'Setujui 2 nilai dari 1 peserta?', 'Setujui');
                    await expect(page.getByText('2 nilai sudah disetujui.')).toBeVisible();
                    await expect(
                        page.getByRole('checkbox', { name: `Pilih ${day.first.name}`, exact: true }),
                    ).toBeDisabled();

                    await visit(page, school, entryPath);
                    await expect(box(page, day.score, day.first)).toHaveCount(0);
                    await expect(box(page, day.score, day.second)).toHaveValue('70');
                });

                await test.step('opening a value again needs a reason and makes it a draft', async () => {
                    await visit(page, school, approvalPath);
                    await page.getByRole('button', { name: `Buka lagi nilai ${day.first.name}`, exact: true }).click();
                    const dialog = page.getByRole('dialog', { name: `Buka lagi nilai ${day.first.name}?` });
                    await dialog.getByLabel('Alasan').fill('abc');
                    await dialog.getByRole('button', { name: 'Buka lagi', exact: true }).click();
                    await expect(dialog.getByText('Tulis alasannya, 5 sampai 255 huruf.')).toBeVisible();
                    await dialog.getByLabel('Alasan').fill('Angka keliru saat diketik');
                    await dialog.getByRole('button', { name: 'Buka lagi', exact: true }).click();
                    await expect(dialog.getByText('Pilih paling sedikit satu nilai.')).toBeVisible();
                    await dialog.getByRole('checkbox', { name: day.score }).click();
                    await dialog.getByRole('button', { name: 'Buka lagi', exact: true }).click();
                    await expect(dialog).toBeHidden();
                    await expect(page.getByText('1 nilai dibuka lagi.')).toBeVisible();

                    await visit(page, school, entryPath);
                    await expect(box(page, day.score, day.first)).toHaveValue('80,5');
                    // The other value of this child stays approved.
                    await expect(box(page, day.grade, day.first)).toHaveCount(0);
                    await page
                        .getByRole('button', { name: `Riwayat ${day.score} untuk ${day.first.name}`, exact: true })
                        .click();
                    await expect(page.getByText('Alasan: Angka keliru saat diketik')).toBeVisible();
                });

                expect(errors).toEqual([]);
            });
        }

        test('every score page fits a desktop and a phone', async ({ page }) => {
            test.setTimeout(120_000);
            const staff = createAccount(school.slug, { role: 'admin-sekolah' });
            const day = scoreDay(school, staff);
            const errors = watchErrors(page);
            await signIn(page, school, staff);

            for (const size of WIDTHS) {
                await page.setViewportSize(size);

                for (const [name, path] of [
                    ['komponen', '/pengaturan/nilai'],
                    ['isi', '/admin/tes/nilai'],
                    ['isi-sesi', `/admin/tes/nilai/sesi/${day.session.id}`],
                    ['persetujuan', '/admin/tes/nilai/persetujuan'],
                    ['persetujuan-sesi', `/admin/tes/nilai/persetujuan/sesi/${day.session.id}`],
                ] as const) {
                    await visit(page, school, path);
                    await shoot(page, school, name);
                    expect
                        .soft((await horizontalOverflow(page)).over, `${name} at ${size.width}px`)
                        .toBeLessThanOrEqual(0);
                }
            }

            expect(errors).toEqual([]);
        });

        test('Panitia fills in values but may not approve them or change the components', async ({ page }) => {
            const staff = createAccount(school.slug, { role: 'panitia' });
            const day = scoreDay(school, staff);
            await signIn(page, school, staff);
            await visit(page, school, `/admin/tes/nilai/sesi/${day.session.id}`);
            await expect(box(page, day.score, day.first)).toBeEditable();

            for (const path of ['/admin/tes/nilai/persetujuan', '/pengaturan/nilai']) {
                expect((await page.goto(url(school.host, path)))?.status(), path).toBe(403);
            }
        });
    });
}
