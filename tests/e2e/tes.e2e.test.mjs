// End to end: the entrance test pages (overhaul stage 9, D-059…D-064, D-130). Signed in as the demo Admin Sekolah:
// add a room, make sessions in it with "Buat Banyak Sesi" a few months ahead (preview, then create), register a
// Kelas Reguler child on /daftar, schedule waiting applicants with Penjadwalan Otomatis from the first new date
// (preview, then run; when the child still lands elsewhere, e.g. in a session left over from an earlier run on the
// same day, it is moved on its schedule page), check it in Peserta Tes, then find it on Kehadiran Tes by number and
// record Hadir and Selesai on its session's roster. At 1280 and 390 px every Tes page opens without browser errors
// and no wider than the screen (screenshots in tests/e2e/output/). The demo Panitia opens Kehadiran but gets "akses
// ditolak" on Ruang Tes.
// Every run uses a new room, a new session label and its own dates, so it can run again on the same database.
// Needs the demo install (`php spark spmb:install --demo`: accounts admin and panitia / Demo-SPMB-2027) and an open
// wave. Run: node --test tests/e2e/tes.e2e.test.mjs (BASE_URL defaults to http://localhost:8080).
import assert from 'node:assert/strict';
import { mkdirSync, rmSync } from 'node:fs';
import { join } from 'node:path';
import { after, before, test } from 'node:test';

import { DEMO_ADMIN, DEMO_STAFF, writeFixtures } from './fixtures.mjs';
import {
    BASE_URL,
    DESKTOP,
    OUTPUT_DIR,
    PHONE,
    assertServerUp,
    chromium,
    daysFromToday,
    fitsTheScreen,
    open,
    signedInState,
    uniqueWord,
    withPage,
} from './helpers.mjs';
import { GENERAL_STATEMENT, chooseClass, fillForm, submitAndCheck, tick } from './register.mjs';

const WORD = uniqueWord();
const ROOM = `Ruang Uji ${WORD}`;
const ROOM_CAPACITY = 10;
const LABEL = `Uji ${WORD}`;
// Three days, 60 to 359 days ahead: past the demo sessions and holidays, and seldom the same days as an earlier run.
const FIRST_DAY = daysFromToday(60 + (Math.floor(Date.now() / 1000) % 300));
const LAST_DAY = daysFromToday(62 + (Math.floor(Date.now() / 1000) % 300));
const SLOTS = [
    ['07:00', '08:30'],
    ['09:00', '10:30'],
];

let browser;
let files;
/** Signed-in cookies of the demo Admin Sekolah: one sign-in for the whole file (the sign-in form is rate limited). */
let admin;
/** Filled by the main scenario, used by the page checks (they fall back to the first session otherwise). */
const found = { sessionUrl: '', scheduleUrl: '' };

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
    await page.screenshot({ path: join(OUTPUT_DIR, `tes-${name}-${viewport.width}.png`), fullPage: true });
}

/** Opens a page, checks the answer and waits for its heading. */
async function visit(page, path) {
    const response = await open(page, path);
    assert.equal(response?.status(), 200, `GET ${path} answered ${response?.status()}`);
    await page.locator('main h1').first().waitFor();
}

/** Confirms the open AlertDialog with its button. */
async function confirmDialog(page, button) {
    const dialog = page.getByRole('alertdialog');
    await dialog.waitFor();
    await dialog.getByRole('button', { name: button }).click();
    await dialog.waitFor({ state: 'hidden' });
}

/** Sets a shadcn checkbox (role=checkbox) to the wanted state. */
async function setChecked(checkbox, wanted) {
    if ((await checkbox.getAttribute('aria-checked')) !== String(wanted)) {
        await checkbox.click();
    }
}

/** The Peserta Tes row of one registration number (every applicant, with or without a seat). */
async function participantRow(page, number) {
    await visit(page, `/admin/tes/peserta?q=${encodeURIComponent(number)}&filter%5Bjadwal%5D=semua`);
    const row = page.locator('main table tbody tr').filter({ hasText: number });
    await row.first().waitFor();
    assert.equal(await row.count(), 1, `Peserta Tes lists ${number} once`);

    return row;
}

async function addRoom(page) {
    await visit(page, '/admin/tes/ruang');
    await page.getByRole('button', { name: 'Tambah Ruang' }).first().click();
    const dialog = page.getByRole('dialog');
    await dialog.locator('input[name="name"]').fill(ROOM);
    await dialog.locator('input[name="capacity"]').fill(String(ROOM_CAPACITY));
    await dialog.locator('input[name="location"]').fill('Gedung uji otomatis');
    await dialog.getByRole('button', { name: 'Simpan' }).click();
    await dialog.waitFor({ state: 'hidden' });
    await page.locator('main table').getByText(ROOM, { exact: true }).waitFor();
}

