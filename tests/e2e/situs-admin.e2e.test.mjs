// Website admin pages (overhaul stage 10): Tanya Jawab, Berita Singkat, Popup, Tautan Footer and the Tanya
// Asisten pages are React pages. Each one opens without browser errors, fits a phone (390 px) and a desktop
// (1280 px), and does one real thing: a dialog save, a settings save or a new order. Needs the demo install
// (`php spark spmb:install --demo`); the AI connections page needs a Super Admin (E2E_SUPERADMIN and
// E2E_SUPERADMIN_PASSWORD) and is skipped without one.
// Run: node --test tests/e2e/situs-admin.e2e.test.mjs (BASE_URL defaults to http://localhost:8080).
import assert from 'node:assert/strict';
import { mkdirSync } from 'node:fs';
import { join } from 'node:path';
import { after, before, test } from 'node:test';

import { DEMO_ADMIN } from './fixtures.mjs';
import {
    BASE_URL,
    DESKTOP,
    OUTPUT_DIR,
    PHONE,
    assertServerUp,
    chromium,
    fitsTheScreen,
    open,
    signedInState,
    uniqueWord,
    withPage,
} from './helpers.mjs';

const SUPER_ADMIN = process.env.E2E_SUPERADMIN
    ? { login: process.env.E2E_SUPERADMIN, password: process.env.E2E_SUPERADMIN_PASSWORD ?? '' }
    : null;

let browser;
let adminState;

before(async () => {
    await assertServerUp();
    mkdirSync(OUTPUT_DIR, { recursive: true });
    browser = await chromium.launch();
    adminState = await signedInState(browser, DEMO_ADMIN);
});

after(async () => {
    await browser?.close();
});

/** Opens an admin page, checks that it fits and has no browser errors, and saves a screenshot. */
async function visit(page, url, name, viewport) {
    const problems = [];
    page.on('pageerror', (error) => problems.push(`page error: ${error.message}`));
    page.on('console', (message) => {
        if (message.type() === 'error') {
            problems.push(`console error: ${message.text()}`);
        }
    });

    const response = await open(page, url);
    assert.equal(response?.status(), 200, `${url} answered ${response?.status()}`);
    await page.locator('h1').first().waitFor();
    await fitsTheScreen(page, `${url} at ${viewport.width}px`);
    await page.screenshot({ path: join(OUTPUT_DIR, `${name}-${viewport.width}.png`), fullPage: true });

    return problems;
}

/** The labels of a sortable list in their order, read from the drag handles ("…: <label>"). */
async function order(page) {
    const names = await page.locator('[data-sortable-handle]').evaluateAll((handles) =>
        handles.map((handle) => handle.getAttribute('aria-label') ?? ''),
    );

    return names.map((name) => name.slice(name.indexOf(': ') + 2));
}

async function reload(page) {
    await page.reload();
    await page.locator('#app[data-ready="true"]').waitFor({ state: 'attached' });
}

/** Runs a page check at both sizes; `action` runs once, on the desktop size. */
async function checkPage(name, url, action, state = adminState) {
    for (const viewport of [DESKTOP, PHONE]) {
        await withPage(
            browser,
            name,
            viewport,
            async (page) => {
                const problems = await visit(page, url, name, viewport);

                if (viewport === DESKTOP && action) {
                    await action(page);
                    await fitsTheScreen(page, `${url} after the action`);
                    await page.screenshot({ path: join(OUTPUT_DIR, `${name}-action.png`), fullPage: true });
                }

                assert.deepEqual(problems, [], `${url} at ${viewport.width}px`);
            },
            { storageState: state },
        );
    }
}

test('Tanya Jawab: a question added in the dialog shows in the list', async () => {
    const question = `Apakah ada ${uniqueWord()}?`;

    await checkPage('situs-tanya-jawab', '/admin/tanya-jawab', async (page) => {
        await page.getByRole('button', { name: 'Tambah pertanyaan' }).first().click();
        const dialog = page.getByRole('dialog', { name: 'Tambah pertanyaan' });
        await dialog.locator('[name="topic"]').fill('Fasilitas');
        await dialog.locator('[name="question"]').fill(question);
        await dialog.locator('[name="answer"]').fill('Ada, silakan tanya panitia.');
        await dialog.getByRole('button', { name: 'Simpan pertanyaan' }).click();
        await dialog.waitFor({ state: 'hidden' });
        await page.getByText(question).first().waitFor();
    });
});

