// Public pages on a small phone (R10, D-235; ported from the previous system's tests/e2e/ponsel-360.e2e.test.mjs):
// at 360 px no public page scrolls sideways in any language of the school, tap targets stay on the screen and big
// enough, and the menu opens and leads to its pages (also right to left). 768 px (tablet) and 1920 px (wide desktop)
// are checked for sideways scrolling too. Each preset gets a school of its own with the ticker, a long news item,
// the questions page and footer links switched on, so the widest chrome is on the page while it is measured.
import type { Locator, Page } from '@playwright/test';

import {
    directionOf,
    horizontalOverflow,
    localized,
    openPage,
    ownTarget,
    PAGES,
    prepareSchool,
    QUIET_SITE,
    type SitusSchoolInfo,
    targetUrl,
    watchErrors,
} from '../support/situs.ts';
import { expect, test } from '../support/index.ts';

const SMALL_PHONE = { width: 360, height: 740 };
const WIDTHS = [
    { name: 'phone', width: 360, height: 740 },
    { name: 'tablet', width: 768, height: 1024 },
    { name: 'desktop', width: 1920, height: 1080 },
] as const;

const PHONE_PAGES = [...PAGES, '/tanya-jawab'];

const BUSY_SITE = {
    settings: {
        ...QUIET_SITE.settings,
        'site.ticker.enabled': true,
        'site.qna.enabled': true,
        'site.footer_links': [
            { label: 'Situs yayasan dengan nama yang cukup panjang untuk layar kecil', url: 'https://contoh.test/' },
            { label: 'Jadwal', url: '/jadwal' },
        ],
    },
    news: [
        {
            text: 'Pendaftaran gelombang pertama dibuka sampai akhir bulan; siapkan kartu keluarga, akta kelahiran, dan rapor terakhir sebelum datang ke sekolah.',
            text_en:
                'Registration for the first round is open until the end of the month; bring the family card, birth certificate and last report.',
            text_ar: 'التسجيل للدفعة الأولى مفتوح حتى نهاية الشهر؛ أحضروا بطاقة العائلة وشهادة الميلاد وآخر كشف درجات.',
            url: '/jadwal',
        },
        { text: 'Tes membaca Al-Quran', url: 'https://contoh.test/info-yang-sangat-panjang/tanpa-spasi/sama-sekali' },
    ],
    qna: [
        {
            topic: 'Pendaftaran',
            topic_en: 'Registration',
            topic_ar: 'التسجيل',
            question: 'Berkas apa saja yang perlu disiapkan sebelum mendaftar ke sekolah ini?',
            question_en: 'Which papers should be ready before registering at this school?',
            question_ar: 'ما المستندات التي يجب تجهيزها قبل التسجيل في هذه المدرسة؟',
            answer: 'Kartu keluarga, akta kelahiran, dan rapor terakhir.',
            answer_en: 'Family card, birth certificate and the last report.',
            answer_ar: 'بطاقة العائلة وشهادة الميلاد وآخر كشف درجات.',
        },
    ],
};

/**
 * Tap targets in this area that are off the screen or too small, e.g. `Jadwal (88x20)`. With `spacing` (WCAG 2.2
 * 2.5.8, minimum 24 px) a smaller target passes when a 24 px circle on its centre touches no other reachable tap
 * target, as for the footer's contact lines and the menu's close button; without it (the menu, 44 px) every target must be at least the minimum.
 */
async function smallTargets(area: Locator, minimum: number, spacing = false): Promise<string[]> {
    return area.locator('a:visible, button:visible').evaluateAll(
        (elements, [min, width, spaced]) => {
            // Targets a finger can reach: on the page and not covered, e.g. by the overlay of the open menu.
            const others = [...document.querySelectorAll('a, button')].flatMap((element) => {
                const box = element.getBoundingClientRect();
                const top = document.elementFromPoint(box.left + box.width / 2, box.top + box.height / 2);

                return box.width > 0 && box.height > 0 && top !== null && element.contains(top) ? [box] : [];
            });

            const spacedOut = (box: DOMRect): boolean => {
                const x = box.left + box.width / 2;
                const y = box.top + box.height / 2;

                return others.every((other) => {
                    if (other.left === box.left && other.top === box.top && other.width === box.width) {
                        return true; // the target itself
                    }

                    const dx = Math.max(other.left - x, 0, x - other.right);
                    const dy = Math.max(other.top - y, 0, y - other.bottom);

                    return Math.hypot(dx, dy) >= 12;
                });
            };

            return elements.flatMap((element) => {
                const box = element.getBoundingClientRect();
                const label =
                    (element.textContent ?? '').trim() || element.getAttribute('aria-label') || element.tagName;

                if (box.left < -1 || box.right > width + 1) {
                    return [`${label} off the screen (${Math.round(box.left)}..${Math.round(box.right)}px)`];
                }

                const small = box.height < min || box.width < min;

                return small && !(spaced && spacedOut(box))
                    ? [`${label} (${Math.round(box.width)}x${Math.round(box.height)})`]
                    : [];
            });
        },
        [minimum, SMALL_PHONE.width, spacing] as const,
    );
}

