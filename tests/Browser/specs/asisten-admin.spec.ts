// The staff pages of Tanya Asisten on both presets (R18, ported from the staff part of the old asisten e2e): the
// school admin saves the settings, adds, sorts (buttons and keyboard) and deletes quick choices, goes back to the
// built-in list and reads the question log; a Super Admin also sees whether AI answers work; a committee member is
// refused. Everything fits 1280 and 360 px without errors. `asisten-admin` gives the school its own settings back.
import type { Page } from '@playwright/test';

import { createAccount, submitSignIn, type TestAccount } from '../support/auth.ts';
import { umumSchool } from '../support/daftar.ts';
import { DEMO_SCHOOLS, expect, fixture, HOSTS, test, url } from '../support/index.ts';
import { horizontalOverflow, watchErrors } from '../support/situs.ts';
import { randomSecret, totp } from '../support/totp.ts';

interface School {
    slug: string;
    host: string;
}

/** Screenshots for the stage review land here when set (e.g. a scratchpad folder); none are taken otherwise. */
const SHOTS = process.env.ASISTEN_ADMIN_SCREENSHOTS ?? '';

const WIDTHS = [
    { width: 1280, height: 800 },
    { width: 360, height: 780 },
] as const;

async function shot(page: Page, school: School, name: string): Promise<void> {
    if (SHOTS !== '') {
        await page.screenshot({
            path: `${SHOTS}/${school.slug}-${name}-${page.viewportSize()?.width}.png`,
            fullPage: true,
        });
    }
}

async function signIn(page: Page, school: School, account: TestAccount): Promise<void> {
    await submitSignIn(page, school.host, account.username, account.password);
    await expect(page).toHaveURL(/\/dasbor$/);
}

async function labels(page: Page): Promise<string[]> {
    const names = await page
        .locator('#pilihan-cepat')
        .getByRole('button', { name: /^Pindah ke atas: / })
        .evaluateAll((buttons) => buttons.map((button) => button.getAttribute('aria-label') ?? ''));

    return names.map((name) => name.replace('Pindah ke atas: ', ''));
}

