// Staff pages of the public website on both presets (R16, ported from situs-admin.e2e): the school admin adds a
// question and a news item in a dialog and finds them in the list, the add address opens the dialog, a question is
// moved with its button, the popup is saved and shown by its preview; the pages fit 1280 and 360 px without errors.
import type { Page } from '@playwright/test';

import { createAccount, submitSignIn, type TestAccount } from '../support/auth.ts';
import { umumSchool } from '../support/daftar.ts';
import { DEMO_SCHOOLS, expect, HOSTS, test, url } from '../support/index.ts';
import { horizontalOverflow, watchErrors } from '../support/situs.ts';

interface School {
    slug: string;
    host: string;
}

/** Screenshots for the stage review land here when set (e.g. a scratchpad folder); none are taken otherwise. */
const SHOTS = process.env.SITUS_ADMIN_SCREENSHOTS ?? '';

const WIDTHS = [
    { width: 1280, height: 800 },
    { width: 360, height: 780 },
] as const;

const PAGES = [
    { path: '/admin/situs/tanya-jawab', title: 'Tanya jawab' },
    { path: '/admin/situs/berita-singkat', title: 'Berita singkat' },
    { path: '/admin/situs/popup', title: 'Popup' },
] as const;

/** A text no other test uses, so tests that share a school never find each other's rows. */
const unique = (text: string) => `${text} ${Math.random().toString(36).slice(2, 8)}`;

async function signIn(page: Page, school: School, account: TestAccount): Promise<void> {
    await submitSignIn(page, school.host, account.username, account.password);
    await expect(page).toHaveURL(/\/dasbor$/);
}

async function open(page: Page, school: School, path: string): Promise<void> {
    await page.goto(url(school.host, path));
    await expect(page.locator('main h1')).toBeVisible();
}

/** The Indonesian input of a translated field, by its field group. */
const indonesian = (page: Page, name: string) => page.locator(`[name="${name}.id"]`);

async function addQuestion(page: Page, topic: string, question: string): Promise<void> {
    const dialog = page.getByRole('dialog', { name: 'Tambah pertanyaan' });
    await expect(dialog).toBeVisible();

    const choice = dialog.getByRole('combobox', { name: /^Topik/ });
    if ((await choice.count()) > 0) {
        await choice.click();
        await page.getByRole('option', { name: 'Tulis topik baru' }).click();
    }
    await indonesian(page, 'topic').fill(topic);
    await indonesian(page, 'question').fill(question);
    await indonesian(page, 'answer').fill('Lihat halaman Jadwal.');
    await dialog.getByRole('button', { name: 'Simpan pertanyaan' }).click();
    await expect(dialog).toBeHidden();
}

