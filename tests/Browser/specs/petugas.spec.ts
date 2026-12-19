// Staff work on registrations on both presets (R13, ported from the old petugas.e2e): find a registration in Data
// Pendaftar and open it, record a paper document and accept an upload in the Berkas tab, read the result in Riwayat,
// open the same registration from the Berkas queue, check the staff pages at desktop and phone width, and download
// the export. Every test makes its own registration (`petugas-registration`), so the tests run in any order.
import { mkdirSync } from 'node:fs';
import type { Page } from '@playwright/test';

import { createAccount, submitSignIn, type TestAccount } from '../support/auth.ts';
import { umumSchool } from '../support/daftar.ts';
import { DEMO_SCHOOLS, expect, fixture, HOSTS, test, url } from '../support/index.ts';
import { horizontalOverflow, watchErrors } from '../support/situs.ts';

interface PetugasRegistration {
    id: number;
    number: string;
    name: string;
    paper: { code: string; name: string };
    upload: { code: string; name: string };
}

interface School {
    slug: string;
    host: string;
}

/** Screenshots for the stage review land here when set (e.g. a scratchpad folder); none are taken otherwise. */
const SHOTS = process.env.PETUGAS_SCREENSHOTS ?? '';

const WIDTHS = [
    { width: 1280, height: 800 },
    { width: 360, height: 780 },
] as const;

function registration(school: School): PetugasRegistration {
    return fixture<PetugasRegistration>('petugas-registration', { school: school.slug });
}

async function signIn(page: Page, school: School, account: TestAccount): Promise<void> {
    await submitSignIn(page, school.host, account.username, account.password);
    await expect(page).toHaveURL(/\/dasbor$/);
}

async function openDetail(page: Page, school: School, person: PetugasRegistration): Promise<void> {
    await page.goto(url(school.host, `/admin/pendaftar?q=${encodeURIComponent(person.number)}`));
    await page
        .getByRole('link', { name: `Buka data ${person.name}` })
        .first()
        .click();
    await expect(page).toHaveURL(new RegExp(`/admin/pendaftar/${person.id}$`));
    await expect(page.locator('main h1')).toHaveText(person.name);
}

async function shoot(page: Page, school: School, name: string, fullPage = true): Promise<void> {
    if (SHOTS === '') {
        return;
    }

    mkdirSync(SHOTS, { recursive: true });
    await page.evaluate(() => Promise.all(document.getAnimations().map((animation) => animation.finished)));
    const width = page.viewportSize()?.width ?? 0;
    await page.screenshot({ path: `${SHOTS}/${school.slug}-${name}-${width}.png`, fullPage });
}

