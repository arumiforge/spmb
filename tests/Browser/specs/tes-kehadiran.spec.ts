// Attendance on the test day on both presets (R15a, ported from the attendance part of the old tes.e2e): Panitia finds a
// child by number, sees who it is and only then records it; corrects and undoes a mark; seats a child who turns up for
// another session; marks the rest absent; records from a scanned card and opens the attendance sheet. The pages stay
// clean at desktop and phone width. The camera itself is not covered: the test browser has none.
import { mkdirSync } from 'node:fs';
import type { Locator, Page } from '@playwright/test';

import { createAccount, submitSignIn, type TestAccount } from '../support/auth.ts';
import { expect, fixture, test, url } from '../support/index.ts';
import { horizontalOverflow, ownTarget, prepareSchool, watchErrors, type SitusTarget } from '../support/situs.ts';

interface Session {
    id: number;
    label: string;
}

interface Child {
    id: number;
    number: string;
    name: string;
    token: string;
}

interface TestDay {
    /** Today, already ended. */
    session: Session;
    earlier: Session;
    first: Child;
    second: Child;
    /** Seated in the earlier session. */
    guest: Child;
}

/** Screenshots for the stage review land here when set (e.g. a scratchpad folder); none are taken otherwise. */
const SHOTS = process.env.TES_SCREENSHOTS ?? '';

const WIDTHS = [
    { width: 1280, height: 800 },
    { width: 360, height: 780 },
] as const;

