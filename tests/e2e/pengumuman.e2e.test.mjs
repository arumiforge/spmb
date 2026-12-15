// End to end: announcements (overhaul stage 13, D-156). Signed in as the demo Admin Sekolah, a general announcement
// is written on /admin/pengumuman/tambah (a draft), then approved with a publish time one to two minutes ahead. Until
// that time it is "Terjadwal" in the admin list, missing from /pengumuman and its address answers 404; once the time
// has passed (no command needed: visibility is decided at query time) it is on /pengumuman, its page opens and the
// admin list says "Tayang". At 1280 and 360 px the admin list, form and detail and the public list and detail open
// without browser errors and no wider than the screen (screenshots `pengumuman-*.png`). Finally the demo Panitia
// gets "akses ditolak" (403) on Pengumuman.
// Needs the demo install (`php spark spmb:install --demo`). Every run writes a new announcement with a unique title,
// so it can run again on the same database. It waits up to three minutes for the publish time.
// Run: node --test tests/e2e/pengumuman.e2e.test.mjs (BASE_URL defaults to http://localhost:8080).
import assert from 'node:assert/strict';
import { mkdirSync } from 'node:fs';
import { join } from 'node:path';
import { after, before, test } from 'node:test';

import { DEMO_ADMIN, DEMO_STAFF } from './fixtures.mjs';
import {
    BASE_URL,
    DESKTOP,
    OUTPUT_DIR,
    assertServerUp,
    byTestId,
    chromium,
    fitsTheScreen,
    open,
    signedInState,
    uniqueWord,
    withPage,
} from './helpers.mjs';

const SMALL_PHONE = { width: 360, height: 740 };
const TIME_ZONE = 'Asia/Jakarta';

let browser;
/** Signed-in cookies of the demo Admin Sekolah: one sign-in for the whole file (the sign-in form is rate limited). */
let admin;
/** Filled by the main scenario, used by the page checks (they fall back to the first rows otherwise). */
const found = { id: '', slug: '', title: '' };

before(async () => {
    await assertServerUp();
    browser = await chromium.launch();
    admin = { storageState: await signedInState(browser, DEMO_ADMIN) };
});

after(async () => {
    await browser?.close();
});

async function shoot(page, name, viewport) {
    mkdirSync(OUTPUT_DIR, { recursive: true });
    await page.screenshot({ path: join(OUTPUT_DIR, `pengumuman-${name}-${viewport.width}.png`), fullPage: true });
}

/** Opens a page, checks the answer and waits for its heading. */
async function visit(page, path) {
    const response = await open(page, path);
    assert.equal(response?.status(), 200, `GET ${path} answered ${response?.status()}`);
    await page.locator('main h1').first().waitFor();
}

/** 'YYYY-MM-DDTHH:MM' (a datetime-local value) in the school's time zone. */
function localInput(date) {
    return date.toLocaleString('sv-SE', { timeZone: TIME_ZONE, hour12: false }).replace(' ', 'T').slice(0, 16);
}

/** The status and body of a page fetched without a browser (no cookies: what a visitor gets). */
async function fetchPage(path) {
    const response = await fetch(new URL(path, BASE_URL), { redirect: 'manual' });

    return { status: response.status, body: await response.text() };
}

