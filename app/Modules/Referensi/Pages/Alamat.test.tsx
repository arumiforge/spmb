import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import Alamat from './Alamat';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    Referensi: {
        addressPreview: 'Lihat Pratinjau',
        addressSave: 'Simpan Hasil Pencocokan',
        addressNoList: 'Daftar wilayah belum dimuat.',
        addressRegionHint: 'Wilayah sekolah belum diisi.',
        addressStatus: { full: 'Cocok semua', partial: 'Cocok sebagian', none: 'Tidak cocok' },
        addressMissing: 'Belum cocok: {0}',
        cancel: 'Batal',
    },
};

function show(props: Record<string, unknown> = {}) {
    setPage({
        url: '/admin/referensi/alamat',
        props: {
            ...sharedProps({ t }),
            available: true,
            version: '2025',
            manifest: { provinces: 38, regencies: 514, districts: 7277, villages: 83762 },
            pending: 1,
            counts: { total: 1, coded: 0 },
            preview: null,
            regionSet: false,
            reportMax: 200,
            links: {
                index: '/admin/referensi/alamat',
                preview: '/admin/referensi/alamat?pratinjau=1',
                run: '/admin/referensi/alamat',
                identity: '/admin/pengaturan/sekolah',
            },
            ...props,
        },
    });
    render(<Alamat />);
}

const preview = {
    checked: 2,
    full: 1,
    partial: 1,
    none: 0,
    changed: 2,
    limited: false,
    rows: [
        {
            number: 'P-001',
            name: 'Budi',
            typed: 'Ds. Getas Pejaten, Jati',
            result: 'Getaspejaten, Jati, Kab. Kudus, Jawa Tengah',
            status: 'full',
            unmatched: [],
        },
        {
            number: 'P-002',
            name: 'Siti',
            typed: 'Jati',
            result: 'Jati, Kab. Kudus',
            status: 'partial',
            unmatched: ['desa'],
        },
    ],
};

beforeEach(() => {
    router.get.mockReset();
    router.post.mockReset();
});
afterEach(() => resetPage());

describe('Referensi/Alamat', () => {
    it('opens the dry-run preview without saving anything', async () => {
        const u = userEvent.setup();
        show();

        expect(screen.getByText(/Wilayah sekolah belum diisi./)).toBeInTheDocument();
        await u.click(screen.getByRole('link', { name: /Lihat Pratinjau/ }));

        expect(router.get.mock.calls[0]![0]).toContain('/admin/referensi/alamat?pratinjau=1');
        expect(router.post).not.toHaveBeenCalled();
    });

    it('shows the preview per applicant and saves after a question', async () => {
        const u = userEvent.setup();
        show({ preview });

        const partial = screen.getByRole('row', { name: /Siti/ });
        expect(within(partial).getByText('Cocok sebagian')).toBeInTheDocument();
        expect(within(partial).getByText('Belum cocok: desa')).toBeInTheDocument();

        await u.click(screen.getByRole('button', { name: /Simpan Hasil Pencocokan/ }));
        const ask = await screen.findByRole('alertdialog');
        await u.click(within(ask).getByRole('button', { name: /Simpan Hasil Pencocokan/ }));

        expect(router.post).toHaveBeenCalledWith('/admin/referensi/alamat', {}, expect.anything());
    });

    it('explains when the region list is missing', () => {
        show({ available: false, manifest: null, pending: 0 });
        expect(screen.getByText('Daftar wilayah belum dimuat.')).toBeInTheDocument();
        expect(screen.queryByRole('link', { name: /Lihat Pratinjau/ })).not.toBeInTheDocument();
    });
});
