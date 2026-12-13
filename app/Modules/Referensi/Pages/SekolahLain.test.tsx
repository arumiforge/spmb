import { render, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, setPage } from '@/components/spmb/test-inertia';

import SekolahLain from './SekolahLain';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    Referensi: {
        othersCount: '{0} pendaftar',
        othersMap: 'Petakan',
        othersEmptyTitle: 'Semua nama sudah dipetakan',
        listTitle: 'Daftar Sekolah Asal',
    },
};

const meta = (total: number) => ({
    page: 1,
    perPage: 25,
    total,
    lastPage: 1,
    sort: '-jumlah',
    q: '',
    filters: {},
    sortable: ['jumlah', 'nama'],
    defaultSort: '-jumlah',
    perPageOptions: [25, 50],
    defaultPerPage: 25,
});

function show(data: unknown[]) {
    setPage({
        url: '/admin/referensi/sekolah-lain',
        props: {
            ...sharedProps({ t }),
            groups: { data, meta: meta(data.length) },
            links: { schools: '/admin/referensi/sekolah' },
        },
    });
    render(<SekolahLain />);
}

afterEach(() => resetPage());

describe('Referensi/SekolahLain', () => {
    it('lists typed names with the number of applicants and a link to map them', () => {
        show([
            { name: 'SD 1 Jati Kulon', total: 2, url: '/admin/referensi/sekolah-lain/petakan?nama=SD+1+Jati+Kulon' },
        ]);

        const row = screen.getByRole('row', { name: /SD 1 Jati Kulon/ });
        expect(within(row).getByText('2 pendaftar')).toBeInTheDocument();
        expect(within(row).getByRole('link', { name: /Petakan/ })).toHaveAttribute(
            'href',
            '/admin/referensi/sekolah-lain/petakan?nama=SD+1+Jati+Kulon',
        );
    });

    it('says when every name is mapped', () => {
        show([]);
        expect(screen.getByText('Semua nama sudah dipetakan')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Daftar Sekolah Asal' })).toHaveAttribute(
            'href',
            '/admin/referensi/sekolah',
        );
    });
});
