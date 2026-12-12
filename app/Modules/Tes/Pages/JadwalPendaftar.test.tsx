import { render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import JadwalPendaftar from './JadwalPendaftar';
import type { CurrentSeat, SessionChoice } from './penjadwalan/types';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    TesPenjadwalan: {
        chooseSession: 'Sesi tes',
        chooseSessionNone: 'Pilih sesi',
        sessionOption: '{0} · sisa {1} kursi',
        sessionOptionFull: '{0} · penuh',
        reasonLabel: 'Alasan',
        overQuota: 'Tetap masukkan walau sesi penuh',
        assignButton: 'Simpan Jadwal',
        moveOpen: 'Pindah jadwal',
        moveTitle: 'Pindah ke sesi lain',
        moveButton: 'Pindahkan',
        removeOpen: 'Keluarkan dari jadwal',
        removeTitle: 'Keluarkan {0} dari jadwal tes?',
        removeButton: 'Keluarkan dari Jadwal',
        noChoices: 'Belum ada sesi yang bisa dipilih.',
        noChanges: 'Belum ada perubahan jadwal.',
        err: {
            sessionRequired: 'Pilih sesi tes terlebih dahulu.',
            sessionFullMove: 'Sesi tujuan sudah penuh.',
            reason: 'Tulis alasan perubahan jadwal, minimal {0} huruf.',
            reasonTooLong: 'Paling banyak {0} huruf.',
        },
    },
};

const choices: SessionChoice[] = [
    {
        value: '11',
        label: 'Minggu, 13 Juni 2027 · 07.30–09.30 WIB · Ruang 2',
        sessionLabel: null,
        free: 4,
        quota: 20,
        past: false,
    },
    {
        value: '12',
        label: 'Minggu, 13 Juni 2027 · 10.00–12.00 WIB · Ruang 2',
        sessionLabel: null,
        free: 0,
        quota: 20,
        past: false,
    },
];

const seat: CurrentSeat = {
    label: 'Sabtu, 12 Juni 2027 · 07.30–09.30 WIB · Ruang 1',
    day: 'Sabtu, 12 Juni 2027',
    time: '07.30–09.30 WIB',
    sessionLabel: 'Sesi Pagi',
    room: 'Ruang 1',
    location: null,
    number: 4,
    attendance: 'pending',
    attendedAt: null,
    past: false,
};

function show(overrides: Record<string, unknown> = {}) {
    setPage({
        url: '/admin/pendaftar/5/tes',
        props: {
            t,
            registration: {
                id: 5,
                number: '2711005',
                name: 'Budi Santoso',
                className: 'Reguler',
                waveName: 'Gelombang 1',
                cancelled: false,
            },
            seat: null,
            choices,
            canOverQuota: false,
            minReason: 5,
            maxReason: 255,
            notice: null,
            actions: { assign: '/admin/pendaftar/5/tes/beri', move: null, remove: null },
            removeNote: null,
            history: [],
            links: {
                detail: '/admin/pendaftar/5',
                participants: '/admin/tes/peserta',
                log: '/admin/tes/riwayat-jadwal?q=2711005',
                sessions: null,
            },
            ...overrides,
        },
    });
}

const seated = (overrides: Record<string, unknown> = {}) =>
    show({
        seat,
        actions: { assign: null, move: '/admin/pendaftar/5/tes/pindah', remove: '/admin/pendaftar/5/tes/keluarkan' },
        ...overrides,
    });

beforeEach(() => router.visit.mockReset());
afterEach(() => resetPage());

async function choose(user: ReturnType<typeof userEvent.setup>, scope: HTMLElement, label: RegExp) {
    await user.click(within(scope).getByRole('combobox', { name: /Sesi tes/ }));
    await user.click(await screen.findByRole('option', { name: label }));
}

