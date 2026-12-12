// Shared helpers for the Playwright end-to-end tests (node:test runner). Playwright is installed globally, not in
// package.json, so it is loaded through require() (NODE_PATH points at the global modules).
import assert from 'node:assert/strict';
import { mkdirSync } from 'node:fs';
import { createRequire } from 'node:module';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';

const require = createRequire(import.meta.url);
const { chromium } = require('playwright');

export { chromium };

export const BASE_URL = (process.env.BASE_URL ?? 'http://localhost:8080').replace(/\/+$/, '');
export const OUTPUT_DIR = fileURLToPath(new URL('./output/', import.meta.url));

export const DESKTOP = { width: 1280, height: 900 };
export const PHONE = { width: 390, height: 844 };

/** Fails early with a clear message when the app does not answer at BASE_URL. */
export async function assertServerUp() {
    try {
        const response = await fetch(`${BASE_URL}/daftar`, { redirect: 'manual' });
        assert.ok(response.status < 500, `GET ${BASE_URL}/daftar answered ${response.status}`);
    } catch (error) {
        throw new Error(
            `The app does not answer at ${BASE_URL} (${error.message}). Start it with "php spark serve --port 8080" ` +
                'or set BASE_URL.',
            { cause: error },
        );
    }
}

/** Words of capital letters only: names may not hold digits ("Nama lengkap hanya boleh berisi huruf …"). */
export function uniqueWord(seed = Date.now()) {
    const word = seed
        .toString(10)
        .slice(-8)
        .replace(/\d/g, (digit) => 'ABCDEFGHIJ'[Number(digit)]);

    return word.charAt(0) + word.slice(1).toLowerCase();
}

export function randomDigits(count) {
    let digits = '';

    while (digits.length < count) {
        digits += Math.floor(Math.random() * 10).toString();
    }

    return digits;
}

/** 'YYYY-MM-DD' for a birthday the given number of years ago (local date). */
export function yearsAgo(years) {
    const date = new Date();
    date.setFullYear(date.getFullYear() - years);
    date.setDate(Math.min(date.getDate(), 28));
    const pad = (n) => String(n).padStart(2, '0');

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

/** A locator for a test id. */
export function byTestId(page, id) {
    return page.locator(`[data-testid="${id}"]`);
}

/** Waits until the element is enabled (or disabled) or fails after the timeout. */
export async function expectDisabled(locator, disabled, message, timeout = 5_000) {
    const deadline = Date.now() + timeout;
    let state = await locator.isDisabled();

    while (state !== disabled && Date.now() < deadline) {
        await new Promise((resolve) => setTimeout(resolve, 100));
        state = await locator.isDisabled();
    }

    assert.equal(state, disabled, message);
}

/**
 * Opens a fresh browser context and page at the given size, runs the scenario and closes it. On a failure it
 * prints the page address, the server answers of 400 and above and the browser errors seen, saves a full-page
 * screenshot to tests/e2e/output/ and rethrows. `contextOptions` go to browser.newContext() (e.g. a signed-in
 * `storageState`).
 */
/** Opens a page and waits until React has taken it over (app.tsx sets data-ready on #app). */
export async function open(page, url) {
    const response = await page.goto(new URL(url, BASE_URL).toString());
    await page.locator('#app[data-ready="true"]').waitFor({ state: 'attached' });

    return response;
}

export async function withPage(browser, name, viewport, scenario, contextOptions = {}) {
    const context = await browser.newContext({ viewport, locale: 'id-ID', timezoneId: 'Asia/Jakarta', ...contextOptions });
    const page = await context.newPage();
    const problems = [];

    page.setDefaultTimeout(15_000);
    page.on('pageerror', (error) => problems.push(`page error: ${error.message}`));
    page.on('console', (message) => {
        if (message.type() === 'error') {
            problems.push(`console error: ${message.text()}`);
        }
    });
    page.on('response', (response) => {
        if (response.status() >= 400) {
            problems.push(`HTTP ${response.status()} ${response.request().method()} ${response.url()}`);
        }
    });

    try {
        await scenario(page);
    } catch (error) {
        mkdirSync(OUTPUT_DIR, { recursive: true });
        const file = join(OUTPUT_DIR, `${name}-${viewport.width}x${viewport.height}-${Date.now()}.png`);
        await page.screenshot({ path: file, fullPage: true }).catch(() => {});
        const invalid = await page
            .locator('[aria-invalid="true"]')
            .evaluateAll((elements) => elements.map((element) => element.getAttribute('name') ?? element.id))
            .catch(() => []);
        console.error(`\n[e2e] ${name} failed at ${page.url()}`);
        console.error(`[e2e] screenshot: ${file}`);

        if (invalid.length > 0) {
            console.error(`[e2e] fields marked invalid: ${invalid.join(', ')}`);
        }

        for (const line of problems) {
            console.error(`[e2e] ${line}`);
        }

        throw error;
    } finally {
        await context.close();
    }
}

/** Signs in on /masuk with `{ login, password }` and waits for the dashboard (React ready). */
export async function signIn(page, account) {
    await open(page, '/masuk');
    await page.locator('#login').fill(account.login);
    await page.locator('#password').fill(account.password);
    await page.getByRole('button', { name: 'Masuk' }).click();
    await page.waitForURL((url) => url.pathname.replace(/\/+$/, '').endsWith('/admin'));
    await page.locator('#app[data-ready="true"]').waitFor({ state: 'attached' });
}

/** The page is no wider than the screen (a sideways scroll on a phone means something overflows). */
export async function fitsTheScreen(page, label) {
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
    assert.ok(overflow <= 1, `${label}: the page is ${overflow}px wider than the screen`);
}

/** 'YYYY-MM-DD' for the local date the given number of days from today. */
export function daysFromToday(days) {
    const date = new Date();
    date.setDate(date.getDate() + days);
    const pad = (n) => String(n).padStart(2, '0');

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

/**
 * Signs in once in a context of its own and returns its `storageState` for withPage(..., { storageState }). The
 * sign-in pages allow 10 requests a minute per address (Shield auth-rates), so a 429 waits for the next free slot
 * and tries again.
 */
export async function signedInState(browser, account, attempts = 8) {
    const context = await browser.newContext({ locale: 'id-ID', timezoneId: 'Asia/Jakarta' });
    const page = await context.newPage();

    try {
        for (let attempt = 1; ; attempt++) {
            const form = await page.goto(new URL('/masuk', BASE_URL).toString());
            let status = form?.status() ?? 0;

            if (status === 200) {
                await page.locator('#app[data-ready="true"]').waitFor({ state: 'attached' });
                await page.locator('#login').fill(account.login);
                await page.locator('#password').fill(account.password);
                const answer = page.waitForResponse(
                    (response) => response.request().method() === 'POST' && new URL(response.url()).pathname === '/masuk',
                );
                await page.getByRole('button', { name: 'Masuk' }).click();
                status = (await answer).status();

                if (status !== 429) {
                    await page.waitForURL((url) => url.pathname.replace(/\/+$/, '').endsWith('/admin'));

                    return await context.storageState();
                }
            }

            assert.ok(status === 429 && attempt < attempts, `signing in as ${account.login} answered ${status}`);
            await new Promise((resolve) => setTimeout(resolve, 7_000));
        }
    } finally {
        await context.close();
    }
}
