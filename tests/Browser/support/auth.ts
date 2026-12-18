// Sign-in steps shared by the R5 auth specs: accounts come from the `auth-account` fixture (random username, the
// password `rahasia-uji-123`), and the pages are driven the way staff use them.
import { expect, type Page } from '@playwright/test';

import { fixture } from './artisan.ts';
import { url } from './env.ts';

export interface TestAccount {
    name: string;
    username: string;
    email: string;
    password: string;
}

export interface AccountOptions {
    /** A school role value, e.g. `super-admin` (two-step verification required by default). */
    role?: string;
    /** Two-step verification already on with this authenticator key. */
    twoFactorSecret?: string;
    mustChangePassword?: boolean;
}

/** A new staff account of a demo school (`demo-satu`, …), or a Platform Admin when `school` is null. */
export function createAccount(school: string | null, data: AccountOptions = {}): TestAccount {
    return fixture<TestAccount>(
        'auth-account',
        school === null ? { data: { ...data } } : { school, data: { ...data } },
    );
}

/** Opens the sign-in page of a host and submits the email-or-username field and the password. */
export async function submitSignIn(page: Page, host: string, login: string, password: string): Promise<void> {
    await page.goto(url(host, '/masuk'));
    await page.locator('#login').fill(login);
    await page.locator('#password').fill(password);
    await page.getByRole('button', { name: 'Masuk', exact: true }).click();
}

/** Signs out through the account menu of the staff and platform layout. */
export async function signOut(page: Page): Promise<void> {
    await page.getByRole('button', { name: /Menu akun/ }).click();
    await page.getByRole('menuitem', { name: 'Keluar' }).click();
    await expect(page).toHaveURL(/\/masuk$/);
    await expect(page.getByText('Anda sudah keluar. Sampai jumpa lagi.')).toBeVisible();
}
