// Moving through the registration form (R11): the draft survives a reload, a step with a missing answer stays put
// and says what is missing, and the form cannot be sent before every statement is ticked.
import {
    applicant,
    backStep,
    chooseClass,
    DAFTAR,
    expectStep,
    fieldControl,
    fillStep,
    gotoDaftar,
    nextStep,
    type OpenRegistration,
    openRegistration,
    tickStatement,
    uploadDocument,
    uploadFiles,
    waitForDraftSave,
} from '../support/daftar.ts';
import { DEMO_SCHOOLS, expect, HOSTS, test } from '../support/index.ts';

let open: OpenRegistration;

test.beforeAll(() => {
    open = openRegistration(DEMO_SCHOOLS.satu);
});

test('a reload keeps the draft and the answers already given', async ({ page }) => {
    const person = applicant();

    await gotoDaftar(page, HOSTS.satu);
    await chooseClass(page, open.classes[0]?.code ?? '1');
    await expectStep(page, 'student');
    await fillStep(page, person.answers.student);

    const saved = waitForDraftSave(page);
    await nextStep(page);
    await saved;
    await expectStep(page, 'parents');

    await page.reload();

    await expectStep(page, 'parents');
    await backStep(page);
    await expectStep(page, 'student');
    await expect(fieldControl(page, 'full_name')).toHaveValue(person.fullName);
    await expect(fieldControl(page, 'nisn')).toHaveValue(person.nisn);
});

test('a step with a missing answer stays open and shows what is missing', async ({ page }) => {
    const withoutNisn = { ...applicant().answers.student };
    delete withoutNisn.nisn;

    await gotoDaftar(page, HOSTS.satu);
    await chooseClass(page, open.classes[0]?.code ?? '1');
    await fillStep(page, withoutNisn);
    await nextStep(page);

    await expect(page.getByTestId(DAFTAR.errors)).toBeVisible();
    await expectStep(page, 'student');
    await expect(page.getByTestId(DAFTAR.step('parents'))).toBeHidden();
});

test('the form is sent only once every statement is ticked', async ({ page }) => {
    const person = applicant();
    const files = uploadFiles();
    const chosen = open.classes.at(-1);
    const statements = chosen?.statements ?? [];

    await gotoDaftar(page, HOSTS.satu);
    await chooseClass(page, chosen?.code ?? '1');

    for (const key of ['student', 'parents', 'school'] as const) {
        await fillStep(page, person.answers[key]);
        await nextStep(page);
    }

    for (const document of open.documents) {
        await uploadDocument(page, document.code, files.jpeg);
    }

    await nextStep(page);
    await expectStep(page, 'check');

    const send = page.getByTestId(DAFTAR.send);
    await expect(send).toBeDisabled();

    for (const statement of statements.slice(0, -1)) {
        await tickStatement(page, statement.code);
    }

    await expect(send).toBeDisabled();

    const last = statements.at(-1);
    expect(last).toBeDefined();
    await tickStatement(page, last?.code ?? '');
    await expect(send).toBeEnabled();

    await tickStatement(page, last?.code ?? '', false);
    await expect(send).toBeDisabled();
});