/** Buat Banyak Sesi: our dates, every weekday, two slots, only our room; preview, then create. */
async function generateSessions(page) {
    await visit(page, '/admin/tes/sesi/buat-banyak');
    await page.locator('input[name="date_from"]').fill(FIRST_DAY);
    await page.locator('input[name="date_to"]').fill(LAST_DAY);

    for (let day = 1; day <= 7; day++) {
        await setChecked(page.locator(`#weekdays-${day}`), true);
    }

    while ((await page.locator('input[id^="slot-"][id$="-start"]').count()) < SLOTS.length) {
        await page.getByRole('button', { name: 'Tambah jam sesi' }).click();
    }

    for (const [index, [start, end]] of SLOTS.entries()) {
        await page.locator(`#slot-${index}-start`).fill(start);
        await page.locator(`#slot-${index}-end`).fill(end);
    }

    const rooms = page.locator('button[role="checkbox"][id^="rooms-"]');

    for (const checkbox of await rooms.all()) {
        await setChecked(checkbox, false);
    }

    await setChecked(page.getByRole('checkbox', { name: `${ROOM} (${ROOM_CAPACITY} kursi)` }), true);
    await page.locator('input[name="label"]').fill(`${LABEL} {n}`);

    // Preview: nothing is made yet.
    await page.getByRole('button', { name: 'Lihat Pratinjau' }).click();
    const preview = page.locator('#pratinjau');
    await preview.waitFor();
    await preview.getByText(`${LABEL} 1`, { exact: true }).first().waitFor();
    await preview.getByText(`${LABEL} 2`, { exact: true }).first().waitFor();

    const create = preview.getByRole('button', { name: /^Buat \d+ Sesi$/ });
    const count = Number((await create.innerText()).replace(/\D/g, ''));
    assert.ok(count >= SLOTS.length, `the preview offers ${count} sessions`);
    assert.ok(count <= 3 * SLOTS.length, `the preview offers ${count} sessions for 3 days × ${SLOTS.length} slots`);

    // Create after the confirmation; the list then shows them.
    await create.click();
    await confirmDialog(page, `Buat ${count} Sesi`);
    await page.waitForURL((url) => url.pathname.replace(/\/+$/, '').endsWith('/admin/tes/sesi'));
    await page.getByText(`${count} sesi tes berhasil dibuat.`).first().waitFor();

    await visit(page, `/admin/tes/sesi?q=${encodeURIComponent(LABEL)}`);
    await page.locator('main').getByText(`${LABEL} 1`).locator('visible=true').first().waitFor();

    return count;
}

/** Penjadwalan Otomatis from our first day: preview, then run after the confirmation. */
async function allocate(page) {
    await visit(page, '/admin/tes/penjadwalan');
    await page.locator('#mulai').fill(FIRST_DAY);
    await page.getByRole('button', { name: 'Lihat pratinjau' }).click();
    await page.waitForURL(/[?&]lihat=1/);
    const result = page.locator('#hasil');
    await result.waitFor();
    const run = result.getByRole('button', { name: 'Jadwalkan Sekarang' });
    await run.waitFor();
    await run.click();
    await confirmDialog(page, 'Jadwalkan Sekarang');
    await page.waitForURL((url) => !url.search.includes('lihat=1'));
    await page.locator('#app[data-ready="true"]').waitFor({ state: 'attached' });
}

/** Moves (or gives) the child a seat in one of our sessions with a free seat, on its schedule page. */
async function seatInOurSession(page, scheduleUrl, hasSeat) {
    await visit(page, scheduleUrl);
    let scope = page.locator('main');

    if (hasSeat) {
        await page.getByRole('button', { name: 'Pindah jadwal' }).click();
        scope = page.getByRole('dialog');
    }

    await scope.getByRole('combobox', { name: /Sesi tes/ }).click();
    await page
        .getByRole('option', { name: new RegExp(`· ${LABEL} \\d+ · sisa`) })
        .first()
        .click();
    await scope.locator('textarea[name="reason"]').fill('Uji otomatis: pindah ke sesi uji');
    await scope.getByRole('button', { name: hasSeat ? 'Pindahkan' : 'Simpan Jadwal' }).click();
    if (hasSeat) {
        await scope.waitFor({ state: 'hidden' });
    }

    await page
        .locator('main dd')
        .getByText(new RegExp(`^${LABEL} \\d+$`))
        .waitFor();
}

