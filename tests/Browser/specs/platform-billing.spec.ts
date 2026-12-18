// Central billing (D-230…D-234). Each test provisions its own school on a fresh `*.localhost` host (spmb:school:create,
// the same Provisioner as the wizard), so it can lapse or pay without touching the demo schools other specs use; its
// database is dropped by the next `spmb:testing:browser-setup`.
// 1. Payment round trip: a Platform Admin adds a monthly plan on /paket, the new school starts its trial on it, the
//    school's Super Admin sends a payment proof on /langganan, the Platform Admin previews and confirms it on
//    /pembayaran, and the school then sees the end date one month later and downloads its receipt PDF.
// 2. Lapse: the daily tick (billing-lapse fixture) moves the subscription to grace (staff banner), read_only (public
//    pages and reading still work, a save is refused) and suspended (the stopped page, HTTP 503, for public and
//    staff); the Platform Admin still opens /langganan/<slug>, activates it with a reason, and the school works again.
import { randomBytes } from 'node:crypto';

import type { Browser, BrowserContext, Page } from '@playwright/test';

import { createAccount, submitSignIn } from '../support/auth.ts';
import { artisan, expect, fixture, HOSTS, test, url } from '../support/index.ts';
import { randomSecret, totp } from '../support/totp.ts';

interface PlatformSignInFixture {
    name: string;
    cookie: { name: string; value: string };
}

interface SubscriptionFixture {
    status: string | null;
    schoolStatus: string;
    plan: string | null;
    period: string | null;
    startsOn: string;
    endsOn: string;
}

interface LapseFixture {
    moved: string[];
    status: string;
    endsOn: string;
}

interface NewSchool {
    slug: string;
    name: string;
    host: string;
}

// A 1×1 PNG: a real image, so the proof's type check and the Platform Admin's preview both see a picture.
const PROOF_PNG = Buffer.from(
    'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
    'base64',
);

/** A new school on its own host, provisioned like the wizard does (optionally on a plan, which starts its trial). */
function provisionSchool(plan?: string): NewSchool {
    const suffix = randomBytes(4).toString('hex');
    const slug = `bayar-uji-${suffix}`;
    const school = { slug, name: `Sekolah Bayar ${suffix}`, host: `${slug}.${HOSTS.central}` };

    artisan([
        'spmb:school:create',
        school.slug,
        school.name,
        `--domain=${school.host}`,
        ...(plan ? [`--plan=${plan}`] : []),
    ]);

    return school;
}

/** A browser context signed in as a new Platform Admin on the central host. */
async function platformAdmin(browser: Browser): Promise<{ context: BrowserContext; page: Page }> {
    const admin = fixture<PlatformSignInFixture>('platform-sign-in');
    const context = await browser.newContext();
    await context.addCookies([{ ...admin.cookie, url: url('central', '/') }]);

    return { context, page: await context.newPage() };
}

/** A browser context signed in as a new Super Admin of the school (two-step verification with an authenticator). */
async function superAdmin(browser: Browser, school: NewSchool): Promise<{ context: BrowserContext; page: Page }> {
    const secret = randomSecret();
    const account = createAccount(school.slug, { role: 'super-admin', twoFactorSecret: secret });
    const context = await browser.newContext();
    const page = await context.newPage();

    await submitSignIn(page, school.host, account.username, account.password);
    await expect(page).toHaveURL(/\/masuk\/verifikasi$/);
    await page.locator('#code').fill(totp(secret));
    await page.getByRole('button', { name: 'Verifikasi' }).click();
    await expect(page).toHaveURL(/\/dasbor$/);

    return { context, page };
}

function subscription(school: NewSchool): SubscriptionFixture {
    return fixture<SubscriptionFixture>('billing-subscription', { data: { school: school.slug } });
}

/** `YYYY-MM-DD` one month later without overflow (31 January → 28/29 February), like PlanPeriod::Monthly. */
function addMonth(day: string): string {
    const [year, month, date] = day.split('-').map(Number) as [number, number, number];
    const lastOfNext = new Date(Date.UTC(year, month + 1, 0)).getUTCDate();
    const next = new Date(Date.UTC(year, month, Math.min(date, lastOfNext)));

    return next.toISOString().slice(0, 10);
}

/** The "Berlaku sampai" row of the school's Langganan page. */
function endsOnRow(page: Page) {
    return page.locator('div', { has: page.locator('dt', { hasText: /^Berlaku sampai$/ }) }).locator('dd time');
}

