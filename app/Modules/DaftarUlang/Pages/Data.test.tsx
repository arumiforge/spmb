import { render, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, setPage } from '@/components/spmb/test-inertia';

import Data from './Data';
import type { ReregistrationRow } from './data/types';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    DaftarUlangData: {
        tableLabel: 'Daftar calon murid yang daftar ulang',
        open: 'Buka daftar ulang {0}',
        lookup: 'Cari murid',
        exportButton: 'Unduh Excel',
        notYet: 'Belum',
        emptyTitle: 'Belum ada calon murid untuk daftar ulang',
        counts: { label: 'Ringkasan daftar ulang', total: 'Semua', interviewDone: 'Wawancara selesai' },
        columns: {
            number: 'Nomor',
            name: 'Nama',
            status: 'Daftar ulang',
            administration: 'Berkas asli',
            interview: 'Wawancara',
            payment: 'Pembayaran',
            equipment: 'Perlengkapan',
            confirmedAt: 'Dikonfirmasi',
            proofNumber: 'Nomor bukti',
        },
        filters: { interview: 'Status wawancara' },
    },
    Status: {
        reregistration: { belum: 'Belum daftar ulang', sudah: 'Sudah daftar ulang', dalam_proses: 'Sedang diproses' },
        administration: { lengkap: 'Lengkap', belum_lengkap: 'Belum lengkap' },
        interview: { selesai: 'Selesai', belum: 'Belum wawancara' },
        payment: { belum_bayar: 'Belum bayar' },
        equipment: { belum: 'Belum diterima' },
    },
};

const confirmed: ReregistrationRow = {
    id: 7,
    number: '2711007',
    name: 'Citra Lestari',
    className: 'Kelas Tahfiz',
    waveName: 'Gelombang 1',
    status: 'sudah',
    administrationStatus: 'lengkap',
    interviewStatus: 'selesai',
    paymentStatus: 'belum_bayar',
    equipmentStatus: 'belum',
    confirmedAt: '2 Maret 2027, 09.15 WIB',
    proofNumber: 'DU-2027-0001',
    url: '/admin/daftar-ulang/7',
};

const waiting: ReregistrationRow = {
    ...confirmed,
    id: 8,
    number: '2711008',
    name: 'Budi Santoso',
    status: 'belum',
    administrationStatus: 'belum_lengkap',
    interviewStatus: 'belum',
    confirmedAt: null,
    proofNumber: null,
    url: '/admin/daftar-ulang/8',
};

const meta = {
    page: 1,
    perPage: 25,
    total: 2,
    lastPage: 1,
    sort: 'nomor',
    q: '',
    filters: { status: 'sudah' },
    sortable: ['nomor', 'nama', 'konfirmasi'],
    defaultSort: 'nomor',
    perPageOptions: [10, 25, 50, 100],
    defaultPerPage: 25,
};

function props(overrides: Record<string, unknown> = {}) {
    return {
        ...sharedProps({ t }),
        reregistrations: { data: [confirmed, waiting], meta },
        counts: {
            total: 2,
            interviewDone: 1,
            statuses: [
                { value: 'belum', count: 1, url: '/admin/daftar-ulang/data?tahun=1&filter%5Bstatus%5D=belum' },
                { value: 'sudah', count: 1, url: '/admin/daftar-ulang/data?tahun=1&filter%5Bstatus%5D=sudah' },
            ],
        },
        years: [{ id: 1, code: '2027/2028', isCurrent: true }],
        year: { id: 1, code: '2027/2028' },
        options: { waves: [{ value: '3', label: 'Gelombang 1' }], classes: [{ value: '1', label: 'Kelas Reguler' }] },
        links: {
            index: '/admin/daftar-ulang/data',
            export: '/admin/daftar-ulang/data/unduh',
            lookup: '/admin/daftar-ulang',
        },
        ...overrides,
    };
}

afterEach(() => resetPage());

