import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import type { SessionRow } from './jadwal/types';
import Sesi from './Sesi';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    TesJadwal: {
        sessionsTitle: 'Sesi Tes',
        colWave: 'Gelombang',
        sessionAdd: 'Tambah Sesi',
        sessionAddTitle: 'Tambah Sesi Tes',
        sessionEditTitle: 'Ubah Sesi Tes',
        sessionEmptyTitle: 'Belum ada sesi tes',
        sessionNoUpcomingTitle: 'Tidak ada sesi yang akan datang',
        sessionNoRooms: 'Belum ada ruang tes yang aktif.',
        sessionDate: 'Tanggal tes',
        sessionStart: 'Jam mulai',
        sessionEnd: 'Jam selesai',
        sessionQuota: 'Kuota (kursi)',
        sessionQuotaRoom: 'Kosongkan untuk memakai kapasitas ruang ({0} kursi).',
        sessionPast: 'Sudah lewat',
        sessionOpen: 'Menerima peserta',
        sessionClosed: 'Tidak menerima peserta',
        sessionCloseAction: 'Berhenti menerima peserta',
        sessionConfirmTitle: 'Peserta perlu diberi tahu',
        sessionConfirmButton: 'Ya, Ubah Jadwal Sesi',
        sessionDeleteConfirm: 'Hapus sesi {0}?',
        seatsLeft: '{0}/{1} kursi · sisa {2}',
        seatsFull: '{0}/{1} kursi · penuh',
        filterWaveNone: 'Untuk semua gelombang',
        sessionWaveAny: 'Semua',
        roomOption: '{0} ({1} kursi)',
        roomAdd: 'Tambah Ruang',
        errEndBeforeStart: 'Jam selesai harus setelah jam mulai.',
        errQuota: 'Kuota harus angka 1 sampai {0}.',
        errDate: 'Tanggal belum diisi dengan benar.',
        actionsFor: 'Pilihan untuk {0}',
        save: 'Simpan',
        delete: 'Hapus',
    },
};

const row = (overrides: Partial<SessionRow> = {}): SessionRow => ({
    id: 5,
    date: '2027-06-12',
    day: 'Sabtu, 12 Juni 2027',
    time: '07.30–09.30 WIB',
    startsAt: '07:30',
    endsAt: '09:30',
    label: 'Sesi 1',
    notes: '',
    room: { id: 1, name: 'Ruang Mawar' },
    wave: null,
    quota: 20,
    filled: 20,
    free: 0,
    active: true,
    past: false,
    links: { update: '/admin/tes/sesi/5/ubah', toggle: '/admin/tes/sesi/5/nonaktifkan', delete: null },
    ...overrides,
});

const meta = {
    page: 1,
    perPage: 25,
    total: 1,
    lastPage: 1,
    sort: 'tanggal',
    q: '',
    filters: {},
    sortable: ['tanggal', 'jam'],
    defaultSort: 'tanggal',
    perPageOptions: [10, 25, 50, 100],
    defaultPerPage: 25,
};

function show(overrides: Record<string, unknown> = {}, errors: Record<string, string> = {}) {
    setPage({
        url: '/admin/tes/sesi',
        props: {
            ...sharedProps({ t, errors }),
            sessions: {
                data: [
                    row(),
                    row({
                        id: 6,
                        label: '',
                        past: true,
                        filled: 3,
                        free: 17,
                        active: false,
                        wave: { id: 2, name: 'Gelombang 2' },
                    }),
                ],
                meta,
            },
            hasAny: true,
            options: { dates: [], waves: [], rooms: [] },
            form: {
                rooms: [
                    { id: 1, name: 'Ruang Mawar', capacity: 28, active: true },
                    { id: 2, name: 'Gudang', capacity: 10, active: false },
                ],
                waves: [{ value: '2', label: 'Gelombang 2' }],
                defaults: { test_date: '2027-06-20', starts_at: '07:30', ends_at: '09:30', room_id: '1' },
                duration: 120,
                quotaMax: 999,
            },
            editing: null,
            today: '2027-06-01',
            links: {
                index: '/admin/tes/sesi',
                create: '/admin/tes/sesi/tambah',
                generator: '/admin/tes/sesi/buat-banyak',
                calendar: '/admin/tes/kalender',
                rooms: '/admin/tes/ruang',
            },
            ...overrides,
        },
    });
    render(<Sesi />);
}

afterEach(() => {
    resetPage();
    vi.clearAllMocks();
});

