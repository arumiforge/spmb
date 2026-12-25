import { router } from '@inertiajs/react';
import { act, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi, type MockInstance } from 'vitest';

import '@/components/spmb/test-dom';
import { renderPage, sharedProps } from '@/test/inertia';

import { sessionCard, sessionProps, shownHere } from './kehadiran/test-fixtures';
import type { KehadiranSesiProps } from './kehadiran/types';
import KehadiranSesi from './KehadiranSesi';

const UI = 'TesKehadiran.ui';
const { actions } = sessionProps();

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

const show = (overrides: Partial<KehadiranSesiProps> = {}, extra = {}) =>
    renderPage('Tes/KehadiranSesi', KehadiranSesi, { ...sharedProps(), ...sessionProps(overrides), ...extra });

let post: MockInstance<typeof router.post>;

/** Ends the last visit, refused or not. */
const finish = (refused = false) =>
    act(() => {
        const options = post.mock.calls.at(-1)?.[2];
        if (refused) options?.onError?.({});
        options?.onFinish?.({} as never);
    });

beforeEach(() => {
    post = vi.spyOn(router, 'post').mockImplementation(() => {});
    camera.onDecode = null;
    Object.defineProperty(navigator, 'mediaDevices', { configurable: true, value: { getUserMedia: vi.fn() } });
});
afterEach(() => {
    vi.restoreAllMocks();
    Object.defineProperty(navigator, 'mediaDevices', { configurable: true, value: undefined });
});

