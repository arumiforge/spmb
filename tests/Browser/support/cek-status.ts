// The applicant's own pages (R12, D-245…D-247): Cek Status, the status page, corrections, the card and the private
// link. Selectors of the cek-status specs live here; applicants register through support/daftar.ts. Import this file
// directly (it is not re-exported from index.ts).
import { expect, type Page } from '@playwright/test';

import { fixture } from './artisan.ts';
import { url } from './env.ts';

/** Test ids of Masuk.tsx, Data.tsx and Ubah.tsx (Pendaftaran/Pages/CekStatus) and Periksa.tsx (Kartu). */
export const CEK = {
    form: 'cek-status-form',
    number: 'cek-status-number',
    birthDate: 'cek-status-birth-date',
    submit: 'cek-status-submit',
    error: 'cek-status-error',
    name: 'cek-status-name',
    numberShown: 'cek-status-number-shown',
    areas: 'cek-status-areas',
    area: (key: string) => `cek-status-area-${key}`,
    edit: 'cek-status-edit',
    card: 'cek-status-card',
    signOut: 'cek-status-sign-out',
    newLinkAsk: 'cek-status-new-link-ask',
    newLink: 'cek-status-new-link',
    ubahField: (key: string) => `cek-status-ubah-${key}`,
    ubahSave: 'cek-status-ubah-save',
    periksa: 'kartu-periksa',
    periksaData: 'kartu-periksa-data',
} as const;

export type Locale = 'id' | 'en' | 'ar';

/** Regular expression for a path of the applicant's pages in a language, e.g. `/en/cek-status/data`. */
export function pathPattern(path: string, locale: Locale = 'id'): RegExp {
    const prefix = locale === 'id' ? '' : `/${locale}`;
    const escaped = `${prefix}${path}`.replace(/[.*+?^${}()|[\]\\/]/g, '\\$&');

    return new RegExp(`^https?://[^/]+${escaped}(?:[?#]|$)`);
}

/**
 * Prepares the school for the specs (Kartu on, the card rule, corrections on) and clears the applicant access limits
 * of the loopback address (10 sign-ins, 20 private links and 5 new links a minute per school, D-245).
 */
export function prepareCekStatus(school: string, card: 'immediately' | 'after_check' = 'immediately'): void {
    fixture('cek-status-school', { school, data: { card } });
}

/** The token behind the card's QR code, or null before the card was first issued. */
export function cardToken(school: string, number: string): string | null {
    return fixture<{ found: boolean; token: string | null }>('cek-status-card', { school, data: { number } }).token;
}

/** The same date of birth a year earlier: same format, so only the server can refuse it. */
export function otherDate(birthDate: string): string {
    const [year, month, day] = birthDate.split('-');

    return `${Number(year) - 1}-${month}-${day}`;
}

export async function gotoCekStatus(page: Page, host: string, locale: Locale = 'id'): Promise<void> {
    const response = await page.goto(url(host, locale === 'id' ? '/cek-status' : `/${locale}/cek-status`));

    expect(response?.status()).toBe(200);
}

/** Fills the Cek Status form and sends it. */
export async function lookUp(
    page: Page,
    host: string,
    number: string,
    birthDate: string,
    locale: Locale = 'id',
): Promise<void> {
    await gotoCekStatus(page, host, locale);
    await page.getByTestId(CEK.number).fill(number);
    await page.getByTestId(CEK.birthDate).fill(birthDate);
    await page.getByTestId(CEK.submit).click();
}

/** The address a link element points to (absolute). */
export async function hrefOf(page: Page, testId: string): Promise<string> {
    const element = page.getByTestId(testId).first();
    const tag = await element.evaluate((node) => node.tagName.toLowerCase());
    const link = tag === 'a' ? element : element.locator('a[href]').first();
    const href = (await link.getAttribute('href')) ?? '';

    expect(href).not.toBe('');

    return new URL(href, page.url()).toString();
}

export interface Fetched {
    status: number;
    contentType: string;
    /** The first four bytes as text (`%PDF` for a PDF). */
    head: string;
}

/**
 * Fetches an address from inside the page, with its cookies. Playwright's request API resolves hosts itself and does
 * not know `*.localhost` (playwright.config.ts maps them in Chromium only), so the browser does the request.
 */
export async function fetchInPage(page: Page, address: string): Promise<Fetched> {
    return page.evaluate(async (target) => {
        const response = await fetch(target, { credentials: 'same-origin' });
        const bytes = new Uint8Array(await response.arrayBuffer()).subarray(0, 4);

        return {
            status: response.status,
            contentType: response.headers.get('content-type') ?? '',
            head: String.fromCharCode(...bytes),
        };
    }, address);
}
