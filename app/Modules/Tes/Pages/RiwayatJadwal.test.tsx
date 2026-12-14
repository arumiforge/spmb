import { fireEvent, render, screen, within } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import type { ChangeRow } from './penjadwalan/types';
import RiwayatJadwal from './RiwayatJadwal';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    TesPenjadwalan: {
        logTable: 'Daftar perubahan jadwal tes',
        logFrom: 'Dari tanggal',
        logTo: 'Sampai tanggal',
        clearDates: 'Hapus tanggal',
        logEmptyTitle: 'Belum ada perubahan jadwal',
        rangeEmptyTitle: 'Tidak ada perubahan pada tanggal itu',
        from: 'Dari',
        to: 'Ke',
        none: '—',
        colReason: 'Alasan',
        colBy: 'Oleh',
        colWhen: 'Waktu',
    },
};

const meta = {
    page: 1,
    perPage: 25,
    total: 1,
    lastPage: 1,
    sort: '-waktu',
    q: '',
    filters: {},
    sortable: ['waktu'],
    defaultSort: '-waktu',
    perPageOptions: [10, 25],
    defaultPerPage: 25,
};

const moved: ChangeRow = {
    id: 9,
    at: '3 Juni 2027, 08.15 WIB',
    day: '3 Juni 2027',
    time: '08.15 WIB',
    kind: 'moved',
    kindLabel: 'Dipindah jadwal',
    applicant: { id: 4, number: '2711004', name: 'Dewi Sartika', url: null, schedule: '/admin/pendaftar/4/tes' },
    from: 'Sabtu, 12 Juni 2027 · Ruang Mawar',
    to: 'Minggu, 13 Juni 2027 · Ruang Melati',
    reason: 'Ada acara keluarga',
    by: 'Bu Sari',
};

const show = (data: ChangeRow[], range = { dari: '', sampai: '' }) =>
    setPage({
        url: '/admin/tes/riwayat-jadwal?q=Dewi',
        props: {
            t,
            changes: { data, meta: { ...meta, total: data.length } },
            range,
            kinds: [{ value: 'moved', label: 'Dipindah jadwal' }],
        },
    });

beforeEach(() => router.get.mockReset());
afterEach(() => resetPage());

describe('Tes/RiwayatJadwal', () => {
    it('shows each change as a card for phones', () => {
        show([moved, { ...moved, id: 10, kind: 'removed', kindLabel: 'Dikeluarkan', to: null, reason: null }]);
        render(<RiwayatJadwal />);

        const [card, removed] = within(screen.getByRole('list', { name: 'Daftar perubahan jadwal tes' })).getAllByRole(
            'listitem',
        );
        expect(within(card!).getByRole('link', { name: 'Dewi Sartika' })).toHaveAttribute(
            'href',
            '/admin/pendaftar/4/tes',
        );
        expect(within(card!).getByText('2711004')).toBeInTheDocument();
        expect(within(card!).getByText('Dipindah jadwal')).toHaveAttribute('data-tone', 'warning');
        expect(within(card!).getByText('Sabtu, 12 Juni 2027 · Ruang Mawar')).toHaveClass('line-through');
        expect(within(card!).getByText('Minggu, 13 Juni 2027 · Ruang Melati')).toBeInTheDocument();
        expect(within(card!).getByText('Ada acara keluarga')).toBeInTheDocument();
        expect(within(card!).getByText('Bu Sari')).toBeInTheDocument();
        expect(within(card!).getByText('3 Juni 2027, 08.15 WIB')).toBeInTheDocument();

        expect(within(removed!).getByText('Sabtu, 12 Juni 2027 · Ruang Mawar')).not.toHaveClass('line-through');
        expect(within(removed!).getByText('—')).toBeInTheDocument();
    });

    it('shows when, who, from → to, why and by whom', () => {
        show([moved]);
        render(<RiwayatJadwal />);

        const row = screen.getByRole('row', { name: /Dewi Sartika/ });
        // Without pendaftar.view the name opens the schedule page.
        expect(within(row).getByRole('link', { name: 'Dewi Sartika' })).toHaveAttribute(
            'href',
            '/admin/pendaftar/4/tes',
        );
        expect(within(row).getByText('Dipindah jadwal')).toHaveAttribute('data-tone', 'warning');
        expect(within(row).getByText('Sabtu, 12 Juni 2027 · Ruang Mawar')).toHaveClass('line-through');
        expect(within(row).getByText('Minggu, 13 Juni 2027 · Ruang Melati')).toBeInTheDocument();
        expect(within(row).getByText('Ada acara keluarga')).toBeInTheDocument();
        expect(within(row).getByText('Bu Sari')).toBeInTheDocument();
    });

    it('filters by date range and keeps the search', () => {
        show([moved]);
        render(<RiwayatJadwal />);

        fireEvent.change(screen.getByLabelText('Dari tanggal'), { target: { value: '2027-06-01' } });
        expect(router.get).toHaveBeenCalledTimes(1);
        expect(router.get.mock.calls[0]?.[0]).toBe('/admin/tes/riwayat-jadwal?q=Dewi&dari=2027-06-01');
    });

    it('has its own empty states', () => {
        show([]);
        const { unmount } = render(<RiwayatJadwal />);
        expect(screen.getByText('Belum ada perubahan jadwal')).toBeInTheDocument();
        unmount();

        show([], { dari: '2030-01-01', sampai: '' });
        render(<RiwayatJadwal />);
        expect(screen.getByText('Tidak ada perubahan pada tanggal itu')).toBeInTheDocument();
        expect(screen.getAllByRole('button', { name: /Hapus tanggal/ })).toHaveLength(2);
    });
});
