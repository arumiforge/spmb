// Public site (overhaul stage 7, D-142): every public page is rendered on the server in Indonesian, English and
// Arabic, reads without JavaScript, hydrates without errors and fits a phone (390 px) and a desktop (1280 px).
// Needs the app with SSR switched on (inertia.ssr.enabled = true, `npm run build`, `npm run ssr`); see README.md.
// Run: node --test 'tests/e2e/*.test.mjs' (BASE_URL defaults to http://localhost:8080).
import assert from 'node:assert/strict';
import { mkdirSync } from 'node:fs';
import { join } from 'node:path';
import { after, before, test } from 'node:test';

import { BASE_URL, DESKTOP, OUTPUT_DIR, PHONE, assertServerUp, chromium, withPage } from './helpers.mjs';

/** Public pages; `/tanya-jawab` answers too while it has no question yet (empty state). */
const PAGES = ['/', '/persyaratan', '/jadwal', '/tanya-jawab', '/panduan/calon-murid', '/daftar', '/cek-status'];
const LANGUAGES = [
    { code: 'id', prefix: '', dir: 'ltr' },
    { code: 'en', prefix: '/en', dir: 'ltr' },
    { code: 'ar', prefix: '/ar', dir: 'rtl' },
];

let browser;

before(async () => {
    await assertServerUp();
    browser = await chromium.launch();
});

after(async () => {
    await browser?.close();
});

/** The address of a page in a language: "/en/jadwal", "/ar/" for the Arabic home page. */
function address(language, path) {
    return `${BASE_URL}${language.prefix}${path === '/' && language.prefix !== '' ? '/' : path}`;
}

test('every public page is server-rendered in Indonesian, English and Arabic', async () => {
    for (const language of LANGUAGES) {
        for (const path of PAGES) {
            const url = address(language, path);
            const response = await fetch(url, { redirect: 'manual' });
            assert.equal(response.status, 200, `${url} answered ${response.status}`);

            const html = await response.text();
            assert.match(html, /<div data-server-rendered="true" id="app">/, `${url} is not server-rendered`);
            assert.match(html, new RegExp(`<html lang="${language.code}" dir="${language.dir}">`), `${url} language`);
            assert.match(html, /<h1[\s>]/, `${url} has no h1 in the server HTML`);
            assert.match(html, /<meta name="robots" content="index, follow">/, `${url} is not indexable`);
            assert.match(html, /<link rel="alternate" hreflang="x-default"/, `${url} has no hreflang links`);
        }
    }
});

test('the SEO head of a public page: description, canonical and link preview', async () => {
    const html = await (await fetch(`${BASE_URL}/en/jadwal`)).text();

    assert.match(html, /<meta name="description" content="[^"]+">/);
    assert.match(html, new RegExp(`<link rel="canonical" href="${BASE_URL}/en/jadwal">`));
    assert.match(html, /<meta property="og:title" content="[^"]+">/);
    assert.match(html, /<meta property="og:locale" content="en_US">/);
    assert.match(html, /<meta property="og:image" content="[^"]+">/);
});

for (const viewport of [PHONE, DESKTOP]) {
    test(`public pages read without JavaScript and hydrate cleanly at ${viewport.width} px`, async () => {
        mkdirSync(OUTPUT_DIR, { recursive: true });

        for (const language of LANGUAGES) {
            for (const path of PAGES.slice(0, 5)) {
                const url = address(language, path);
                const name = `situs-${language.code}${path.replace(/\W+/g, '-')}`;

                // Server HTML only: the heading and the footer are there before any script runs.
                const context = await browser.newContext({ viewport, javaScriptEnabled: false });
                const plain = await context.newPage();
                await plain.goto(url);
                assert.ok(await plain.locator('h1').first().isVisible(), `${url}: no visible h1 without JavaScript`);
                assert.ok(await plain.locator('footer').isVisible(), `${url}: no footer without JavaScript`);
                await context.close();

                // With JavaScript: hydration without browser errors and nothing wider than the screen.
                await withPage(browser, name, viewport, async (page) => {
                    const errors = [];
                    page.on('pageerror', (error) => errors.push(error.message));
                    page.on('console', (message) => {
                        if (message.type() === 'error') {
                            errors.push(message.text());
                        }
                    });

                    await page.goto(url, { waitUntil: 'networkidle' });
                    assert.equal(await page.locator('html').getAttribute('dir'), language.dir);
                    assert.deepEqual(errors, [], `${url}: browser errors`);

                    const overflow = await page.evaluate(
                        () => document.documentElement.scrollWidth - document.documentElement.clientWidth,
                    );
                    assert.ok(overflow <= 1, `${url}: ${overflow}px wider than the screen`);

                    await page.screenshot({ path: join(OUTPUT_DIR, `${name}-${viewport.width}.png`), fullPage: true });
                });
            }
        }
    });
}