function scenarios(label: string, resolveSchool: () => School): void {
    test.describe(label, () => {
        // One after the other: the tests change the settings of the same school.
        test.describe.configure({ mode: 'default' });

        let school: School;
        let admin: TestAccount;
        let stored: Record<string, unknown>;

        test.beforeAll(() => {
            school = resolveSchool();
            admin = createAccount(school.slug, { role: 'admin-sekolah' });
            stored = fixture<{ stored: Record<string, unknown> }>('asisten-admin', {
                school: school.slug,
                data: { action: 'prepare' },
            }).stored;
        });

        test.afterAll(() => {
            fixture('asisten-admin', { school: school.slug, data: { action: 'restore', stored } });
        });

        for (const viewport of WIDTHS) {
            test(`the admin saves the settings at ${viewport.width} px`, async ({ page }) => {
                await page.setViewportSize(viewport);
                const errors = watchErrors(page);
                await signIn(page, school, admin);
                await page.goto(url(school.host, '/admin/asisten'));
                await expect(page.locator('main h1')).toHaveText('Tanya Asisten');
                await expect(page.getByTestId('asisten-ai-status')).toHaveCount(0);
                expect(await horizontalOverflow(page)).toEqual({ over: 0, wide: [] });
                await shot(page, school, 'asisten');

                const widget = page.getByRole('switch', { name: /Tampilkan Tanya Asisten di website/ });
                const limit = page.getByLabel('Jawaban AI untuk satu pengunjung per hari');
                const save = page.getByRole('button', { name: 'Simpan pengaturan' });

                await limit.fill('101');
                await save.click();
                await expect(page.getByText(/paling besar 100/).first()).toBeVisible();

                for (const on of [true, false]) {
                    await widget.setChecked(on);
                    await limit.fill(on ? '7' : '10');
                    await save.click();
                    await expect(page.getByText('Pengaturan Tanya Asisten berhasil disimpan.').first()).toBeVisible();
                    await page.reload();
                    await expect(widget).toBeChecked({ checked: on });
                    await expect(limit).toHaveValue(on ? '7' : '10');
                }

                expect(errors).toEqual([]);
            });

            test(`the admin arranges the quick choices at ${viewport.width} px`, async ({ page }) => {
                await page.setViewportSize(viewport);
                const errors = watchErrors(page);
                await signIn(page, school, admin);
                await page.goto(url(school.host, '/admin/asisten'));
                const card = page.locator('#pilihan-cepat');
                await expect(card).toContainText('Ini daftar bawaan.');
                const builtIn = await labels(page);

                // Add: the form asks for the answer, and the built-in choices stay.
                await card.getByRole('button', { name: 'Tambah pilihan' }).click();
                const dialog = page.getByRole('dialog');
                await dialog
                    .getByLabel(/^Bahasa Indonesia/)
                    .first()
                    .fill('Seragam sekolah');
                await dialog.getByLabel('Saat ditekan').click();
                await page.getByRole('option', { name: 'Tampilkan jawaban' }).click();
                await dialog.getByRole('button', { name: 'Simpan pilihan' }).click();
                await expect(dialog.getByText('Jawaban dalam Bahasa Indonesia wajib diisi.')).toBeVisible();
                expect(await horizontalOverflow(page)).toEqual({ over: 0, wide: [] });
                await dialog
                    .getByLabel(/^Bahasa Indonesia/)
                    .last()
                    .fill('Seragam dibagikan saat **daftar ulang**.');
                await shot(page, school, 'pilihan-baru');
                await dialog.getByRole('button', { name: 'Simpan pilihan' }).click();
                await expect(dialog).toHaveCount(0);
                await expect.poll(() => labels(page)).toEqual([...builtIn, 'Seragam sekolah']);

                // Sort with the keyboard: on the drag handle, or on the button where a phone shows no handle.
                if (viewport.width > 640) {
                    await card.getByRole('button', { name: 'Seret untuk mengurutkan: Seragam sekolah' }).focus();
                    await page.keyboard.press('Space');
                    // dnd-kit measures the list before it listens to the arrows.
                    await page.waitForTimeout(300);
                    await page.keyboard.press('ArrowUp');
                    await page.waitForTimeout(300);
                    await page.keyboard.press('Space');
                } else {
                    await card.getByRole('button', { name: 'Pindah ke atas: Seragam sekolah' }).focus();
                    await page.keyboard.press('Enter');
                }

                const moved = [...builtIn.slice(0, -1), 'Seragam sekolah', ...builtIn.slice(-1)];
                await expect.poll(() => labels(page)).toEqual(moved);
                await expect(page.getByText('Urutan pilihan cepat berhasil disimpan.').first()).toBeVisible();
                await page.reload();
                await expect.poll(() => labels(page)).toEqual(moved);

                await card.getByRole('button', { name: `Pindah ke bawah: ${builtIn[0]}` }).click();
                const again = [moved[1], moved[0], ...moved.slice(2)];
                await expect.poll(() => labels(page)).toEqual(again);
                await expect(page.getByText('Urutan pilihan cepat berhasil disimpan.').first()).toBeVisible();
                await page.reload();
                await expect.poll(() => labels(page)).toEqual(again);
                expect(await horizontalOverflow(page)).toEqual({ over: 0, wide: [] });

                // Back to the built-in list for the next test.
                await card.getByRole('button', { name: 'Kembalikan ke bawaan' }).click();
                await page.getByRole('alertdialog').getByRole('button', { name: 'Kembalikan ke bawaan' }).click();
                await expect.poll(() => labels(page)).toEqual(builtIn);
                await expect(card).toContainText('Ini daftar bawaan.');
                expect(errors).toEqual([]);
            });

            test(`the admin reads what visitors asked at ${viewport.width} px`, async ({ page }) => {
                await page.setViewportSize(viewport);
                const errors = watchErrors(page);
                await signIn(page, school, admin);
                await page.goto(url(school.host, '/admin/asisten'));
                await page.getByRole('link', { name: 'Lihat pertanyaan pengunjung' }).click();
                await expect(page.locator('main h1')).toHaveText('Pertanyaan pengunjung');
                await expect(page.getByText(/Pertanyaan disimpan \d+ hari/)).toBeVisible();

                const top = page.getByTestId('paling-sering-daftar');
                await expect(top.getByRole('listitem').first()).toContainText('Apakah ada asrama');
                await expect(top.getByRole('listitem').first()).toContainText('40 kali');
                await expect(top).not.toContainText('Kapan pengumuman hasil tes?');
                await expect(top.getByRole('link', { name: 'Tambah ke Tanya Jawab' }).first()).toBeVisible();
                expect(await horizontalOverflow(page)).toEqual({ over: 0, wide: [] });
                await shot(page, school, 'pertanyaan');

                await page
                    .getByRole('navigation', { name: 'Pertanyaan yang ditampilkan' })
                    .getByRole('link', { name: 'Semua' })
                    .click();
                await expect(top.getByRole('listitem').first()).toContainText('Kapan pengumuman hasil tes?');

                await page
                    .getByPlaceholder('Cari pertanyaan')
                    .or(page.getByLabel('Cari pertanyaan'))
                    .first()
                    .fill('abroad');
                await expect(page).toHaveURL(/q=abroad/);
                const newest = page.getByRole('region', { name: 'Pertanyaan terbaru' });
                await expect(newest.getByText('Can my child register').filter({ visible: true })).toHaveCount(1);
                await expect(newest.getByText('Apakah ada asrama')).toHaveCount(0);
                expect(await horizontalOverflow(page)).toEqual({ over: 0, wide: [] });
                expect(errors).toEqual([]);
            });
        }

        test('a Super Admin also sees whether AI answers work', async ({ page }) => {
            const secret = randomSecret();
            const owner = createAccount(school.slug, { role: 'super-admin', twoFactorSecret: secret });
            await submitSignIn(page, school.host, owner.username, owner.password);
            await expect(page).toHaveURL(/\/masuk\/verifikasi$/);
            await page.locator('#code').fill(totp(secret));
            await page.getByRole('button', { name: 'Verifikasi' }).click();
            await expect(page).toHaveURL(/\/dasbor$/);

            for (const viewport of WIDTHS) {
                await page.setViewportSize(viewport);
                await page.goto(url(school.host, '/admin/asisten'));
                await expect(page.getByTestId('asisten-ai-status')).toContainText(
                    /Jawaban AI (bisa|belum bisa) dipakai/,
                );
                await expect(page.getByRole('switch', { name: /Pakai jawaban AI/ })).toBeVisible();
                expect(await horizontalOverflow(page)).toEqual({ over: 0, wide: [] });
                await shot(page, school, 'asisten-ai');
            }
        });

        test('a committee member is refused', async ({ page }) => {
            const panitia = createAccount(school.slug, { role: 'panitia' });
            await signIn(page, school, panitia);
            const response = await page.goto(url(school.host, '/admin/asisten'));

            expect(response?.status()).toBe(403);
        });
    });
}

scenarios('a school on the umum preset', () => {
    const school = umumSchool();

    return { slug: school.slug, host: school.hosts[0] ?? '' };
});

scenarios('a demo school', () => ({ slug: DEMO_SCHOOLS.satu, host: HOSTS.satu }));