test('Tanya Jawab: the old add address opens the dialog', async () => {
    await withPage(
        browser,
        'situs-tanya-jawab-tambah',
        DESKTOP,
        async (page) => {
            await open(page, '/admin/tanya-jawab/tambah');
            await page.getByRole('dialog', { name: 'Tambah pertanyaan' }).waitFor();
        },
        { storageState: adminState },
    );
});

test('Berita Singkat: a news item added in the dialog shows in the list', async () => {
    const text = `Pendaftaran gelombang ${uniqueWord()} dibuka.`;

    await checkPage('situs-berita-singkat', '/admin/berita-singkat', async (page) => {
        await page.getByRole('button', { name: 'Tambah berita' }).first().click();
        const dialog = page.getByRole('dialog', { name: 'Tambah berita singkat' });
        await dialog.locator('[name="text"]').fill(text);
        await dialog.getByRole('button', { name: 'Simpan berita' }).click();
        await dialog.waitFor({ state: 'hidden' });
        await page.getByText(text).first().waitFor();
    });
});

test('Popup: the settings are saved', async () => {
    await checkPage('situs-popup', '/admin/popup', async (page) => {
        await page.getByRole('button', { name: 'Simpan popup' }).click();
        await page.getByText('Popup sudah disimpan.').first().waitFor();
    });
});

test('Tautan Footer: a link moved down keeps its new place', async () => {
    await checkPage('situs-tautan-footer', '/admin/tautan-footer', async (page) => {
        const before = await order(page);
        assert.ok(before.length >= 2, 'the footer list has at least two links');

        await page.getByRole('button', { name: `Pindah ke bawah: ${before[0]}` }).click();
        await page.getByText('Urutan baru sudah disimpan.').first().waitFor();
        await reload(page);
        assert.deepEqual((await order(page)).slice(0, 2), [before[1], before[0]]);
    });
});

test('Tanya Asisten: a quick choice moved down keeps its new place', async () => {
    await checkPage('asisten-pengaturan', '/admin/asisten', async (page) => {
        const before = await order(page);
        assert.ok(before.length >= 2, 'the quick choice list has at least two choices');

        await page.getByRole('button', { name: `Pindah ke bawah: ${before[0]}` }).click();
        await page.getByText('Urutan baru sudah disimpan.').first().waitFor();
        await reload(page);
        assert.deepEqual((await order(page)).slice(0, 2), [before[1], before[0]]);
    });
});

test('Pertanyaan pengunjung: the range switch changes the address', async () => {
    await checkPage('asisten-pertanyaan', '/admin/asisten/pertanyaan', async (page) => {
        await page.getByRole('link', { name: '7 hari' }).click();
        await page.waitForURL((url) => url.searchParams.get('rentang') === '7');
        await page.getByRole('link', { name: '7 hari' }).and(page.locator('[aria-current="page"]')).waitFor();
    });
});

test('Koneksi AI (Super Admin): the AI settings are saved', { skip: SUPER_ADMIN === null }, async () => {
    const state = await signedInState(browser, SUPER_ADMIN);

    await checkPage(
        'asisten-ai',
        '/admin/asisten/ai',
        async (page) => {
            await page.getByRole('button', { name: 'Simpan', exact: true }).click();
            await page.getByRole('status').or(page.locator('[data-sonner-toast]')).first().waitFor();
        },
        state,
    );
});

test('Admin Sekolah cannot open the AI connections page', async () => {
    await withPage(
        browser,
        'asisten-ai-denied',
        DESKTOP,
        async (page) => {
            const response = await page.goto(new URL('/admin/asisten/ai', BASE_URL).toString());
            assert.notEqual(response?.status(), 200);
        },
        { storageState: adminState },
    );
});
