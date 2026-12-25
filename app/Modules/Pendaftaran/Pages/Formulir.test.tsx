import { router } from '@inertiajs/react';
import { act, fireEvent, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { renderPage, sharedProps } from '@/test/inertia';

import { FAKE_TURNSTILE_TOKEN } from './components/TurnstileWidget';
import type { DraftState, FieldType, FormProps, FormulirProps } from './components/types';
import Formulir from './Formulir';

/** A small fictional form shaped like ApplicantForm::toProps() (no real school, D-165). */
const field = (key: string, type: FieldType, extra: Record<string, unknown> = {}) => ({
    key,
    type,
    label: `Label ${key}`,
    help: null,
    required: true,
    custom: false,
    choices: [],
    visible_if: null,
    max: null,
    digits: null,
    ...extra,
});

const form: FormProps = {
    version: 1,
    custom_keys: [],
    steps: [
        {
            key: 'student',
            label: 'Data murid',
            sections: [{ key: 'student', label: 'Murid', kind: 'fields', fields: [field('full_name', 'text')] }],
        },
        {
            key: 'parents',
            label: 'Orang tua',
            sections: [
                {
                    key: 'guardian',
                    label: 'Wali',
                    kind: 'fields',
                    fields: [
                        field('has_guardian', 'yes_no'),
                        field('guardian_name', 'text', { visible_if: { field: 'has_guardian', equals: true } }),
                    ],
                } as never,
            ],
        },
        {
            key: 'choices',
            label: 'Pilihan dan berkas',
            sections: [
                {
                    key: 'documents',
                    label: 'Berkas',
                    kind: 'documents',
                    documents: [
                        {
                            id: 7,
                            code: 'kk',
                            name: 'Kartu Keluarga',
                            description: null,
                            kind: 'upload',
                            upload: true,
                            required: true,
                            may_follow: false,
                            max_size_kb: 2048,
                            extensions: ['jpg', 'pdf'],
                            template: false,
                            file: {
                                id: 3,
                                document_type_id: 7,
                                name: 'kk.pdf',
                                size: 1000,
                                mime: 'application/pdf',
                                preview_url: '/daftar/berkas/3/lihat?signature=x',
                            },
                        },
                        {
                            id: 8,
                            code: 'akta',
                            name: 'Akta kelahiran',
                            description: null,
                            kind: 'upload',
                            upload: true,
                            required: false,
                            may_follow: false,
                            max_size_kb: 2048,
                            extensions: ['pdf'],
                            template: false,
                            file: null,
                        },
                    ],
                },
            ],
        },
        {
            key: 'check',
            label: 'Periksa dan kirim',
            sections: [
                { key: 'summary', label: 'Ringkasan', kind: 'summary' },
                {
                    key: 'statements',
                    label: 'Pernyataan',
                    kind: 'statements',
                    statements: [
                        { code: 'benar', text: 'Data yang saya isi benar.', required: true },
                        { code: 'aturan', text: 'Saya mengikuti aturan sekolah.', required: true },
                    ],
                },
            ],
        },
    ],
};

const draft = (step: string, answers: DraftState['answers'] = {}): DraftState => ({
    step,
    steps: form.steps.map((candidate) => candidate.key),
    class_type_id: 1,
    wave_id: 1,
    method: 'mandiri',
    locale: 'id',
    answers,
    expires_at: '2027-01-10T05:00:00+00:00',
    minutes: 120,
});

const wave = {
    id: 1,
    number: 1,
    name: 'Gelombang 1',
    status: 'open',
    status_label: 'Sedang dibuka',
    opens_at: '2027-01-01 08:00',
    closes_at: '2027-02-01 16:00',
};

const props = (overrides: Partial<FormulirProps> = {}): FormulirProps => ({
    title: 'Formulir pendaftaran',
    classChoice: {
        open: true,
        academic_year: { id: 1, name: '2027/2028' },
        wave,
        waves: [wave],
        classes: [
            { id: 1, code: 'reg', name: 'Kelas Reguler', description: 'Kelas umum' },
            { id: 2, code: 'unggul', name: 'Kelas Unggulan', description: null },
        ],
        method_question: true,
        methods: [
            { value: 'mandiri', label: 'Mengisi sendiri', help: '' },
            { value: 'dibantu', label: 'Dibantu panitia', help: '' },
        ],
        stages: [
            { key: 'formulir', label: 'Isi formulir' },
            { key: 'tes', label: 'Tes' },
        ],
        timezone: 'Asia/Jakarta',
    },
    availability: { open: true, reason: null, message: null, next_opening: null },
    turnstile: { required: false, site_key: null },
    form: null,
    draft: null,
    draftExpired: false,
    sessionMinutes: 120,
    ...overrides,
});

/** The lines of lang/id/Pendaftaran.php the tests read. */
const translations = {
    Pendaftaran: { page: { choose: { academicYear: 'Tahun ajaran {year}', waveDates: '{from} sampai {until}' } } },
};

const show = (overrides: Partial<FormulirProps> = {}) =>
    renderPage(
        'Pendaftaran/Formulir',
        Formulir as never,
        { ...sharedProps({ t: translations }), ...props(overrides) },
        '/daftar',
    );

const json = (status: number, body: unknown) =>
    Promise.resolve(
        new Response(status === 204 ? null : JSON.stringify(body), {
            status,
            headers: { 'Content-Type': 'application/json' },
        }),
    );

let fetchMock: ReturnType<typeof vi.fn>;

beforeEach(() => {
    fetchMock = vi.fn(() => json(200, { data: [] }));
    vi.stubGlobal('fetch', fetchMock);
});

afterEach(() => {
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
});

const calls = (method: string) =>
    fetchMock.mock.calls.filter(([, init]) => (init as RequestInit | undefined)?.method === method);

describe('Formulir: class choice', () => {
    it('shows why registration is closed and when it opens next', async () => {
        await show({
            availability: {
                open: false,
                reason: 'no_open_wave',
                message: 'Saat ini belum ada gelombang pendaftaran yang dibuka.',
                next_opening: 'Pendaftaran berikutnya dibuka 1 Maret 2027 pukul 08.00 WIB.',
            },
        });

        expect(screen.getByTestId('daftar-closed-message')).toHaveTextContent('belum ada gelombang');
        expect(screen.getByTestId('daftar-next-opening')).toHaveTextContent('1 Maret 2027');
        expect(screen.queryByTestId('daftar-start')).not.toBeInTheDocument();
        expect(screen.getByTestId('daftar-wave-1')).toHaveTextContent('Sedang dibuka');
    });

    it('lists classes, waves and stages, asks the method and starts a draft', async () => {
        fetchMock.mockImplementation((_url: string, init?: RequestInit) =>
            init?.method === 'POST' ? json(201, { draft: draft('student'), form }) : json(200, { data: [] }),
        );
        await show();

        expect(screen.getByTestId('daftar-academic-year')).toHaveTextContent('2027/2028');
        expect(screen.getByTestId('daftar-stages')).toHaveTextContent('Isi formulir');
        expect(screen.getByTestId('daftar-wave-1')).toHaveTextContent('2027');

        await userEvent.click(screen.getByTestId('daftar-start'));
        expect(calls('POST')).toHaveLength(0);
        expect(screen.getAllByRole('alert').length).toBeGreaterThan(0);

        await userEvent.click(screen.getByTestId('daftar-class-unggul'));
        await userEvent.click(screen.getByTestId('daftar-method-dibantu'));
        await userEvent.click(screen.getByTestId('daftar-start'));

        await screen.findByTestId('daftar-step-student');
        const [url, init] = calls('POST')[0] as [string, RequestInit];
        expect(url).toBe('/daftar/draf');
        expect(JSON.parse(String(init.body))).toEqual({ class_type_id: 2, method: 'dibantu', locale: 'id' });
    });

    it('marks a full class, keeps it from being chosen and starts with another one (D-255)', async () => {
        fetchMock.mockImplementation((_url: string, init?: RequestInit) =>
            init?.method === 'POST' ? json(201, { draft: draft('student'), form }) : json(200, { data: [] }),
        );
        const [regular, special] = props().classChoice.classes;
        await show({
            classChoice: {
                ...props().classChoice,
                method_question: false,
                classes: [{ ...regular!, full: true }, special!],
            },
        });

        const full = screen.getByTestId('daftar-class-reg');
        expect(full).toBeDisabled();
        expect(screen.getByTestId('daftar-choose')).toHaveTextContent('Pendaftaran.page.choose.full');

        await userEvent.click(full);
        await userEvent.click(screen.getByTestId('daftar-start'));
        expect(calls('POST')).toHaveLength(0);

        await userEvent.click(screen.getByTestId('daftar-class-unggul'));
        await userEvent.click(screen.getByTestId('daftar-start'));

        await screen.findByTestId('daftar-step-student');
        const [, init] = calls('POST')[0] as [string, RequestInit];
        expect(JSON.parse(String(init.body))).toEqual({ class_type_id: 2, locale: 'id' });
    });

    it('cannot start when every class is full (D-255)', async () => {
        await show({
            classChoice: {
                ...props().classChoice,
                method_question: false,
                classes: [{ ...props().classChoice.classes[0]!, full: true }],
            },
        });

        expect(screen.getByTestId('daftar-class-reg')).toBeDisabled();
        expect(screen.getByTestId('daftar-start')).toBeDisabled();
    });

    it('shows the closed notice when the server refuses the start', async () => {
        fetchMock.mockImplementation(() =>
            json(422, {
                message: 'Pendaftaran sudah ditutup.',
                errors: { class_type_id: ['Pendaftaran sudah ditutup.'] },
                availability: {
                    open: false,
                    reason: 'wave_closed',
                    message: 'Pendaftaran sudah ditutup.',
                    next_opening: null,
                },
            }),
        );
        await show({
            classChoice: { ...props().classChoice, method_question: false, classes: [props().classChoice.classes[0]!] },
        });

        await userEvent.click(screen.getByTestId('daftar-start'));

        expect(await screen.findByTestId('daftar-closed-message')).toHaveTextContent('Pendaftaran sudah ditutup.');
        const [, init] = calls('POST')[0] as [string, RequestInit];
        expect(JSON.parse(String(init.body))).toEqual({ class_type_id: 1, locale: 'id' });
    });
});

describe('Formulir: steps', () => {
    it('saves a step, shows server errors under the field and moves on when valid', async () => {
        let attempt = 0;
        fetchMock.mockImplementation((_url: string, init?: RequestInit) => {
            if (init?.method !== 'PUT') {
                return json(200, { data: [] });
            }
            attempt += 1;

            return attempt === 1
                ? json(422, { message: 'Periksa lagi.', errors: { full_name: ['Nama lengkap wajib diisi.'] } })
                : json(200, { message: 'Tersimpan.', errors: {}, draft: draft('parents'), form });
        });
        await show({ form, draft: draft('student') });

        expect(screen.getByText(/1.*4/)).toBeInTheDocument();
        await userEvent.click(screen.getByTestId('daftar-next'));
        expect(await screen.findByText('Nama lengkap wajib diisi.')).toBeInTheDocument();
        expect(screen.getByTestId('daftar-field-full_name')).toHaveAttribute('aria-invalid', 'true');

        await userEvent.type(screen.getByTestId('daftar-field-full_name'), 'Budi Contoh');
        expect(screen.getByTestId('daftar-autosave')).toHaveAttribute('data-state', 'unsaved');
        await userEvent.click(screen.getByTestId('daftar-next'));

        await screen.findByTestId('daftar-step-parents');
        const puts = calls('PUT');
        const [url, init] = puts[puts.length - 1] as [string, RequestInit];
        expect(url).toBe('/daftar/draf/langkah/student');
        expect(JSON.parse(String(init.body))).toEqual({ answers: { full_name: 'Budi Contoh' }, autosave: false });
    });

    it('autosaves changes after a pause', async () => {
        vi.useFakeTimers({ shouldAdvanceTime: true });
        fetchMock.mockImplementation(() =>
            json(200, { message: 'Tersimpan.', errors: {}, draft: draft('student'), form }),
        );
        await show({ form, draft: draft('student') });

        fireEvent.change(screen.getByTestId('daftar-field-full_name'), { target: { value: 'Sari' } });
        expect(calls('PUT')).toHaveLength(0);
        await act(async () => {
            await vi.advanceTimersByTimeAsync(1600);
        });

        await waitFor(() => expect(screen.getByTestId('daftar-autosave')).toHaveAttribute('data-state', 'saved'));
        const [, init] = calls('PUT')[0] as [string, RequestInit];
        expect(JSON.parse(String(init.body))).toEqual({ answers: { full_name: 'Sari' }, autosave: true });
        vi.useRealTimers();
    });

    it('starts the guardian part at "no guardian" and hides its fields (D-107)', async () => {
        await show({ form, draft: draft('parents') });

        expect(screen.getByTestId('daftar-field-has_guardian-0')).toHaveAttribute('data-state', 'checked');
        expect(screen.queryByTestId('daftar-field-guardian_name')).not.toBeInTheDocument();

        await userEvent.click(screen.getByTestId('daftar-field-has_guardian-1'));
        expect(screen.getByTestId('daftar-field-guardian_name')).toBeInTheDocument();
    });

    it('shows an uploaded file with its preview and an upload box for the others', async () => {
        await show({ form, draft: draft('choices') });

        expect(screen.getByTestId('daftar-upload-view-kk')).toHaveAttribute(
            'href',
            '/daftar/berkas/3/lihat?signature=x',
        );
        expect(screen.getByTestId('daftar-upload-delete-kk')).toBeInTheDocument();
        expect(screen.getByTestId('daftar-upload-akta')).toBeInTheDocument();
    });

    it('shows a friendly restart message for an expired draft', async () => {
        await show({ draftExpired: true });

        expect(screen.getByTestId('daftar-expired')).toBeInTheDocument();
        expect(screen.getByTestId('daftar-start')).toBeInTheDocument();
    });

    it('shows the restart message when the server says the draft has expired', async () => {
        fetchMock.mockImplementation(() => json(409, { message: 'expired' }));
        await show({ form, draft: draft('student', { student: { full_name: 'Budi' } }) });

        await userEvent.click(screen.getByTestId('daftar-next'));

        expect(await screen.findByTestId('daftar-expired')).toBeInTheDocument();
        expect(screen.getByTestId('daftar-restart')).toBeInTheDocument();
    });
});

describe('Formulir: review and send', () => {
    const answers = { student: { full_name: 'Budi Contoh' }, parents: { has_guardian: false } };

    it('keeps send off until every statement is ticked and clears the ticks after a change (D-108)', async () => {
        fetchMock.mockImplementation(() =>
            json(200, { message: 'Tersimpan.', errors: {}, draft: draft('check'), form }),
        );
        await show({ form, draft: draft('check', answers) });

        expect(screen.getByTestId('daftar-summary')).toHaveTextContent('Budi Contoh');
        expect(screen.getByTestId('daftar-summary')).toHaveTextContent('kk.pdf');
        const send = screen.getByTestId('daftar-send');
        expect(send).toBeDisabled();

        await userEvent.click(screen.getByTestId('daftar-statement-benar'));
        expect(send).toBeDisabled();
        await userEvent.click(screen.getByTestId('daftar-statement-aturan'));
        expect(send).toBeEnabled();

        await userEvent.click(screen.getByTestId('daftar-edit-student'));
        await userEvent.type(screen.getByTestId('daftar-field-full_name'), ' Santoso');
        await userEvent.click(screen.getByTestId('daftar-next'));
        await userEvent.click(screen.getByTestId('daftar-next'));
        await userEvent.click(screen.getByTestId('daftar-next'));

        await screen.findByTestId('daftar-step-check');
        expect(within(screen.getByTestId('daftar-statement-benar')).getByRole('checkbox')).toHaveAttribute(
            'data-state',
            'unchecked',
        );
        expect(screen.getByTestId('daftar-send')).toBeDisabled();
    });

    /** Saves answer 200; the send (POST /daftar/kirim) answers with `send`. */
    const withSend = (send: () => Promise<Response>) =>
        fetchMock.mockImplementation((url: string, init?: RequestInit) =>
            init?.method === 'POST' && url === '/daftar/kirim'
                ? send()
                : json(200, { message: 'Tersimpan.', errors: {}, draft: draft('check'), form }),
        );

    const tickAll = async () => {
        await userEvent.click(screen.getByTestId('daftar-statement-benar'));
        await userEvent.click(screen.getByTestId('daftar-statement-aturan'));
    };

    it('sends the token and the ticks, then follows the redirect', async () => {
        withSend(() => json(201, { message: 'Terkirim.', redirect: '/daftar/selesai' }));
        const visit = vi.spyOn(router, 'visit').mockImplementation(() => undefined);
        await show({ form, draft: draft('check', answers), turnstile: { required: true, site_key: null } });

        expect(screen.getByTestId('daftar-turnstile')).toHaveAttribute('value', FAKE_TURNSTILE_TOKEN);
        await tickAll();
        await userEvent.click(screen.getByTestId('daftar-send'));

        await waitFor(() => expect(visit).toHaveBeenCalledWith('/daftar/selesai'));
        const sent = fetchMock.mock.calls.find(([url]) => url === '/daftar/kirim');
        expect(JSON.parse(String((sent?.[1] as RequestInit | undefined)?.body))).toEqual({
            turnstile: FAKE_TURNSTILE_TOKEN,
            statements: ['benar', 'aturan'],
        });
        expect(calls('PUT').map(([url]) => url)).toContain('/daftar/draf/langkah/check');
    });

    it('shows the general message first and the field errors on their step', async () => {
        withSend(() =>
            json(422, {
                message: 'Periksa lagi.',
                errors: {
                    'answers.student.full_name': ['Nama lengkap wajib diisi.'],
                    'answers.choices.documents.kk': ['Kartu Keluarga wajib diunggah.'],
                    form: ['Ada yang belum lengkap.'],
                },
            }),
        );
        await show({ form, draft: draft('check', answers) });
        await tickAll();
        await userEvent.click(screen.getByTestId('daftar-send'));

        const summary = await screen.findByTestId('daftar-errors');
        expect(within(summary).getAllByRole('listitem')[0]).toHaveTextContent('Ada yang belum lengkap.');
        await userEvent.click(within(summary).getAllByRole('button')[0]!);
        expect(await screen.findByText('Nama lengkap wajib diisi.')).toBeInTheDocument();
    });

    it('shows a friendly restart when the draft is gone (409)', async () => {
        withSend(() => json(409, { message: 'Formulir ini sudah dikirim.' }));
        await show({ form, draft: draft('check', answers) });
        await tickAll();
        await userEvent.click(screen.getByTestId('daftar-send'));

        expect(await screen.findByTestId('daftar-expired-message')).toHaveTextContent('Formulir ini sudah dikirim.');
        expect(screen.getByTestId('daftar-restart')).toBeInTheDocument();
    });

    it('asks for the built-in confirmation when the class has no statements', async () => {
        const plain: FormProps = {
            ...form,
            steps: form.steps.map((step) =>
                step.key === 'check'
                    ? {
                          ...step,
                          sections: step.sections.map((section) =>
                              section.kind === 'statements' ? { ...section, statements: [] } : section,
                          ),
                      }
                    : step,
            ),
        };
        withSend(() => json(201, { message: 'Terkirim.', redirect: '/daftar/selesai' }));
        vi.spyOn(router, 'visit').mockImplementation(() => undefined);
        await show({ form: plain, draft: draft('check', answers) });

        const send = screen.getByTestId('daftar-send');
        expect(send).toBeDisabled();
        await userEvent.click(screen.getByTestId('daftar-confirm'));
        expect(send).toBeEnabled();
        await userEvent.click(send);

        await waitFor(() => expect(fetchMock.mock.calls.some(([url]) => url === '/daftar/kirim')).toBe(true));
        const sent = fetchMock.mock.calls.find(([url]) => url === '/daftar/kirim');
        expect(JSON.parse(String((sent?.[1] as RequestInit | undefined)?.body))).toEqual({
            turnstile: '',
            statements: [],
            confirm: true,
        });
    });
});