/** Its own sessions and children for each test, so a retry never meets marks of the run before. */
function testDay(school: SitusTarget): TestDay {
    return fixture<TestDay>('tes-kehadiran', {
        school: school.slug,
        data: { word: Math.random().toString(36).slice(2, 7) },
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

async function confirmDialog(page: Page, title: string, button: string): Promise<void> {
    const dialog = page.getByRole('alertdialog', { name: title });
    await dialog.getByRole('button', { name: button, exact: true }).click();
    await expect(dialog).toBeHidden();
}

async function shoot(page: Page, school: SitusTarget, name: string): Promise<void> {
    if (SHOTS === '') {
        return;
    }

    mkdirSync(SHOTS, { recursive: true });
    await page.evaluate(() => Promise.all(document.getAnimations().map((animation) => animation.finished)));
    const width = page.viewportSize()?.width ?? 0;
    await page.screenshot({ path: `${SHOTS}/kehadiran-${school.preset}-${name}-${width}.png`, fullPage: true });
}

function rosterRow(page: Page, child: Child): Locator {
    return page.locator(`li[data-registration="${child.id}"]`);
}

function mark(page: Page, child: Child, action: string): Locator {
    return rosterRow(page, child).getByRole('button', { name: `${action}: ${child.name}`, exact: true });
}

/** What a scan or typed number shows: who it is. */
function shownChild(page: Page, child: Child): Locator {
    return page.getByRole('region', { name: child.name, exact: true });
}

async function typeNumber(page: Page, number: string): Promise<void> {
    const field = page.getByLabel('Nomor pendaftaran atau kode kartu');
    await field.fill(number);
    await field.press('Enter');
}

for (const preset of ['umum', 'demo'] as const) {
    test.describe(`a school on the ${preset} preset`, () => {
        const school = ownTarget(preset, 'hadir');

        test.beforeAll(() => {
            prepareSchool(school);
        });

        test('Panitia records who came, corrects a mark and closes the session', async ({ page }) => {
            test.setTimeout(120_000);
            const staff = createAccount(school.slug, { role: 'panitia' });
            const day = testDay(school);
            const errors = watchErrors(page);
            const sessionPath = `/admin/tes/kehadiran/sesi/${day.session.id}`;

            await signIn(page, school, staff);

            await test.step('a number opens the session with the child, and nothing is recorded yet', async () => {
                await visit(page, school, '/admin/tes/kehadiran');
                await page.getByLabel('Nomor pendaftaran, nama, atau kode kartu').fill(day.first.number);
                await page.getByRole('button', { name: 'Cari', exact: true }).click();
                await expect(page).toHaveURL(new RegExp(`${sessionPath}\\?peserta=${day.first.id}$`));
                await expect(shownChild(page, day.first)).toBeVisible();
                await expect(mark(page, day.first, 'Hadir')).toHaveAttribute('aria-pressed', 'false');
            });

            await test.step('"Catat Hadir" records the child', async () => {
                await shownChild(page, day.first).getByRole('button', { name: 'Catat Hadir', exact: true }).click();
                await expect(shownChild(page, day.first)).toContainText(`${day.first.name} tercatat hadir pukul`);
                await expect(mark(page, day.first, 'Hadir')).toHaveAttribute('aria-pressed', 'true');
            });

            await test.step('one mark at a time, and the filter keeps the child', async () => {
                await mark(page, day.first, 'Selesai').click();
                await expect(mark(page, day.first, 'Selesai')).toHaveAttribute('aria-pressed', 'true');
                await expect(rosterRow(page, day.first)).toContainText('Selesai tes');
                await expect(rosterRow(page, day.first).locator('[aria-pressed="true"]')).toHaveCount(1);

                const filter = page.getByRole('group', { name: 'Tampilkan' });
                await filter.getByRole('button', { name: /^Selesai/ }).click();
                await expect(rosterRow(page, day.first)).toBeVisible();
                await expect(rosterRow(page, day.second)).toHaveCount(0);
                await filter.getByRole('button', { name: /^Semua/ }).click();
            });

            await test.step('undo goes back to "Belum tes"', async () => {
                await mark(page, day.first, 'Batalkan').click();
                await expect(rosterRow(page, day.first)).toContainText('Belum tes');
                await expect(rosterRow(page, day.first).locator('[aria-pressed="true"]')).toHaveCount(0);
                await mark(page, day.first, 'Selesai').click();
                await expect(rosterRow(page, day.first)).toContainText('Selesai tes');
            });

            await test.step('a child of another session is seated here first', async () => {
                await typeNumber(page, day.guest.number);
                const shown = shownChild(page, day.guest);
                await expect(shown).toContainText(`${day.guest.name} dijadwalkan di sesi lain.`);
                await expect(shown.getByRole('button', { name: 'Catat Hadir', exact: true })).toHaveCount(0);
                await expect(rosterRow(page, day.guest)).toHaveCount(0);
                await shown.getByRole('button', { name: 'Pindahkan ke Sesi Ini dan Catat Hadir' }).click();
                await confirmDialog(page, 'Pindahkan peserta ke sesi ini?', 'Pindahkan ke Sesi Ini dan Catat Hadir');
                await expect(mark(page, day.guest, 'Hadir')).toHaveAttribute('aria-pressed', 'true');
            });

            await test.step('the rest is marked absent, the others keep their mark', async () => {
                await page.getByRole('button', { name: 'Tandai Sisanya Tidak Hadir' }).click();
                await confirmDialog(page, 'Tandai sisanya tidak hadir?', 'Tandai Sisanya Tidak Hadir');
                await expect(mark(page, day.second, 'Tidak hadir')).toHaveAttribute('aria-pressed', 'true');
                await expect(mark(page, day.guest, 'Hadir')).toHaveAttribute('aria-pressed', 'true');
                await expect(mark(page, day.first, 'Selesai')).toHaveAttribute('aria-pressed', 'true');
            });

            await test.step('Peserta Tes and Riwayat Jadwal agree', async () => {
                await visit(page, school, `/admin/tes/peserta?cari=${encodeURIComponent(day.first.number)}`);
                await expect(page.getByRole('row').filter({ hasText: day.first.number })).toContainText('Selesai');
                await visit(page, school, `/admin/tes/riwayat-jadwal?q=${encodeURIComponent(day.guest.number)}`);
                await expect(page.getByRole('row').filter({ hasText: 'Hadir di sesi lain' })).toHaveCount(1);
            });

            for (const size of WIDTHS) {
                await page.setViewportSize(size);

                for (const [name, path] of [
                    ['daftar', '/admin/tes/kehadiran'],
                    ['sesi', sessionPath],
                    ['sesi-peserta', `${sessionPath}?peserta=${day.second.id}`],
                    ['sesi-lain', `/admin/tes/kehadiran/sesi/${day.earlier.id}?peserta=${day.second.id}`],
                ] as const) {
                    await visit(page, school, path);
                    await shoot(page, school, name);
                    const { over, wide } = await horizontalOverflow(page);
                    expect.soft(over, `${path} at ${size.width}px: ${wide.join(', ')}`).toBeLessThanOrEqual(0);
                }
            }

            expect(errors).toEqual([]);
        });

        test('staff record from a scanned card and print the sheet', async ({ page, browser }) => {
            const day = testDay(school);
            const cardPath = `/kartu/${day.first.token}`;

            await test.step('a visitor sees the card without anything about attendance', async () => {
                const context = await browser.newContext();
                const visitor = await context.newPage();
                await visitor.goto(url(school.host, cardPath));
                await expect(visitor.getByText(day.first.name).first()).toBeVisible();
                await expect(visitor.getByRole('button', { name: 'Catat Hadir' })).toHaveCount(0);
                await expect(visitor.getByTestId('kartu-periksa-kehadiran')).toHaveCount(0);
                await context.close();
            });

            await signIn(page, school, createAccount(school.slug, { role: 'petugas-tes' }));

            for (const size of WIDTHS) {
                await page.setViewportSize(size);
                await page.goto(url(school.host, cardPath));
                await expect(page.getByTestId('kartu-periksa-kehadiran')).toHaveAttribute('data-status', 'pending');
                await shoot(page, school, 'kartu');
                expect.soft((await horizontalOverflow(page)).over, `card at ${size.width}px`).toBeLessThanOrEqual(0);
            }

            await page.getByRole('button', { name: 'Catat Hadir', exact: true }).click();
            await expect(page.getByTestId('kartu-periksa-kehadiran')).toHaveAttribute('data-status', 'present');
            await expect(page.getByRole('button', { name: 'Catat Hadir', exact: true })).toHaveCount(0);
            await page.getByTestId('kartu-periksa-sesi').click();
            await expect(mark(page, day.first, 'Hadir')).toHaveAttribute('aria-pressed', 'true');

            const sheet = await page.getByRole('link', { name: 'Cetak Daftar Hadir' }).getAttribute('href');
            // Fetched by the page itself: only the browser resolves *.localhost names.
            const file = await page.evaluate(async (href) => {
                const response = await fetch(href);

                return {
                    status: response.status,
                    type: response.headers.get('content-type'),
                    start: (await response.text()).slice(0, 5),
                };
            }, sheet ?? '');
            expect(file.status).toBe(200);
            expect(file.type).toContain('application/pdf');
            expect(file.start).toBe('%PDF-');
        });

        test('Panitia records attendance but may not change the plan', async ({ page }) => {
            await signIn(page, school, createAccount(school.slug, { role: 'panitia' }));
            await visit(page, school, '/admin/tes/kehadiran');
            const response = await page.goto(url(school.host, '/admin/tes/ruang'));
            expect(response?.status()).toBe(403);
        });
    });
}
