import { router } from '@inertiajs/react';
import { screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { renderPage } from '@/test/inertia';

import type { FormFieldProps } from '../../../components/types';
import Tambah from '../Tambah';
import type { TambahProps } from './types';

// Translations are not loaded here: missing keys show as the key itself, which the tests look for.

function field(overrides: Partial<FormFieldProps>): FormFieldProps {
    return {
        key: 'full_name',
        type: 'text',
        label: 'Nama lengkap',
        help: null,
        required: true,
        custom: false,
        choices: [],
        visible_if: null,
        max: null,
        digits: null,
        ...overrides,
    };
}

function props(overrides: Partial<TambahProps> = {}): TambahProps {
    return {
        title: 'Tambah pendaftar',
        description: 'Gelombang 1 · Tahun ajaran 2027/2028',
        availability: { open: true, message: null, next_opening: null },
        steps: [
            {
                key: 'student',
                label: 'Data murid',
                sections: [{ key: 'identity', label: 'Identitas', kind: 'fields', fields: [field({})] }],
            },
            {
                key: 'choices',
                label: 'Pilihan',
                sections: [
                    {
                        key: 'class',
                        label: 'Pilihan kelas',
                        kind: 'fields',
                        fields: [field({ key: 'class_type_id', type: 'class', label: 'Kelas yang dipilih' })],
                    },
                ],
            },
            {
                key: 'check',
                label: 'Periksa',
                sections: [
                    {
                        key: 'statements',
                        label: 'Pernyataan',
                        kind: 'statements',
                        statements: [
                            { code: 'data_benar', text: 'Data sudah benar.', required: true, class_type_id: null },
                            { code: 'asrama', text: 'Siap tinggal di asrama.', required: true, class_type_id: 5 },
                        ],
                    },
                ],
            },
        ],
        classes: [
            { id: 4, code: 'REG', name: 'Reguler', description: null },
            { id: 5, code: 'PES', name: 'Pesantren', description: null },
        ],
        method_question: false,
        methods: [],
        action: '/admin/pendaftar/tambah',
        list_url: '/admin/pendaftar',
        documents: null,
        ...overrides,
    };
}

function render(overrides: Partial<TambahProps> = {}) {
    return renderPage(
        'Pendaftaran/Staf/Pendaftar/Tambah',
        Tambah,
        {
            ...sharedProps({ can: ['pendaftar.view', 'pendaftar.create'] }),
            breadcrumbs: [{ label: 'Data Pendaftar', url: '/admin/pendaftar' }, { label: 'Tambah pendaftar' }],
            ...props(overrides),
        },
        '/admin/pendaftar/tambah',
    );
}

afterEach(() => {
    vi.restoreAllMocks();
});

describe('Pendaftaran/Staf/Pendaftar/Tambah', () => {
    it('shows the form fields and the statements of the chosen class, then sends the answers', async () => {
        const visit = vi.spyOn(router, 'visit').mockImplementation(() => undefined);
        const user = userEvent.setup();
        await render();

        expect(screen.getByRole('heading', { level: 1, name: 'Tambah pendaftar' })).toBeInTheDocument();
        expect(screen.getByText('PendaftaranStafCadangan.ui.statements.chooseClass')).toBeInTheDocument();

        await user.type(screen.getByTestId('daftar-field-full_name'), 'Ahmad Fauzi');
        await user.click(screen.getByLabelText('Pesantren'));

        const statements = screen.getByTestId('tambah-statements');
        expect(within(statements).getByText('Siap tinggal di asrama.')).toBeInTheDocument();
        await user.click(within(statements).getByText('Data sudah benar.'));
        await user.click(within(statements).getByText('Siap tinggal di asrama.'));
        await user.click(screen.getByRole('button', { name: /PendaftaranStafCadangan.ui.save/ }));

        await waitFor(() => expect(visit).toHaveBeenCalled());
        const [url, options] = visit.mock.calls[0] ?? [];
        expect(String(url)).toContain('/admin/pendaftar/tambah');
        expect(options).toMatchObject({
            method: 'post',
            data: {
                answers: { full_name: 'Ahmad Fauzi', class_type_id: 5 },
                statements: ['data_benar', 'asrama'],
                method: null,
            },
        });
    });

    it('asks for the "data benar" tick when the chosen class has no statement', async () => {
        const user = userEvent.setup();
        const steps = props().steps.map((step) => ({
            ...step,
            sections: step.sections.map((section) =>
                section.kind === 'statements' ? { ...section, statements: [] } : section,
            ),
        }));
        await render({ steps });

        await user.click(screen.getByLabelText('Reguler'));

        expect(screen.getByTestId('daftar-confirm')).toBeInTheDocument();
    });

    it('asks how the family registers when the school asks it, staff-assisted by default', async () => {
        await render({
            method_question: true,
            methods: [
                { value: 'mandiri', label: 'Mendaftar sendiri', help: '' },
                { value: 'dibantu', label: 'Dibantu panitia', help: '' },
            ],
        });

        expect(screen.getByRole('radio', { name: 'Dibantu panitia' })).toBeChecked();
    });

    it('lists the documents asked for the chosen way of registering and sends the attached file', async () => {
        const visit = vi.spyOn(router, 'visit').mockImplementation(() => undefined);
        const user = userEvent.setup();
        await render({
            method_question: true,
            methods: [
                { value: 'mandiri', label: 'Mendaftar sendiri', help: '' },
                { value: 'dibantu', label: 'Dibantu panitia', help: '' },
            ],
            documents: [
                {
                    id: 11,
                    name: 'Kartu Keluarga',
                    description: 'Foto atau pindaian yang jelas.',
                    required: true,
                    methods: ['mandiri', 'dibantu'],
                    extensions: ['pdf', 'jpg'],
                    max_size_kb: 2048,
                },
                {
                    id: 12,
                    name: 'Surat pernyataan',
                    description: null,
                    required: false,
                    methods: ['mandiri'],
                    extensions: ['pdf'],
                    max_size_kb: 2048,
                },
            ],
        });

        const documents = screen.getByTestId('tambah-documents');
        expect(within(documents).getByText('PendaftaranStafCadangan.ui.documents.title')).toBeInTheDocument();
        expect(within(documents).getByText('Kartu Keluarga')).toBeInTheDocument();
        expect(within(documents).queryByText('Surat pernyataan')).not.toBeInTheDocument();

        await user.click(screen.getByRole('radio', { name: 'Mendaftar sendiri' }));
        expect(within(documents).getByText('Surat pernyataan')).toBeInTheDocument();

        const kk = new File(['%PDF-1.4'], 'kk.pdf', { type: 'application/pdf' });
        const input = screen.getByTestId('tambah-document-11').querySelector('input[type="file"]') as HTMLInputElement;
        await user.upload(input, kk);

        await user.type(screen.getByTestId('daftar-field-full_name'), 'Ahmad Fauzi');
        await user.click(screen.getByLabelText('Reguler'));
        await user.click(within(screen.getByTestId('tambah-statements')).getByText('Data sudah benar.'));
        await user.click(screen.getByRole('button', { name: /PendaftaranStafCadangan.ui.save/ }));

        await waitFor(() => expect(visit).toHaveBeenCalled());
        const [, options] = visit.mock.calls[0] ?? [];
        expect(options).toMatchObject({ method: 'post', forceFormData: true, data: { method: 'mandiri' } });
        expect((options?.data as { files?: Record<number, File> } | undefined)?.files).toEqual({ 11: kk });
    });

    it('sends no files and no form data when nothing is attached', async () => {
        const visit = vi.spyOn(router, 'visit').mockImplementation(() => undefined);
        const user = userEvent.setup();
        const steps = props().steps.map((step) => ({
            ...step,
            sections: step.sections.map((section) =>
                section.kind === 'statements' ? { ...section, statements: [] } : section,
            ),
        }));
        await render({
            steps,
            documents: [
                {
                    id: 11,
                    name: 'Kartu Keluarga',
                    description: null,
                    required: true,
                    methods: ['mandiri'],
                    extensions: ['pdf'],
                    max_size_kb: 2048,
                },
            ],
        });

        await user.type(screen.getByTestId('daftar-field-full_name'), 'Ahmad Fauzi');
        await user.click(screen.getByLabelText('Reguler'));
        await user.click(screen.getByTestId('daftar-confirm'));
        await user.click(screen.getByRole('button', { name: /PendaftaranStafCadangan.ui.save/ }));

        await waitFor(() => expect(visit).toHaveBeenCalled());
        const [, options] = visit.mock.calls[0] ?? [];
        expect(options).toMatchObject({ forceFormData: false });
        expect(options?.data).not.toHaveProperty('files');
    });

    it('explains why no applicant can be added when registration is closed for staff too', async () => {
        await render({
            availability: { open: false, message: 'Kuota gelombang ini sudah penuh.', next_opening: null },
            steps: [],
        });

        expect(screen.getByTestId('tambah-closed')).toHaveTextContent('Kuota gelombang ini sudah penuh.');
        expect(screen.queryByTestId('tambah-form')).not.toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'PendaftaranStafCadangan.ui.closed.back' })).toHaveAttribute(
            'href',
            '/admin/pendaftar',
        );
    });
});
