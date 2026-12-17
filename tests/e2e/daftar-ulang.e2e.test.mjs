// End to end: re-registration and the parent interview (overhaul stage 15, D-126, D-160, D-161). A Kelas Reguler
// child registers on /daftar; signed in as the demo Admin Sekolah, the child gets "Diterima" on Hasil Seleksi, is
// approved and put into the demo result announcement "Hasil Seleksi Gelombang 1" (already showing), so it may
// re-register. On the desk (/admin/daftar-ulang) the child is found by registration number, and again by the card
// QR: the card PDF's QR is decoded (qr.mjs) and its address typed into the field, as a USB scanner would. Both open
// the same workspace. There: "Mulai daftar ulang"; Berkas Asli receives every required original and gives one back;
// Wawancara fills the father partly (income 4500000), "Simpan draf", reloads and finds the answers again, then sets
// the mother's income and finishes; Ringkasan confirms, shows the proof number and downloads the PDF proof, which
// must be a PDF without the income amount in any format. At 1280 and 360 px Data Daftar Ulang, the desk, the three
// workspace tabs and Pengaturan → Wawancara open without browser errors and no wider than the screen (screenshots
// `daftar-ulang-*.png`).
// Needs the demo install (`php spark spmb:install --demo`: accounts, an open wave, the published result announcement
// and, from the DaftarUlang DemoSeeder, wawancara.view and wawancara.edit for `admin`; an older database gets them
// with `php spark db:seed 'Modules\DaftarUlang\Database\Seeds\DemoSeeder'`). Every run registers a new child, so it
// can run again on the same database. Run: node --test tests/e2e/daftar-ulang.e2e.test.mjs (BASE_URL defaults to
// http://localhost:8080).
import assert from 'node:assert/strict';
import { mkdirSync, rmSync } from 'node:fs';
import { join } from 'node:path';
import { after, before, test } from 'node:test';

import { DEMO_ADMIN, writeFixtures } from './fixtures.mjs';
import {
    BASE_URL,
    DESKTOP,
    OUTPUT_DIR,
    assertServerUp,
    byTestId,
    chromium,
    fitsTheScreen,
    open,
    signedInState,
    uniqueWord,
    withPage,
} from './helpers.mjs';
import { contentStreams, readCardQr } from './qr.mjs';
import { GENERAL_STATEMENT, chooseClass, fillForm, submitAndCheck, tick } from './register.mjs';

const SMALL_PHONE = { width: 360, height: 740 };
const ANNOUNCEMENT = 'Hasil Seleksi Gelombang 1';
const INCOME = '4500000';
const DEPENDANTS = '3';

let browser;
let files;
/** Signed-in cookies of the demo Admin Sekolah: one sign-in for the whole file (the sign-in form is rate limited). */
let admin;
/** The child of the main scenario; `workspace` is its workspace path once found. */
const child = { name: '', number: '', workspace: '' };

before(async () => {
    await assertServerUp();
    files = writeFixtures();
    browser = await chromium.launch();
    admin = { storageState: await signedInState(browser, DEMO_ADMIN) };
});

after(async () => {
    await browser?.close();

    if (files) {
        rmSync(files.dir, { recursive: true, force: true });
    }
});

async function shoot(page, name, viewport) {
    mkdirSync(OUTPUT_DIR, { recursive: true });
    await page.screenshot({ path: join(OUTPUT_DIR, `daftar-ulang-${name}-${viewport.width}.png`), fullPage: true });
}

/** Opens a page, checks the answer and waits for its heading. */
async function visit(page, path) {
    const response = await open(page, path);
    assert.equal(response?.status(), 200, `GET ${path} answered ${response?.status()}`);
    await page.locator('main h1').first().waitFor();
}

/** Hasil Seleksi searched for the child, so only the child's row is listed. */
async function openResults(page) {
    await visit(page, `/admin/hasil-seleksi?q=${encodeURIComponent(child.number)}`);
    await page.locator('main').getByText(child.name).locator('visible=true').first().waitFor();
}

async function resultStatus(page, status) {
    await page.locator('main table tbody tr').filter({ hasText: child.number }).getByText(status, { exact: true }).first().waitFor();
}

async function pick(page) {
    const box = page.getByRole('checkbox', { name: `Pilih ${child.name}` }).locator('visible=true').first();

    if ((await box.getAttribute('aria-checked')) !== 'true') {
        await box.click();
    }
}