async function pageReady(page: Page): Promise<void> {
    await expect(page.locator('main h1').first()).toBeVisible();
}

for (const preset of ['demo', 'umum'] as const) {
    const target = ownTarget(preset, 'ponsel');

    test.describe(`public pages on phones, preset ${preset}`, () => {
        let school: SitusSchoolInfo;

        test.beforeAll(() => {
            school = prepareSchool(target, BUSY_SITE);
        });

        for (const size of WIDTHS) {
            test(`no public page scrolls sideways at ${size.width} px`, async ({ page }) => {
                await page.setViewportSize({ width: size.width, height: size.height });
                const errors = watchErrors(page);
                const problems: string[] = [];

                for (const code of school.languages) {
                    for (const path of PHONE_PAGES) {
                        const address = localized(path, code);
                        const response = await openPage(page, target, address);

                        if (response?.status() !== 200) {
                            problems.push(`${address}: answered ${response?.status()}`);
                            continue;
                        }

                        await pageReady(page);
                        const { over, wide } = await horizontalOverflow(page);

                        if (over > 0) {
                            problems.push(`${address}: ${over}px too wide: ${wide.join(', ')}`);
                        }
                    }
                }

                expect(problems, `pages too wide at ${size.width} px`).toEqual([]);
                expect(errors).toEqual([]);
            });
        }

        test('at 360 px the header buttons and footer links are on the screen and big enough to tap', async ({
            page,
        }) => {
            await page.setViewportSize(SMALL_PHONE);

            await openPage(page, target, '/jadwal');
            await pageReady(page);
            expect(
                await smallTargets(page.getByRole('region', { name: 'Berita singkat' }), 24, true),
                'ticker',
            ).toEqual([]);

            for (const code of school.languages) {
                await openPage(page, target, localized('/jadwal', code));
                await pageReady(page);

                await expect(page.locator('header nav[aria-label]').first()).toBeHidden();
                expect(await smallTargets(page.locator('header'), 24, true), `header ${code}`).toEqual([]);
                expect(await smallTargets(page.locator('footer'), 24, true), `footer ${code}`).toEqual([]);
            }
        });

        test('at 360 px the menu opens, its links are big enough and lead to their pages', async ({ page }) => {
            await page.setViewportSize(SMALL_PHONE);

            for (const code of school.languages) {
                await openPage(page, target, localized('/', code));
                await pageReady(page);
                await expect(page.locator('html')).toHaveAttribute('dir', directionOf(code));

                const menuButton = page.locator('header button[aria-haspopup="dialog"]');
                await expect(menuButton).toBeVisible();
                await menuButton.click();

                const sheet = page.getByRole('dialog');
                await expect(sheet).toBeVisible();
                // The site menu; the language switcher below it is a nav of its own (links with hreflang).
                const menu = sheet.locator('nav').filter({ hasNot: page.locator('[hreflang], [aria-current="true"]') });
                const links = menu.locator('a');
                await expect(links.first()).toBeInViewport({ ratio: 1 }); // the sheet has slid in
                const hrefs = await links.evaluateAll((anchors) =>
                    anchors.map((anchor) => anchor.getAttribute('href')),
                );
                expect(hrefs.sort()).toEqual(PHONE_PAGES.map((path) => localized(path, code)).sort());
                expect(await smallTargets(menu, 44), `menu ${code}`).toEqual([]);
                expect(await smallTargets(sheet, 24, true), `menu sheet ${code}`).toEqual([]);

                const schedule = localized('/jadwal', code);
                await menu.locator(`a[href="${schedule}"]`).click();
                await expect(page).toHaveURL(targetUrl(target, schedule));
                await expect(page.getByRole('dialog')).toHaveCount(0);
                await pageReady(page);
            }
        });

        test('at 1920 px the menu sits in the header and the menu button is hidden', async ({ page }) => {
            await page.setViewportSize({ width: 1920, height: 1080 });
            await openPage(page, target, '/persyaratan');
            await pageReady(page);

            await expect(page.locator('header nav a[aria-current="page"]')).toBeVisible();
            await expect(page.locator('header button[aria-haspopup="dialog"]')).toBeHidden();
        });
    });
}
