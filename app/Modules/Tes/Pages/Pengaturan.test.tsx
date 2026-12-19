import { screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import '@/components/spmb/test-dom';
import { renderPage, sharedProps } from '@/test/inertia';

import Pengaturan, { type TesPengaturanProps } from './Pengaturan';

/** The lines of lang/id/TesPengaturan.php the page reads. */
const translations = {
    TesPengaturan: {
        whoSection: 'Siapa yang ikut tes',
        applicantSection: 'Yang dilihat calon murid',
        help: {
            eligible_statuses: 'Pilih paling sedikit satu.',
            require_complete_documents: 'Berkas harus lengkap.',
            schedule_visible: 'Jadwal tampil di halaman status.',
            instructions: 'Tampil di bawah jadwal tes.',
        },
    },
};

const props: TesPengaturanProps = {
    title: 'Pengaturan Tes',
    description: 'Atur siapa saja yang dijadwalkan tes.',
    breadcrumbs: [{ label: 'Pengaturan' }, { label: 'Pengaturan Tes' }],
    fields: [
        {
            name: 'eligible_statuses',
            key: 'tes.eligible_statuses',
            label: 'Status pendaftar yang ikut tes',
            type: 'list',
            readOnly: false,
            filled: false,
            choices: [
                { value: 'registered', label: 'Terdaftar' },
                { value: 'verified', label: 'Terverifikasi' },
            ],
        },
        {
            name: 'require_complete_documents',
            key: 'tes.require_complete_documents',
            label: 'Tes hanya untuk berkas lengkap',
            type: 'boolean',
            readOnly: false,
            filled: false,
            choices: [],
        },
        {
            name: 'schedule_visible',
            key: 'tes.schedule_visible',
            label: 'Jadwal tes terlihat oleh pendaftar',
            type: 'boolean',
            readOnly: false,
            filled: false,
            choices: [],
        },
        {
            name: 'instructions',
            key: 'tes.instructions',
            label: 'Petunjuk tes',
            type: 'translated',
            readOnly: false,
            filled: false,
            choices: [],
        },
    ],
    values: {
        eligible_statuses: ['registered', 'verified'],
        require_complete_documents: false,
        schedule_visible: true,
        instructions: { id: 'Bawa pensil 2B.', en: 'Bring a 2B pencil.', ar: '' },
    },
    action: '/pengaturan/tes',
};

describe('Tes/Pengaturan', () => {
    it('groups who is scheduled and what applicants see, with help under each field', async () => {
        await renderPage(
            'Tes/Pengaturan',
            Pengaturan,
            { ...sharedProps({ t: translations }), ...props },
            '/pengaturan/tes',
        );

        expect(screen.getAllByText('Siapa yang ikut tes').length).toBeGreaterThan(0);
        expect(screen.getAllByText('Yang dilihat calon murid').length).toBeGreaterThan(0);
        expect(screen.getByText('Terdaftar')).toBeInTheDocument();
        expect(screen.getByText('Terverifikasi')).toBeInTheDocument();
        expect(screen.getByText('Tes hanya untuk berkas lengkap')).toBeInTheDocument();
        expect(screen.getByText('Jadwal tes terlihat oleh pendaftar')).toBeInTheDocument();
        expect(screen.getByText('Pilih paling sedikit satu.')).toBeInTheDocument();
        expect(screen.getByDisplayValue('Bawa pensil 2B.')).toBeInTheDocument();
        expect(screen.getByDisplayValue('Bring a 2B pencil.')).toBeInTheDocument();
    });
});
