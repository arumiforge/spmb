// The applicant's way back in (R12, D-008, D-148, D-245…D-247; ported from the old tests/e2e/cek-status.e2e): register,
// land on the status page in the same browser, sign in elsewhere with number and date of birth, correct the address,
// download the card, look at its check page, ask for a new private link, sign out, open the new link in a fresh
// browser and see the old one refused. On a school on the `umum` preset and on a demo school, desktop and phone. Each
// school gets one describe block, and the fixture clears the access limits (D-245) first, so the 10 sign-ins a minute
// per school are never reached.
import type { Browser, Page } from '@playwright/test';

import {
    CEK,
    cardToken,
    fetchInPage,
    hrefOf,
    lookUp,
    otherDate,
    pathPattern,
    prepareCekStatus,
} from '../support/cek-status.ts';
import {
    applicant,
    completeForm,
    type DaftarFiles,
    DAFTAR,
    gotoDaftar,
    type OpenRegistration,
    openRegistration,
    umumSchool,
    uploadFiles,
} from '../support/daftar.ts';
import { DEMO_SCHOOLS, expect, HOSTS, test, url } from '../support/index.ts';

const PHONE = { viewport: { width: 360, height: 740 }, isMobile: true, hasTouch: true } as const;

let files: DaftarFiles;

test.beforeAll(() => {
    files = uploadFiles();
});

interface Registered {
    number: string;
    name: string;
    birthDate: string;
    link: string;
}

/** A fresh browser with the viewport of the test. */
async function freshPage(browser: Browser, phone: boolean): Promise<Page> {
    const context = await browser.newContext({ ...(phone ? PHONE : {}) });

    return context.newPage();
}

async function theWholeWay(browser: Browser, page: Page, host: string, open: OpenRegistration, phone: boolean) {
    const person = applicant();
    const birthDate = String(person.answers.student.birth_date);

    // 1. Registering opens the status page in the same browser right away (no number needed).
    await gotoDaftar(page, host);
    const number = await completeForm(page, open, files, person);
    const registered: Registered = {
        number,
        name: person.fullName,
        birthDate,
        link: await hrefOf(page, DAFTAR.selesaiLink),
    };
    expect(registered.link).toMatch(/\/tautan\/[^/]+$/);

    await page.goto(url(host, '/cek-status'));
    await expect(page).toHaveURL(pathPattern('/cek-status/data'));
    await expect(page.getByTestId(CEK.name)).toContainText(registered.name);

    // 2. Another device: a wrong date of birth gets the one message that does not say which field was wrong.
    const other = await freshPage(browser, phone);
    await lookUp(other, host, registered.number, otherDate(registered.birthDate));
    await expect(other.getByTestId(CEK.error)).toBeVisible();
    await expect(other).toHaveURL(pathPattern('/cek-status'));

    await lookUp(other, host, registered.number, registered.birthDate);
    await expect(other).toHaveURL(pathPattern('/cek-status/data'));
    await expect(other.getByTestId(CEK.name)).toContainText(registered.name);
    await expect(other.getByTestId(CEK.numberShown)).toHaveText(registered.number);
    await expect(other.getByTestId(CEK.areas)).toBeVisible();

    // 3. Correct the address; the status page says it was saved and shows the new one.
    const address = `Jl. Uji Coba No. ${registered.number.slice(-4)}`;
    await other.getByTestId(CEK.edit).click();
    await expect(other).toHaveURL(pathPattern('/cek-status/ubah'));
    await other.getByTestId(CEK.ubahField('address')).fill(address);
    await other.getByTestId(CEK.ubahSave).click();
    await expect(other).toHaveURL(pathPattern('/cek-status/data'));
    await expect(other.getByText('Perubahan data sudah disimpan.').first()).toBeVisible();
    await expect(other.getByText(address).first()).toBeVisible();

    // 4. The card is a PDF, fetched with the same session.
    const card = await fetchInPage(other, await hrefOf(other, CEK.card));
    expect(card.status).toBe(200);
    expect(card.contentType).toMatch(/application\/pdf/);
    expect(card.head).toBe('%PDF');

    // 6. The QR code of the card leads to its check page: valid, with the number.
    const token = cardToken(open.slug, registered.number);
    expect(token).not.toBeNull();
    const check = await freshPage(browser, phone);
    await check.goto(url(host, `/kartu/${token ?? ''}`));
    await expect(check.getByTestId(CEK.periksa)).toHaveAttribute('data-state', 'valid');
    await expect(check.getByTestId(CEK.periksaData)).toContainText(registered.number);
    await check.context().close();

    // 5. A new private link is shown once; signing out ends the access in this browser.
    await other.getByTestId(CEK.newLinkAsk).click();
    await expect(other.getByTestId(CEK.newLink)).toBeVisible();
    const newLink = await hrefOf(other, CEK.newLink);
    expect(newLink).toMatch(/\/tautan\/[^/]+$/);
    expect(newLink).not.toBe(registered.link);

    await other.reload();
    await expect(other.getByTestId(CEK.name)).toBeVisible();
    await expect(other.getByTestId(CEK.newLink)).toHaveCount(0);

    await other.getByTestId(CEK.signOut).click();
    await expect(other).toHaveURL(pathPattern('/cek-status'));
    await expect(other.getByTestId(CEK.form)).toBeVisible();
    await other.context().close();

    // The new link opens the status page in a fresh browser, without number or date.
    const linked = await freshPage(browser, phone);
    await linked.goto(newLink);
    await expect(linked).toHaveURL(pathPattern('/cek-status/data'));
    await expect(linked.getByTestId(CEK.name)).toContainText(registered.name);
    await linked.context().close();

    // The old link no longer works.
    const stale = await freshPage(browser, phone);
    await stale.goto(registered.link);
    await expect(stale).toHaveURL(pathPattern('/cek-status'));
    await expect(stale.getByTestId(CEK.error)).toBeVisible();
    await stale.context().close();

    if (phone) {
        // Nothing sticks out sideways on the phone.
        expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(360);
    }
}

test.describe('a school on the umum preset', () => {
    test.describe.configure({ timeout: 120_000 });

    let open: OpenRegistration;
    let host: string;

    test.beforeAll(() => {
        const school = umumSchool();
        host = school.hosts[0] ?? '';
        open = openRegistration(school.slug);
        prepareCekStatus(school.slug);
    });

    test('register, check the status, correct the address, get the card and a new link', async ({ browser, page }) => {
        await theWholeWay(browser, page, host, open, false);
    });

    test.describe('on a phone', () => {
        test.use(PHONE);

        test('the whole way works on a small screen', async ({ browser, page }) => {
            await theWholeWay(browser, page, host, open, true);
        });
    });
});

test.describe('a demo school', () => {
    test.describe.configure({ timeout: 120_000 });

    let open: OpenRegistration;

    test.beforeAll(() => {
        open = openRegistration(DEMO_SCHOOLS.satu);
        prepareCekStatus(DEMO_SCHOOLS.satu);
    });

    test('register, check the status, correct the address, get the card and a new link', async ({ browser, page }) => {
        await theWholeWay(browser, page, HOSTS.satu, open, false);
    });

    test.describe('on a phone', () => {
        test.use(PHONE);

        test('the whole way works on a small screen', async ({ browser, page }) => {
            await theWholeWay(browser, page, HOSTS.satu, open, true);
        });
    });
});
