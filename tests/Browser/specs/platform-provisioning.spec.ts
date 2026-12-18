// Provisioning a new school (D-203, D-219, D-220): a Platform Admin signs in on the central host with the
// authenticator code, adds a school through the four-step wizard, sees every provisioning step finish (the `sync`
// queue of the test server runs the job inside the request), reveals the Super Admin's temporary password once, then
// checks and connects the domain on the domain page. Cloudflare and DNS are the in-memory fakes (CLOUDFLARE_FAKE in
// tests/Browser/support/env.ts); the fakes start empty on every request of the test server. The school's database is
// dropped by the next `spmb:testing:browser-setup`.
import { randomBytes } from 'node:crypto';

import { createAccount, submitSignIn } from '../support/auth.ts';
import { expect, HOSTS, test } from '../support/index.ts';
import { randomSecret, totp } from '../support/totp.ts';

const STEPS = ['database', 'migrate', 'roles', 'plan', 'preset', 'domains', 'dns', 'super_admin'];

test('a Platform Admin provisions a school and checks its domain', async ({ page }) => {
    test.setTimeout(90_000);

    const suffix = randomBytes(4).toString('hex');
    const name = `Sekolah Uji ${suffix}`;
    const slug = `sekolah-uji-${suffix}`;
    const host = `${slug}.${HOSTS.central}`;
    const adminName = `Admin Uji ${suffix}`;

    const secret = randomSecret();
    const account = createAccount(null, { twoFactorSecret: secret });

    await submitSignIn(page, HOSTS.central, account.email, account.password);
    await page.locator('#code').fill(totp(secret));
    await page.getByRole('button', { name: 'Verifikasi' }).click();
    await expect(page.getByText(`Selamat datang, ${account.name}!`)).toBeVisible();

    // The list of schools, then the wizard.
    await page.getByRole('link', { name: 'Sekolah', exact: true }).first().click();
    await expect(page).toHaveURL(/\/sekolah$/);
    await page.getByRole('link', { name: 'Tambah sekolah' }).click();
    await expect(page).toHaveURL(/\/sekolah\/baru$/);

    // 1. Identity: the code follows the name.
    await page.getByLabel(/^Nama sekolah/).fill(name);
    await expect(page.getByLabel(/^Kode sekolah/)).toHaveValue(slug);
    await page.getByRole('button', { name: 'Lanjut' }).click();

    // 2. Domain (a `*.localhost` host answers on the loopback address, as the demo schools do).
    await page.getByLabel(/^Domain utama/).fill(host);
    await page.getByRole('button', { name: 'Lanjut' }).click();

    // 3. Super Admin.
    await page.getByLabel(/^Nama Super Admin/).fill(adminName);
    await page.getByLabel(/^Email Super Admin/).fill(`admin-${suffix}@contoh.test`);
    await page.getByRole('button', { name: 'Lanjut' }).click();

    // 4. Plan: the default limits.
    await expect(page.getByLabel(/^Paket/)).toBeVisible();
    await page.getByRole('button', { name: 'Siapkan sekolah' }).click();

    // The school page: every step done, `dns` included, with the connector's line in the log.
    await expect(page).toHaveURL(new RegExp(`/sekolah/${slug}$`));
    await expect(page.getByRole('heading', { level: 1, name })).toBeVisible();

    const log = page.locator('ol[aria-live="polite"]');
    await expect(log.locator('li[data-step]')).toHaveCount(STEPS.length);
    for (const step of STEPS) {
        await expect(log.locator(`li[data-step="${step}"]`)).toHaveAttribute('data-status', 'done');
    }
    await expect(log.locator('li[data-step="dns"]')).toContainText(`Cloudflare untuk ${host}: CNAME dibuat`);
    await expect(page.getByText('Selesai', { exact: true }).first()).toBeVisible();

    // The temporary password: shown once, then gone for good.
    await page.getByRole('button', { name: 'Tampilkan kata sandi' }).click();
    const confirm = page.getByRole('alertdialog');
    await expect(confirm).toContainText('Tampilkan kata sandi sementara?');
    await confirm.getByRole('button', { name: 'Tampilkan kata sandi' }).click();

    await expect(page.getByText(`Kata sandi sementara untuk ${adminName}`)).toBeVisible();
    const password = (await page.locator('[data-temporary-password]').textContent())?.trim() ?? '';
    expect(password.length).toBeGreaterThanOrEqual(12);
    await expect(page.getByRole('button', { name: 'Tampilkan kata sandi' })).toHaveCount(0);

    await page.reload();
    await expect(page.locator('[data-temporary-password]')).toHaveCount(0);
    await expect(page.getByRole('button', { name: 'Tampilkan kata sandi' })).toHaveCount(0);

    // The domain page, from the school's domain card.
    await page.getByRole('link', { name: 'Kelola domain', exact: true }).click();
    await expect(page).toHaveURL(new RegExp(`/sekolah/${slug}/domain$`));
    await expect(page.getByText(host, { exact: true }).first()).toBeVisible();
    await expect(page.getByText('Cloudflare sudah diatur. Domain bisa dihubungkan otomatis.')).toBeVisible();

    // "Periksa sekarang": DNS and the Cloudflare zone answer; nothing serves HTTPS for the host in the test.
    await page.getByRole('button', { name: 'Periksa sekarang' }).click();
    await expect(page.getByText(`Domain ${host} masih bermasalah. Lihat daftar periksa di bawah.`)).toBeVisible();

    const checklist = page.getByRole('region', { name: 'Daftar periksa' });
    await expect(checklist).toContainText('Domain terdaftar dan dikenali DNS: Beres');
    await expect(checklist).toContainText('Domain ada di akun Cloudflare: Beres');
    await expect(checklist).toContainText('HTTPS menjawab: Bermasalah');
    await expect(checklist).toContainText('Domain menjawab sebagai sekolah ini: Dilewati');
    await expect(page.getByRole('region', { name: 'Riwayat pemeriksaan' }).locator('li')).toHaveCount(1);

    // "Hubungkan lewat Cloudflare" asks first, then reports what it did.
    await page.getByRole('button', { name: 'Hubungkan lewat Cloudflare' }).click();
    const connect = page.getByRole('alertdialog');
    await expect(connect).toContainText(`Hubungkan ${host} lewat Cloudflare?`);
    await connect.getByRole('button', { name: 'Hubungkan lewat Cloudflare' }).click();
    await expect(page.getByText(new RegExp(`Cloudflare untuk ${host.replaceAll('.', '\\.')}: CNAME`))).toBeVisible();

    // And back to the school.
    await page.getByRole('link', { name: `Kembali ke ${name}` }).click();
    await expect(page).toHaveURL(new RegExp(`/sekolah/${slug}$`));
});
