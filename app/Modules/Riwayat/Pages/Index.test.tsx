import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import { vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import { rangeUrl } from './date-range';
import Index from './Index';
import type { AuditRow } from './types';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    Riwayat: {
        colTime: 'Waktu',
        colEvent: 'Kegiatan',
        colSummary: 'Keterangan',
        filterFrom: 'Dari tanggal',
        filterTo: 'Sampai tanggal',
        clearDates: 'Hapus tanggal',
        onlySubject: 'Hanya: {0}',
        clearSubject: 'Tampilkan semua data',
        openDetail: 'Lihat detail: {0}',
        dateInvalid: 'Tanggal tidak dikenali.',
        emptyTitle: 'Belum ada catatan',
        emptyFilteredTitle: 'Tidak ada catatan yang cocok',
        tableLabel: 'Daftar riwayat perubahan',
    },
};

const meta = (over: Record<string, unknown> = {}) => ({
    page: 1,
    perPage: 25,
    total: 1,
    lastPage: 1,
    sort: '-waktu',
    q: '',
    filters: {},
    sortable: ['waktu'],
    defaultSort: '-waktu',
    perPageOptions: [10, 25, 50],
    defaultPerPage: 25,
    ...over,
});

const row: AuditRow = {
    id: 7,
    time: '10 Januari 2027, 09.30 WIB',
    who: 'Siti Aminah',
    event: { code: 'settings_updated', label: 'Pengaturan diubah', tone: 'info' },
    subject: 'Pengaturan · Identitas Sekolah',
    summary: 'Identitas sekolah diubah',
    url: '/admin/riwayat/7',
};

function show(props: Record<string, unknown> = {}, url = '/admin/riwayat') {
    setPage({
        url,
        props: {
            ...sharedProps({ t }),
            entries: { data: [row], meta: meta() },
            options: { users: [{ value: 'sistem', label: 'Sistem' }], events: [], subjects: [] },
            range: { dari: '', sampai: '' },
            dateInvalid: false,
            subject: null,
            links: { index: '/admin/riwayat' },
            ...props,
        },
    });
    render(<Index />);
}

beforeEach(() => router.get.mockReset());
afterEach(() => resetPage());

describe('Riwayat/Index', () => {
    it('shows each entry with who, when, a badge and a link to the detail', () => {
        show();

        const tableRow = screen.getByRole('row', { name: /Identitas sekolah diubah/ });
        expect(within(tableRow).getByText('Siti Aminah')).toBeInTheDocument();
        expect(within(tableRow).getByText('Pengaturan diubah')).toBeInTheDocument();
        expect(within(tableRow).getByText('Pengaturan · Identitas Sekolah')).toBeInTheDocument();
        expect(within(tableRow).getByRole('link', { name: 'Lihat detail: Identitas sekolah diubah' })).toHaveAttribute(
            'href',
            '/admin/riwayat/7',
        );
    });

    it('sends a date range to the server and keeps the other filters', async () => {
        show({}, '/admin/riwayat?filter%5Bkegiatan%5D=updated&page=3');

        await userEvent.type(screen.getByLabelText('Dari tanggal'), '2027-01-10');

        const [url] = router.get.mock.calls.at(-1) ?? [];
        expect(url).toContain('dari=2027-01-10');
        expect(url).toContain('filter%5Bkegiatan%5D=updated');
        expect(url).not.toContain('page=');
    });

    it('offers to clear the dates and the one-record view, and warns about a bad date', async () => {
        show({
            range: { dari: '2027-01-10', sampai: '' },
            dateInvalid: true,
            subject: { label: 'Pengguna · Budi', clearUrl: '/admin/riwayat?filter%5Bdata%5D=users' },
        });

        expect(screen.getByText('Tanggal tidak dikenali.')).toBeInTheDocument();
        expect(screen.getByText('Hanya: Pengguna · Budi')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Tampilkan semua data' })).toHaveAttribute(
            'href',
            '/admin/riwayat?filter%5Bdata%5D=users',
        );

        await userEvent.click(screen.getByRole('button', { name: 'Hapus tanggal' }));
        expect(router.get.mock.calls.at(-1)?.[0]).toBe('/admin/riwayat');
    });

    it('shows the empty log state', () => {
        show({ entries: { data: [], meta: meta({ total: 0 }) } });
        expect(screen.getByText('Belum ada catatan')).toBeInTheDocument();
    });

    it('shows a different state when the dates find nothing', () => {
        show({ entries: { data: [], meta: meta({ total: 0 }) }, range: { dari: '2027-01-10', sampai: '' } });
        expect(screen.getByText('Tidak ada catatan yang cocok')).toBeInTheDocument();
    });
});

describe('rangeUrl', () => {
    it('sets and removes the dates and resets the page', () => {
        expect(rangeUrl('/admin/riwayat?q=a&page=2', { dari: '2027-01-01', sampai: '2027-01-31' })).toBe(
            '/admin/riwayat?q=a&dari=2027-01-01&sampai=2027-01-31',
        );
        expect(rangeUrl('/admin/riwayat?dari=2027-01-01', { dari: '', sampai: '' })).toBe('/admin/riwayat');
    });
});
