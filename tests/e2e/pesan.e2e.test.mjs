// End to end: WhatsApp messages (overhaul stage 14, D-157, D-158, D-159). A Kelas Reguler child registers on /daftar
// with a valid phone number. Signed in as the demo Admin Sekolah, a new template "Uji <word>" is written on Templat
// Pesan with the placeholder buttons ({nama}, {nomor}), its live example is checked and it is saved switched on. On
// Kirim Pesan the template is chosen, the child is picked by its registration number, the preview counts one child
// and shows the child's name, and the message is sent now (confirm dialog). The send-out page lists it; after one
// run of the queue worker (`php spark pesan:kirim`, fake driver) it says "Terkirim", and so does the Pesan tab of
// the child's registration. At 1280 and 360 px Templat Pesan, its form, every step of Kirim Pesan, Riwayat Pesan,
// the send-out page and the Pesan tab open without browser errors and no wider than the screen (screenshots
// `pesan-*.png`). Finally the demo Panitia opens Kirim Pesan but gets "akses ditolak" (403) on Templat Pesan.
// before() runs the idempotent Pesan demo seeder, which picks the fake driver ("uji coba") unless a driver is
// already chosen; the test stops when the screen does not say "Mode uji coba", so it never sends a real message.
// Set E2E_NO_SPARK=1 when the app runs where `php spark` cannot reach its database: the worker step is skipped
// then. Each run writes a new template and registers a new child, so it can run again on the same database. Run:
// node --test tests/e2e/pesan.e2e.test.mjs (BASE_URL defaults to http://localhost:8080).
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { mkdirSync, rmSync } from 'node:fs';
import { join } from 'node:path';
import { after, before, test } from 'node:test';
import { fileURLToPath } from 'node:url';

import { DEMO_ADMIN, DEMO_STAFF, writeFixtures } from './fixtures.mjs';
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
import { GENERAL_STATEMENT, chooseClass, fillForm, submitAndCheck, tick } from './register.mjs';

const SMALL_PHONE = { width: 360, height: 740 };
const ROOT = fileURLToPath(new URL('../../', import.meta.url));
const NO_SPARK = Boolean(process.env.E2E_NO_SPARK);

let browser;
let files;
/** Signed-in cookies of the demo Admin Sekolah: one sign-in for the whole file (the sign-in form is rate limited). */
let admin;
const word = uniqueWord();
/** The template of the main scenario. */
const template = { name: `Uji ${word}`, id: 0 };
/** The child of the main scenario, with its registration id and the send-out page. */
const child = { name: '', number: '', id: 0, batchUrl: '' };

/** Runs a spark command in the project root and returns its output. */
function spark(...args) {
    return execFileSync('php', ['spark', ...args], { cwd: ROOT, encoding: 'utf8', timeout: 180_000 });
}

