import { render, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { resetPage, setPage } from '@/components/spmb/test-inertia';

import { DashboardReregistration, type ReregistrationBlock } from './DashboardReregistration';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    Dasbor: {
        year: 'Tahun ajaran {0}',
        reregistration: {
            title: 'Daftar ulang',
            eligible: '{0} calon murid diterima',
            interviewDone: 'Wawancara selesai',
            empty: 'Belum ada calon murid yang diterima dan diumumkan.',
            openList: 'Lihat data daftar ulang',
            openLookup: 'Mulai daftar ulang',
        },
    },
    Status: { reregistration: { belum: 'Belum daftar ulang', sudah: 'Sudah daftar ulang' } },
};

const block: ReregistrationBlock = {
    year: '2027/2028',
    total: 1200,
    interviewDone: 3,
    statuses: [
        {
            value: 'belum',
            label: 'Belum daftar ulang',
            count: 1195,
            url: '/admin/daftar-ulang/data?filter%5Bstatus%5D=belum',
        },
        {
            value: 'sudah',
            label: 'Sudah daftar ulang',
            count: 5,
            url: '/admin/daftar-ulang/data?filter%5Bstatus%5D=sudah',
        },
    ],
    links: { list: '/admin/daftar-ulang/data', lookup: '/admin/daftar-ulang' },
};

function show(data: ReregistrationBlock) {
    setPage({ props: { t } });
    render(<DashboardReregistration data={data} />);
}

afterEach(() => resetPage());

describe('DashboardReregistration', () => {
    it('shows the counts per status linking to the filtered list, and both links', () => {
        show(block);
        const card = screen.getByTestId('dasbor-daftar-ulang');

        expect(within(card).getByText('Tahun ajaran 2027/2028')).toBeInTheDocument();
        expect(within(card).getByText('1.200 calon murid diterima')).toBeInTheDocument();
        expect(within(card).getByRole('link', { name: 'Sudah daftar ulang' })).toHaveAttribute(
            'href',
            '/admin/daftar-ulang/data?filter%5Bstatus%5D=sudah',
        );
        expect(within(card).getByText('1.195')).toBeInTheDocument();
        expect(card.querySelector('[data-count="wawancara"]')).toHaveTextContent('3');
        expect(within(card).getByRole('link', { name: 'Mulai daftar ulang' })).toHaveAttribute(
            'href',
            '/admin/daftar-ulang',
        );
        expect(within(card).getByRole('link', { name: 'Lihat data daftar ulang' })).toHaveAttribute(
            'href',
            '/admin/daftar-ulang/data',
        );
    });

    it('says when nobody was accepted yet and leaves out links the user may not use', () => {
        show({
            ...block,
            total: 0,
            statuses: block.statuses.map((s) => ({ ...s, count: 0, url: null })),
            links: { list: null, lookup: null },
        });

        expect(screen.getByText('Belum ada calon murid yang diterima dan diumumkan.')).toBeInTheDocument();
        expect(screen.queryByRole('link')).not.toBeInTheDocument();
    });
});
