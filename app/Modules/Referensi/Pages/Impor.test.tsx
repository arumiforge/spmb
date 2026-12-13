import { render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import Impor from './Impor';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    Referensi: {
        importSubmit: 'Unggah dan Impor',
        importNoFile: 'Pilih berkas dulu.',
        importTemplate: 'Unduh contoh berkas',
        importReport: 'Hasil impor terakhir',
        importErrorsTitle: 'Baris yang dilewati',
        importErrorsMore: '{0} baris lain tidak ditampilkan.',
    },
};

function show(report: unknown = null) {
    setPage({
        url: '/admin/referensi/sekolah/impor',
        props: {
            ...sharedProps({ t }),
            report,
            limits: { maxBytes: 5 * 1024 * 1024 },
            links: {
                upload: '/admin/referensi/sekolah/impor',
                template: '/admin/referensi/sekolah/impor/contoh',
                schools: '/admin/referensi/sekolah',
            },
        },
    });
    render(<Impor />);
}

beforeEach(() => router.visit.mockReset());
afterEach(() => resetPage());

describe('Referensi/Impor', () => {
    it('asks for a file, then uploads the chosen one', async () => {
        const u = userEvent.setup();
        show();

        expect(screen.getByRole('link', { name: /Unduh contoh berkas/ })).toHaveAttribute(
            'href',
            '/admin/referensi/sekolah/impor/contoh',
        );

        await u.click(screen.getByRole('button', { name: /Unggah dan Impor/ }));
        expect(await screen.findByText('Pilih berkas dulu.')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();

        const input = document.querySelector('input[type="file"]') as HTMLInputElement;
        await u.upload(input, new File(['NPSN,Nama'], 'sekolah.csv', { type: 'text/csv' }));
        await u.click(screen.getByRole('button', { name: /Unggah dan Impor/ }));

        await waitFor(() => expect(router.visit).toHaveBeenCalledTimes(1));
        expect(router.visit.mock.calls[0]![0]).toBe('/admin/referensi/sekolah/impor');
        expect((router.visit.mock.calls[0]![1] as { data: { berkas: File } }).data.berkas.name).toBe('sekolah.csv');
    });

    it('shows the report of the last import with the skipped rows', () => {
        show({
            created: 2,
            updated: 1,
            unchanged: 0,
            failed: 3,
            more: 1,
            file: 'sekolah.csv',
            errors: [{ row: 4, name: 'SD Tanpa Nomor', message: 'NPSN harus 8 angka.' }],
        });

        expect(screen.getByText('Hasil impor terakhir')).toBeInTheDocument();
        expect(screen.getByText('sekolah.csv')).toBeInTheDocument();
        const row = screen.getByRole('row', { name: /SD Tanpa Nomor/ });
        expect(within(row).getByText('NPSN harus 8 angka.')).toBeInTheDocument();
        expect(screen.getByText('1 baris lain tidak ditampilkan.')).toBeInTheDocument();
    });
});
