// The public registration form (R11, `/daftar`): every selector of the daftar specs lives here, so the test ids can
// be aligned with the form page in one place. Test data comes from the `daftar-*` and `umum-school` fixtures in
// tests/Browser/Fixtures. Import this file directly (it is not re-exported from index.ts).
import { randomInt } from 'node:crypto';
import { readFile } from 'node:fs/promises';

import { expect, type Locator, type Page } from '@playwright/test';

import { fixture } from './artisan.ts';
import { url } from './env.ts';

/** Test ids of the form page (Formulir.tsx) and the finish page (Selesai.tsx). */
export const DAFTAR = {
    class: (code: string) => `daftar-class-${code}`,
    method: (value: 'mandiri' | 'dibantu') => `daftar-method-${value}`,
    start: 'daftar-start',
    step: (key: string) => `daftar-step-${key}`,
    field: (key: string) => `daftar-field-${key}`,
    next: 'daftar-next',
    back: 'daftar-back',
    autosave: 'daftar-autosave',
    upload: (code: string) => `daftar-upload-${code}`,
    statement: (code: string) => `daftar-statement-${code}`,
    send: 'daftar-send',
    errors: 'daftar-errors',
    selesaiNumber: 'daftar-selesai-number',
    selesaiLink: 'daftar-selesai-link',
} as const;

/** Order of the steps of the standard form (StandardForm.php). */
export const STANDARD_STEPS = ['student', 'parents', 'school', 'choices', 'check'] as const;

export type StandardStep = (typeof STANDARD_STEPS)[number];

// ---------------------------------------------------------------------------------------------------------------
// Fixtures

export interface UmumSchool {
    slug: string;
    name: string;
    preset: string;
    hosts: string[];
}

export interface OpenRegistration {
    slug: string;
    academicYear: { code: string; startYear: number };
    wave: { number: number; name: string };
    methodQuestion: boolean;
    classes: { code: string; name: string; statements: { code: string; required: boolean }[] }[];
    steps: string[];
    documents: { code: string; extensions: string[]; required: boolean }[];
    numberFormat: string;
    /** Source of a RegExp matching a whole registration number of this school's format. */
    numberRegex: string;
    timezone: string;
}

export interface RegistrationReadback {
    found: boolean;
    number: string;
    fullName?: string;
    classCode?: string;
    initialClassCode?: string;
    waveNumber?: number;
    method?: string;
    channel?: string;
    status?: string;
    possibleDuplicate?: boolean;
    hasAccessToken?: boolean;
    documents?: number;
    uploadedDocuments?: number;
    consents?: number;
    drafts: number;
}

export interface UploadFile {
    path: string;
    name: string;
    mimeType: string;
    bytes: number;
}

export interface DaftarFiles {
    jpeg: UploadFile;
    pdf: UploadFile;
}

/** A school on the `umum` preset on its own host (created once per browser install). */
export function umumSchool(): UmumSchool {
    return fixture<UmumSchool>('umum-school');
}

/** Opens online registration in a school today (current year, an open wave, no Turnstile). */
export function openRegistration(school: string, languages?: string[]): OpenRegistration {
    return fixture<OpenRegistration>('daftar-open', { school, data: languages ? { languages } : {} });
}

/** Reads a registration back by its number (never NIK, NISN or KK). */
export function readRegistration(school: string, number: string): RegistrationReadback {
    return fixture<RegistrationReadback>('daftar-registration', { school, data: { number } });
}

/** A small generated JPEG and PDF for the upload fields. */
export function uploadFiles(): DaftarFiles {
    return fixture<DaftarFiles>('daftar-files');
}

export function numberPattern(open: OpenRegistration): RegExp {
    return new RegExp(open.numberRegex);
}

/** The file to upload for a document type: a PDF where accepted and asked for, otherwise the JPEG. */
export function fileFor(files: DaftarFiles, extensions: string[], preferPdf = false): UploadFile {
    return preferPdf && extensions.includes('pdf') ? files.pdf : files.jpeg;
}

