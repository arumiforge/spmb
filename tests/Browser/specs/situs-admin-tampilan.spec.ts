// Staff pages for the look of the public website on both presets (R16, D-264; footer order ported from admin.e2e): a
// hidden home section disappears from the home page and comes back, a text of the school's own is added, an opening
// text and the menu follow the form, a moved footer link keeps its new place; the pages fit 1280 and 360 px.
import type { Page } from '@playwright/test';

import { createAccount, submitSignIn, type TestAccount } from '../support/auth.ts';
import { expect, test } from '../support/index.ts';
import {
    horizontalOverflow,
    openPage,
    ownTarget,
    prepareSchool,
    QUIET_SITE,
    watchErrors,
    type SitusTarget,
} from '../support/situs.ts';

/** Screenshots for the stage review land here when set (e.g. a scratchpad folder); none are taken otherwise. */
const SHOTS = process.env.SITUS_ADMIN_SCREENSHOTS ?? '';

const WIDTHS = [
    { width: 1280, height: 800 },
    { width: 360, height: 780 },
] as const;

const PAGES = [
    { path: '/admin/situs/beranda', title: 'Beranda' },
    { path: '/admin/situs/halaman', title: 'Persyaratan dan jadwal' },
    { path: '/admin/situs/footer', title: 'Menu dan kaki halaman' },
] as const;

async function open(page: Page, target: SitusTarget, path: string): Promise<void> {
    await openPage(page, target, path);
    await expect(page.locator('main h1')).toBeVisible();
}

const row = (page: Page, text: string) => page.getByRole('main').getByRole('listitem').filter({ hasText: text });

/** Chooses an entry of a row's menu. */
async function choose(page: Page, name: string, action: string): Promise<void> {
    await row(page, name)
        .getByRole('button', { name: new RegExp(`${name}$`) })
        .last()
        .click();
    await page.getByRole('menuitem', { name: action, exact: true }).click();
}

async function save(page: Page, button: string, message: string): Promise<void> {
    await page.getByRole('button', { name: button, exact: true }).click();
    await expect(page.getByText(message).first()).toBeVisible();
}

const saveHome = (page: Page) => save(page, 'Simpan halaman depan', 'Halaman depan sudah disimpan.');
const saveFooter = (page: Page) => save(page, 'Simpan menu dan kaki halaman', 'Menu dan kaki halaman sudah disimpan.');

async function addLink(page: Page, label: string, address: string): Promise<void> {
    const index = await page
        .getByRole('main')
        .getByRole('listitem')
        .filter({ hasText: /Tampil|Disembunyikan/ })
        .count();

    await page.getByRole('button', { name: 'Tambah tautan', exact: true }).click();
    await page.locator(`[name="links.${index}.label"]`).fill(label);
    await page.locator(`[name="links.${index}.url"]`).fill(address);
}