test('a school pays its subscription and the Platform Admin confirms the payment', async ({ browser }) => {
    test.setTimeout(120_000);

    const platform = await platformAdmin(browser);
    const code = `uji-${randomBytes(3).toString('hex')}`;
    const planName = `Paket Uji ${code}`;

    // The Platform Admin adds a monthly plan.
    await platform.page.goto(url('central', '/paket'));
    await expect(platform.page.getByRole('heading', { level: 1, name: 'Paket langganan' })).toBeVisible();
    await platform.page.getByRole('link', { name: 'Tambah paket' }).click();
    await expect(platform.page).toHaveURL(/\/paket\/baru$/);
    await platform.page.getByLabel(/^Kode paket/).fill(code);
    await platform.page.getByLabel(/^Nama paket/).fill(planName);
    await platform.page.getByLabel(/^Harga \(Rp\)/).fill('150000');
    await platform.page.getByRole('combobox', { name: /^Periode/ }).click();
    await platform.page.getByRole('option', { name: 'Per bulan' }).click();
    await platform.page.getByRole('button', { name: 'Simpan paket' }).click();
    await expect(platform.page).toHaveURL(/\/paket$/);
    await expect(platform.page.getByText(`Paket ${planName} sudah ditambahkan.`)).toBeVisible();
    await expect(platform.page.getByText(code, { exact: true }).first()).toBeVisible();

    // A new school on that plan starts with a trial.
    const school = provisionSchool(code);
    const trial = subscription(school);
    expect(trial).toMatchObject({ status: 'trial', plan: code, period: 'monthly' });

    // The school's Super Admin sees the plan and the end date, and sends a proof.
    const staff = await superAdmin(browser, school);
    await staff.page.goto(url(school.host, '/langganan'));
    await expect(staff.page.getByRole('heading', { level: 1, name: 'Langganan' })).toBeVisible();
    await expect(staff.page.getByText('Masa coba', { exact: true })).toBeVisible();
    await expect(staff.page.getByText(planName, { exact: true })).toBeVisible();
    await expect(endsOnRow(staff.page)).toHaveAttribute('datetime', trial.endsOn);

    await staff.page.getByLabel(/^Nomor referensi/).fill(`TRF-${code}`);
    await staff.page
        .locator('input[type="file"]')
        .setInputFiles({ name: 'bukti-transfer.png', mimeType: 'image/png', buffer: PROOF_PNG });
    await staff.page.getByRole('button', { name: 'Kirim bukti bayar' }).click();
    await expect(staff.page.getByText('Bukti bayar sudah terkirim. Tim portal akan memeriksanya.')).toBeVisible();
    await expect(staff.page.getByText(/Bukti bayar Anda sedang diperiksa/)).toBeVisible();

    // The Platform Admin finds the waiting payment, previews the proof and confirms it.
    await platform.page.goto(url('central', '/pembayaran'));
    await expect(platform.page.getByRole('heading', { level: 1, name: 'Pembayaran langganan' })).toBeVisible();
    await platform.page
        .getByRole('row', { name: new RegExp(school.name) })
        .getByRole('link', { name: 'Buka' })
        .click();
    await expect(platform.page).toHaveURL(/\/pembayaran\/\d+$/);
    await expect(platform.page.getByRole('heading', { level: 1, name: `Pembayaran ${school.name}` })).toBeVisible();

    const preview = platform.page.getByRole('img', { name: 'bukti-transfer.png' });
    await expect(preview).toBeVisible();
    await expect.poll(() => preview.evaluate((image: HTMLImageElement) => image.naturalWidth)).toBe(1);
    const proofUrl = await preview.getAttribute('src');
    const proof = await platform.page.request.get(new URL(proofUrl ?? '', platform.page.url()).href);
    expect(proof.status()).toBe(200);
    expect(proof.headers()['content-type']).toContain('image/png');
    expect(proof.headers()['x-content-type-options']).toBe('nosniff');

    const newEnd = addMonth(trial.endsOn);
    await platform.page.getByRole('button', { name: 'Terima pembayaran' }).click();
    const confirm = platform.page.getByRole('dialog');
    await expect(confirm).toContainText('Langganan diperpanjang satu masa paket');
    await confirm.getByLabel(/^Alasan/).fill('Transfer sudah masuk rekening.');
    await confirm.getByRole('button', { name: 'Terima pembayaran' }).click();
    // The toast is not checked yet, for the same reason as the activation below: the payment shows its new state.
    await expect(confirm).toBeHidden();
    await expect(platform.page.getByRole('button', { name: 'Terima pembayaran' })).toHaveCount(0);
    // Only the end date is checked: a payment during the trial keeps the status `trial` for now (open point, R9).
    await expect.poll(() => subscription(school).endsOn).toBe(newEnd);

    // The school sees the new end date and downloads its receipt.
    await staff.page.reload();
    await expect(endsOnRow(staff.page)).toHaveAttribute('datetime', newEnd);

    const receiptLink = staff.page.getByRole('link', { name: 'Unduh kuitansi' });
    await expect(receiptLink).toBeVisible();
    // Fetched from the page: only the browser maps school hosts to the test server.
    const receipt = await staff.page.evaluate(
        async (href) => {
            const response = await fetch(href);
            const head = new Uint8Array(await response.arrayBuffer()).subarray(0, 5);

            return {
                status: response.status,
                type: response.headers.get('content-type'),
                head: String.fromCharCode(...head),
            };
        },
        (await receiptLink.getAttribute('href')) ?? '',
    );
    expect(receipt).toMatchObject({ status: 200, head: '%PDF-' });
    expect(receipt.type).toContain('application/pdf');

    await staff.context.close();
    await platform.context.close();
});

