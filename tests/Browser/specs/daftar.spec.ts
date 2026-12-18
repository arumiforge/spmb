// Public registration on both presets (R11, ported from the old daftar.e2e): pick a class, fill every step, upload
// a photo and a letter, tick the statements and send; the finish page shows a number in the school's format and the
// registration is stored with its documents. Each school gets its own describe block so the per-school throttles
// (D-146) are never shared by too many tests at once.
import {
    applicant,
    completeForm,
    type DaftarFiles,
    gotoDaftar,
    numberPattern,
    type OpenRegistration,
    openRegistration,
    readRegistration,
    umumSchool,
    uploadFiles,
} from '../support/daftar.ts';
import { DEMO_SCHOOLS, expect, HOSTS, test } from '../support/index.ts';

let files: DaftarFiles;

test.beforeAll(() => {
    files = uploadFiles();
});

test.describe('a school on the umum preset', () => {
    let open: OpenRegistration;
    let host: string;

    test.beforeAll(() => {
        const school = umumSchool();
        host = school.hosts[0] ?? '';
        open = openRegistration(school.slug);
    });

    test('a parent registers a child and gets a number in the school format', async ({ page }) => {
        const person = applicant();

        await gotoDaftar(page, host);
        const number = await completeForm(page, open, files, person);

        expect(number).toMatch(numberPattern(open));

        const stored = readRegistration(open.slug, number);
        expect(stored).toMatchObject({
            found: true,
            fullName: person.fullName,
            classCode: open.classes[0]?.code,
            waveNumber: open.wave.number,
            channel: 'public',
            possibleDuplicate: false,
            hasAccessToken: true,
            uploadedDocuments: open.documents.length,
            drafts: 0,
        });
    });

    test.describe('on a phone', () => {
        test.use({ viewport: { width: 360, height: 740 }, isMobile: true, hasTouch: true });

        test('the whole form works on a small screen', async ({ page }) => {
            await gotoDaftar(page, host);
            const number = await completeForm(page, open, files, applicant());

            expect(number).toMatch(numberPattern(open));
            // Nothing sticks out sideways on the finish page.
            expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(360);
        });
    });
});

test.describe('a demo school', () => {
    let open: OpenRegistration;

    test.beforeAll(() => {
        open = openRegistration(DEMO_SCHOOLS.satu);
    });

    test('a parent registers for the second class with its extra statement', async ({ page }) => {
        const person = applicant();
        const chosen = open.classes.at(-1);

        expect(chosen?.statements.length).toBeGreaterThan(1);

        await gotoDaftar(page, HOSTS.satu);
        const number = await completeForm(page, open, files, person, chosen?.code);

        expect(number).toMatch(numberPattern(open));
        await expect(page.getByTestId('daftar-selesai-link')).toBeVisible();

        const stored = readRegistration(open.slug, number);
        expect(stored).toMatchObject({
            found: true,
            classCode: chosen?.code,
            initialClassCode: chosen?.code,
            possibleDuplicate: false,
            uploadedDocuments: open.documents.length,
        });
        expect(stored.consents).toBeGreaterThan(0);
    });
});

test.describe('a second registration of the same child', () => {
    let open: OpenRegistration;

    test.beforeAll(() => {
        open = openRegistration(DEMO_SCHOOLS.dua);
    });

    test('is accepted and marked for the committee to check', async ({ browser }) => {
        const person = applicant();
        const numbers: string[] = [];

        // Two separate visitors: a draft belongs to one browser session.
        for (const attempt of [1, 2]) {
            const context = await browser.newContext();
            const page = await context.newPage();

            await gotoDaftar(page, HOSTS.dua);
            numbers.push(
                await completeForm(page, open, files, attempt === 1 ? person : applicant({ nisn: person.nisn })),
            );
            await context.close();
        }

        const [first, second] = numbers.map((number) => readRegistration(open.slug, number));

        expect(numbers[0]).not.toBe(numbers[1]);
        expect(first?.possibleDuplicate).toBe(false);
        expect(second?.possibleDuplicate).toBe(true);
    });
});