before(async () => {
    await assertServerUp();

    if (!NO_SPARK) {
        // Fake driver (when none is chosen yet) and the starting templates switched on; safe to run again.
        spark('db:seed', 'Modules\\Pesan\\Database\\Seeds\\DemoSeeder');
    }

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
    await page.screenshot({ path: join(OUTPUT_DIR, `pesan-${name}-${viewport.width}.png`), fullPage: true });
}

/** Opens a page, checks the answer and waits for its heading. */
async function visit(page, path) {
    const response = await open(page, path);
    assert.equal(response?.status(), 200, `GET ${path} answered ${response?.status()}`);
    await page.locator('main h1').first().waitFor();
}

/** The confirm dialog: checks its title and presses the confirm button. */
async function confirmDialog(page, title, button) {
    const dialog = page.getByRole('alertdialog');
    await dialog.waitFor();
    assert.match(await dialog.innerText(), title);
    await dialog.getByRole('button', { name: button, exact: true }).click();
    await dialog.waitFor({ state: 'hidden' });
}

/** The visible delivery state of the child's message on the send-out page (table on desktop, cards on phones). */
function messageRow(page) {
    return page
        .locator('main table tbody tr, main [data-slot="message-card"]')
        .filter({ hasText: child.number })
        .locator('visible=true')
        .first();
}

test('a template written by Admin Sekolah reaches the picked child and shows as sent', { timeout: 420_000 }, async () => {
    child.name = `Anak Pesan ${word}`;

    await withPage(browser, 'pesan-daftar', DESKTOP, async (page) => {
        await chooseClass(page, 1);
        await fillForm(page, child.name, files);
        await tick(page, GENERAL_STATEMENT);
        child.number = await submitAndCheck(page);
    });

    // Templat Pesan: a new template with the placeholder buttons, the live example, saved switched on.
    await withPage(
        browser,
        'pesan-templat',
        DESKTOP,
        async (page) => {
            await visit(page, '/admin/pengaturan/templat-pesan');
            await page.getByRole('link', { name: 'Tambah templat' }).first().click();
            await page.waitForURL(/\/admin\/pengaturan\/templat-pesan\/tambah$/);
            await page.locator('#app[data-ready="true"]').waitFor({ state: 'attached' });

            const form = byTestId(page, 'templat-form');
            await form.getByLabel('Nama templat').fill(template.name);
            await form.getByRole('radio', { name: /Dipilih saat mengirim pesan/ }).click();
            const body = form.locator('textarea');
            await body.fill(`Halo Bapak/Ibu, pesan uji ${word} untuk `);
            // A button puts the code at the cursor and hands the focus back to the text (next frame).
            const insert = async (label, after) => {
                await form.getByRole('button', { name: `Sisipkan ${label}` }).click();
                await page.waitForFunction(() => document.activeElement?.tagName === 'TEXTAREA');
                await page.keyboard.type(after);
            };
            await insert('Nama calon murid', ' dengan nomor pendaftaran ');
            await insert('Nomor pendaftaran', '.');
            assert.equal(
                await body.inputValue(),
                `Halo Bapak/Ibu, pesan uji ${word} untuk {nama} dengan nomor pendaftaran {nomor}.`,
                'the buttons insert the codes at the cursor',
            );

            const example = byTestId(page, 'template-preview');
            await example.getByText('Ahmad Fauzi', { exact: false }).waitFor();
            assert.equal(
                (await example.innerText()).trim(),
                `Halo Bapak/Ibu, pesan uji ${word} untuk Ahmad Fauzi dengan nomor pendaftaran 2711012.`,
                'the live example fills in the made-up data',
            );

            const active = form.getByRole('switch', { name: /Templat menyala/ });
            if ((await active.getAttribute('aria-checked')) !== 'true') {
                await active.click();
            }

            await form.getByRole('button', { name: 'Simpan templat' }).click();
            await page.waitForURL(/\/admin\/pengaturan\/templat-pesan$/);
            await page.getByText(`Templat "${template.name}" disimpan.`).first().waitFor();

            const row = page.locator('main li[data-template]').filter({ hasText: template.name });
            await row.getByText('Menyala', { exact: true }).first().waitFor();
            template.id = Number((await row.getAttribute('id')).replace('templat-', ''));
            assert.ok(template.id > 0, 'the template row carries its id');
        },
        admin,
    );

    // Kirim Pesan: template, the child picked by number, the preview, send now.
    await withPage(
        browser,
        'pesan-kirim',
        DESKTOP,
        async (page) => {
            await visit(page, '/admin/pesan');
            await page.getByText('Mode uji coba: pesan tidak benar-benar dikirim.').waitFor({ timeout: 5_000 }).catch(() => {
                throw new Error(
                    'Kirim Pesan does not show "Mode uji coba": set the fake driver (Pengaturan → Layanan WhatsApp → ' +
                        'Uji coba) before running this test, so no real message is sent.',
                );
            });

            await page.locator('label').filter({ hasText: template.name }).first().click();
            await page.getByRole('button', { name: 'Lanjut' }).click();

            await page.locator('label[for="mode-pick"]').click();
            await page.locator('#cari-anak').fill(child.number);
            await page.getByRole('button', { name: `Pilih ${child.name}` }).click();
            await page.locator('[data-slot="picked"]').getByText(child.name).waitFor();
            await page.getByRole('button', { name: 'Lanjut' }).click();

            const counts = page.locator('[data-slot="preview-counts"] dd');
            await counts.first().waitFor();
            assert.deepEqual(await counts.allInnerTexts(), ['1', '1', '0'], 'one child, one message, none skipped');
            const example = page.locator('[data-slot="example-body"]');
            assert.equal(
                (await example.innerText()).trim(),
                `Halo Bapak/Ibu, pesan uji ${word} untuk ${child.name} dengan nomor pendaftaran ${child.number}.`,
                "the preview is the child's own message",
            );
            await page.getByRole('button', { name: 'Lanjut' }).click();

            await page.getByRole('radio', { name: /Kirim sekarang/ }).waitFor();
            assert.equal(await page.locator('#waktu-sekarang').getAttribute('aria-checked'), 'true', 'send now is the default');
            await page.getByRole('button', { name: 'Kirim pesan' }).click();
            await confirmDialog(page, /Kirim pesan ke 1 orang tua\?/, 'Ya, kirim');

            await page.waitForURL(/\/admin\/pesan\/riwayat\/\d+$/);
            await page.locator('#app[data-ready="true"]').waitFor({ state: 'attached' });
            await page.getByText('Pesan untuk 1 orang tua masuk antrean dan dikirim bertahap.').first().waitFor();
            child.batchUrl = new URL(page.url()).pathname;
            await messageRow(page).getByText(/Menunggu dikirim|Sedang dikirim|Terkirim/).first().waitFor();
        },
        admin,
    );

    if (NO_SPARK) {
        test.diagnostic('E2E_NO_SPARK is set: the queue worker (php spark pesan:kirim) and the "Terkirim" checks are skipped.');

        return;
    }

    // The queue worker sends due messages (fake driver); messages queued by other runs may come first.
    for (let run = 1; run <= 5; run++) {
        const output = spark('pesan:kirim');
        const state = await (async () => {
            let text = '';
            await withPage(
                browser,
                'pesan-riwayat-status',
                DESKTOP,
                async (page) => {
                    await visit(page, child.batchUrl);
                    text = await messageRow(page).innerText();
                },
                admin,
            );

            return text;
        })();

        if (/Terkirim/.test(state)) {
            break;
        }

        assert.ok(run < 5, `the message is not sent after 5 worker runs (last: ${output.trim()}; row: ${state})`);
    }

    // Riwayat Pesan lists the send-out; the Pesan tab of the registration shows the message as sent.
    await withPage(
        browser,
        'pesan-tab',
        DESKTOP,
        async (page) => {
            await visit(page, '/admin/pesan/riwayat');
            await page.locator(`main a[href$="${child.batchUrl}"]`).locator('visible=true').first().waitFor();

            await visit(page, `/admin/pendaftar?q=${encodeURIComponent(child.number)}`);
            await page.getByRole('link', { name: child.name }).locator('visible=true').first().click();
            await page.waitForURL(/\/admin\/pendaftar\/\d+/);
            child.id = Number(/\/admin\/pendaftar\/(\d+)/.exec(page.url())[1]);
            await page.locator('#app[data-ready="true"]').waitFor({ state: 'attached' });
            await page.getByRole('tab', { name: 'Pesan' }).click();
            const item = page.locator('[data-slot="registration-messages"] li').filter({ hasText: template.name });
            await item.getByText('Terkirim', { exact: true }).waitFor();
            await item.getByRole('link', { name: 'Lihat pengirimannya' }).waitFor();
        },
        admin,
    );
});

for (const viewport of [DESKTOP, SMALL_PHONE]) {
    test(`message pages render cleanly at ${viewport.width}px`, { timeout: 180_000 }, async () => {
        const errors = [];
        const listen = (page) => {
            page.on('pageerror', (error) => errors.push(`page error: ${error.message}`));
            page.on('console', (message) => {
                if (message.type() === 'error') {
                    errors.push(`console error: ${message.text()}`);
                }
            });
        };

        await withPage(
            browser,
            `pesan-halaman-${viewport.width}`,
            viewport,
            async (page) => {
                listen(page);

                for (const [slug, path] of [
                    ['templat', '/admin/pengaturan/templat-pesan'],
                    ['templat-tambah', '/admin/pengaturan/templat-pesan/tambah'],
                    ['riwayat', '/admin/pesan/riwayat'],
                ]) {
                    await visit(page, path);
                    await shoot(page, slug, viewport);
                    await fitsTheScreen(page, path);
                }

                // Every step of Kirim Pesan, with the template and the child already chosen in the address.
                const chosen = template.id > 0 && child.id > 0;
                await visit(page, chosen ? `/admin/pesan?templat=${template.id}&pilih=${child.id}` : '/admin/pesan');
                await shoot(page, 'kirim-1', viewport);
                await fitsTheScreen(page, 'Kirim Pesan, step 1');

                if (chosen) {
                    for (const step of [2, 3, 4]) {
                        await page.getByRole('button', { name: 'Lanjut' }).click();
                        await page.getByRole('navigation', { name: `Langkah ${step} dari 4` }).waitFor();
                        if (step === 3) {
                            await page.locator('[data-slot="example-body"]').waitFor();
                        }
                        await shoot(page, `kirim-${step}`, viewport);
                        await fitsTheScreen(page, `Kirim Pesan, step ${step}`);
                    }

                    // Send later shows the date and time field.
                    await page.getByRole('radio', { name: /Kirim pada/ }).click();
                    await page.locator('#jadwal').waitFor();
                    await fitsTheScreen(page, 'Kirim Pesan, send later');
                }

                if (child.batchUrl !== '') {
                    await visit(page, child.batchUrl);
                    await messageRow(page).waitFor();
                    await shoot(page, 'pengiriman', viewport);
                    await fitsTheScreen(page, child.batchUrl);
                }

                if (child.id > 0) {
                    await visit(page, `/admin/pendaftar/${child.id}#pesan`);
                    await page.locator('[data-slot="registration-messages"]').waitFor();
                    await shoot(page, 'tab', viewport);
                    await fitsTheScreen(page, 'the Pesan tab');
                }
            },
            admin,
        );

        assert.deepEqual(errors, [], `browser errors at ${BASE_URL}`);
    });
}

test('Panitia may send messages but not edit templates', async () => {
    const staff = { storageState: await signedInState(browser, DEMO_STAFF) };

    await withPage(
        browser,
        'pesan-panitia',
        DESKTOP,
        async (page) => {
            await visit(page, '/admin/pesan');
            await page.getByRole('navigation', { name: 'Langkah 1 dari 4' }).waitFor();

            const response = await page.goto(new URL('/admin/pengaturan/templat-pesan', BASE_URL).toString());
            assert.equal(
                response?.status(),
                403,
                `GET /admin/pengaturan/templat-pesan answered ${response?.status()} for the Panitia`,
            );
            assert.match(page.url(), /\/admin\/akses-ditolak/);
        },
        staff,
    );
});
