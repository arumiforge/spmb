// End to end: the wave 1 pages on a small phone (overhaul stage 11). At 360×740 every page of the wave 1 path opens
// without browser errors and no wider than the screen, and a screenshot goes to tests/e2e/output/ponsel-360-*.png.
// Public: /, /persyaratan, /jadwal, /tanya-jawab, /daftar (class choice, then the first form step after choosing
// Kelas Reguler) and /cek-status. Staff, signed in once as the demo Admin Sekolah: the dashboard, Data Pendaftar
// (as cards), one applicant's detail, Periksa Berkas, Sesi Tes, Peserta Tes, Riwayat Jadwal and Kehadiran Tes.
// Every page is checked even when an earlier one fails; the failure lists each page that is too wide with the widest
// elements that stick out, so one run shows everything to fix. Creates nothing.
// Needs the demo install (`php spark spmb:install --demo`). Run: node --test tests/e2e/ponsel-360.e2e.test.mjs
// (BASE_URL defaults to http://localhost:8080).
import assert from 'node:assert/strict';
import { mkdirSync } from 'node:fs';
import { join } from 'node:path';
import { after, before, test } from 'node:test';

import { DEMO_ADMIN } from './fixtures.mjs';
import { BASE_URL, OUTPUT_DIR, assertServerUp, chromium, open, signedInState, withPage } from './helpers.mjs';
import { chooseClass } from './register.mjs';

const SMALL_PHONE = { width: 360, height: 740 };

let browser;
let admin;

before(async () => {
    await assertServerUp();
    browser = await chromium.launch();
    admin = { storageState: await signedInState(browser, DEMO_ADMIN) };
});

after(async () => {
    await browser?.close();
});

/**
 * How far the page sticks out past the screen, with the outermost elements that reach past its right edge (or its
 * left edge in Arabic): "div.flex.gap-2 (412px)". Elements inside a sideways scroller of their own are fine.
 */
async function overflowOf(page) {
    return page.evaluate(() => {
        const width = window.innerWidth;
        const over = document.documentElement.scrollWidth - width;
        const scrolls = (element) => {
            for (let node = element.parentElement; node && node !== document.body; node = node.parentElement) {
                const style = getComputedStyle(node);
                if (['auto', 'scroll', 'hidden', 'clip'].includes(style.overflowX)) {
                    return true;
                }
            }

            return false;
        };
        const wide = [];

        if (over > 1) {
            for (const element of document.body.querySelectorAll('*')) {
                const box = element.getBoundingClientRect();
                if (box.width === 0 || (box.right <= width + 1 && box.left >= -1) || scrolls(element)) {
                    continue;
                }
                const parent = element.parentElement?.getBoundingClientRect();
                if (parent && parent.right > width + 1 && parent.left < width) {
                    continue; // its parent is listed already
                }
                const classes = [...element.classList].slice(0, 4).join('.');
                wide.push(`${element.tagName.toLowerCase()}${classes ? `.${classes}` : ''} (${Math.round(box.right)}px)`);
            }
        }

        return { over, wide: wide.slice(0, 5) };
    });
}

/** Checks one page: answer, no wider than the screen, screenshot. Returns a problem line or null. */
async function check(page, slug, label) {
    await page.locator('main h1, h1').first().waitFor();
    mkdirSync(OUTPUT_DIR, { recursive: true });
    await page.screenshot({ path: join(OUTPUT_DIR, `ponsel-360-${slug}.png`), fullPage: true });
    const { over, wide } = await overflowOf(page);

    return over > 1 ? `${label}: ${over}px wider than the screen; sticking out: ${wide.join(', ') || '?'}` : null;
}

/** Opens a page and checks it; a page that does not answer 200 is a problem too. */
async function visit(page, path, slug, problems) {
    const response = await open(page, path);
    if (response?.status() !== 200) {
        problems.push(`${path}: answered ${response?.status()}`);

        return;
    }
    const problem = await check(page, slug, path);
    if (problem) {
        problems.push(problem);
    }
}

/** Collects page errors and console errors of the page. */
function watchErrors(page) {
    const errors = [];
    page.on('pageerror', (error) => errors.push(`page error: ${error.message}`));
    page.on('console', (message) => {
        if (message.type() === 'error') {
            errors.push(`console error: ${message.text()}`);
        }
    });

    return errors;
}

test('public wave 1 pages fit a 360 px phone', async () => {
    await withPage(browser, 'ponsel-360-publik', SMALL_PHONE, async (page) => {
        const errors = watchErrors(page);
        const problems = [];

        for (const [path, slug] of [
            ['/', 'beranda'],
            ['/persyaratan', 'persyaratan'],
            ['/jadwal', 'jadwal'],
            ['/tanya-jawab', 'tanya-jawab'],
            ['/daftar', 'daftar-pilih-kelas'],
            ['/cek-status', 'cek-status'],
        ]) {
            await visit(page, path, slug, problems);
        }

        // /daftar after choosing Kelas Reguler: the first step of the form.
        await chooseClass(page, 1);
        const problem = await check(page, 'daftar-langkah-1', '/daftar (Kelas Reguler, first form step)');
        if (problem) {
            problems.push(problem);
        }

        assert.deepEqual(problems, [], `pages too wide at 360 px (${BASE_URL})`);
        assert.deepEqual(errors, [], `browser errors at ${BASE_URL}`);
    });
});

test('staff wave 1 pages fit a 360 px phone', async () => {
    await withPage(
        browser,
        'ponsel-360-petugas',
        SMALL_PHONE,
        async (page) => {
            const errors = watchErrors(page);
            const problems = [];

            await visit(page, '/admin', 'dasbor', problems);
            await visit(page, '/admin/pendaftar', 'pendaftar', problems);
            // The list shows cards on a phone; the first card opens the newest registration.
            assert.equal(await page.locator('main table').isVisible(), false, 'Data Pendaftar shows cards, not the table');
            const card = page.locator('[data-slot="data-table-cards"] a[href*="/admin/pendaftar/"]').first();
            await card.waitFor();
            const detail = new URL((await card.getAttribute('href')) ?? '', BASE_URL).pathname;
            await visit(page, detail, 'pendaftar-detail', problems);

            for (const [path, slug] of [
                ['/admin/berkas', 'periksa-berkas'],
                ['/admin/tes/sesi', 'tes-sesi'],
                ['/admin/tes/peserta', 'tes-peserta'],
                ['/admin/tes/riwayat-jadwal', 'tes-riwayat-jadwal'],
                ['/admin/tes/kehadiran', 'tes-kehadiran'],
            ]) {
                await visit(page, path, slug, problems);
            }

            assert.deepEqual(problems, [], `pages too wide at 360 px (${BASE_URL})`);
            assert.deepEqual(errors, [], `browser errors at ${BASE_URL}`);
        },
        admin,
    );
});
