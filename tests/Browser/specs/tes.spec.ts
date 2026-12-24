// Test scheduling on both presets (R14, ported from the scheduling part of the old tes.e2e): the school admin adds a
// room, makes many sessions at once, schedules the applicants automatically, finds the child in Peserta Tes, moves it
// to another session and reads the move in the history; every Tes page stays clean at desktop and phone width; and
// Panitia sees the participants but may not change rooms, sessions or seats. Attendance comes with R15.
//
// Automatic scheduling reaches every waiting applicant of a school, so each preset gets a school of its own here:
// other specs never see their applicants scheduled.
import { mkdirSync } from 'node:fs';
import type { Page } from '@playwright/test';

import { createAccount, submitSignIn, type TestAccount } from '../support/auth.ts';
import { expect, fixture, test, url } from '../support/index.ts';
import { horizontalOverflow, ownTarget, prepareSchool, watchErrors, type SitusTarget } from '../support/situs.ts';

interface Applicant {
    id: number;
    number: string;
    name: string;
}

/** Screenshots for the stage review land here when set (e.g. a scratchpad folder); none are taken otherwise. */
const SHOTS = process.env.TES_SCREENSHOTS ?? '';

const WIDTHS = [
    { width: 1280, height: 800 },
    { width: 360, height: 780 },
] as const;

/** New for each worker, so a second run (or a retry) on the same school does not meet its own room and sessions. */
const WORD = Math.random().toString(36).slice(2, 7);
const ROOM = `Ruang Uji ${WORD}`;
const ROOM_CAPACITY = 10;
const LABEL = `Uji ${WORD}`;
const REASON = `Uji otomatis ${WORD}`;
const SLOTS = [
    ['07:00', '08:30'],
    ['09:00', '10:30'],
] as const;

/** A date some days from now in the school's time zone, as a date field takes it. */
function daysAhead(days: number): string {
    return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta' }).format(Date.now() + days * 86_400_000);
}

const FIRST_DAY = daysAhead(60);
const LAST_DAY = daysAhead(62);

async function signIn(page: Page, school: SitusTarget, account: TestAccount): Promise<void> {
    await submitSignIn(page, school.host, account.username, account.password);
    await expect(page).toHaveURL(/\/dasbor$/);
}

async function visit(page: Page, school: SitusTarget, path: string): Promise<void> {
    const response = await page.goto(url(school.host, path));
    expect(response?.status(), path).toBe(200);
    await expect(page.locator('main h1')).toBeVisible();
}

async function confirmDialog(page: Page, button: string): Promise<void> {
    const dialog = page.getByRole('alertdialog');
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
    await page.screenshot({ path: `${SHOTS}/tes-${school.preset}-${name}-${width}.png`, fullPage: true });
}

async function addRoom(page: Page, school: SitusTarget): Promise<void> {
    await visit(page, school, '/admin/tes/ruang');
    await page.getByRole('button', { name: 'Tambah Ruang' }).first().click();
    const dialog = page.getByRole('dialog');
    await dialog.locator('[name="name"]').fill(ROOM);
    await dialog.locator('[name="capacity"]').fill(String(ROOM_CAPACITY));
    await dialog.locator('[name="location"]').fill('Gedung uji lantai 1');
    await dialog.getByRole('button', { name: 'Simpan', exact: true }).click();
    await expect(dialog).toBeHidden();
    await expect(page.locator('main').getByText(ROOM, { exact: true }).first()).toBeVisible();
}

/** Buat Banyak Sesi: three days, every weekday, two slots, our room; nothing exists before the confirmation. */
async function generateSessions(page: Page, school: SitusTarget): Promise<void> {
    const count = 3 * SLOTS.length;

    await visit(page, school, '/admin/tes/sesi/buat-banyak');
    await page.locator('#date_from').fill(FIRST_DAY);
    await page.locator('#date_to').fill(LAST_DAY);

    for (let day = 1; day <= 7; day++) {
        await page.locator(`#weekdays-${day}`).setChecked(true);
    }

    while ((await page.locator('input[id^="slot-"][id$="-start"]').count()) < SLOTS.length) {
        await page.getByRole('button', { name: 'Tambah jam sesi' }).click();
    }

    for (const [index, [start, end]] of SLOTS.entries()) {
        await page.locator(`#slot-${index}-start`).fill(start);
        await page.locator(`#slot-${index}-end`).fill(end);
    }

    await page.getByRole('checkbox', { name: `${ROOM} (${ROOM_CAPACITY} kursi)` }).setChecked(true);
    await page.locator('#label').fill(LABEL);
    await page.getByRole('button', { name: 'Lihat Pratinjau' }).click();

    const preview = page.locator('#pratinjau');
    await expect(preview.getByText(`${LABEL} 1`, { exact: true }).first()).toBeVisible();
    await expect(preview.getByText(`${LABEL} 2`, { exact: true }).first()).toBeVisible();
    await preview.getByRole('button', { name: `Buat ${count} Sesi` }).click();
    await confirmDialog(page, `Buat ${count} Sesi`);

    await expect(page).toHaveURL(/\/admin\/tes\/sesi$/);
    await expect(page.getByText(`${count} sesi tes berhasil dibuat.`).first()).toBeVisible();
}

