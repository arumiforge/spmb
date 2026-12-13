import { act, render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ComponentProps } from 'react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import KehadiranSesi from './KehadiranSesi';
import { rosterRow, scanHere, sessionCard } from './kehadiran/test-fixtures';
import type { KehadiranSesiProps, ScanResult } from './kehadiran/types';

vi.mock('@inertiajs/react', async () => ({
    ...(await import('@/components/spmb/test-inertia')),
    Link: (props: ComponentProps<'a'>) => <a {...props} />,
}));

const camera = vi.hoisted(() => ({ onDecode: null as null | ((result: { data: string }) => void) }));

vi.mock('qr-scanner', () => ({
    default: class {
        static hasCamera = async () => true;
        constructor(_video: HTMLVideoElement, onDecode: (result: { data: string }) => void) {
            camera.onDecode = onDecode;
        }
        start = async () => {};
        stop = () => {};
        destroy = () => {};
    },
}));

const links = {
    scan: '/admin/tes/kehadiran/sesi/7/pindai',
    record: '/admin/tes/kehadiran/sesi/7/catat',
    remaining: '/admin/tes/kehadiran/sesi/7/sisa',
    move: '/admin/tes/kehadiran/sesi/7/pindahkan',
    sheet: '/admin/tes/sesi/7/daftar-hadir',
    back: '/admin/tes/kehadiran',
};

const roster = [
    rosterRow(1, 'Budi Santoso'),
    rosterRow(2, 'Citra Lestari', { status: 'present', attendedAt: '07.42' }),
    rosterRow(3, 'Dewi Anggraini', { status: 'finished', attendedAt: '07.45' }),
];

const show = (props: Partial<KehadiranSesiProps> = {}) =>
    setPage({
        props: {
            session: { ...sessionCard(), endsAt: '09.30', full: false },
            counts: { seated: 3, present: 1, absent: 0, finished: 1, pending: 1 },
            roster,
            scan: null,
            links,
            ...props,
        },
    });

/** The last router.post call, with its options' onFinish run (the visit ended). */
const lastPost = () => {
    const call = router.post.mock.calls.at(-1)!;
    act(() => call[2]?.onFinish?.());

    return [call[0], call[1]];
};

beforeEach(() => {
    router.post.mockReset();
    camera.onDecode = null;
    Object.defineProperty(navigator, 'mediaDevices', { configurable: true, value: { getUserMedia: vi.fn() } });
});
afterEach(() => {
    resetPage();
    Object.defineProperty(navigator, 'mediaDevices', { configurable: true, value: undefined });
});

