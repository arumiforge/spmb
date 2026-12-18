// Public site pages (R10, D-235; ported from the previous system's tests/e2e/situs.e2e.test.mjs): every page opens
// in each language the school offers, with its language, direction, heading, footer and SEO head; languages the
// school does not offer lead to the Indonesian page; the questions page stays hidden while off; the sitemap, robots
// file and share image answer for the school's own host. Runs on one school per preset (demo and umum) and only
// reads: what a page should show comes from the school's settings (situs-site fixture), never from fixed values.
// Browser tests run without the SSR server (INERTIA_SSR_ENABLED=false), so the "readable without JavaScript"
// scenario of the previous system is covered by the PHP SSR tests instead.
import {
    ALL_LANGUAGES,
    directionOf,
    localized,
    openPage,
    PAGES,
    prepareSchool,
    rawGet,
    SITUS_TARGETS,
    type SitusSchoolInfo,
    targetUrl,
    watchErrors,
} from '../support/situs.ts';
import { expect, test } from '../support/index.ts';

for (const target of SITUS_TARGETS) {
    test.describe(`public site, preset ${target.preset}`, () => {
        let school: SitusSchoolInfo;

        test.beforeAll(() => {
            school = prepareSchool(target);
        });

        test('every page opens in each language of the school with its heading, footer and SEO head', async ({
            page,
        }) => {
            const errors = watchErrors(page);

            for (const code of school.languages) {
                for (const path of PAGES) {
                    const address = targetUrl(target, localized(path, code));
                    const response = await page.goto(address);
                    expect(response?.status(), `${address} answers`).toBe(200);

                    const html = page.locator('html');
                    await expect(html, address).toHaveAttribute('lang', code);
                    await expect(html, address).toHaveAttribute('dir', directionOf(code));
                    await expect(page.locator('main h1').first(), address).toBeVisible();
                    await expect(page.locator('footer'), address).toContainText(school.name);

                    // The menu marks the page itself (the home page marks nothing else).
                    const current = page.locator('header nav a[aria-current="page"]');
                    await expect(current, address).toHaveCount(1);
                    expect(new URL((await current.getAttribute('href')) ?? '', address).pathname).toBe(
                        new URL(address).pathname,
                    );

                    // SEO head: canonical is the page itself; the share preview names the school and the language.
                    await expect(page.locator('link[rel="canonical"]'), address).toHaveAttribute('href', address);
                    await expect(page.locator('meta[name="description"]'), address).toHaveAttribute('content', /\S/);
                    await expect(page.locator('meta[property="og:title"]'), address).toHaveAttribute(
                        'content',
                        new RegExp(escapeRegExp(school.name)),
                    );
                    await expect(page.locator('meta[property="og:url"]'), address).toHaveAttribute('content', address);
                    await expect(page.locator('meta[property="og:locale"]'), address).toHaveAttribute(
                        'content',
                        new RegExp(`^${code}_`),
                    );
                    await expect(page.locator('meta[property="og:image"]'), address).toHaveAttribute(
                        'content',
                        new RegExp(`^${escapeRegExp(targetUrl(target, '/aset/situs/gambar-bagikan.png'))}`),
                    );
                    await expect(page.locator('meta[name="robots"]').first(), address).toHaveAttribute('content', /\S/);

                    // hreflang links: one per language plus x-default, only when the school has more than one.
                    const hreflangs = await page
                        .locator('head link[rel="alternate"][hreflang]')
                        .evaluateAll((links) => [...new Set(links.map((link) => link.getAttribute('hreflang')))]);
                    expect(hreflangs.sort(), address).toEqual(
                        school.languages.length > 1 ? [...school.languages, 'x-default'].sort() : [],
                    );
                }
            }

            expect(errors).toEqual([]);
        });

        test('a language the school does not offer leads to the Indonesian page', async () => {
            for (const code of ALL_LANGUAGES.filter((language) => language !== 'id')) {
                for (const path of PAGES) {
                    const response = await rawGet(target, localized(path, code));

                    if (school.languages.includes(code)) {
                        expect(response.status, `${code} ${path}`).toBe(200);
                    } else {
                        expect(response.status, `${code} ${path}`).toBe(302);
                        expect(new URL(String(response.headers.location), targetUrl(target)).pathname).toBe(path);
                    }
                }
            }
        });

        test('the questions page is hidden while it is switched off', async ({ page }) => {
            for (const code of school.languages) {
                const response = await openPage(page, target, localized('/tanya-jawab', code));
                expect(response?.status(), `${code} /tanya-jawab`).toBe(404);
            }

            await openPage(page, target, '/');
            await expect(page.locator('header a[href$="/tanya-jawab"]')).toHaveCount(0);
            await expect(page.locator('footer a[href$="/tanya-jawab"]')).toHaveCount(0);
        });

        test('the sitemap lists every page in every language of the school, on its own host', async () => {
            const response = await rawGet(target, '/sitemap.xml');
            expect(response.status).toBe(200);
            expect(response.headers['content-type']).toContain('xml');
            expect(response.headers['set-cookie']).toBeUndefined();

            const xml = response.body.toString('utf8');
            const locs = [...xml.matchAll(/<loc>([^<]+)<\/loc>/g)].map((match) => match[1]);
            const expected = school.languages.flatMap((code) =>
                PAGES.map((path) => targetUrl(target, localized(path, code))),
            );
            expect(locs.sort()).toEqual(expected.sort());
            expect(xml).not.toContain('/tanya-jawab');
        });

        test('robots.txt and the share image answer without a cookie', async () => {
            const robots = await rawGet(target, '/robots.txt');
            expect(robots.status).toBe(200);
            expect(robots.headers['content-type']).toContain('text/plain');
            expect(robots.headers['set-cookie']).toBeUndefined();

            const body = robots.body.toString('utf8');
            expect(body).toMatch(/^User-agent: \*$/m);
            // A sitemap line (indexable hosts only) points to this school's own sitemap.
            for (const [, sitemap] of body.matchAll(/^Sitemap: (\S+)$/gm)) {
                expect(sitemap).toBe(targetUrl(target, '/sitemap.xml'));
            }

            const image = await rawGet(target, '/aset/situs/gambar-bagikan.png');
            expect(image.status).toBe(200);
            expect(image.headers['content-type']).toBe('image/png');
            expect(image.headers['set-cookie']).toBeUndefined();
            expect(image.body.subarray(0, 8).toString('hex')).toBe('89504e470d0a1a0a');
        });

        test('the language switcher moves between the languages and Arabic reads right to left', async ({ page }) => {
            await openPage(page, target, '/jadwal');
            const switcher = page.locator('footer nav:has(a[hreflang]), footer nav:has([aria-current="true"])');

            if (school.languages.length < 2) {
                await expect(page.locator('footer a[hreflang]')).toHaveCount(0);
                await expect(page.locator('header a[hreflang]')).toHaveCount(0);

                return;
            }

            await expect(switcher).toHaveCount(1);

            for (const code of [...school.languages.filter((language) => language !== 'id'), 'id']) {
                await page.locator(`footer a[hreflang="${code}"]`).click();
                await expect(page).toHaveURL(targetUrl(target, localized('/jadwal', code)));
                await expect(page.locator('html')).toHaveAttribute('lang', code);
                await expect(page.locator('html')).toHaveAttribute('dir', directionOf(code));
                await expect(page.locator(`footer [aria-current="true"][lang="${code}"]`)).toBeVisible();
            }
        });

        test('the menu links open their pages', async ({ page }) => {
            await openPage(page, target, '/');
            await expect(page.locator('main h1').first()).toBeVisible();
            const links = page.locator('header nav a');
            const hrefs = await links.evaluateAll((anchors) => anchors.map((anchor) => anchor.getAttribute('href')));
            expect(hrefs.sort()).toEqual([...PAGES].sort());

            for (const href of hrefs) {
                await page.locator(`header nav a[href="${href}"]`).click();
                await expect(page).toHaveURL(targetUrl(target, href ?? '/'));
                await expect(page.locator(`header nav a[href="${href}"]`)).toHaveAttribute('aria-current', 'page');
                await expect(page.locator('main h1').first()).toBeVisible();
            }
        });
    });
}

function escapeRegExp(text: string): string {
    return text.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}