/** Penjadwalan Otomatis from our first day: look at the result first, then run it. */
async function allocate(page: Page, school: SitusTarget): Promise<void> {
    await visit(page, school, '/admin/tes/penjadwalan');
    await page.locator('#mulai').fill(FIRST_DAY);
    await page.getByRole('button', { name: 'Lihat Hasilnya' }).click();
    const result = page.locator('#hasil');
    await result.getByRole('button', { name: 'Jadwalkan Sekarang' }).click();
    await confirmDialog(page, 'Jadwalkan Sekarang');
    await expect(page.locator('#terakhir').getByText(/pendaftar dijadwalkan, 0 belum kebagian kursi/)).toBeVisible();
}

/** Peserta Tes lists the child once, with a seat; answers the address of its seat page. */
async function findInParticipants(page: Page, school: SitusTarget, child: Applicant): Promise<string> {
    await visit(page, school, `/admin/tes/peserta?cari=${encodeURIComponent(child.number)}`);
    const row = page.getByRole('row').filter({ hasText: child.number });
    await expect(row).toHaveCount(1);
    await expect(row).toContainText(child.name);
    await row.getByRole('link', { name: `Lihat jadwal tes ${child.name}` }).click();
    await expect(page).toHaveURL(new RegExp(`/admin/pendaftar/${child.id}/tes$`));

    return new URL(page.url()).pathname;
}

/** Moves the child to a session of this run on its seat page; the server refuses a move without a reason. */
async function moveToOurLastSession(page: Page, child: Applicant): Promise<void> {
    await page.getByRole('button', { name: 'Pindah jadwal' }).click();
    const dialog = page.getByRole('dialog', { name: 'Pindah jadwal' });
    await dialog.getByLabel('Cari sesi').fill(`${LABEL} 2`);
    await dialog.getByRole('radio').last().click();
    await dialog.getByLabel('Alasan').fill(REASON);
    await dialog.getByRole('button', { name: 'Pindahkan', exact: true }).click();
    await expect(dialog).toBeHidden();
    await expect(page.getByText(`Jadwal tes ${child.name} dipindah ke`).first()).toBeVisible();
    await expect(page.locator('main').getByText(REASON).first()).toBeVisible();
}

for (const preset of ['umum', 'demo'] as const) {
    test.describe(`a school on the ${preset} preset`, () => {
        const school = ownTarget(preset, 'tes');

        test.beforeAll(() => {
            prepareSchool(school);
        });

        test('the admin plans the test and moves one applicant to another session', async ({ page }) => {
            test.setTimeout(120_000);
            const admin = createAccount(school.slug, { role: 'admin-sekolah' });
            const child = fixture<Applicant>('petugas-registration', { school: school.slug });
            const errors = watchErrors(page);

            await signIn(page, school, admin);
            await addRoom(page, school);
            await generateSessions(page, school);
            await allocate(page, school);

            const seatPage = await findInParticipants(page, school, child);
            await moveToOurLastSession(page, child);

            await visit(page, school, `/admin/tes/riwayat-jadwal?q=${encodeURIComponent(child.number)}`);
            const moved = page.getByRole('row').filter({ hasText: REASON });
            await expect(moved).toHaveCount(1);
            await expect(moved).toContainText('Dipindah');
            // The last session of this run: its second slot.
            await expect(moved).toContainText(`${SLOTS[1].join('–')}${ROOM}`);

            const pages = [
                ['ruang', '/admin/tes/ruang'],
                ['kalender', `/admin/tes/kalender?bulan=${FIRST_DAY.slice(0, 7)}`],
                ['sesi', '/admin/tes/sesi'],
                ['buat-banyak', '/admin/tes/sesi/buat-banyak'],
                ['penjadwalan', '/admin/tes/penjadwalan'],
                ['peserta', '/admin/tes/peserta'],
                ['belum-dapat-jadwal', '/admin/tes/peserta?jadwal=belum'],
                ['riwayat-jadwal', '/admin/tes/riwayat-jadwal'],
                ['jadwal-pendaftar', seatPage],
                ['data-pendaftar', `/admin/pendaftar/${child.id}`],
                ['pengaturan', '/pengaturan/tes'],
            ] as const;

            for (const size of WIDTHS) {
                await page.setViewportSize(size);

                for (const [name, path] of pages) {
                    await visit(page, school, path);
                    await shoot(page, school, name);
                    const { over, wide } = await horizontalOverflow(page);
                    expect.soft(over, `${path} at ${size.width}px: ${wide.join(', ')}`).toBeLessThanOrEqual(0);
                }

                // The session dialog fits the screen: its button can be reached at both widths.
                await visit(page, school, seatPage);
                await page.getByRole('button', { name: 'Pindah jadwal' }).click();
                const submit = page.getByRole('dialog').getByRole('button', { name: 'Pindahkan', exact: true });
                await submit.scrollIntoViewIfNeeded();
                await expect(submit).toBeInViewport({ ratio: 1 });
                await shoot(page, school, 'pindah-jadwal');
            }

            expect(errors).toEqual([]);
        });

        test('Panitia sees the participants but may not change the plan', async ({ page }) => {
            const staff = createAccount(school.slug, { role: 'panitia' });
            await signIn(page, school, staff);
            await visit(page, school, '/admin/tes/peserta');
            await visit(page, school, '/admin/tes/riwayat-jadwal');

            for (const path of ['ruang', 'kalender', 'sesi', 'sesi/buat-banyak', 'penjadwalan']) {
                const response = await page.goto(url(school.host, `/admin/tes/${path}`));
                expect(response?.status(), path).toBe(403);
                await expect(page.getByText('Anda tidak memiliki akses ke halaman ini').first()).toBeVisible();
            }
        });
    });
}