describe('Tes/KehadiranSesi', () => {
    it('shows the counts and the roster, and the attendance sheet only when it exists', async () => {
        const { unmount } = await show();
        const tiles = screen.getByText(`${UI}.countSeated`).closest('dl')!;
        expect(within(tiles).getByText('3')).toBeInTheDocument();
        const list = screen.getByRole('list', { name: `${UI}.rosterTitle` });
        expect(within(list).getAllByRole('listitem')).toHaveLength(3);
        expect(screen.queryByRole('link', { name: `${UI}.printSheet` })).not.toBeInTheDocument();
        unmount();

        await show({ actions: { ...actions, sheet: '/admin/tes/sesi/7/daftar-hadir' } });
        expect(screen.getByRole('link', { name: `${UI}.printSheet` })).toHaveAttribute('target', '_blank');
    });

    it('looks up a typed number with Enter and clears the field for the next one', async () => {
        const user = userEvent.setup();
        await show();
        const field = screen.getByLabelText(`${UI}.codeLabel`);
        await user.type(field, 'PMB-2027-0001{Enter}');

        expect(post).toHaveBeenCalledWith(
            actions.scan,
            { kode: 'PMB-2027-0001' },
            expect.objectContaining({ preserveState: true }),
        );
        finish();
        expect(field).toHaveValue('');
    });

    it('keeps a refused number for correction and shows why', async () => {
        const user = userEvent.setup();
        await show({}, { errors: { kode: 'Kartu ini tidak berlaku.' } });
        const field = screen.getByLabelText(`${UI}.codeLabel`);
        await user.type(field, '0009{Enter}');
        finish(true);

        expect(field).toHaveValue('0009');
        expect(field).toHaveAccessibleDescription('Kartu ini tidak berlaku.');
    });

    it('asks for a number before looking up', async () => {
        const user = userEvent.setup();
        await show();
        await user.click(screen.getByRole('button', { name: `${UI}.codeButton` }));

        expect(post).not.toHaveBeenCalled();
        expect(screen.getByText(`${UI}.codeRequired`)).toBeInTheDocument();
    });

    it('sends a code read by the camera', async () => {
        const user = userEvent.setup();
        await show();
        await user.click(await screen.findByRole('button', { name: `${UI}.cameraStart` }));
        await screen.findByRole('button', { name: `${UI}.cameraStop` });
        act(() => camera.onDecode?.({ data: 'https://sekolah.test/kartu/abcdefghijklmnopqrstuvwxyz' }));

        expect(post).toHaveBeenCalledWith(
            actions.scan,
            { kode: 'https://sekolah.test/kartu/abcdefghijklmnopqrstuvwxyz' },
            expect.anything(),
        );
    });

    it('records the person shown with one tap', async () => {
        const user = userEvent.setup();
        await show({ shown: shownHere({ photo: '/foto/1' }) });
        const card = screen.getByRole('region', { name: 'Budi Contoh' });
        expect(within(card).getByRole('img')).toHaveAttribute('src', '/foto/1');
        await user.click(within(card).getByRole('button', { name: `${UI}.recordPresent` }));

        expect(post).toHaveBeenCalledWith(
            actions.record,
            { registration: 1, status: 'present', panel: true },
            expect.anything(),
        );
    });

    it('says who is recorded, without the button, and can be closed', async () => {
        const user = userEvent.setup();
        await show({ shown: shownHere({ status: 'present', attendedAt: '08:05' }) });
        const card = screen.getByRole('region', { name: 'Budi Contoh' });
        expect(card).toHaveTextContent(`${UI}.nowPresent`);
        expect(within(card).queryByRole('button', { name: `${UI}.recordPresent` })).not.toBeInTheDocument();
        await user.click(within(card).getByRole('button', { name: `${UI}.close` }));

        expect(screen.queryByRole('region', { name: 'Budi Contoh' })).not.toBeInTheDocument();
    });

    it('moves someone from another session after a confirmation', async () => {
        const user = userEvent.setup();
        await show({
            shown: shownHere({
                state: 'elsewhere',
                status: null,
                seat: null,
                message: 'Budi Contoh dijadwalkan di sesi lain.',
                other: { label: 'Jadwalnya: besok', url: '/admin/tes/kehadiran/sesi/8?peserta=1' },
            }),
        });
        expect(screen.queryByRole('checkbox')).not.toBeInTheDocument();
        await user.click(screen.getByRole('button', { name: `${UI}.moveHere` }));
        expect(post).not.toHaveBeenCalled();
        await user.click(
            within(await screen.findByRole('alertdialog')).getByRole('button', { name: `${UI}.moveHere` }),
        );

        await waitFor(() =>
            expect(post).toHaveBeenCalledWith(actions.move, { registration: 1, allow_full: false }, expect.anything()),
        );
    });

    it('asks for an explicit tick when the session is full', async () => {
        const user = userEvent.setup();
        await show({
            session: { ...sessionCard(), full: true },
            abilities: { manage: true },
            shown: shownHere({ state: 'unscheduled', status: null, seat: null, message: 'Belum punya jadwal.' }),
        });
        const button = screen.getByRole('button', { name: `${UI}.assignHere` });
        expect(button).toBeDisabled();
        await user.click(screen.getByRole('checkbox', { name: `${UI}.allowFull` }));
        await user.click(button);
        await user.click(
            within(await screen.findByRole('alertdialog')).getByRole('button', { name: `${UI}.assignHere` }),
        );

        await waitFor(() =>
            expect(post).toHaveBeenCalledWith(actions.move, { registration: 1, allow_full: true }, expect.anything()),
        );
    });

    it('says up front why someone cannot be seated here', async () => {
        await show({
            session: { ...sessionCard(), full: true },
            shown: shownHere({
                state: 'unscheduled',
                status: null,
                seat: null,
                message: 'Belum punya jadwal.',
                obstacle: 'Sesi ini sudah penuh. Minta Admin Sekolah memasukkan peserta ini.',
            }),
        });

        expect(screen.getByText(/Minta Admin Sekolah/)).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: `${UI}.assignHere` })).not.toBeInTheDocument();
        expect(screen.queryByRole('checkbox')).not.toBeInTheDocument();
    });

    it('records and undoes from the roster', async () => {
        const user = userEvent.setup();
        await show();
        const row = document.querySelector<HTMLElement>('li[data-registration="2"]')!;
        const [present, absent] = within(row)
            .getAllByRole('button', { name: `${UI}.actionFor` })
            .slice(1);
        expect(present).toHaveAttribute('aria-pressed', 'true');
        await user.click(absent!);
        expect(post).toHaveBeenLastCalledWith(actions.record, { registration: 2, status: 'absent' }, expect.anything());
        finish();
        await user.click(within(row).getByText(`${UI}.undo`));
        expect(post).toHaveBeenLastCalledWith(
            actions.record,
            { registration: 2, status: 'pending' },
            expect.anything(),
        );
    });

    it('narrows the roster by name and status', async () => {
        const user = userEvent.setup();
        await show();
        await user.type(screen.getByRole('searchbox'), 'citra');
        expect(document.querySelectorAll('li[data-registration]')).toHaveLength(1);
        await user.click(screen.getByRole('button', { name: new RegExp(`${UI}.countAbsent`) }));
        expect(screen.getByText(`${UI}.noMatch`)).toBeInTheDocument();
    });

    it('marks the rest absent only after the session ended, with a confirmation', async () => {
        const user = userEvent.setup();
        const { unmount } = await show();
        expect(screen.getByRole('button', { name: `${UI}.allAbsent` })).toBeDisabled();
        expect(screen.getByText(`${UI}.allAbsentWait`)).toBeInTheDocument();
        unmount();

        await show({ session: { ...sessionCard({ state: 'ended' }), full: false } });
        await user.click(screen.getByRole('button', { name: `${UI}.allAbsent` }));
        await user.click(
            within(await screen.findByRole('alertdialog')).getByRole('button', { name: `${UI}.allAbsent` }),
        );
        await waitFor(() => expect(post).toHaveBeenCalledWith(actions.remaining, {}, expect.anything()));
    });
});
