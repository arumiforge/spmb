// Sekolah asal and its trace in Riwayat perubahan (R16, ported from the old referensi-riwayat.e2e): the school admin
// adds a school in the list's dialog, finds it by search, deactivates it after the question, and finds both steps in
// Riwayat under the admin's own name. The import and the applicants' addresses have no staff page in the rewrite.
// The fixture `reference-regions` fills the region lists, which are empty in a fresh browser install.
import type { Page } from '@playwright/test';

import { createAccount, submitSignIn } from '../support/auth.ts';
import { umumSchool } from '../support/daftar.ts';
import { DEMO_SCHOOLS, expect, fixture, HOSTS, test, url } from '../support/index.ts';
import { horizontalOverflow, watchErrors } from '../support/situs.ts';

interface School {
    slug: string;
    host: string;
}

/** Opens one list of the dialog and picks its first choice; the lists below load from the reference data. */
async function pickFirst(page: Page, label: RegExp): Promise<void> {
    const list = page.getByRole('dialog').getByRole('combobox', { name: label });
    await expect(list).toBeEnabled();
    await list.click();
    await page.getByRole('option').first().click();
    await expect(page.getByRole('listbox')).toHaveCount(0);
}

function scenarios(label: string, resolveSchool: () => School): void {
    test(`${label}: a school is added, found, deactivated and traced`, async ({ page }) => {
        const school = resolveSchool();
        const admin = createAccount(school.slug, { role: 'admin-sekolah' });
        fixture('reference-regions', { school: school.slug });
        const word = Date.now().toString(36);
        const name = `SD Uji ${word}`;
        const errors = watchErrors(page);

        await submitSignIn(page, school.host, admin.username, admin.password);
        await expect(page).toHaveURL(/\/dasbor$/);
        await page.goto(url(school.host, '/admin/referensi/sekolah'));

        await page.getByRole('button', { name: 'Tambah sekolah' }).first().click();
        const dialog = page.getByRole('dialog');
        await dialog.getByLabel('Nama sekolah').fill(name);
        await pickFirst(page, /^Jenjang/);
        await pickFirst(page, /^Provinsi/);
        await pickFirst(page, /^Kabupaten/);
        await pickFirst(page, /^Kecamatan/);
        await dialog.getByRole('button', { name: 'Simpan sekolah' }).click();
        await expect(dialog).toHaveCount(0);

        await page.getByRole('searchbox').fill(`uji ${word}`);
        await expect(page).toHaveURL(/[?&]q=/);
        const row = page.getByRole('row').filter({ hasText: name });
        await expect(row).toHaveCount(1);
        await expect(row.getByText('Aktif', { exact: true })).toBeVisible();

        await row.getByRole('button', { name: /Nonaktifkan/ }).click();
        await page
            .getByRole('alertdialog')
            .getByRole('button', { name: /Nonaktifkan/ })
            .click();
        await expect(row.getByText('Nonaktif', { exact: true })).toBeVisible();

        await page.goto(url(school.host, '/admin/riwayat'));
        await page.getByRole('searchbox').fill(word);
        await expect(page).toHaveURL(/[?&]q=/);
        const entries = page.getByRole('row').filter({ hasText: name });
        await expect(entries).toHaveCount(2);
        await expect(entries.first()).toContainText('Sekolah asal');

        await entries
            .first()
            .getByRole('button', { name: /^Lihat catatan/ })
            .click();
        const sheet = page.getByRole('dialog');
        await expect(sheet.getByText('Sebelum').first()).toBeVisible();
        await expect(sheet.getByText('Ya', { exact: true })).toBeVisible();
        await expect(sheet.getByText('Tidak', { exact: true })).toBeVisible();
        expect(await sheet.innerText()).not.toMatch(/\{"|App\\|[a-z]+_[a-z]+/);

        expect(await horizontalOverflow(page)).toEqual({ over: 0, wide: [] });
        expect(errors).toEqual([]);
    });
}

scenarios('a school on the umum preset', () => {
    const school = umumSchool();

    return { slug: school.slug, host: school.hosts[0] ?? '' };
});

scenarios('a demo school', () => ({ slug: DEMO_SCHOOLS.satu, host: HOSTS.satu }));
