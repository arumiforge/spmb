import { screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import '@/components/spmb/test-dom';
import { renderPage, sharedProps } from '@/test/inertia';

import Pengaturan, { type KartuPengaturanProps } from './Pengaturan';

const props: KartuPengaturanProps = {
    title: 'Kartu dan halaman status',
    description: 'Atur kapan kartu bisa diunduh.',
    breadcrumbs: [{ label: 'Pengaturan' }, { label: 'Kartu dan halaman status' }],
    fields: [
        {
            name: 'available_when',
            key: 'card.available_when',
            label: 'Kartu bisa diunduh',
            type: 'choice',
            readOnly: false,
            filled: false,
            choices: [
                { value: 'immediately', label: 'Langsung setelah mendaftar' },
                { value: 'after_check', label: 'Setelah berkas diperiksa panitia' },
            ],
        },
        {
            name: 'note',
            key: 'card.note',
            label: 'Catatan di kartu',
            type: 'string',
            readOnly: false,
            filled: false,
            choices: [],
        },
        {
            name: 'corrections_enabled',
            key: 'status_page.corrections_enabled',
            label: 'Pendaftar boleh memperbaiki data',
            type: 'boolean',
            readOnly: false,
            filled: false,
            choices: [],
        },
        {
            name: 'uploads_enabled',
            key: 'status_page.uploads_enabled',
            label: 'Pendaftar boleh mengunggah berkas',
            type: 'boolean',
            readOnly: false,
            filled: false,
            choices: [],
        },
    ],
    values: {
        available_when: 'immediately',
        note: 'Bawa kartu saat tes.',
        corrections_enabled: true,
        uploads_enabled: true,
    },
    action: '/pengaturan/kartu',
};

describe('Kartu/Pengaturan', () => {
    it('groups the card and status page settings in two sections', async () => {
        await renderPage('Kartu/Pengaturan', Pengaturan, { ...sharedProps({}), ...props }, '/pengaturan/kartu');

        expect(screen.getAllByText('Kartu pendaftaran').length).toBeGreaterThan(0);
        expect(screen.getAllByText('Halaman status').length).toBeGreaterThan(0);
        expect(screen.getByText('Kartu bisa diunduh')).toBeInTheDocument();
        expect(screen.getByDisplayValue('Bawa kartu saat tes.')).toBeInTheDocument();
        expect(screen.getByText('Pendaftar boleh memperbaiki data')).toBeInTheDocument();
        expect(screen.getByText('Pendaftar boleh mengunggah berkas')).toBeInTheDocument();
    });
});
