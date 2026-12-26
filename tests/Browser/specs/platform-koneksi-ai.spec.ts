// "Koneksi AI" (/koneksi-ai, D-278) on the central host, at 1280 and 360 px: a Platform Admin adds connections, is
// asked for a new key when the service changes, sorts with the keyboard, sees a (mocked) connection test and deletes
// its own rows again. No AI service is ever called: the answer of the test route is made up in the browser.
import { randomBytes } from 'node:crypto';

import type { Page, Route } from '@playwright/test';

import { expect, fixture, test, url } from '../support/index.ts';

interface PlatformSignInFixture {
    cookie: { name: string; value: string };
}

const KEY = 'kunci-uji-peramban-0123456789';
const SHOTS = process.env.BROWSER_SHOTS;

// Both sizes work on the one platform-wide list.
test.describe.configure({ mode: 'serial' });

async function noOverflow(page: Page, width: number): Promise<void> {
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(width);
}

async function shot(page: Page, name: string): Promise<void> {
    if (SHOTS) {
        await page.screenshot({ path: `${SHOTS}/${name}.png`, fullPage: true });
    }
}

async function add(page: Page, name: string): Promise<void> {
    await page.getByRole('button', { name: 'Tambah koneksi' }).click();
    const panel = page.getByRole('dialog');
    await panel.getByLabel('Nama koneksi').fill(name);
    await panel.getByRole('combobox', { name: 'Layanan AI' }).click();
    await page.getByRole('option').first().click();
    await panel.getByLabel('Nama model').fill('model-uji');
    await panel.getByLabel('API key').fill(KEY);
    await panel.getByRole('button', { name: 'Simpan koneksi' }).click();
    await expect(panel).toBeHidden();
    await expect(page.getByRole('heading', { name, exact: true })).toBeVisible();
}

/** Answers "Tes koneksi" with the page itself plus a flashed failure and a resting first connection. */
async function mockTest(page: Page): Promise<void> {
    await page.route('**/koneksi-ai/*/tes', async (route: Route) => {
        const id = Number(/koneksi-ai\/(\d+)\/tes/.exec(route.request().url())?.[1]);
        const headers = { ...route.request().headers() };
        delete headers['content-type'];
        const response = await route.fetch({
            url: url('central', '/koneksi-ai'),
            method: 'GET',
            headers,
            postData: '',
        });
        const body = (await response.json()) as {
            flash?: Record<string, unknown>;
            props: { connections: Record<string, unknown>[] };
        };
        const row = body.props.connections.find((connection) => connection.id === id);
        Object.assign(row ?? {}, {
            restedUntil: '2027-01-05T03:05:00Z',
            lastErrorAt: '2027-01-05T03:00:00Z',
            lastError: 'Saldo di layanan AI habis.',
        });
        body.flash = {
            aiTest: {
                id,
                ok: false,
                message: 'Koneksi belum berhasil (0,4 detik).',
                detail: 'Saldo di layanan AI habis.',
            },
        };
        await route.fulfill({
            status: 200,
            headers: { 'content-type': 'application/json', 'x-inertia': 'true', vary: 'X-Inertia' },
            body: JSON.stringify(body),
        });
    });
}

for (const width of [1280, 360]) {
    test(`a Platform Admin manages the AI connections at ${width} px`, async ({ page, context }) => {
        const problems: string[] = [];
        page.on('pageerror', (error) => problems.push(error.message));
        page.on('console', (message) => message.type() === 'error' && problems.push(message.text()));

        const admin = fixture<PlatformSignInFixture>('platform-sign-in');
        await context.addCookies([{ ...admin.cookie, url: url('central', '/') }]);
        await page.setViewportSize({ width, height: 800 });

        const suffix = randomBytes(3).toString('hex');
        const [first, second] = [`Utama ${suffix}`, `Cadangan ${suffix}`];

        await page.goto(url('central', '/koneksi-ai'));
        await expect(page.getByRole('heading', { name: 'Koneksi AI', level: 1 })).toBeVisible();
        await noOverflow(page, width);
        await shot(page, `kosong-${width}`);

        await add(page, first);
        await add(page, second);
        const list = page.getByRole('list', { name: 'Daftar koneksi AI' });
        const names = list.getByRole('heading', { level: 3 });
        await expect(names).toHaveText([first, second]);
        await noOverflow(page, width);

        // Another service needs an address and a new key; the saved key is never shown.
        await page.getByRole('button', { name: `Ubah koneksi ${first}` }).click();
        const panel = page.getByRole('dialog');
        await expect(panel.getByLabel('API key')).toHaveValue('');
        await expect(panel.getByText('API key sudah tersimpan.')).toBeVisible();
        await shot(page, `ubah-${width}`);
        await panel.getByRole('combobox', { name: 'Layanan AI' }).click();
        await page.getByRole('option').last().click();
        await panel.getByLabel('Alamat dasar').fill('https://192.168.1.10/v1');
        await panel.getByRole('button', { name: 'Simpan koneksi' }).click();
        await expect(panel.getByText('Isi API key lagi karena layanan atau alamat dasar berubah.')).toBeVisible();
        await panel.getByLabel('API key').fill(KEY);
        await panel.getByRole('button', { name: 'Simpan koneksi' }).click();
        await expect(panel.getByText('jaringan internal tidak boleh dipakai')).toBeVisible();
        await shot(page, `salah-${width}`);
        await panel.getByRole('button', { name: 'Batal' }).last().click();
        await expect(panel).toBeHidden();

        // Sort with the keyboard: lift, one place down, drop.
        const handle = page.getByRole('button', { name: `Seret untuk mengurutkan: ${first}` });
        await handle.focus();
        await page.keyboard.press('Space');
        await expect(page.getByText(`${first} sekarang di urutan 1 dari 2.`)).toBeAttached();
        // On a low screen the first press only scrolls the page to the next place (dnd-kit), so press until it moved.
        await expect(async () => {
            await page.keyboard.press('ArrowDown');
            await expect(page.getByText(`${first} sekarang di urutan 2 dari 2.`)).toBeAttached({ timeout: 1000 });
        }).toPass();
        const saved = page.waitForResponse((response) => response.url().endsWith('/koneksi-ai/urutan'));
        await page.keyboard.press('Space');
        await saved;
        await expect(names).toHaveText([second, first]);
        await page.reload();
        await expect(names).toHaveText([second, first]);

        await mockTest(page);
        await page.getByRole('button', { name: `Tes koneksi ${second}` }).click();
        await expect(page.getByRole('status').getByText('Koneksi belum berhasil')).toBeVisible();
        await noOverflow(page, width);
        await shot(page, `daftar-${width}`);

        for (const name of [first, second]) {
            await page.getByRole('button', { name: `Hapus koneksi ${name}` }).click();
            await page.getByRole('alertdialog').getByRole('button', { name: 'Hapus koneksi' }).click();
            await expect(page.getByRole('heading', { name, exact: true })).toBeHidden();
        }
        await expect(page.locator('body')).not.toContainText(KEY);
        expect(problems).toEqual([]);
    });
}