test('an approved announcement stays hidden until its publish time, then appears', { timeout: 360_000 }, async () => {
    found.title = `Pengumuman Uji ${uniqueWord()}`;
    // The start of the minute after next: one to two minutes from now (the form works in whole minutes).
    const publishAt = new Date(Math.ceil(Date.now() / 60_000) * 60_000 + 60_000);

    await withPage(
        browser,
        'pengumuman-tulis',
        DESKTOP,
        async (page) => {
            await visit(page, '/admin/pengumuman/tambah');
            await page.locator('input[name="title"]').fill(found.title);
            await page.locator('textarea[name="body"]').fill('Ini pengumuman uji otomatis.\n\nBawa **map biru** saat datang.');
            await page.getByRole('button', { name: 'Simpan draf' }).click();
            await page.waitForURL(/\/admin\/pengumuman\/\d+$/);
            await page.locator('#app[data-ready="true"]').waitFor({ state: 'attached' });
            found.id = new URL(page.url()).pathname.match(/(\d+)$/)[1];

            const address = await page.getByText(/^\/pengumuman\//).first().innerText();
            found.slug = address.replace('/pengumuman/', '').trim();
            assert.match(found.slug, /^pengumuman-uji-/, 'the address comes from the title');

            // Approve with a publish time ahead.
            await page.getByRole('button', { name: 'Setujui dan jadwalkan' }).click();
            const dialog = page.getByRole('dialog');
            await dialog.waitFor();
            await dialog.locator('input[type="datetime-local"]').fill(localInput(publishAt));
            await dialog.getByRole('button', { name: 'Setujui', exact: true }).click();
            await dialog.waitFor({ state: 'hidden' });
            await byTestId(page, 'state-hint').getByText(/sudah disetujui dan tampil otomatis/).waitFor();

            // The admin list says when it will appear.
            await visit(page, `/admin/pengumuman?q=${encodeURIComponent(found.title)}`);
            await page.locator('main').getByText(/^Terjadwal \d/).locator('visible=true').first().waitFor();
        },
        admin,
    );

    // Before the publish time: not in the list, its address answers 404 in every language.
    assert.ok(Date.now() < publishAt.getTime() - 2_000, 'the scenario reached the public check before the publish time');
    const early = await fetchPage('/pengumuman');
    assert.equal(early.status, 200);
    assert.ok(!early.body.includes(found.title), 'a scheduled announcement is not on /pengumuman yet');

    for (const prefix of ['', '/en', '/ar']) {
        const detail = await fetchPage(`${prefix}/pengumuman/${found.slug}`);
        assert.equal(detail.status, 404, `${prefix}/pengumuman/<slug> answered ${detail.status} before the publish time`);
    }

    // After the publish time it appears without any command.
    const deadline = publishAt.getTime() + 60_000;
    let listed = false;

    while (!listed && Date.now() < deadline) {
        await new Promise((resolve) => setTimeout(resolve, 5_000));
        listed = Date.now() >= publishAt.getTime() && (await fetchPage('/pengumuman')).body.includes(found.title);
    }

    assert.ok(listed, 'the announcement appears on /pengumuman after its publish time');

    await withPage(browser, 'pengumuman-publik', DESKTOP, async (page) => {
        await visit(page, '/pengumuman');
        await page.locator('header').getByRole('link', { name: 'Pengumuman' }).first().waitFor();
        await byTestId(page, 'announcements').getByRole('link', { name: found.title, exact: true }).click();
        await page.waitForURL(new RegExp(`/pengumuman/${found.slug}$`));
        await page.locator('#app[data-ready="true"]').waitFor({ state: 'attached' });
        assert.equal(await page.locator('main h1').innerText(), found.title);
        await page.locator('main strong').getByText('map biru').waitFor();
    });

    await withPage(
        browser,
        'pengumuman-tayang',
        DESKTOP,
        async (page) => {
            await visit(page, `/admin/pengumuman?q=${encodeURIComponent(found.title)}`);
            await page.locator('main').getByText('Tayang', { exact: true }).locator('visible=true').first().waitFor();
        },
        admin,
    );
});

for (const viewport of [DESKTOP, SMALL_PHONE]) {
    test(`announcement pages render cleanly at ${viewport.width}px`, async () => {
        const errors = [];
        const watch = (page) => {
            page.on('pageerror', (error) => errors.push(`page error: ${error.message}`));
            page.on('console', (message) => {
                if (message.type() === 'error') {
                    errors.push(`console error: ${message.text()}`);
                }
            });
        };

        await withPage(
            browser,
            `pengumuman-admin-${viewport.width}`,
            viewport,
            async (page) => {
                watch(page);

                if (found.id === '') {
                    await visit(page, '/admin/pengumuman');
                    const hrefs = await page.locator('main a[href]').evaluateAll((links) => links.map((link) => link.href));
                    found.id = hrefs.map((href) => href.match(/\/admin\/pengumuman\/(\d+)$/)?.[1]).find(Boolean) ?? '';
                }

                const pages = [
                    ['daftar', '/admin/pengumuman'],
                    ['tulis', '/admin/pengumuman/tambah'],
                    ['detail', `/admin/pengumuman/${found.id}`],
                    ['ubah', `/admin/pengumuman/${found.id}/ubah`],
                ];

                for (const [slug, path] of pages) {
                    assert.ok(!path.includes('//') && !path.endsWith('/'), `no announcement for ${slug}`);
                    await visit(page, path);
                    await shoot(page, slug, viewport);
                    await fitsTheScreen(page, path);
                }
            },
            admin,
        );

        await withPage(browser, `pengumuman-publik-${viewport.width}`, viewport, async (page) => {
            watch(page);
            await visit(page, '/pengumuman');
            await shoot(page, 'publik', viewport);
            await fitsTheScreen(page, '/pengumuman');

            const href = found.slug !== '' ? `/pengumuman/${found.slug}` : await byTestId(page, 'announcements').locator('a').first().getAttribute('href');
            await visit(page, href);
            await shoot(page, 'publik-detail', viewport);
            await fitsTheScreen(page, href);

            await visit(page, '/ar/pengumuman');
            assert.equal(await page.locator('html').getAttribute('dir'), 'rtl');
            await shoot(page, 'publik-ar', viewport);
            await fitsTheScreen(page, '/ar/pengumuman');
        });

        assert.deepEqual(errors, [], `browser errors at ${BASE_URL}`);
    });
}

test('Panitia may not open Pengumuman', async () => {
    const staff = { storageState: await signedInState(browser, DEMO_STAFF) };

    await withPage(
        browser,
        'pengumuman-panitia',
        DESKTOP,
        async (page) => {
            const response = await page.goto(new URL('/admin/pengumuman', BASE_URL).toString());
            assert.equal(response?.status(), 403, `GET /admin/pengumuman answered ${response?.status()} for the Panitia`);
            assert.match(page.url(), /\/admin\/akses-ditolak/);
        },
        staff,
    );
});
