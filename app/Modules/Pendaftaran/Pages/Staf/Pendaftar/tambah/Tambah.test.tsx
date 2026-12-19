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