// ---------------------------------------------------------------------------------------------------------------
// Answers

export type StepAnswers = Record<string, string | boolean>;

export interface Applicant {
    fullName: string;
    nisn: string;
    answers: Record<'student' | 'parents' | 'school', StepAnswers>;
}

const NAMES = ['Ahmad', 'Siti', 'Budi', 'Aisyah', 'Rizki', 'Nur', 'Fajar', 'Laila'];

/** Valid answers for the standard form with a unique name and NISN, so the duplicate check never fires by chance. */
export function applicant(overrides: Partial<{ fullName: string; nisn: string }> = {}): Applicant {
    const nisn = overrides.nisn ?? `9${String(randomInt(0, 1_000_000_000)).padStart(9, '0')}`;
    const fullName = overrides.fullName ?? `${NAMES[randomInt(0, NAMES.length)]} Uji ${nisn.slice(-6)}`;

    return {
        fullName,
        nisn,
        answers: {
            student: {
                full_name: fullName,
                gender: 'L',
                birth_place: 'Kudus',
                birth_date: '2014-05-17',
                nisn,
                address: 'Jl. Pemuda No. 12, RT 01 RW 02',
            },
            parents: {
                mother_name: 'Ibu Uji',
                contact_phone: '081234567890',
                contact_phone_owner: 'mother',
            },
            school: {
                origin_school_name: 'SD Negeri Contoh',
                graduation_year: '2027',
            },
        },
    };
}

// ---------------------------------------------------------------------------------------------------------------
// Page actions

export async function gotoDaftar(page: Page, host: string, locale: 'id' | 'en' | 'ar' = 'id'): Promise<void> {
    await page.goto(url(host, locale === 'id' ? '/daftar' : `/${locale}/daftar`));
}

/** Picks the class (and, when the school asks, the "fill it myself" method), then starts the form. */
export async function chooseClass(page: Page, code: string): Promise<void> {
    await page.getByTestId(DAFTAR.class(code)).click();

    const method = page.getByTestId(DAFTAR.method('mandiri'));

    if (await method.isVisible().catch(() => false)) {
        await method.click();
    }

    await page.getByTestId(DAFTAR.start).click();
}

export function currentStep(page: Page, key: string): Locator {
    return page.getByTestId(DAFTAR.step(key));
}

export async function expectStep(page: Page, key: string): Promise<void> {
    await expect(currentStep(page, key)).toBeVisible();
}

/**
 * Fills one field. The test id may sit on the control itself or on a wrapper around it; choices are matched by
 * their value (radio, select) and free text goes into the first text control.
 */
export async function fillField(page: Page, key: string, value: string | boolean): Promise<void> {
    const box = page.getByTestId(DAFTAR.field(key)).first();
    await expect(box).toBeVisible();

    const tag = await box.evaluate((element) => element.tagName.toLowerCase());
    const type = (await box.getAttribute('type')) ?? '';

    if (tag === 'select') {
        await box.selectOption(String(value));

        return;
    }

    if ((tag === 'input' && !['radio', 'checkbox'].includes(type)) || tag === 'textarea') {
        await box.fill(String(value));

        return;
    }

    if (typeof value === 'boolean') {
        const toggle = box.locator('input[type=checkbox], [role=checkbox], [role=switch]').first();
        await toggle.setChecked(value);

        return;
    }

    const select = box.locator('select');

    if ((await select.count()) > 0) {
        await select.first().selectOption(value);

        return;
    }

    const choice = box.locator(
        `input[type=radio][value="${value}"], [role=radio][value="${value}"], [role=radio][data-value="${value}"]`,
    );

    if ((await choice.count()) > 0) {
        await choice.first().check({ force: true });

        return;
    }

    const text = box.locator('input:not([type=hidden]):not([type=radio]):not([type=checkbox]), textarea').first();
    await text.fill(value);

    // A search box (school picker): keep the typed text or take the first suggestion.
    if ((await text.getAttribute('role')) === 'combobox') {
        const option = page.getByRole('option').first();

        if (await option.isVisible({ timeout: 1500 }).catch(() => false)) {
            await option.click();
        } else {
            await text.press('Enter');
        }
    }
}