function scenarios(label: string, resolveSchool: () => School): void {
    // The tests of one school change the same lists, so they run one after another.
    test.describe(label, () => {
        test.describe.configure({ mode: 'serial' });

        let school: School;
        let admin: TestAccount;

        test.beforeAll(() => {
            school = resolveSchool();
            admin = createAccount(school.slug, { role: 'admin-sekolah' });
        });

        test('a question added in the dialog shows in the list and can be moved', async ({ page }) => {
            const topic = unique('Topik');
            const [first, second] = [unique('Apa syaratnya'), unique('Kapan dibuka')];

            await signIn(page, school, admin);
            await open(page, school, '/admin/situs/tanya-jawab');
            await page.getByRole('button', { name: 'Tambah pertanyaan', exact: true }).first().click();
            await addQuestion(page, topic, first);

            const section = page.getByRole('region', { name: topic });
            await expect(section.getByText(first)).toBeVisible();

            // The next question of the same topic starts with that topic chosen.
            await section.getByRole('button', { name: 'Tambah ke topik ini' }).click();
            await indonesian(page, 'question').fill(second);
            await indonesian(page, 'answer').fill('Bulan depan.');
            await page.getByRole('button', { name: 'Simpan pertanyaan' }).click();
            await expect(section.getByRole('listitem')).toHaveCount(2);

            // The list moves at once; the reload below must wait until the new order is stored.
            const stored = page.waitForResponse((response) => response.request().method() === 'PUT');
            await section.getByRole('button', { name: `Pindah ke atas: ${second}` }).click();
            await stored;
            await expect(section.getByRole('listitem').first()).toContainText(second);
            await page.reload();
            await expect(section.getByRole('listitem').first()).toContainText(second);
        });

        test('the add address opens the dialog, and closing it leads back to the list', async ({ page }) => {
            await signIn(page, school, admin);
            await open(page, school, '/admin/situs/tanya-jawab/tambah');
            const dialog = page.getByRole('dialog', { name: 'Tambah pertanyaan' });
            await expect(dialog).toBeVisible();

            // Without an Indonesian text nothing is saved and the dialog stays.
            await dialog.getByRole('button', { name: 'Simpan pertanyaan' }).click();
            await expect(dialog.getByText('Isi pertanyaan dulu.')).toBeVisible();

            await dialog.getByRole('button', { name: 'Batal' }).last().click();
            await expect(dialog).toBeHidden();
            await expect(page).toHaveURL(/\/admin\/situs\/tanya-jawab$/);
        });

        test('a news item added in the dialog shows in the list', async ({ page }) => {
            const text = unique('Kabar sekolah');

            await signIn(page, school, admin);
            await open(page, school, '/admin/situs/berita-singkat');
            await page.getByRole('button', { name: 'Tambah berita', exact: true }).first().click();
            const dialog = page.getByRole('dialog', { name: 'Tambah berita singkat' });
            await indonesian(page, 'text').fill(text);
            await dialog.getByLabel('Tautan').fill('/jadwal');
            await dialog.getByRole('button', { name: 'Simpan berita' }).click();
            await expect(dialog).toBeHidden();

            const row = page.getByRole('listitem').filter({ hasText: text });
            await expect(row).toContainText('Tampil');
            await expect(row).toContainText('/jadwal');

            await row
                .getByRole('button', { name: new RegExp(`${text}$`) })
                .last()
                .click();
            await page.getByRole('menuitem', { name: 'Sembunyikan' }).click();
            await expect(row).toContainText('Disembunyikan');
        });

        test('the popup is saved and its preview opens on the home page', async ({ page }) => {
            const title = unique('Pengumuman');

            await signIn(page, school, admin);
            await open(page, school, '/admin/situs/popup');
            await indonesian(page, 'title').fill(title);
            await indonesian(page, 'body').fill('Kantor tutup besok.');
            await page.getByRole('button', { name: 'Simpan popup' }).click();
            await expect(page.getByText('Popup sudah disimpan.')).toBeVisible();

            const preview = page.waitForEvent('popup');
            await page.getByRole('link', { name: 'Lihat pratinjau' }).click();
            await expect((await preview).getByRole('dialog').getByRole('heading', { name: title })).toBeVisible();
        });

        for (const viewport of WIDTHS) {
            test(`the pages fit ${viewport.width} px without errors`, async ({ page }) => {
                await page.setViewportSize(viewport);
                const errors = watchErrors(page);

                await signIn(page, school, admin);

                const shot = async (name: string, fullPage = true) => {
                    if (SHOTS !== '') {
                        await page.screenshot({
                            path: `${SHOTS}/${school.slug}-${name}-${viewport.width}.png`,
                            fullPage,
                        });
                    }
                };

                for (const { path, title } of PAGES) {
                    await open(page, school, path);
                    await expect(page.locator('main h1')).toHaveText(title);
                    expect(await horizontalOverflow(page)).toEqual({ over: 0, wide: [] });
                    await shot(title.toLowerCase().replaceAll(' ', '-'));
                }

                await open(page, school, '/admin/situs/tanya-jawab/tambah');
                await expect(page.getByRole('dialog')).toBeVisible();
                expect(await horizontalOverflow(page)).toEqual({ over: 0, wide: [] });
                await shot('dialog', false);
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