describe('Sesi page', () => {
    it('shows date, time, room, wave and the seats taken and left', () => {
        show();
        const rows = screen.getAllByRole('row');

        expect(within(rows[1]!).getByText('Sabtu, 12 Juni 2027')).toBeInTheDocument();
        expect(within(rows[1]!).getByText('20/20 kursi · penuh')).toBeInTheDocument();
        expect(within(rows[1]!).getByText('Semua')).toBeInTheDocument();
        expect(within(rows[1]!).getByText('Menerima peserta')).toBeInTheDocument();
        expect(within(rows[2]!).getByText('3/20 kursi · sisa 17')).toBeInTheDocument();
        expect(within(rows[2]!).getByText('Sudah lewat')).toBeInTheDocument();
        expect(within(rows[2]!).getByText('Gelombang 2')).toBeInTheDocument();
        expect(within(rows[2]!).getByText('Tidak menerima peserta')).toBeInTheDocument();
    });

    it('shows each session as a card for phones with its menu', async () => {
        show();
        const cards = within(screen.getByRole('list', { name: 'Sesi Tes' })).getAllByRole('listitem');

        expect(cards).toHaveLength(2);
        expect(within(cards[0]!).getByText('Sabtu, 12 Juni 2027')).toBeInTheDocument();
        expect(within(cards[0]!).getByText('07.30–09.30 WIB · Sesi 1 · Ruang Mawar')).toBeInTheDocument();
        expect(within(cards[0]!).getByText('Gelombang: Semua')).toBeInTheDocument();
        expect(within(cards[0]!).getByText('20/20 kursi · penuh')).toBeInTheDocument();
        expect(within(cards[0]!).getByText('Menerima peserta')).toBeInTheDocument();
        expect(within(cards[1]!).getByText('07.30–09.30 WIB · Ruang Mawar')).toBeInTheDocument();
        expect(within(cards[1]!).getByText('Gelombang: Gelombang 2')).toBeInTheDocument();
        expect(within(cards[1]!).getByText('Sudah lewat')).toBeInTheDocument();

        await userEvent.click(within(cards[0]!).getByRole('button', { name: /Pilihan untuk Sesi 1/ }));
        await userEvent.click(screen.getByRole('menuitem', { name: 'Berhenti menerima peserta' }));
        expect(router.post).toHaveBeenCalledWith('/admin/tes/sesi/5/nonaktifkan', {}, { preserveScroll: true });
    });

    it('shows the right empty state', () => {
        show({ sessions: { data: [], meta: { ...meta, total: 0 } }, hasAny: false });
        expect(screen.getByText('Belum ada sesi tes')).toBeInTheDocument();
    });

    it('says when only past sessions exist', () => {
        show({ sessions: { data: [], meta: { ...meta, total: 0 } } });
        expect(screen.getByText('Tidak ada sesi yang akan datang')).toBeInTheDocument();
    });

    it('adds a session with the room capacity as the default quota', async () => {
        show();
        await userEvent.click(screen.getByRole('button', { name: /Tambah Sesi/ }));
        const dialog = screen.getByRole('dialog', { name: 'Tambah Sesi Tes' });

        expect(within(dialog).getByLabelText(/Tanggal tes/)).toHaveValue('2027-06-20');
        expect(within(dialog).getByText('Kosongkan untuk memakai kapasitas ruang (28 kursi).')).toBeInTheDocument();
        expect(within(dialog).getByRole('textbox', { name: /Kuota/ })).toHaveAttribute('placeholder', '28');

        await userEvent.click(within(dialog).getByRole('button', { name: /Simpan/ }));
        expect(router.visit).toHaveBeenCalledWith(
            '/admin/tes/sesi/tambah',
            expect.objectContaining({
                method: 'post',
                data: expect.objectContaining({
                    test_date: '2027-06-20',
                    room_id: '1',
                    quota: '',
                    wave_id: '',
                    confirm: false,
                }),
            }),
        );
    });

    it('checks the times and the quota before sending', async () => {
        show();
        await userEvent.click(screen.getByRole('button', { name: /Tambah Sesi/ }));
        const dialog = screen.getByRole('dialog');

        const end = within(dialog).getByLabelText(/Jam selesai/);
        await userEvent.clear(end);
        await userEvent.type(end, '07:00');
        await userEvent.type(within(dialog).getByRole('textbox', { name: /Kuota/ }), '1000');
        await userEvent.click(within(dialog).getByRole('button', { name: /Simpan/ }));

        expect(await within(dialog).findByText('Jam selesai harus setelah jam mulai.')).toBeInTheDocument();
        expect(within(dialog).getByText('Kuota harus angka 1 sampai 999.')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();
    });

    it('asks before moving a session with participants', async () => {
        show({ editing: row() }, { confirm: 'Sesi ini sudah punya 20 peserta. Yang berubah: tanggal tes.' });
        const dialog = screen.getByRole('dialog', { name: 'Ubah Sesi Tes' });

        expect(within(dialog).getByText(/Sesi ini sudah punya 20 peserta/)).toBeInTheDocument();
        await userEvent.click(within(dialog).getByRole('button', { name: /Ya, Ubah Jadwal Sesi/ }));
        expect(router.visit).toHaveBeenCalledWith(
            '/admin/tes/sesi/5/ubah',
            expect.objectContaining({ data: expect.objectContaining({ confirm: true, test_date: '2027-06-12' }) }),
        );
    });

    it('switches a session off from the row menu and hides delete while seats are used', async () => {
        show();
        const table = screen.getByRole('table');
        await userEvent.click(within(table).getByRole('button', { name: /Pilihan untuk Sesi 1/ }));
        expect(screen.queryByRole('menuitem', { name: 'Hapus' })).not.toBeInTheDocument();
        await userEvent.click(screen.getByRole('menuitem', { name: 'Berhenti menerima peserta' }));
        expect(router.post).toHaveBeenCalledWith('/admin/tes/sesi/5/nonaktifkan', {}, { preserveScroll: true });
    });
});