describe('DaftarUlang/Data', () => {
    it('shows each row with its statuses, confirmation and the workspace link', () => {
        setPage({ url: '/admin/daftar-ulang/data?filter%5Bstatus%5D=sudah&page=2', props: props() });
        render(<Data />);

        const row = screen.getByRole('row', { name: /Citra Lestari/ });
        expect(within(row).getByRole('link', { name: 'Buka daftar ulang Citra Lestari' })).toHaveAttribute(
            'href',
            '/admin/daftar-ulang/7',
        );
        for (const label of ['Sudah daftar ulang', 'Lengkap', 'Selesai', 'Belum bayar', 'Belum diterima']) {
            expect(within(row).getByText(label)).toBeInTheDocument();
        }
        expect(within(row).getByText('2 Maret 2027, 09.15 WIB')).toBeInTheDocument();
        expect(within(row).getByText('DU-2027-0001')).toBeInTheDocument();

        const other = screen.getByRole('row', { name: /Budi Santoso/ });
        expect(within(other).getByText('Belum')).toBeInTheDocument();
        expect(within(other).getByText('–')).toBeInTheDocument();

        expect(screen.getByRole('link', { name: 'Unduh Excel' })).toHaveAttribute(
            'href',
            '/admin/daftar-ulang/data/unduh?filter%5Bstatus%5D=sudah',
        );
        expect(screen.getByRole('link', { name: 'Cari murid' })).toHaveAttribute('href', '/admin/daftar-ulang');
        expect(screen.getByRole('combobox', { name: 'Status wawancara' })).toBeInTheDocument();
    });

    it('shows the counts per status, each linking to the filtered list', () => {
        setPage({ props: props() });
        render(<Data />);

        const counts = screen.getByRole('list', { name: 'Ringkasan daftar ulang' });
        expect(within(counts).getByText('Semua').nextSibling).toHaveTextContent('2');
        const done = within(counts).getByRole('link', { name: /Sudah daftar ulang/ });
        expect(done).toHaveAttribute('href', '/admin/daftar-ulang/data?tahun=1&filter%5Bstatus%5D=sudah');
        expect(done).toHaveAttribute('aria-current', 'true');
        expect(counts.querySelector('[data-count="interviewDone"]')).toHaveTextContent('1');
    });

    it('shows cards on phones, without links for users who only read', () => {
        const readOnly = { ...confirmed, url: null };
        setPage({
            props: props({
                reregistrations: { data: [readOnly], meta: { ...meta, total: 1 } },
                links: { index: '/admin/daftar-ulang/data', export: '/admin/daftar-ulang/data/unduh', lookup: null },
            }),
        });
        render(<Data />);

        const card = within(screen.getByRole('list', { name: 'Daftar calon murid yang daftar ulang' })).getByRole(
            'listitem',
        );
        expect(within(card).getByText('Citra Lestari')).toBeInTheDocument();
        expect(within(card).getByText('Kelas Tahfiz · Gelombang 1')).toBeInTheDocument();
        expect(
            within(card)
                .getAllByRole('term')
                .map((term) => term.textContent),
        ).toEqual(['Daftar ulang', 'Berkas asli', 'Wawancara', 'Pembayaran', 'Perlengkapan']);
        expect(within(card).getByText(/Dikonfirmasi: 2 Maret 2027/)).toBeInTheDocument();
        expect(within(card).queryByRole('link')).not.toBeInTheDocument();
        expect(screen.queryByRole('link', { name: 'Buka daftar ulang Citra Lestari' })).not.toBeInTheDocument();
        expect(screen.queryByRole('link', { name: 'Cari murid' })).not.toBeInTheDocument();
    });

    it('shows the empty state when nobody may re-register yet', () => {
        setPage({
            props: props({ reregistrations: { data: [], meta: { ...meta, filters: {}, total: 0 } } }),
        });
        render(<Data />);

        expect(screen.getByText('Belum ada calon murid untuk daftar ulang')).toBeInTheDocument();
    });
});
