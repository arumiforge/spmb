// Site chrome of the public pages (R10, D-104, D-105, D-235; ported from the previous system's
// tests/e2e/situs.e2e.test.mjs): the news ticker, the home page popup (once per version, remembered in the browser
// only, never in a cookie), the footer's contacts and "Tautan" links, and the questions page once it is switched on.
// Each preset gets a school of its own (ownTarget), so changing its settings never reaches the read-only specs; the
// tests of one school run one after the other and start from QUIET_SITE.
import type { Page } from '@playwright/test';

import {
    localized,
    openPage,
    ownTarget,
    prepareSchool,
    QUIET_SITE,
    type SitusSchoolInfo,
    type SitusSiteData,
    targetUrl,
    watchErrors,
} from '../support/situs.ts';
import { expect, test } from '../support/index.ts';

/** Settings and rows on top of QUIET_SITE. */
function site(data: SitusSiteData): SitusSiteData {
    return {
        settings: { ...QUIET_SITE.settings, ...data.settings },
        news: data.news ?? QUIET_SITE.news,
        qna: data.qna ?? QUIET_SITE.qna,
    };
}

async function cookieNames(page: Page): Promise<string[]> {
    return (await page.context().cookies()).map((cookie) => cookie.name).sort();
}

for (const preset of ['demo', 'umum'] as const) {
    const target = ownTarget(preset, 'chrome');

    test.describe(`site chrome, preset ${preset}`, () => {
        test.describe.configure({ mode: 'serial' });

        let school: SitusSchoolInfo;

        test.beforeAll(() => {
            school = prepareSchool(target, QUIET_SITE);
        });

        test('the news ticker shows the news on every page, steps through them and can be paused', async ({ page }) => {
            prepareSchool(
                target,
                site({
                    settings: { 'site.ticker.enabled': true },
                    news: [
                        { text: 'Berita uji pertama', text_en: 'First test news', url: '/jadwal' },
                        { text: 'Berita uji kedua', text_en: 'Second test news', url: 'https://contoh.test/info' },
                        { text: 'Berita uji tersembunyi', is_active: false },
                    ],
                }),
            );
            const errors = watchErrors(page);

            await openPage(page, target, '/jadwal');
            const ticker = page.getByRole('region', { name: 'Berita singkat' });
            await expect(ticker).toBeVisible();
            await expect(ticker).toContainText('Berita uji pertama');
            await expect(ticker.getByRole('link')).toHaveAttribute('href', '/jadwal');

            const pause = ticker.getByRole('button', { name: 'Hentikan pergantian berita' });
            await pause.click();
            const play = ticker.getByRole('button', { name: 'Putar pergantian berita' });
            await expect(play).toHaveAttribute('aria-pressed', 'true');

            await ticker.getByRole('button', { name: 'Berita berikutnya' }).click();
            await expect(ticker).toContainText('Berita uji kedua');
            await expect(ticker.getByRole('link')).toHaveAttribute('target', '_blank');
            await expect(ticker.getByRole('link')).toHaveAttribute('rel', 'noopener');

            await ticker.getByRole('button', { name: 'Berita berikutnya' }).click();
            await expect(ticker).toContainText('Berita uji pertama');
            await expect(page.getByText('Berita uji tersembunyi')).toHaveCount(0);

            await play.click();
            await expect(ticker.getByRole('button', { name: 'Hentikan pergantian berita' })).toHaveAttribute(
                'aria-pressed',
                'false',
            );

            await openPage(page, target, '/');
            await expect(page.getByRole('region', { name: 'Berita singkat' })).toContainText('Berita uji');

            if (school.languages.includes('en')) {
                await openPage(page, target, localized('/jadwal', 'en'));
                await expect(page.getByRole('region', { name: 'Short news' })).toContainText('First test news');
            }

            prepareSchool(target, site({ settings: { 'site.ticker.enabled': false }, news: [{ text: 'Berita uji' }] }));
            await openPage(page, target, '/jadwal');
            await expect(page.locator('main h1').first()).toBeVisible();
            await expect(page.getByRole('region', { name: 'Berita singkat' })).toHaveCount(0);

            expect(errors).toEqual([]);
        });

        test('the popup opens on the home page once per version and is remembered without a cookie', async ({
            page,
        }) => {
            prepareSchool(
                target,
                site({
                    settings: {
                        'site.popup.enabled': true,
                        'site.popup.title': 'Pengumuman uji',
                        'site.popup.body': 'Isi pengumuman uji.',
                    },
                }),
            );
            const errors = watchErrors(page);

            await openPage(page, target, '/jadwal');
            await expect(page.locator('main h1').first()).toBeVisible();
            await page.waitForTimeout(1000);
            await expect(page.getByRole('dialog')).toHaveCount(0);

            await openPage(page, target, '/');
            const dialog = page.getByRole('dialog', { name: 'Pengumuman uji' });
            await expect(dialog).toBeVisible();
            await expect(dialog).toContainText('Isi pengumuman uji.');
            const cookiesBefore = await cookieNames(page);

            await dialog.getByRole('button', { name: 'Tutup', exact: true }).click();
            await expect(dialog).toHaveCount(0);
            const seen = await page.evaluate(() => window.localStorage.getItem('spmb-popup'));
            expect(JSON.parse(seen ?? 'null')).toMatchObject({ v: expect.any(Number), d: expect.any(String) });
            expect(await cookieNames(page)).toEqual(cookiesBefore);

            await page.reload();
            await expect(page.locator('main h1').first()).toBeVisible();
            await page.waitForTimeout(1000);
            await expect(page.getByRole('dialog')).toHaveCount(0);

            // A changed popup is a new version: it shows once more, and the X button closes it too.
            prepareSchool(
                target,
                site({ settings: { 'site.popup.enabled': true, 'site.popup.title': 'Pengumuman uji baru' } }),
            );
            await page.reload();
            const changed = page.getByRole('dialog', { name: 'Pengumuman uji baru' });
            await expect(changed).toBeVisible();
            await changed.getByRole('button', { name: 'Tutup pengumuman' }).click();
            await expect(changed).toHaveCount(0);

            expect(errors).toEqual([]);
        });

        test('the footer shows the contacts and the links of the school', async ({ page }) => {
            prepareSchool(
                target,
                site({
                    settings: {
                        'school.identity.address': 'Jalan Uji Nomor 1',
                        'school.identity.phone': '0291 000 111',
                        'school.identity.whatsapp': '0812 0000 1111',
                        'school.identity.email': 'uji@contoh.test',
                        'site.footer_links': [
                            { label: 'Situs uji', url: 'https://contoh.test/' },
                            { label: 'Jadwal uji', url: '/jadwal' },
                            { label: 'Tautan tersembunyi', url: '/persyaratan', active: false },
                            { label: 'Tautan berbahaya', url: 'javascript:alert(1)' },
                        ],
                    },
                }),
            );

            await openPage(page, target, '/persyaratan');
            const footer = page.locator('footer');
            await expect(footer).toContainText(school.name);
            await expect(footer).toContainText('Jalan Uji Nomor 1');
            await expect(footer.locator('a[href^="tel:"]')).toContainText('0291 000 111');
            const whatsapp = footer.locator('a[href^="https://wa.me/"]', { hasText: '0812 0000 1111' });
            await expect(whatsapp).toHaveAttribute('href', 'https://wa.me/6281200001111');
            await expect(whatsapp).toHaveAttribute('target', '_blank');
            await expect(footer.locator('a[href="mailto:uji@contoh.test"]')).toBeVisible();

            const external = footer.getByRole('link', { name: /Situs uji/ });
            await expect(external).toHaveAttribute('href', 'https://contoh.test/');
            await expect(external).toHaveAttribute('target', '_blank');
            await expect(external).toHaveAttribute('rel', 'noopener');
            await expect(footer.getByRole('link', { name: 'Jadwal uji' })).toHaveAttribute('href', '/jadwal');
            await expect(footer.getByText('Tautan tersembunyi')).toHaveCount(0);
            await expect(footer.getByText('Tautan berbahaya')).toHaveCount(0);

            await footer.getByRole('link', { name: 'Jadwal uji' }).click();
            await expect(page).toHaveURL(targetUrl(target, '/jadwal'));

            // Without stored links the column lists the guide page of the menu.
            prepareSchool(target, QUIET_SITE);
            await openPage(page, target, '/');
            await expect(page.locator('footer a[href="/panduan-pendaftaran"]')).toHaveCount(1);
            await expect(page.locator('footer').getByText('Jadwal uji')).toHaveCount(0);
        });

        test('the questions page opens once it is switched on and lists only published questions', async ({ page }) => {
            prepareSchool(
                target,
                site({
                    settings: { 'site.qna.enabled': true },
                    qna: [
                        { topic: 'Pendaftaran', question: 'Kapan pendaftaran uji dibuka?', answer: 'Jawaban uji.' },
                        {
                            topic: 'Pendaftaran',
                            question: 'Pertanyaan uji belum terbit?',
                            answer: 'Belum.',
                            is_published: false,
                        },
                    ],
                }),
            );
            const errors = watchErrors(page);

            await openPage(page, target, '/');
            await expect(page.locator('main h1').first()).toBeVisible();
            await expect(page.locator('footer a[href="/tanya-jawab"]')).toHaveCount(1);

            const response = await openPage(page, target, '/tanya-jawab');
            expect(response?.status()).toBe(200);
            const question = page.getByTestId('qna-question').filter({ hasText: 'Kapan pendaftaran uji dibuka?' });
            await expect(question).toBeVisible();
            await expect(page.getByText('Pertanyaan uji belum terbit?')).toHaveCount(0);
            await question.locator('summary').click();
            await expect(question.getByText('Jawaban uji.')).toBeVisible();
            await expect(page.locator('header nav a[href="/tanya-jawab"]')).toHaveAttribute('aria-current', 'page');
            expect(errors).toEqual([]);

            prepareSchool(target, QUIET_SITE);
            const hidden = await openPage(page, target, '/tanya-jawab');
            expect(hidden?.status()).toBe(404);
        });
    });
}
