// Tanya Asisten on the public website (R18, D-110): the button in the corner, the quick choices and the search of
// Tanya Jawab against the real server, and AI answers mocked in the browser: no AI service is ever called. Each
// preset has a school of its own (ownTarget), so the button never shows up in other specs. The server allows six
// questions a minute from one address per school, so most questions here are answered by the mock.
// ASISTEN_SHOTS=<folder> also saves pictures of the button and the panel.
import path from 'node:path';

import type { Page } from '@playwright/test';

import { openRegistration } from '../support/daftar.ts';
import { expect, fixture, test } from '../support/index.ts';
import {
    horizontalOverflow,
    localized,
    openPage,
    ownTarget,
    prepareSchool,
    QUIET_SITE,
    targetUrl,
    watchErrors,
} from '../support/situs.ts';

const DESKTOP = { width: 1280, height: 800 };
const PHONE = { width: 360, height: 740 };
const WHATSAPP = 'https://wa.me/6281200000000';
const ASK = '**/asisten/tanya';

interface MockAnswer {
    kind: string;
    text: string;
    canAskAi?: boolean;
    showWhatsapp?: boolean;
    conversation?: string | null;
}

async function shot(page: Page, name: string): Promise<void> {
    const folder = process.env.ASISTEN_SHOTS;

    if (folder) {
        await page.waitForTimeout(400);
        await page.screenshot({ path: path.join(folder, `${name}.png`) });
    }
}

/** The names of everything the browser keeps for the site: cookies and web storage. */
async function storedNames(page: Page): Promise<string[]> {
    const cookies = (await page.context().cookies()).map((cookie) => cookie.name);
    const storage = await page.evaluate(() => [...Object.keys(localStorage), ...Object.keys(sessionStorage)]);

    return [...cookies, ...storage].sort();
}

/** Answers the questions of this page in the browser, and returns what the page sent. */
async function mockAnswers(page: Page, reply: (body: Record<string, unknown>) => MockAnswer): Promise<unknown[]> {
    const sent: unknown[] = [];

    await page.route(ASK, async (route) => {
        const body = route.request().postDataJSON() as Record<string, unknown>;
        sent.push(body);
        await route.fulfill({
            json: {
                source: null,
                related: [],
                canAskAi: false,
                showWhatsapp: false,
                masked: false,
                conversation: null,
                ...reply(body),
            },
        });
    });

    return sent;
}

