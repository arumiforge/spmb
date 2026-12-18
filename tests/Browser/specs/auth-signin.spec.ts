// Sign-in on both hosts (R5, D-206): one field for email or username, friendly refusals, the forced password
// change, sign-out from the account menu, and the Platform Admin's two-step check on the central host.
import { createAccount, signOut, submitSignIn } from '../support/auth.ts';
import { expect, gotoSchool, HOSTS, test } from '../support/index.ts';
import { randomSecret, totp } from '../support/totp.ts';

test('school staff sign in with their username and sign out from the account menu', async ({ page }) => {
    const account = createAccount('demo-satu');

    await submitSignIn(page, HOSTS.satu, account.username, account.password);

    await expect(page).toHaveURL(/\/dasbor$/);
    await expect(page.getByText(`Selamat datang, ${account.name}!`)).toBeVisible();

    await signOut(page);
    await gotoSchool(page, 'satu', '/dasbor');
    await expect(page).toHaveURL(/\/masuk$/);
});

test('a wrong password gets a plain refusal, then the email signs in', async ({ page }) => {
    const account = createAccount('demo-satu');

    await submitSignIn(page, HOSTS.satu, account.username, 'bukan-kata-sandinya');

    await expect(page).toHaveURL(/\/masuk$/);
    await expect(
        page.getByText('Email, nama pengguna, atau kata sandi belum sesuai. Periksa lagi, lalu coba sekali lagi.'),
    ).toBeVisible();

    await submitSignIn(page, HOSTS.satu, account.email, account.password);
    await expect(page).toHaveURL(/\/dasbor$/);
});

test('an account of one school cannot sign in on another school', async ({ page }) => {
    const account = createAccount('demo-satu');

    await submitSignIn(page, HOSTS.dua, account.username, account.password);

    await expect(page).toHaveURL(/\/masuk$/);
    await expect(page.getByText(/belum sesuai/)).toBeVisible();
});

test('a temporary password must be replaced before anything else', async ({ page }) => {
    const account = createAccount('demo-satu', { mustChangePassword: true });

    await submitSignIn(page, HOSTS.satu, account.username, account.password);
    await expect(page).toHaveURL(/\/ganti-kata-sandi$/);

    await gotoSchool(page, 'satu', '/dasbor');
    await expect(page).toHaveURL(/\/ganti-kata-sandi$/);

    await page.locator('#password').fill('kata-sandi-baru-123');
    await page.locator('#password_confirmation').fill('kata-sandi-baru-123');
    await page.getByRole('button', { name: 'Simpan Kata Sandi' }).click();

    await expect(page).toHaveURL(/\/dasbor$/);
    await signOut(page);

    await submitSignIn(page, HOSTS.satu, account.username, 'kata-sandi-baru-123');
    await expect(page).toHaveURL(/\/dasbor$/);
});

test('a Platform Admin signs in on the central host with the authenticator code', async ({ page }) => {
    const secret = randomSecret();
    const account = createAccount(null, { twoFactorSecret: secret });

    await submitSignIn(page, HOSTS.central, account.email, account.password);
    await expect(page).toHaveURL(/\/masuk\/verifikasi$/);

    await page.locator('#code').fill('000000');
    await page.getByRole('button', { name: 'Verifikasi' }).click();
    await expect(page.getByText(/Kode belum sesuai/)).toBeVisible();

    await page.locator('#code').fill(totp(secret));
    await page.getByRole('button', { name: 'Verifikasi' }).click();

    await expect(page).toHaveURL(new RegExp(`^http://${HOSTS.central}:\\d+/$`));
    await expect(page.getByText(`Selamat datang, ${account.name}!`)).toBeVisible();

    await signOut(page);
});