/** The text control of a field (the element with the test id, or the first text control inside it). */
export function fieldControl(page: Page, key: string): Locator {
    const box = page.getByTestId(DAFTAR.field(key)).first();

    return box
        .locator('xpath=self::input | self::textarea | self::select')
        .or(box.locator('input:not([type=hidden]):not([type=radio]):not([type=checkbox]), textarea, select'))
        .first();
}

export async function fillStep(page: Page, answers: StepAnswers): Promise<void> {
    for (const [key, value] of Object.entries(answers)) {
        await fillField(page, key, value);
    }
}

export async function nextStep(page: Page): Promise<void> {
    await page.getByTestId(DAFTAR.next).click();
}

export async function backStep(page: Page): Promise<void> {
    await page.getByTestId(DAFTAR.back).click();
}

/** Waits for the next successful save of a step to the draft (autosave or the "next" button). */
export async function waitForDraftSave(page: Page): Promise<void> {
    await page.waitForResponse(
        (response) =>
            response.request().method() === 'PUT' && /\/daftar\/draf\/langkah\//.test(response.url()) && response.ok(),
        { timeout: 15_000 },
    );
}

export async function uploadDocument(page: Page, code: string, file: UploadFile): Promise<void> {
    const box = page.getByTestId(DAFTAR.upload(code)).first();
    const input =
        (await box.evaluate((element) => element.tagName.toLowerCase())) === 'input'
            ? box
            : box.locator('input[type=file]').first();

    const stored = page.waitForResponse(
        (response) =>
            response.request().method() === 'POST' && /\/daftar\/berkas\//.test(response.url()) && response.ok(),
        { timeout: 15_000 },
    );

    await input.setInputFiles({ name: file.name, mimeType: file.mimeType, buffer: await readFile(file.path) });
    await stored;
}

export async function tickStatement(page: Page, code: string, checked = true): Promise<void> {
    const box = page.getByTestId(DAFTAR.statement(code)).first();
    const isInput = ['input', 'button'].includes(await box.evaluate((element) => element.tagName.toLowerCase()));
    const toggle = isInput ? box : box.locator('input[type=checkbox], [role=checkbox]').first();

    await toggle.setChecked(checked);
}

export async function send(page: Page): Promise<void> {
    await expect(page.getByTestId(DAFTAR.send)).toBeEnabled();
    await page.getByTestId(DAFTAR.send).click();
}

/** The registration number on the finish page. */
export async function readFinish(page: Page): Promise<string> {
    const number = page.getByTestId(DAFTAR.selesaiNumber);
    await expect(number).toBeVisible({ timeout: 20_000 });

    return (await number.innerText()).trim();
}

/**
 * The whole happy path of the standard form: class, three data steps, the documents on the choices step, the
 * statements, send. Returns the number on the finish page.
 */
export async function completeForm(
    page: Page,
    open: OpenRegistration,
    files: DaftarFiles,
    person: Applicant,
    classCode = open.classes[0]?.code ?? '1',
): Promise<string> {
    await chooseClass(page, classCode);

    for (const key of ['student', 'parents', 'school'] as const) {
        await expectStep(page, key);
        await fillStep(page, person.answers[key]);
        await nextStep(page);
    }

    await expectStep(page, 'choices');

    for (const [index, document] of open.documents.entries()) {
        await uploadDocument(page, document.code, fileFor(files, document.extensions, index % 2 === 1));
    }

    await nextStep(page);
    await expectStep(page, 'check');

    const chosen = open.classes.find((item) => item.code === classCode);

    for (const statement of chosen?.statements ?? []) {
        await tickStatement(page, statement.code);
    }

    await send(page);

    return readFinish(page);
}