for (const preset of ['demo', 'umum'] as const) {
    const target = ownTarget(preset, 'asisten');

    test.describe(`Tanya Asisten, preset ${preset}`, () => {
        test.describe.configure({ mode: 'serial' });

        test.beforeAll(() => {
            prepareSchool(target, {
                settings: {
                    ...QUIET_SITE.settings,
                    'site.qna.enabled': true,
                    'school.identity.whatsapp': '081200000000',
                    'school.languages': ['id', 'en', 'ar'],
                },
                news: [],
                qna: [
                    {
                        topic: 'Biaya',
                        question: 'Apakah ada biaya seragam uji?',
                        answer: 'Seragam uji **tidak** dipungut biaya. Lihat [Jadwal](/jadwal).',
                    },
                ],
            });
            fixture('asisten-site', { school: target.slug });
        });

        test('a page view sends nothing and sets no new cookie', async ({ page }) => {
            const requests: string[] = [];
            page.on('request', (request) => requests.push(new URL(request.url()).pathname));

            fixture('asisten-site', { school: target.slug, data: { widget: false } });
            await openPage(page, target);
            await expect(page.getByTestId('asisten-widget')).toHaveCount(0);
            await page.waitForLoadState('networkidle');
            const before = await storedNames(page);
            await page.context().clearCookies();
            requests.length = 0;

            fixture('asisten-site', { school: target.slug });
            await openPage(page, target);
            await expect(page.getByTestId('asisten-widget')).toBeVisible();
            await page.waitForLoadState('networkidle');

            expect(await storedNames(page)).toEqual(before);
            // Neither a question nor the code of the chat.
            expect(requests.filter((one) => /asisten/i.test(one))).toEqual([]);
        });

        for (const [device, viewport] of [
            ['desktop', DESKTOP],
            ['phone', PHONE],
        ] as const) {
            test.describe(device, () => {
                test.use(device === 'phone' ? { viewport, isMobile: true, hasTouch: true } : { viewport });

                test('quick choices and the search answer from the real server', async ({ page }) => {
                    const errors = watchErrors(page);

                    await openPage(page, target);
                    await shot(page, `${preset}-${device}-1-button`);
                    const button = page.getByTestId('asisten-widget').getByRole('button', { name: 'Tanya Asisten' });
                    await button.click();

                    const panel = page.getByRole('dialog', { name: 'Tanya Asisten' });
                    await expect(panel).toBeVisible();
                    await expect(panel.getByRole('heading', { name: 'Tanya Asisten' })).toBeFocused();
                    await expect(panel.getByText(/Jangan tulis NIK/)).toBeVisible();
                    await shot(page, `${preset}-${device}-2-open`);

                    await panel.getByRole('button', { name: 'Biaya' }).click();
                    await expect(panel.getByText(/Informasi biaya bisa berbeda/)).toBeVisible();
                    await expect(panel.getByRole('link', { name: /lewat WhatsApp/ })).toHaveAttribute('href', WHATSAPP);

                    await panel.getByLabel('Tulis pertanyaan Anda').fill('biaya seragam uji 3319012345678901');
                    await panel.getByLabel('Tulis pertanyaan Anda').press('Enter');
                    await expect(panel.getByText('biaya seragam uji [####]')).toBeVisible();
                    await expect(panel.getByText('Apakah ada biaya seragam uji?')).toBeVisible();
                    await expect(panel.getByText(/Nomor panjang dan alamat email disembunyikan/)).toBeVisible();
                    await shot(page, `${preset}-${device}-3-answer`);
                    expect(await horizontalOverflow(page)).toEqual({ over: 0, wide: [] });

                    // Every control is large enough for a finger.
                    for (const control of await panel.locator('button:visible, textarea:visible').all()) {
                        const box = await control.boundingBox();
                        expect(box?.height ?? 0).toBeGreaterThanOrEqual(44);
                        expect(box?.width ?? 0).toBeGreaterThanOrEqual(44);
                    }

                    await page.keyboard.press('Escape');
                    await expect(panel).toHaveCount(0);
                    await expect(button).toBeFocused();
                    expect(errors).toEqual([]);
                });

                test('a page choice opens the page, is counted, and the chat goes on', async ({ page }) => {
                    await openPage(page, target);
                    await page.getByTestId('asisten-widget').getByRole('button').click();
                    const panel = page.getByRole('dialog', { name: 'Tanya Asisten' });
                    await panel.getByRole('button', { name: 'Biaya' }).click();
                    await expect(panel.getByText(/Informasi biaya bisa berbeda/)).toBeVisible();
                    await panel.getByRole('button', { name: 'Pilihan cepat' }).click();

                    const counted = page.waitForRequest((request) => request.url().endsWith('/asisten/pilihan'));
                    await panel.getByRole('link', { name: 'Jadwal' }).click();
                    expect((await counted).postDataJSON()).toEqual({ id: 'bawaan-jadwal' });
                    await expect(page).toHaveURL(targetUrl(target, '/jadwal'));

                    if (device === 'phone') {
                        await expect(panel).toHaveCount(0);
                        await page.getByTestId('asisten-widget').getByRole('button').click();
                    }
                    await expect(panel.getByText(/Informasi biaya bisa berbeda/)).toBeVisible();
                });

                test('the AI answers only when asked to, with its label', async ({ page }) => {
                    const errors = watchErrors(page);
                    const sent = await mockAnswers(page, (body) =>
                        body.ai || body.conversation
                            ? {
                                  kind: 'ai',
                                  text: 'Ada **dua** cara:\n\n1. Daftar lewat website\n2. Datang ke [sekolah](/jadwal)\n\n[Situs lain](https://contoh.test)',
                                  showWhatsapp: true,
                                  conversation: 'uji-1',
                              }
                            : { kind: 'qna', text: 'Jawaban dari Tanya Jawab.', canAskAi: true },
                    );

                    await openPage(page, target);
                    await page.getByTestId('asisten-widget').getByRole('button').click();
                    const panel = page.getByRole('dialog', { name: 'Tanya Asisten' });
                    await panel.getByLabel('Tulis pertanyaan Anda').fill('bagaimana cara daftar?');
                    await panel.getByRole('button', { name: 'Kirim' }).click();
                    await expect(panel.getByText('Jawaban dari Tanya Jawab.')).toBeVisible();
                    await expect(panel.getByText(/Dijawab oleh AI/)).toHaveCount(0);

                    await panel.getByRole('button', { name: /Tanya AI/ }).click();
                    await expect(panel.getByText(/Dijawab oleh AI/)).toBeVisible();
                    await expect(panel.getByRole('listitem')).toHaveCount(2);
                    await expect(panel.getByRole('link', { name: 'Situs lain' })).toHaveCount(0);
                    await shot(page, `${preset}-${device}-4-ai`);

                    await panel.getByLabel('Tulis pertanyaan Anda').fill('kalau datang langsung?');
                    await panel.getByRole('button', { name: 'Kirim' }).click();
                    await expect(panel.getByText(/Dijawab oleh AI/)).toHaveCount(2);
                    expect(sent).toEqual([
                        { question: 'bagaimana cara daftar?' },
                        { question: 'bagaimana cara daftar?', ai: true },
                        { question: 'kalau datang langsung?', conversation: 'uji-1' },
                    ]);
                    expect(await horizontalOverflow(page)).toEqual({ over: 0, wide: [] });
                    expect(errors).toEqual([]);
                });

                test('the button never covers the footer or the form', async ({ page }) => {
                    openRegistration(target.slug);

                    for (const where of ['/', '/daftar', '/cek-status']) {
                        await openPage(page, target, where);
                        const button = page.getByTestId('asisten-widget').getByRole('button');
                        await expect(button).toBeVisible();
                        await page.evaluate(() => window.scrollTo(0, document.documentElement.scrollHeight));
                        await shot(page, `${preset}-${device}-5${where.replace('/', '-')}`);

                        // At the end of the page the button stands between the page and the footer. Measured in one
                        // go: the page may still be scrolling or growing.
                        await expect(async () => {
                            const gaps = await button.evaluate((element) => {
                                window.scrollTo({ top: document.documentElement.scrollHeight, behavior: 'instant' });
                                const box = element.getBoundingClientRect();
                                const main = document.querySelector('main')?.getBoundingClientRect();
                                const footer = document.querySelector('footer')?.getBoundingClientRect();

                                return {
                                    above: box.top - (main?.bottom ?? Infinity),
                                    below: (footer?.top ?? -Infinity) - box.bottom,
                                };
                            });
                            expect(gaps.above).toBeGreaterThanOrEqual(0);
                            expect(gaps.below).toBeGreaterThanOrEqual(0);
                        }).toPass({ timeout: 5000 });
                        expect(await horizontalOverflow(page)).toEqual({ over: 0, wide: [] });
                    }

                    await page.emulateMedia({ media: 'print' });
                    await expect(page.getByTestId('asisten-widget')).toBeHidden();
                });
            });
        }

        test('in Arabic the panel opens on the left and reads from the right', async ({ page }) => {
            const errors = watchErrors(page);
            await page.setViewportSize(DESKTOP);
            await openPage(page, target, localized('/', 'ar'));
            await page.getByTestId('asisten-widget').getByRole('button').click();

            const panel = page.getByTestId('asisten-panel');
            await expect(panel).toBeVisible();
            await expect(panel).toHaveCSS('direction', 'rtl');
            expect((await panel.boundingBox())?.x ?? 999).toBeLessThan(100);
            await panel.getByRole('button', { name: 'الرسوم' }).click();
            await expect(panel.locator('[data-from="assistant"]')).toHaveCount(2);
            await shot(page, `${preset}-arabic`);
            await page.setViewportSize(PHONE);
            await shot(page, `${preset}-arabic-phone`);
            expect(await horizontalOverflow(page)).toEqual({ over: 0, wide: [] });
            expect(errors).toEqual([]);
        });
    });
}