describe('Tes/KehadiranSesi', () => {
    it('shows the counts, the roster and the attendance sheet link', () => {
        show();
        render(<KehadiranSesi />);

        const tiles = screen.getByText('TesKehadiran.countSeated').closest('dl')!;
        expect(within(tiles).getByText('3')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: /TesKehadiran.printSheet/ })).toHaveAttribute('href', links.sheet);

        const list = screen.getByRole('list', { name: 'TesKehadiran.rosterTitle' });
        expect(within(list).getAllByRole('listitem')).toHaveLength(3);
        expect(within(list).getAllByText('TesKehadiran.presentAt')).toHaveLength(2);
    });

    it('looks up a typed number and keeps the field ready for the next one', async () => {
        const user = userEvent.setup();
        show();
        render(<KehadiranSesi />);

        const field = screen.getByLabelText('TesKehadiran.codeLabel');
        await user.type(field, 'PMB-2027-0001{Enter}');

        expect(router.post).toHaveBeenCalledWith(
            links.scan,
            { kode: 'PMB-2027-0001' },
            expect.objectContaining({ preserveState: true }),
        );
        lastPost();
        expect(field).toHaveValue('');
    });

    it('asks for a number before looking up', async () => {
        const user = userEvent.setup();
        show();
        render(<KehadiranSesi />);

        await user.click(screen.getByRole('button', { name: /TesKehadiran.codeButton/ }));

        expect(router.post).not.toHaveBeenCalled();
        expect(screen.getByText('TesKehadiran.codeRequired')).toBeInTheDocument();
    });

    it('sends a code read by the camera', async () => {
        const user = userEvent.setup();
        show();
        render(<KehadiranSesi />);

        await user.click(await screen.findByRole('button', { name: /TesKehadiran.cameraStart/ }));
        await screen.findByRole('button', { name: /TesKehadiran.cameraStop/ });
        act(() => camera.onDecode?.({ data: 'https://sekolah.test/kartu/abcdefghijklmnopqrstuvwxyz' }));

        expect(router.post).toHaveBeenCalledWith(
            links.scan,
            { kode: 'https://sekolah.test/kartu/abcdefghijklmnopqrstuvwxyz' },
            expect.anything(),
        );
    });

    it('shows a scanned participant and records "Hadir" with one tap', async () => {
        const user = userEvent.setup();
        show({ scan: scanHere() });
        render(<KehadiranSesi />);

        const card = screen.getByRole('region', { name: 'Budi Santoso' });
        expect(within(card).getByText('PMB-2027-0001 · Kelas Reguler · TesKehadiran.seat')).toBeInTheDocument();
        await user.click(within(card).getByRole('button', { name: /TesKehadiran.recordPresent/ }));

        expect(router.post).toHaveBeenCalledWith(
            links.record,
            { registration_id: 1, status: 'present', pindai: 1 },
            expect.anything(),
        );
        // The roster marks the scanned row.
        expect(
            screen.getByRole('list', { name: 'TesKehadiran.rosterTitle' }).querySelector('[data-registration="1"]'),
        ).toHaveClass('ring-2');
    });

    it('shows the card photo for the face check when there is one', () => {
        show({ scan: scanHere({ photo: '/admin/tes/kehadiran/foto/1' }) });
        render(<KehadiranSesi />);
        expect(screen.getByRole('img', { name: 'TesKehadiran.photoAlt' })).toHaveAttribute(
            'src',
            '/admin/tes/kehadiran/foto/1',
        );
    });

    it('shows that a participant is already present, and closes the card', async () => {
        const user = userEvent.setup();
        show({ scan: scanHere({ status: 'present', attendedAt: '07.42' }) });
        render(<KehadiranSesi />);

        const card = screen.getByRole('region', { name: 'Budi Santoso' });
        expect(within(card).getByText('TesKehadiran.scanAlready')).toBeInTheDocument();
        expect(within(card).queryByRole('button', { name: /TesKehadiran.recordPresent/ })).not.toBeInTheDocument();

        await user.click(within(card).getByRole('button', { name: 'TesKehadiran.close' }));
        expect(screen.queryByRole('region', { name: 'Budi Santoso' })).not.toBeInTheDocument();
    });

    it('warns about another session and moves the participant here after confirming', async () => {
        const user = userEvent.setup();
        const elsewhere: ScanResult = {
            ...scanHere({ id: 9, name: 'Eko Prasetyo', seat: null, status: null }),
            state: 'elsewhere',
            message: 'Eko Prasetyo dijadwalkan di sesi lain.',
            other: { label: 'Jadwalnya: Sabtu · Ruang 2', url: '/admin/tes/kehadiran/sesi/8?peserta=9' },
        };
        show({ scan: elsewhere, session: { ...sessionCard(), endsAt: '09.30', full: true } });
        render(<KehadiranSesi />);

        const card = screen.getByRole('region', { name: 'Eko Prasetyo' });
        expect(within(card).getByText(/dijadwalkan di sesi lain/)).toBeInTheDocument();
        expect(within(card).getByRole('link', { name: 'TesKehadiran.openOther' })).toHaveAttribute(
            'href',
            '/admin/tes/kehadiran/sesi/8?peserta=9',
        );

        await user.click(within(card).getByRole('button', { name: /TesKehadiran.moveHere/ }));
        const dialog = await screen.findByRole('alertdialog');
        expect(within(dialog).getByText('TesKehadiran.moveConfirmFull')).toBeInTheDocument();
        await user.click(within(dialog).getByRole('button', { name: 'TesKehadiran.moveHere' }));

        await waitFor(() =>
            expect(router.post).toHaveBeenCalledWith(
                links.move,
                { registration_id: 9, lebih_kuota: 1 },
                expect.anything(),
            ),
        );
    });

    it('filters the roster by name, number and status', async () => {
        const user = userEvent.setup();
        show();
        render(<KehadiranSesi />);

        const list = () => screen.queryByRole('list', { name: 'TesKehadiran.rosterTitle' });
        await user.type(screen.getByRole('searchbox', { name: 'TesKehadiran.search' }), 'citra');
        expect(within(list()!).getAllByRole('listitem')).toHaveLength(1);
        expect(within(list()!).getByText('Citra Lestari')).toBeInTheDocument();

        await user.clear(screen.getByRole('searchbox', { name: 'TesKehadiran.search' }));
        await user.type(screen.getByRole('searchbox', { name: 'TesKehadiran.search' }), '0003');
        expect(within(list()!).getByText('Dewi Anggraini')).toBeInTheDocument();

        await user.clear(screen.getByRole('searchbox', { name: 'TesKehadiran.search' }));
        await user.click(screen.getByRole('button', { name: /TesKehadiran.countPending/ }));
        expect(within(list()!).getAllByRole('listitem')).toHaveLength(1);
        expect(within(list()!).getByText('Budi Santoso')).toBeInTheDocument();

        await user.click(screen.getByRole('button', { name: /TesKehadiran.countAbsent/ }));
        expect(list()).not.toBeInTheDocument();
        expect(screen.getByText('TesKehadiran.noMatch')).toBeInTheDocument();
    });

    it('records a status per row and undoes one', async () => {
        const user = userEvent.setup();
        show();
        render(<KehadiranSesi />);

        const budi = screen.getByText('Budi Santoso').closest('li')!;
        const buttons = within(budi).getAllByRole('button', { name: 'TesKehadiran.actionFor' });
        // Hadir, Tidak hadir, Selesai; no "Batalkan" while the participant is still waiting.
        expect(buttons).toHaveLength(3);
        await user.click(buttons[1]!);
        expect(router.post).toHaveBeenLastCalledWith(
            links.record,
            { registration_id: 1, status: 'absent' },
            expect.anything(),
        );
        lastPost();

        const citra = screen.getByText('Citra Lestari').closest('li')!;
        const citraButtons = within(citra).getAllByRole('button', { name: 'TesKehadiran.actionFor' });
        expect(citraButtons).toHaveLength(4);
        expect(citraButtons.find((button) => button.getAttribute('aria-pressed') === 'true')).toBeDisabled();
        await user.click(within(citra).getByText('TesKehadiran.undo'));
        expect(router.post).toHaveBeenLastCalledWith(
            links.record,
            { registration_id: 2, status: 'pending' },
            expect.anything(),
        );
    });

    it('marks the rest absent only after the session, after confirming', async () => {
        const user = userEvent.setup();
        show();
        const { unmount } = render(<KehadiranSesi />);

        expect(screen.getByRole('button', { name: /TesKehadiran.allAbsent/ })).toBeDisabled();
        expect(screen.getByText('TesKehadiran.allAbsentWait')).toBeInTheDocument();
        unmount();

        show({ session: { ...sessionCard({ state: 'ended' }), endsAt: '09.30', full: false } });
        render(<KehadiranSesi />);
        await user.click(screen.getByRole('button', { name: /TesKehadiran.allAbsent/ }));
        const dialog = await screen.findByRole('alertdialog');
        expect(within(dialog).getByText('TesKehadiran.allAbsentConfirm')).toBeInTheDocument();
        await user.click(within(dialog).getByRole('button', { name: 'TesKehadiran.allAbsent' }));

        await waitFor(() => expect(router.post).toHaveBeenCalledWith(links.remaining, {}, expect.anything()));
    });

    it('says when the session has no participants yet', () => {
        show({ roster: [], counts: { seated: 0, present: 0, absent: 0, finished: 0, pending: 0 } });
        render(<KehadiranSesi />);

        expect(screen.getByText('TesKehadiran.noParticipants')).toBeInTheDocument();
        expect(screen.queryByRole('searchbox')).not.toBeInTheDocument();
    });
});