describe('Tes/JadwalPendaftar', () => {
    it('gives a first seat without a reason', async () => {
        const user = userEvent.setup();
        show();
        render(<JadwalPendaftar />);

        expect(screen.getByText('Belum ada perubahan jadwal.')).toBeInTheDocument();
        await choose(user, document.body, /07\.30.*sisa 4 kursi/);
        await user.click(screen.getByRole('button', { name: 'Simpan Jadwal' }));

        await waitFor(() => expect(router.visit).toHaveBeenCalledTimes(1));
        const [url, options] = router.visit.mock.calls[0] as unknown as [string, Record<string, unknown>];
        expect(url).toBe('/admin/pendaftar/5/tes/beri');
        expect(options.data).toEqual({ session_id: '11', reason: '', over_quota: false });
    });

    it('keeps full sessions closed for staff without tes.atur', async () => {
        const user = userEvent.setup();
        show();
        render(<JadwalPendaftar />);

        await user.click(screen.getByRole('combobox', { name: /Sesi tes/ }));
        expect(await screen.findByRole('option', { name: /penuh/ })).toHaveAttribute('aria-disabled', 'true');
    });

    it('checks the move dialog: session and a reason of five letters', async () => {
        const user = userEvent.setup();
        seated();
        render(<JadwalPendaftar />);

        expect(screen.getByText('Sesi Pagi')).toBeInTheDocument();
        await user.click(screen.getByRole('button', { name: 'Pindah jadwal' }));
        const dialog = await screen.findByRole('dialog', { name: 'Pindah ke sesi lain' });
        expect(within(dialog).getByText(seat.label)).toBeInTheDocument();

        await user.click(within(dialog).getByRole('button', { name: 'Pindahkan' }));
        expect(await within(dialog).findByText('Pilih sesi tes terlebih dahulu.')).toBeInTheDocument();
        expect(within(dialog).getByText('Tulis alasan perubahan jadwal, minimal 5 huruf.')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();

        await choose(user, dialog, /sisa 4 kursi/);
        await user.type(within(dialog).getByRole('textbox', { name: /Alasan/ }), 'Sakit, minta hari lain');
        await user.click(within(dialog).getByRole('button', { name: 'Pindahkan' }));

        await waitFor(() => expect(router.visit).toHaveBeenCalledTimes(1));
        const [url, options] = router.visit.mock.calls[0] as unknown as [string, Record<string, unknown>];
        expect(url).toBe('/admin/pendaftar/5/tes/pindah');
        expect(options.data).toEqual({ session_id: '11', reason: 'Sakit, minta hari lain', over_quota: false });
    });

    it('asks staff with tes.atur to tick the box for a full session', async () => {
        const user = userEvent.setup();
        seated({ canOverQuota: true });
        render(<JadwalPendaftar />);

        await user.click(screen.getByRole('button', { name: 'Pindah jadwal' }));
        const dialog = await screen.findByRole('dialog', { name: 'Pindah ke sesi lain' });
        await choose(user, dialog, /penuh/);
        await user.type(within(dialog).getByRole('textbox', { name: /Alasan/ }), 'Tes susulan');
        await user.click(within(dialog).getByRole('button', { name: 'Pindahkan' }));
        expect(await within(dialog).findByText('Sesi tujuan sudah penuh.')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();

        await user.click(within(dialog).getByRole('checkbox', { name: /Tetap masukkan walau sesi penuh/ }));
        await user.click(within(dialog).getByRole('button', { name: 'Pindahkan' }));
        await waitFor(() => expect(router.visit).toHaveBeenCalledTimes(1));
        const [, options] = router.visit.mock.calls[0] as unknown as [string, Record<string, unknown>];
        expect(options.data).toEqual({ session_id: '12', reason: 'Tes susulan', over_quota: true });
    });

    it('removes a seat with a reason', async () => {
        const user = userEvent.setup();
        seated();
        render(<JadwalPendaftar />);

        await user.click(screen.getByRole('button', { name: 'Keluarkan dari jadwal' }));
        const dialog = await screen.findByRole('dialog', { name: 'Keluarkan Budi Santoso dari jadwal tes?' });
        await user.type(within(dialog).getByRole('textbox', { name: /Alasan/ }), 'abc');
        await user.click(within(dialog).getByRole('button', { name: 'Keluarkan dari Jadwal' }));
        expect(await within(dialog).findByText('Tulis alasan perubahan jadwal, minimal 5 huruf.')).toBeInTheDocument();

        await user.type(within(dialog).getByRole('textbox', { name: /Alasan/ }), 'de mundur');
        await user.click(within(dialog).getByRole('button', { name: 'Keluarkan dari Jadwal' }));
        await waitFor(() => expect(router.visit).toHaveBeenCalledTimes(1));
        expect(router.visit.mock.calls[0]?.[0]).toBe('/admin/pendaftar/5/tes/keluarkan');
    });

    it('shows only the notice for a cancelled registration', () => {
        show({
            registration: {
                id: 5,
                number: '2711005',
                name: 'Budi Santoso',
                className: 'Reguler',
                waveName: 'Gelombang 1',
                cancelled: true,
            },
            choices: [],
            notice: 'Pendaftaran ini dibatalkan.',
            actions: { assign: null, move: null, remove: null },
        });
        render(<JadwalPendaftar />);

        expect(screen.getByText('Pendaftaran ini dibatalkan.')).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: 'Simpan Jadwal' })).not.toBeInTheDocument();
        expect(screen.queryByRole('button', { name: 'Pindah jadwal' })).not.toBeInTheDocument();
    });
});
