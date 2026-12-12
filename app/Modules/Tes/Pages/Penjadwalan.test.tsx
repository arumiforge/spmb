import { render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import Penjadwalan from './Penjadwalan';
import type { Preview } from './penjadwalan/types';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    TesPenjadwalan: {
        previewButton: 'Lihat pratinjau',
        confirmButton: 'Jadwalkan Sekarang',
        confirmTitle: 'Jadwalkan {0} pendaftar sekarang?',
        previewPlaced: '{0} pendaftar akan mendapat jadwal',
        previewUnplaced: '{0} pendaftar belum kebagian kursi',
        previewTable: 'Pembagian kursi per sesi',
        unplacedList: 'Nomor yang belum kebagian ({0})',
        previewEmpty: 'Tidak ada pendaftar yang perlu dijadwalkan dengan pilihan ini.',
        previewNoSeats: 'Belum ada kursi yang bisa dibagikan.',
        fromDate: 'Mulai tanggal',
        err: { dateInvalid: 'Tanggal mulai belum sesuai.' },
    },
};

const preview = (overrides: Partial<Preview> = {}): Preview => ({
    placed: 3,
    unplaced: 1,
    eligible: 4,
    sessions: [
        {
            id: 1,
            label: 'Sabtu, 12 Juni 2027 · 07.30–09.30 WIB · Ruang 1',
            sessionLabel: 'Sesi Pagi',
            count: 2,
            first: 'PMB-0001',
            last: 'PMB-0002',
        },
        {
            id: 2,
            label: 'Sabtu, 12 Juni 2027 · 10.00–12.00 WIB · Ruang 1',
            sessionLabel: null,
            count: 1,
            first: 'PMB-0003',
            last: 'PMB-0003',
        },
    ],
    unplacedNumbers: ['PMB-0004'],
    wave: '7',
    from: '2027-06-01',
    summary: 'Gelombang 1 · Mulai tanggal 1 Juni 2027',
    ...overrides,
});

const show = (previewValue: Preview | null = null) =>
    setPage({
        url: '/admin/tes/penjadwalan',
        props: {
            t,
            waves: [{ value: '7', label: 'Gelombang 1' }],
            options: { wave: '', from: '2027-06-01', dateError: null },
            summary: { waiting: 4, freeSeats: 3, openSessions: 2, fromLabel: '1 Juni 2027' },
            perWave: [{ label: 'Gelombang 1', count: 4 }],
            eligibleNote: 'Yang dijadwalkan: pendaftar berstatus Terdaftar.',
            preview: previewValue,
            links: { run: '/admin/tes/penjadwalan', sessions: '/admin/tes/sesi', participants: '/admin/tes/peserta' },
        },
    });

beforeEach(() => {
    router.get.mockReset();
    router.post.mockReset();
});
afterEach(() => resetPage());

describe('Tes/Penjadwalan', () => {
    it('asks the server for a preview with the chosen start date', async () => {
        const user = userEvent.setup();
        show();
        render(<Penjadwalan />);

        expect(screen.getByText('Gelombang 1', { selector: 'dt' })).toBeInTheDocument();
        const date = screen.getByLabelText('Mulai tanggal');
        await user.clear(date);
        await user.type(date, '2027-06-05');
        await user.click(screen.getByRole('button', { name: 'Lihat pratinjau' }));

        expect(router.get).toHaveBeenCalledTimes(1);
        const [url, query] = router.get.mock.calls[0] as unknown as [string, Record<string, string>];
        expect(url).toBe('/admin/tes/penjadwalan');
        expect(query).toEqual({ mulai: '2027-06-05', lihat: '1' });
    });

    it('refuses an empty start date before asking the server', async () => {
        const user = userEvent.setup();
        show();
        render(<Penjadwalan />);

        await user.clear(screen.getByLabelText('Mulai tanggal'));
        await user.click(screen.getByRole('button', { name: 'Lihat pratinjau' }));

        expect(screen.getByText('Tanggal mulai belum sesuai.')).toBeInTheDocument();
        expect(router.get).not.toHaveBeenCalled();
    });

    it('shows the preview per session and who stays without a seat', () => {
        show(preview());
        render(<Penjadwalan />);

        expect(screen.getByText('3 pendaftar akan mendapat jadwal')).toBeInTheDocument();
        expect(screen.getByText('1 pendaftar belum kebagian kursi')).toBeInTheDocument();
        const table = screen.getByRole('table', { name: 'Pembagian kursi per sesi' });
        const rows = within(table).getAllByRole('row');
        expect(rows).toHaveLength(3);
        expect(within(rows[1]!).getByText('PMB-0001 – PMB-0002')).toBeInTheDocument();
        expect(within(rows[2]!).getByText('PMB-0003')).toBeInTheDocument();
        expect(screen.getByText('Nomor yang belum kebagian (1)')).toBeInTheDocument();
        expect(screen.getByText('PMB-0004')).toBeInTheDocument();
    });

    it('runs the allocation with the previewed options after confirmation', async () => {
        const user = userEvent.setup();
        show(preview());
        render(<Penjadwalan />);

        await user.click(screen.getByRole('button', { name: 'Jadwalkan Sekarang' }));
        const dialog = await screen.findByRole('alertdialog', { name: 'Jadwalkan 3 pendaftar sekarang?' });
        expect(router.post).not.toHaveBeenCalled();
        await user.click(within(dialog).getByRole('button', { name: 'Jadwalkan Sekarang' }));

        await waitFor(() => expect(router.post).toHaveBeenCalledTimes(1));
        expect(router.post.mock.calls[0]?.slice(0, 2)).toEqual([
            '/admin/tes/penjadwalan',
            { gelombang: '7', mulai: '2027-06-01' },
        ]);
    });

    it('explains an empty preview and offers no run', () => {
        show(preview({ placed: 0, unplaced: 0, eligible: 0, sessions: [], unplacedNumbers: [] }));
        const { unmount } = render(<Penjadwalan />);
        expect(screen.getByText('Tidak ada pendaftar yang perlu dijadwalkan dengan pilihan ini.')).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: 'Jadwalkan Sekarang' })).not.toBeInTheDocument();
        unmount();

        show(preview({ placed: 0, unplaced: 4, eligible: 4, sessions: [], unplacedNumbers: [] }));
        render(<Penjadwalan />);
        expect(screen.getByText('Belum ada kursi yang bisa dibagikan.')).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: 'Jadwalkan Sekarang' })).not.toBeInTheDocument();
    });
});