test('admin makes sessions, schedules a new applicant and records attendance', async () => {
    const name = `Anak Tes ${WORD}`;
    let number = '';

    await withPage(browser, 'tes-daftar', DESKTOP, async (page) => {
        await chooseClass(page, 1);
        await fillForm(page, name, files);
        await tick(page, GENERAL_STATEMENT);
        number = await submitAndCheck(page);
    });

    await withPage(
        browser,
        'tes-atur',
        DESKTOP,
        async (page) => {
            await addRoom(page);
        await generateSessions(page);
        await allocate(page);

        // Peserta Tes: the child has a seat, in one of our sessions (moved there when an older session took it).
        let row = await participantRow(page, number);
        found.scheduleUrl = (await row.getByRole('link', { name: /jadwal/i }).first().getAttribute('href')) ?? '';
        assert.match(found.scheduleUrl, /\/admin\/pendaftar\/\d+\/tes$/, 'the row links to the schedule page');

        if (!(await row.innerText()).includes(LABEL)) {
            const seated = !(await row.innerText()).includes('Belum dijadwalkan');
            console.log(`[e2e] ${number} was not placed in ${LABEL}; seating it on its schedule page`);
            await seatInOurSession(page, found.scheduleUrl, seated);
            row = await participantRow(page, number);
        }

        await row.getByText(`${LABEL} `, { exact: false }).first().waitFor();
        await row.getByText(ROOM, { exact: true }).waitFor();
        // "Belum tes", or "Dijadwalkan ulang" after a move.
        await row.getByText(/^(Belum tes|Dijadwalkan ulang)$/).waitFor();

        // Kehadiran Tes: find the child by number; the session page opens with the child in the scan panel.
        await visit(page, '/admin/tes/kehadiran');
        await page.locator('#cari-peserta').fill(number);
        await page.locator('#cari-peserta').press('Enter');
        await page.waitForURL(/\/admin\/tes\/kehadiran\/sesi\/\d+/);
        found.sessionUrl = new URL(page.url()).pathname;
        await page.locator('main h1').filter({ hasText: LABEL }).waitFor();

        const scanned = page.getByRole('region', { name });
        await scanned.waitFor();
        await scanned.getByRole('button', { name: 'Catat Hadir' }).click();

        // The roster row: the pressed button and the badge show the recorded status.
        const entry = page.locator('li[data-registration]').filter({ hasText: number });
        const pressed = (label) => entry.locator(`button[aria-pressed="true"][aria-label="${label}: ${name}"]`);
        await pressed('Hadir').waitFor();
        await entry.locator('[data-slot="badge"]').getByText('Hadir', { exact: true }).waitFor();

        await entry.getByRole('button', { name: `Selesai: ${name}`, exact: true }).click();
        await pressed('Selesai').waitFor();
        await entry.getByText('Selesai tes', { exact: true }).waitFor();
        assert.equal(await pressed('Hadir').count(), 0, 'only one status is pressed');

        // The roster filter "Selesai" keeps the child; Peserta Tes shows the same state.
        await page.getByRole('group', { name: 'Tampilkan' }).getByRole('button', { name: /^Selesai/ }).click();
        await entry.waitFor();
        row = await participantRow(page, number);
        await row.getByText('Selesai tes', { exact: true }).waitFor();
        },
        admin,
    );
});

for (const viewport of [DESKTOP, PHONE]) {
    test(`Tes pages render cleanly at ${viewport.width}px`, async () => {
        await withPage(
            browser,
            `tes-halaman-${viewport.width}`,
            viewport,
            async (page) => {
            const errors = [];
            page.on('pageerror', (error) => errors.push(`page error: ${error.message}`));
            page.on('console', (message) => {
                if (message.type() === 'error') {
                    errors.push(`console error: ${message.text()}`);
                }
            });

            if (found.sessionUrl === '') {
                await visit(page, '/admin/tes/kehadiran');
                found.sessionUrl = (await page.locator('main a[href*="/admin/tes/kehadiran/sesi/"]').first().getAttribute('href')) ?? '';
            }

            const pages = [
                ['ruang', '/admin/tes/ruang'],
                ['kalender', `/admin/tes/kalender?bulan=${FIRST_DAY.slice(0, 7)}`],
                ['sesi', '/admin/tes/sesi'],
                ['buat-banyak', '/admin/tes/sesi/buat-banyak'],
                ['penjadwalan', '/admin/tes/penjadwalan'],
                ['peserta', '/admin/tes/peserta'],
                ['riwayat-jadwal', '/admin/tes/riwayat-jadwal'],
                ['kehadiran', '/admin/tes/kehadiran'],
                ['kehadiran-sesi', found.sessionUrl],
                ...(found.scheduleUrl ? [['jadwal-pendaftar', found.scheduleUrl]] : []),
            ];

            for (const [slug, path] of pages) {
                assert.ok(path, `no address for ${slug}`);
                await visit(page, path);
                await shoot(page, slug, viewport);
                await fitsTheScreen(page, path);
            }

            assert.deepEqual(errors, [], `browser errors at ${BASE_URL}`);
            },
            admin,
        );
    });
}

test('Panitia records attendance but may not manage rooms', async () => {
    const staff = { storageState: await signedInState(browser, DEMO_STAFF) };

    await withPage(
        browser,
        'tes-panitia',
        DESKTOP,
        async (page) => {
            await visit(page, '/admin/tes/kehadiran');
        await page.locator('#cari-peserta').waitFor();

        const response = await page.goto(new URL('/admin/tes/ruang', BASE_URL).toString());
        assert.equal(response?.status(), 403, `GET /admin/tes/ruang answered ${response?.status()} for the Panitia`);
        assert.match(page.url(), /\/admin\/akses-ditolak/);
        await page.getByText('Anda tidak memiliki akses ke halaman ini').first().waitFor();
        },
        staff,
    );
});