for (const preset of ['umum', 'demo'] as const) {
    // The tests of one school change the same settings, so they run one after another in a school of their own.
    test.describe(`website layout of a school on the ${preset} preset`, () => {
        test.describe.configure({ mode: 'serial' });

        const target = ownTarget(preset, 'situs-tampilan');
        let admin: TestAccount;

        test.beforeAll(() => {
            prepareSchool(target, {
                settings: { ...QUIET_SITE.settings, 'site.home_sections': null, 'site.menu': null },
                news: [],
                qna: [],
            });
            admin = createAccount(target.slug, { role: 'admin-sekolah' });
        });

        test.beforeEach(async ({ page }) => {
            await submitSignIn(page, target.host, admin.username, admin.password);
            await expect(page).toHaveURL(/\/dasbor$/);
        });

        test('a home section hidden by staff disappears from the public home page', async ({ page }) => {
            await openPage(page, target);
            await expect(page.getByTestId('home-section-steps')).toBeVisible();

            await open(page, target, '/admin/situs/beranda');
            await choose(page, 'Cara mendaftar', 'Sembunyikan');
            await expect(row(page, 'Cara mendaftar')).toContainText('Disembunyikan');

            await page.getByRole('button', { name: 'Tambah tulisan sendiri' }).click();
            await page.locator('[name="sections.4.title.id"]').fill('Tentang sekolah');
            await page.locator('[name="sections.4.body.id"]').fill('Belajar dengan gembira.');
            await saveHome(page);

            await openPage(page, target);
            await expect(page.getByTestId(/^home-section-text/)).toContainText('Belajar dengan gembira.');
            await expect(page.getByTestId('home-section-steps')).toHaveCount(0);

            // Back to the standard layout, after a question.
            await open(page, target, '/admin/situs/beranda');
            await page.getByRole('button', { name: 'Kembalikan ke susunan awal' }).click();
            await page.getByRole('alertdialog').getByRole('button', { name: 'Kembalikan ke susunan awal' }).click();
            await expect(row(page, 'Tentang sekolah')).toHaveCount(0);
            await saveHome(page);

            await openPage(page, target);
            await expect(page.getByTestId('home-section-steps')).toBeVisible();
            await expect(page.getByTestId(/^home-section-text/)).toHaveCount(0);
        });

        test('a text without content opens its row and says what to do', async ({ page }) => {
            await open(page, target, '/admin/situs/beranda');
            await page.getByRole('button', { name: 'Tambah tulisan sendiri' }).click();
            await choose(page, 'Tulisan baru', 'Tutup isian');
            await expect(page.locator('[name="sections.4.body.id"]')).toHaveCount(0);

            await page.getByRole('button', { name: 'Simpan halaman depan' }).click();
            await expect(page.getByText('Isi tulisannya dulu dalam bahasa Indonesia')).toBeVisible();
            const body = page.locator('[name="sections.4.body.id"]');
            await expect(body).toBeFocused();

            // The row stays open while the text is written.
            await body.pressSequentially('Halo');
            await expect(body).toHaveValue('Halo');
        });

        test('an opening text shows on the requirements page', async ({ page }) => {
            const intro = page.locator('[name="requirements_intro.id"]');

            await open(page, target, '/admin/situs/halaman');
            await intro.fill('Siapkan berkas asli dan salinannya.');
            await save(page, 'Simpan kalimat pembuka', 'Kalimat pembuka sudah disimpan.');
            await openPage(page, target, '/persyaratan');
            await expect(page.getByTestId('page-intro')).toHaveText('Siapkan berkas asli dan salinannya.');

            await open(page, target, '/admin/situs/halaman');
            await intro.fill('');
            await save(page, 'Simpan kalimat pembuka', 'Kalimat pembuka sudah disimpan.');
            await openPage(page, target, '/persyaratan');
            await expect(page.getByTestId('page-intro')).not.toContainText('Siapkan berkas asli dan salinannya.');
        });

        test('a page left out of the menu stays open by its address', async ({ page }) => {
            const inMenu = page.locator('header').getByRole('link', { name: 'Persyaratan', exact: true });

            await open(page, target, '/admin/situs/footer');
            // Other closed pages (Pengumuman without announcements) carry the same mark.
            await expect(
                page.locator('label', { hasText: 'Tanya jawab' }).getByText('Belum tampil', { exact: true }),
            ).toBeVisible();
            await page.getByRole('checkbox', { name: 'Persyaratan' }).click();
            await saveFooter(page);

            await openPage(page, target, '/persyaratan');
            await expect(page.locator('main h1')).toBeVisible();
            await expect(inMenu).toHaveCount(0);

            await open(page, target, '/admin/situs/footer');
            await page.getByRole('checkbox', { name: 'Persyaratan' }).click();
            await saveFooter(page);
            await openPage(page, target);
            await expect(inMenu.first()).toBeAttached();
        });

        test('a footer link moved down keeps its new place', async ({ page }) => {
            await page.setViewportSize({ width: 360, height: 780 });
            const links = page.getByRole('contentinfo').getByRole('link', { name: /^Tautan / });

            await open(page, target, '/admin/situs/footer');
            await addLink(page, 'Tautan satu', 'https://satu.example.org');
            await addLink(page, 'Tautan dua', 'https://dua.example.org');
            await addLink(page, 'Tautan tiga', 'https://tiga.example.org');
            await saveFooter(page);

            // With the keyboard, on a phone.
            await page.getByRole('button', { name: 'Pindah ke bawah: Tautan satu' }).focus();
            await page.keyboard.press('Enter');
            const rows = page.getByRole('list', { name: 'Tautan di kaki halaman' }).getByRole('listitem');
            await expect(rows.nth(1)).toContainText('Tautan satu');
            await saveFooter(page);

            await page.reload();
            await expect(rows.nth(0)).toContainText('Tautan dua');
            await expect(rows.nth(1)).toContainText('Tautan satu');
            await openPage(page, target);
            await expect(links).toContainText(['Tautan dua', 'Tautan satu', 'Tautan tiga']);

            // A hidden link leaves the website, a deleted one leaves the list too.
            await open(page, target, '/admin/situs/footer');
            await choose(page, 'Tautan tiga', 'Sembunyikan');
            await choose(page, 'Tautan dua', 'Hapus');
            await saveFooter(page);
            await openPage(page, target);
            await expect(links).toHaveCount(1);
            await expect(links).toContainText(['Tautan satu']);

            await open(page, target, '/admin/situs/footer');
            await choose(page, 'Tautan tiga', 'Hapus');
            await choose(page, 'Tautan satu', 'Hapus');
            await expect(page.getByText('Belum ada tautan pilihan sekolah')).toBeVisible();
            await saveFooter(page);
        });

        for (const viewport of WIDTHS) {
            test(`the pages fit ${viewport.width} px without errors`, async ({ page }) => {
                await page.setViewportSize(viewport);
                const errors = watchErrors(page);

                for (const { path, title } of PAGES) {
                    await open(page, target, path);
                    await expect(page.locator('main h1')).toHaveText(title);

                    // With the fields of a row open.
                    if (path.endsWith('beranda')) {
                        await page.getByRole('button', { name: 'Tambah tulisan sendiri' }).click();
                    }
                    if (path.endsWith('footer')) {
                        await page.getByRole('button', { name: 'Tambah tautan', exact: true }).click();
                    }

                    expect(await horizontalOverflow(page)).toEqual({ over: 0, wide: [] });
                    if (SHOTS !== '') {
                        const name = path.split('/').at(-1);
                        await page.screenshot({
                            path: `${SHOTS}/${preset}-tampilan-${name}-${viewport.width}.png`,
                            fullPage: true,
                        });
                    }
                }

                expect(errors).toEqual([]);
            });
        }
    });
}
