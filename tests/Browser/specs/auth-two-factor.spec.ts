// Two-step verification (R5, D-207): a role that requires it is sent to set it up after the password, scans (here:
// reads) the key, confirms one code, keeps the recovery codes, and can later sign in with one of them.
import { createAccount, signOut, submitSignIn } from '../support/auth.ts';
import { expect, gotoSchool, HOSTS, test } from '../support/index.ts';
import { totp } from '../support/totp.ts';

test('a Super Admin turns on two-step verification and signs in with a recovery code', async ({ page }) => {
    const account = createAccount('demo-satu', { role: 'super-admin' });

    await submitSignIn(page, HOSTS.satu, account.username, account.password);
    await expect(page).toHaveURL(/\/atur-verifikasi$/);

    // Every other page sends the account back here until it is on.
    await gotoSchool(page, 'satu', '/dasbor');
    await expect(page).toHaveURL(/\/atur-verifikasi$/);

    await expect(page.getByRole('img', { name: /Kode QR/ })).toBeVisible();
    const secret = (await page.getByTestId('two-factor-secret').innerText()).replace(/\s/g, '');

    await page.locator('#code').fill('000000');
    await page.getByRole('button', { name: 'Aktifkan' }).click();
    await expect(page.getByText(/Kode belum sesuai/)).toBeVisible();

    await page.locator('#code').fill(totp(secret));
    await page.getByRole('button', { name: 'Aktifkan' }).click();

    await expect(page).toHaveURL(/\/atur-verifikasi\/kode-cadangan$/);
    const codes = (await page.getByTestId('recovery-codes').locator('li').allInnerTexts()).map((code) => code.trim());
    expect(codes.length).toBeGreaterThanOrEqual(8);

    await page.getByRole('link', { name: 'Saya Sudah Menyimpannya' }).click();
    await expect(page).toHaveURL(/\/dasbor$/);
    await signOut(page);

    // The codes are shown once only.
    await submitSignIn(page, HOSTS.satu, account.username, account.password);
    await expect(page).toHaveURL(/\/masuk\/verifikasi$/);

    await page.locator('#code').fill(codes[0] ?? '');
    await page.getByRole('button', { name: 'Verifikasi' }).click();
    await expect(page).toHaveURL(/\/dasbor$/);

    await gotoSchool(page, 'satu', '/atur-verifikasi/kode-cadangan');
    await expect(page.getByTestId('recovery-codes')).toHaveCount(0);
});

test('cancelling the code step goes back to the sign-in page', async ({ page }) => {
    const account = createAccount('demo-satu', { role: 'super-admin', twoFactorSecret: 'JBSWY3DPEHPK3PXP' });

    await submitSignIn(page, HOSTS.satu, account.username, account.password);
    await expect(page).toHaveURL(/\/masuk\/verifikasi$/);

    await page.getByRole('button', { name: 'Batal dan kembali ke halaman masuk' }).click();
    await expect(page).toHaveURL(/\/masuk$/);

    await gotoSchool(page, 'satu', '/masuk/verifikasi');
    await expect(page).toHaveURL(/\/masuk$/);
});