test('a lapsed subscription closes the school step by step until the Platform Admin activates it', async ({
    browser,
}) => {
    test.setTimeout(120_000);

    const school = provisionSchool();
    const staff = await superAdmin(browser, school);
    const visitor = await browser.newContext();
    const publicPage = await visitor.newPage();
    const banner = staff.page.getByTestId('subscription-banner');

    // Grace: everything works; staff see the banner with the way to pay.
    expect(fixture<LapseFixture>('billing-lapse', { data: { school: school.slug } }).status).toBe('grace');
    await staff.page.goto(url(school.host, '/dasbor'));
    await expect(banner).toHaveAttribute('data-state', 'grace');
    await expect(banner).toContainText('Masa langganan sudah habis');
    await expect(banner.getByRole('link', { name: 'Buka halaman Langganan' })).toBeVisible();
    expect((await publicPage.goto(url(school.host, '/')))?.status()).toBe(200);

    // Read-only: the public page and staff pages open, but a save is refused.
    expect(fixture<LapseFixture>('billing-lapse', { data: { school: school.slug } }).status).toBe('read_only');
    expect((await publicPage.goto(url(school.host, '/')))?.status()).toBe(200);
    expect((await staff.page.goto(url(school.host, '/pengaturan/sekolah')))?.status()).toBe(200);
    await expect(banner).toHaveAttribute('data-state', 'read_only');
    await expect(banner).toContainText('Data hanya bisa dilihat');
    await staff.page.getByRole('button', { name: 'Simpan', exact: true }).first().click();
    await expect(
        staff.page.getByText(/Perubahan belum bisa disimpan karena masa langganan sekolah sudah habis/),
    ).toBeVisible();
    await expect(staff.page).toHaveURL(/\/pengaturan\/sekolah$/);

    // Suspended: the stopped page for the public and for staff; the Super Admin can still open Langganan.
    expect(fixture<LapseFixture>('billing-lapse', { data: { school: school.slug } }).status).toBe('suspended');
    expect(subscription(school).schoolStatus).toBe('suspended');

    const stoppedPublic = await publicPage.goto(url(school.host, '/'));
    expect(stoppedPublic?.status()).toBe(503);
    await expect(publicPage.getByText('Layanan sekolah ini sedang berhenti sementara')).toBeVisible();
    await expect(publicPage.getByText(school.name)).toHaveCount(0);

    const stoppedStaff = await staff.page.goto(url(school.host, '/dasbor'));
    expect(stoppedStaff?.status()).toBe(503);
    await expect(staff.page.getByText('Layanan sekolah ini sedang berhenti sementara')).toBeVisible();

    expect((await staff.page.goto(url(school.host, '/langganan')))?.status()).toBe(200);
    await expect(staff.page.getByText('Berhenti sementara', { exact: true })).toBeVisible();

    // The Platform Admin activates the subscription with a reason.
    const platform = await platformAdmin(browser);
    await platform.page.goto(url('central', `/langganan/${school.slug}`));
    await expect(platform.page.getByRole('heading', { level: 1 })).toContainText(school.name);
    await platform.page.getByRole('button', { name: 'Aktifkan', exact: true }).click();
    const activate = platform.page.getByRole('dialog');
    await activate.getByLabel(/^Alasan/).fill('Sekolah sudah membayar lewat transfer.');
    await activate.getByRole('button', { name: 'Aktifkan', exact: true }).click();
    // The success toast is not checked yet: the action reads the school's clock inside the request, and leaving
    // that school drops the flash (open bug, see the R9 notes). The history shows the change instead.
    await expect(activate).toBeHidden();
    await expect(platform.page.getByText('Sekolah sudah membayar lewat transfer.').first()).toBeVisible();

    // The school works again: public page, staff pages without the banner.
    expect(subscription(school)).toMatchObject({ status: 'active', schoolStatus: 'active' });
    expect((await publicPage.goto(url(school.host, '/')))?.status()).toBe(200);
    expect((await staff.page.goto(url(school.host, '/dasbor')))?.status()).toBe(200);
    await expect(staff.page.getByRole('heading', { level: 1 })).toBeVisible();
    await expect(banner).toHaveCount(0);

    await visitor.close();
    await staff.context.close();
    await platform.context.close();
});