function scenarios(label: string, resolveSchool: () => School): void {
    test.describe(label, () => {
        let school: School;
        let panitia: TestAccount;

        test.beforeAll(() => {
            school = resolveSchool();
            panitia = createAccount(school.slug, { role: 'panitia' });
        });

        test('staff find a registration, settle two documents and read them in the history', async ({ page }) => {
            const person = registration(school);

            await signIn(page, school, panitia);
            await openDetail(page, school, person);

            await page.getByRole('tab', { name: 'Berkas' }).click();
            await expect(page).toHaveURL(/\?tab=berkas$/);

            const paper = page.locator(`li[data-document="${person.paper.code}"]`);
            await expect(paper).toContainText('Belum ada');
            await paper.getByRole('button', { name: 'Catat diterima' }).click();
            const receive = page.getByRole('dialog');
            await receive.getByLabel('Catatan (boleh dikosongkan)').fill('Fotokopi 2 lembar');
            await receive.getByRole('button', { name: 'Simpan', exact: true }).click();
            await expect(receive).toBeHidden();
            await expect(paper).toContainText('Diterima');
            await expect(paper.getByRole('button', { name: 'Catat diterima' })).toHaveCount(0);

            const upload = page.locator(`li[data-document="${person.upload.code}"]`);
            await expect(upload).toContainText('Menunggu diperiksa');
            await upload.getByRole('button', { name: 'Periksa' }).click();
            const review = page.getByRole('dialog');
            await review.getByRole('radio', { name: 'Terima' }).check();
            await review.getByRole('button', { name: 'Simpan hasil' }).click();
            await expect(review).toBeHidden();
            await expect(upload).toContainText('Diterima');
            await expect(page.getByRole('tab', { name: 'Berkas' })).toHaveAttribute('aria-selected', 'true');
            await expect(page).toHaveURL(/\?tab=berkas$/);
            await shoot(page, school, 'detail-berkas-settled');

            await page.getByRole('tab', { name: /^Riwayat/ }).click();
            const history = page.getByRole('tabpanel');
            await expect(history).toContainText(`Berkas ${person.paper.name}`);
            await expect(history).toContainText(`Berkas ${person.upload.name}`);
            await expect(history).toContainText(panitia.name);
            await shoot(page, school, 'detail-riwayat-settled');
        });

        test('the Berkas queue lists the registration and opens its documents', async ({ page }) => {
            const person = registration(school);

            await signIn(page, school, panitia);
            await page.goto(url(school.host, `/admin/berkas?q=${encodeURIComponent(person.number)}`));
            await page
                .getByRole('button', { name: `Buka berkas ${person.name}` })
                .first()
                .click();
            await expect(page).toHaveURL(new RegExp(`[?&]buka=${person.id}(&|$)`));

            const sheet = page.getByRole('dialog');
            await expect(sheet.getByRole('heading', { name: `Berkas ${person.name}` })).toBeVisible();
            await expect(sheet.locator(`li[data-document="${person.upload.code}"]`)).toContainText(
                'Menunggu diperiksa',
            );
            await expect(sheet.locator(`li[data-document="${person.paper.code}"]`)).toBeVisible();
        });

        for (const viewport of WIDTHS) {
            test(`the staff pages fit ${viewport.width} px without errors`, async ({ page }) => {
                const person = registration(school);
                await page.setViewportSize(viewport);
                const errors = watchErrors(page);

                await signIn(page, school, panitia);

                for (const [name, path] of [
                    ['dasbor', '/dasbor'],
                    ['pendaftar', '/admin/pendaftar'],
                    ['berkas', '/admin/berkas'],
                ] as const) {
                    await page.goto(url(school.host, path));
                    await expect(page.locator('main h1')).toBeVisible();
                    expect(await horizontalOverflow(page), path).toEqual({ over: 0, wide: [] });
                    await shoot(page, school, name);
                }

                await page.goto(url(school.host, `/admin/berkas?buka=${person.id}`));
                await expect(page.getByRole('dialog')).toBeVisible();
                await shoot(page, school, 'berkas-open', false);

                // The newest registration (the one made above) through the list, the way staff open it.
                await page.goto(url(school.host, '/admin/pendaftar?sort=-daftar'));
                await page
                    .getByRole('link', { name: `Buka data ${person.name}` })
                    .first()
                    .click();
                await expect(page.locator('main h1')).toHaveText(person.name);

                for (const tab of ['Data', 'Berkas', 'Riwayat']) {
                    await page.getByRole('tab', { name: new RegExp(`^${tab}`) }).click();
                    await expect(page.getByRole('tabpanel')).toBeVisible();
                    expect(await horizontalOverflow(page), `detail ${tab}`).toEqual({ over: 0, wide: [] });
                    await shoot(page, school, `detail-${tab.toLowerCase()}`);
                }

                expect(errors).toEqual([]);
            });
        }

        test('the export downloads a spreadsheet named after today', async ({ page }) => {
            registration(school);
            const admin = createAccount(school.slug, { role: 'admin-sekolah' });

            await signIn(page, school, admin);
            await page.goto(url(school.host, '/admin/pendaftar'));
            const download = page.waitForEvent('download');
            await page.getByRole('link', { name: 'Unduh Excel' }).click();

            expect((await download).suggestedFilename()).toMatch(/^data-pendaftar-\d{4}-\d{2}-\d{2}\.xlsx$/);
        });
    });
}

scenarios('a school on the umum preset', () => {
    const school = umumSchool();

    return { slug: school.slug, host: school.hosts[0] ?? '' };
});

scenarios('a demo school', () => ({ slug: DEMO_SCHOOLS.satu, host: HOSTS.satu }));
