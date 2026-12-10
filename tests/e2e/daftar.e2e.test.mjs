// End to end: the public registration form /daftar and its success page (overhaul stage 5, D-107, D-115…D-121).
// Needs the app running with demo data (`php spark spmb:install --demo`): Kelas Reguler (code 1), Kelas Tahfidz
// (code 2, extra statement `siap_mondok`), an open wave and the in-form documents `foto` and `sk-aktif`.
// Run: node --test 'tests/e2e/*.test.mjs' (BASE_URL defaults to http://localhost:8080). See tests/e2e/README.md.
import { rmSync } from 'node:fs';
import { after, before, test } from 'node:test';

import { writeFixtures } from './fixtures.mjs';
import {
    DESKTOP,
    PHONE,
    assertServerUp,
    byTestId,
    chromium,
    expectDisabled,
    uniqueWord,
    withPage,
} from './helpers.mjs';
import {
    GENERAL_STATEMENT,
    TAHFIDZ_STATEMENT,
    chooseClass,
    fillForm,
    next,
    submitAndCheck,
    tick,
} from './register.mjs';

let browser;
let files;

before(async () => {
    await assertServerUp();
    files = writeFixtures();
    browser = await chromium.launch();
});

after(async () => {
    await browser?.close();

    if (files) {
        rmSync(files.dir, { recursive: true, force: true });
    }
});

/** Back to the parents step from the confirmation step ("Kembali" twice), change a value, forward again. */
async function editParentsAndReturn(page) {
    const back = page
        .locator('[data-testid="daftar-back"]')
        .or(page.getByRole('button', { name: 'Kembali', exact: true }));

    await back.first().click();
    await page.locator('[data-testid^="daftar-doc-"]').first().waitFor();
    await back.first().click();
    const father = page.locator('input[name="father_name"]');
    await father.waitFor();
    await father.fill(`${await father.inputValue()} Diubah`);
    await next(page, page.locator('[data-testid^="daftar-doc-"]'));
    await next(page, byTestId(page, 'daftar-submit'));
}

for (const viewport of [DESKTOP, PHONE]) {
    test(
        `Kelas Reguler registers end to end (${viewport.width}×${viewport.height})`,
        { timeout: 180_000 },
        async () => {
            await withPage(browser, 'reguler', viewport, async (page) => {
                await chooseClass(page, 1);
                await fillForm(page, `Uji Reguler ${uniqueWord()}`, files);

                const submit = byTestId(page, 'daftar-submit');
                await expectDisabled(submit, true, 'Kirim Pendaftaran must be disabled before the statement is ticked');
                await tick(page, GENERAL_STATEMENT);
                await expectDisabled(submit, false, 'Kirim Pendaftaran must be enabled once every statement is ticked');

                await submitAndCheck(page);
            });
        },
    );
}

test(
    `Kelas Tahfidz asks its own statement and clears the ticks after a change (${DESKTOP.width}×${DESKTOP.height})`,
    { timeout: 180_000 },
    async () => {
        await withPage(browser, 'tahfidz', DESKTOP, async (page) => {
            await chooseClass(page, 2);
            await fillForm(page, `Uji Tahfidz ${uniqueWord()}`, files);

            const submit = byTestId(page, 'daftar-submit');
            await expectDisabled(submit, true, 'Kirim Pendaftaran must be disabled before any statement is ticked');
            await tick(page, GENERAL_STATEMENT);
            await expectDisabled(submit, true, 'Kirim Pendaftaran must stay disabled while siap_mondok is not ticked');
            await tick(page, TAHFIDZ_STATEMENT);
            await expectDisabled(submit, false, 'Kirim Pendaftaran must be enabled once both statements are ticked');

            // D-116: changing data before sending clears the ticks, so the button is off again.
            await editParentsAndReturn(page);
            await expectDisabled(submit, true, 'Kirim Pendaftaran must be disabled again after a value was changed');

            await tick(page, GENERAL_STATEMENT);
            await tick(page, TAHFIDZ_STATEMENT);
            await expectDisabled(submit, false, 'Kirim Pendaftaran must be enabled after ticking again');

            await submitAndCheck(page);
        });
    },
);
