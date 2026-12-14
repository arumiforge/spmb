import { render, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { resetPage, setPage } from '@/components/spmb/test-inertia';

import Peserta from './Peserta';
import type { ParticipantRow } from './penjadwalan/types';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    TesPenjadwalan: {
        participantsTable: 'Daftar peserta tes',
        noSeatYet: 'Belum dapat jadwal',
        colSeat: 'Kursi',
        manageSeat: 'Atur jadwal',
        giveSeatShort: 'Beri jadwal',
        manageSeatFor: 'Atur jadwal tes {0}',
        giveSeatFor: 'Beri jadwal tes {0}',
        emptyTitle: 'Belum ada peserta tes',
        toAllocation: 'Buka Penjadwalan Otomatis',
    },
    Status: { test: { pending: 'Belum tes', present: 'Hadir', unscheduled: 'Belum dijadwalkan' } },
};

const meta = {
    page: 1,
    perPage: 25,
    total: 2,
    lastPage: 1,
    sort: 'jadwal',
    q: '',
    filters: {},
    sortable: ['nomor', 'nama', 'jadwal', 'kursi'],
    defaultSort: 'jadwal',
    perPageOptions: [10, 25],
    defaultPerPage: 25,
};

const seated: ParticipantRow = {
    id: 1,
    number: '2711001',
    name: 'Budi Santoso',
    className: 'Reguler',
    waveName: 'Gelombang 1',
    seat: {
        day: 'Sabtu, 12 Juni 2027',
        time: '07.30–09.30 WIB',
        sessionLabel: 'Sesi Pagi',
        room: 'Ruang Mawar',
        number: 3,
        attendance: 'present',
    },
    links: { detail: '/admin/pendaftar/1', schedule: '/admin/pendaftar/1/tes' },
};
const waiting: ParticipantRow = {
    id: 2,
    number: '2711002',
    name: 'Citra Lestari',
    className: 'Reguler',
    waveName: 'Gelombang 1',
    seat: null,
    links: { detail: null, schedule: '/admin/pendaftar/2/tes' },
};

const show = (data: ParticipantRow[], allocation: string | null = '/admin/tes/penjadwalan') =>
    setPage({
        url: '/admin/tes/peserta',
        props: {
            t,
            participants: { data, meta: { ...meta, total: data.length } },
            filters: { sessions: [], dates: [], waves: [], classes: [] },
            links: { allocation, log: '/admin/tes/riwayat-jadwal' },
        },
    });

afterEach(() => resetPage());

describe('Tes/Peserta', () => {
    it('lists the seat and attendance with links to the registration and the schedule page', () => {
        show([seated, waiting]);
        render(<Peserta />);

        const first = screen.getByRole('row', { name: /Budi Santoso/ });
        expect(within(first).getByRole('link', { name: 'Budi Santoso' })).toHaveAttribute('href', '/admin/pendaftar/1');
        expect(within(first).getByText('Ruang Mawar')).toBeInTheDocument();
        expect(within(first).getByText('Hadir')).toBeInTheDocument();
        expect(within(first).getByRole('link', { name: 'Atur jadwal tes Budi Santoso' })).toHaveAttribute(
            'href',
            '/admin/pendaftar/1/tes',
        );

        // Without pendaftar.view the name is plain text; without a seat the button gives one.
        const second = screen.getByRole('row', { name: /Citra Lestari/ });
        expect(within(second).queryByRole('link', { name: 'Citra Lestari' })).not.toBeInTheDocument();
        expect(within(second).getByText('Belum dapat jadwal')).toBeInTheDocument();
        expect(within(second).getByRole('link', { name: 'Beri jadwal tes Citra Lestari' })).toBeInTheDocument();
    });

    it('shows each participant as a card for phones with the session, seat and button', () => {
        show([seated, waiting]);
        render(<Peserta />);

        const [first, second] = within(screen.getByRole('list', { name: 'Daftar peserta tes' })).getAllByRole(
            'listitem',
        );
        expect(within(first!).getByRole('link', { name: 'Budi Santoso' })).toHaveAttribute(
            'href',
            '/admin/pendaftar/1',
        );
        expect(within(first!).getByText('2711001')).toBeInTheDocument();
        expect(within(first!).getByText('Sabtu, 12 Juni 2027')).toBeInTheDocument();
        expect(within(first!).getByText('07.30–09.30 WIB · Sesi Pagi · Ruang Mawar · Kursi 3')).toBeInTheDocument();
        expect(within(first!).getByText('Hadir')).toBeInTheDocument();
        expect(within(first!).getByRole('link', { name: 'Atur jadwal tes Budi Santoso' })).toHaveAttribute(
            'href',
            '/admin/pendaftar/1/tes',
        );

        expect(within(second!).queryByRole('link', { name: 'Citra Lestari' })).not.toBeInTheDocument();
        expect(within(second!).getByText('Belum dapat jadwal')).toBeInTheDocument();
        expect(within(second!).getByText('Belum dijadwalkan')).toBeInTheDocument();
        expect(within(second!).getByRole('link', { name: 'Beri jadwal tes Citra Lestari' })).toBeInTheDocument();
    });

    it('shows the empty state with a way to the allocation for tes.atur', () => {
        show([]);
        const { unmount } = render(<Peserta />);
        expect(screen.getByText('Belum ada peserta tes')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: /Buka Penjadwalan Otomatis/ })).toHaveAttribute(
            'href',
            '/admin/tes/penjadwalan',
        );
        unmount();

        show([], null);
        render(<Peserta />);
        expect(screen.queryByRole('link', { name: /Buka Penjadwalan Otomatis/ })).not.toBeInTheDocument();
    });
});