/** Types a number or a card address on the desk and returns the workspace path it opens. */
async function lookUp(page, code) {
    await visit(page, '/admin/daftar-ulang');
    await page.locator('#kode-daftar-ulang').fill(code);
    await page.getByRole('button', { name: 'Cari', exact: true }).click();
    await page.waitForURL(/\/admin\/daftar-ulang\/\d+(?:[?#]|$)/);
    await page.locator('#app[data-ready="true"]').waitFor({ state: 'attached' });
    await page.locator('main').getByText(child.number, { exact: true }).first().waitFor();

    return new URL(page.url()).pathname;
}

/** Opens a workspace tab by its name and waits for it to be selected. */
async function tab(page, name) {
    const trigger = page.getByRole('tab', { name, exact: true });
    await trigger.click();
    await page.locator(`[role="tab"][aria-selected="true"]`).filter({ hasText: name }).waitFor();
}

/** The card of one parent on the Wawancara tab. */
function guardian(page, relation) {
    return page.locator(`[data-guardian="${relation}"]`);
}

/** The text drawn in a PDF (FPDF content streams), for "does not contain" checks. */
function pdfText(pdf) {
    return contentStreams(pdf).join('\n');
}

test('an accepted child is found by number and card QR, re-registers, is interviewed and gets a proof', { timeout: 420_000 }, async () => {
    child.name = `Anak Daftar Ulang ${uniqueWord()}`;

    await withPage(browser, 'daftar-ulang-daftar', DESKTOP, async (page) => {
        await chooseClass(page, 1);
        await fillForm(page, child.name, files);
        await tick(page, GENERAL_STATEMENT);
        child.number = await submitAndCheck(page);
    });

    // Make the child eligible: Diterima, approved, in the visible demo result announcement.
    await withPage(
        browser,
        'daftar-ulang-hasil',
        DESKTOP,
        async (page) => {
            await openResults(page);
            await page.getByRole('button', { name: `Tetapkan hasil ${child.name}` }).locator('visible=true').first().click();
            const decide = byTestId(page, 'hasil-decide-form');
            await decide.waitFor();
            await decide.getByRole('radio', { name: 'Diterima', exact: true }).click();
            await decide.getByRole('combobox').filter({ hasText: 'Reguler' }).waitFor();
            await byTestId(page, 'hasil-decide-save').click();
            await decide.waitFor({ state: 'hidden' });
            await resultStatus(page, 'Draf');

            await pick(page);
            await byTestId(page, 'hasil-approve-bulk').filter({ hasText: '(1)' }).click();
            const approve = page.getByRole('alertdialog');
            await approve.waitFor();
            await approve.getByRole('button', { name: 'Setujui', exact: true }).click();
            await approve.waitFor({ state: 'hidden' });
            await resultStatus(page, 'Disetujui');

            await pick(page);
            await byTestId(page, 'hasil-attach-bulk').filter({ hasText: '(1)' }).click();
            const attach = byTestId(page, 'hasil-attach-form');
            await attach.waitFor();
            await attach.getByRole('radio', { name: new RegExp(ANNOUNCEMENT) }).click();
            await byTestId(page, 'hasil-attach-save').click();
            await attach.waitFor({ state: 'hidden' });
            await resultStatus(page, 'Diumumkan');
        },
        admin,
    );

    await withPage(
        browser,
        'daftar-ulang-cari',
        DESKTOP,
        async (page) => {
            // By registration number.
            child.workspace = await lookUp(page, child.number);
            const id = child.workspace.split('/').pop();

            // By the card QR: print the card (the QR address is made on the first print), decode it, type it in.
            const card = await page.request.get(new URL(`/admin/pendaftar/${id}/kartu`, BASE_URL).toString());
            assert.equal(card.status(), 200, `the card answered ${card.status()}`);
            const address = await readCardQr(await card.body());
            assert.match(address, /\/kartu\/[A-Za-z0-9_-]{20,64}$/, `the card QR holds "${address}"`);
            assert.ok(!address.includes(child.number), 'the QR never holds the registration number');
            assert.equal(await lookUp(page, address), child.workspace, 'the QR opens the same workspace');
        },
        admin,
    );

    await withPage(
        browser,
        'daftar-ulang-workspace',
        DESKTOP,
        async (page) => {
            await visit(page, child.workspace);
            const actions = byTestId(page, 'workspace-actions');
            await actions.getByRole('button', { name: 'Mulai daftar ulang' }).click();
            await actions.getByRole('button', { name: 'Mulai daftar ulang' }).waitFor({ state: 'detached' });

            // Berkas Asli: receive every required original, then give the first one back.
            await tab(page, 'Berkas Asli');
            const originals = page.getByRole('list', { name: 'Berkas asli' });
            const required = originals.locator('li').filter({ hasText: 'Wajib' });
            const names = await required.evaluateAll((rows) => rows.map((row) => row.getAttribute('aria-label')));
            assert.ok(names.length > 0, 'the demo has required originals');

            for (const name of names) {
                await page.getByRole('button', { name: `Terima berkas asli ${name}`, exact: true }).click();
                await originals.getByRole('listitem', { name, exact: true }).getByText('Berkas asli diterima', { exact: false }).waitFor();
            }

            await page.getByText(`${names.length} dari ${names.length} berkas wajib sudah diterima.`).waitFor();
            await page.getByRole('button', { name: `Kembalikan berkas asli ${names[0]}`, exact: true }).click();
            await originals.getByRole('listitem', { name: names[0], exact: true }).getByText('Dikembalikan ke orang tua', { exact: false }).waitFor();

            // Wawancara: the father partly, saved as a draft.
            await tab(page, 'Wawancara');
            const father = guardian(page, 'father');
            await father.waitFor();
            const occupation = father.getByLabel('Pekerjaan', { exact: true });
            await occupation.selectOption({ index: 1 });
            const occupationValue = await occupation.inputValue();
            await father.getByRole('radio', { name: 'Ada penghasilan' }).click();
            await father.getByRole('radio', { name: 'Jumlah per bulan' }).click();
            await father.getByLabel('Penghasilan per bulan (Rp)').fill(INCOME);
            await father.getByLabel('Jumlah tanggungan').fill(DEPENDANTS);
            await byTestId(page, 'wawancara-save').click();
            await byTestId(page, 'wawancara-tab').getByText('Ada jawaban yang belum disimpan.').waitFor({ state: 'detached' });
            await page.locator('[aria-label="Status per bagian"]').getByText('Sedang berjalan', { exact: false }).first().waitFor();

            // Open the page again on the Wawancara tab: the draft comes back. (A save answers with a redirect to the
            // workspace without the #wawancara hash, so a plain reload would open Ringkasan.)
            await page.goto('about:blank');
            await visit(page, `${child.workspace}#wawancara`);
            await byTestId(page, 'wawancara-tab').waitFor();
            assert.equal(await father.getByLabel('Pekerjaan', { exact: true }).inputValue(), occupationValue, 'occupation resumed');
            assert.equal(await father.getByRole('radio', { name: 'Ada penghasilan' }).getAttribute('aria-checked'), 'true', 'income status resumed');
            assert.equal(await father.getByLabel('Penghasilan per bulan (Rp)').inputValue(), INCOME, 'income amount resumed');
            assert.equal(await father.getByLabel('Jumlah tanggungan').inputValue(), DEPENDANTS, 'dependants resumed');

            // The mother, then "Selesai".
            await guardian(page, 'mother').getByRole('radio', { name: 'Tidak diketahui' }).click();
            await byTestId(page, 'wawancara-finish').click();
            const finish = page.getByRole('alertdialog');
            await finish.waitFor();
            await finish.getByRole('button', { name: 'Selesai', exact: true }).click();
            await finish.waitFor({ state: 'hidden' });
            await byTestId(page, 'wawancara-reopen').waitFor();

            // Ringkasan: nothing blocks, confirm, proof number, proof PDF.
            await tab(page, 'Ringkasan');
            await page.getByText('Semua sudah lengkap. Daftar ulang bisa dikonfirmasi.').waitFor();
            await actions.getByRole('button', { name: 'Konfirmasi daftar ulang' }).click();
            const confirm = page.getByRole('alertdialog');
            await confirm.waitFor();
            await confirm.getByRole('button', { name: 'Konfirmasi daftar ulang' }).click();
            await confirm.waitFor({ state: 'hidden' });
            const proofNumber = page.locator('dt', { hasText: 'Nomor bukti' }).locator('xpath=following-sibling::dd');
            await proofNumber.waitFor();
            const number = (await proofNumber.innerText()).trim();
            assert.ok(number.length > 0, 'a proof number is shown');

            const href = await actions.getByRole('link', { name: 'Unduh bukti' }).getAttribute('href');
            const proof = await page.request.get(new URL(href, BASE_URL).toString());
            assert.equal(proof.status(), 200, `the proof answered ${proof.status()}`);
            assert.match(proof.headers()['content-type'] ?? '', /^application\/pdf/);
            const body = await proof.body();
            assert.equal(body.subarray(0, 5).toString('latin1'), '%PDF-');
            const text = pdfText(body);
            assert.ok(text.includes(number), 'the proof carries its number');

            for (const amount of [INCOME, '4.500.000', '4,500,000']) {
                assert.ok(!text.includes(amount), `the proof does not show the income (${amount})`);
            }
        },
        admin,
    );
});

for (const viewport of [DESKTOP, SMALL_PHONE]) {
    test(`re-registration pages render cleanly at ${viewport.width}px`, { timeout: 180_000 }, async () => {
        const errors = [];

        await withPage(
            browser,
            `daftar-ulang-halaman-${viewport.width}`,
            viewport,
            async (page) => {
                page.on('pageerror', (error) => errors.push(`page error: ${error.message}`));
                page.on('console', (message) => {
                    if (message.type() === 'error') {
                        errors.push(`console error: ${message.text()}`);
                    }
                });

                for (const [slug, path] of [
                    ['data', '/admin/daftar-ulang/data'],
                    ['cari', '/admin/daftar-ulang'],
                    ['pengaturan-wawancara', '/admin/pengaturan/wawancara'],
                ]) {
                    await visit(page, path);
                    await shoot(page, slug, viewport);
                    await fitsTheScreen(page, path);
                }

                if (child.workspace !== '') {
                    await visit(page, child.workspace);

                    for (const [slug, name] of [
                        ['ringkasan', 'Ringkasan'],
                        ['berkas-asli', 'Berkas Asli'],
                        ['wawancara', 'Wawancara'],
                    ]) {
                        await tab(page, name);
                        await shoot(page, slug, viewport);
                        await fitsTheScreen(page, `${child.workspace}#${slug}`);
                    }
                }
            },
            admin,
        );

        assert.deepEqual(errors, [], `browser errors at ${BASE_URL}`);
    });
}
