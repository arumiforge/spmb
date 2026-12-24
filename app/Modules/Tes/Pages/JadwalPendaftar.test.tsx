import { router } from '@inertiajs/react';
import { screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { renderPage, sharedProps } from '@/test/inertia';

import { matching, type Seat, type SessionChoice } from './jadwal-pendaftar/types';
import JadwalPendaftar, { type JadwalPendaftarProps } from './JadwalPendaftar';

const UI = 'TesJadwalPendaftar.ui';

function choice(id: number, overrides: Partial<SessionChoice> = {}): SessionChoice {
    return {
        id,
        date: 'Kamis, 11 Maret 2027',
        time: '08:00–10:00',
        label: `Sesi ${id}`,
        room: 'Ruang 1',
        location: null,
        past: false,
        quota: 10,
        free: 4,
        full: false,
        ...overrides,
    };
}

const seat: Seat = {
    date: 'Rabu, 10 Maret 2027',
    time: '13:00–15:00',
    label: 'Sesi Siang',
    room: 'Aula',
    location: 'Lantai 2',
    past: false,
    seatNumber: 7,
    status: 'pending',
    statusLabel: 'Belum tes',
    movable: true,
};

const full = choice(2, { room: 'Lab Komputer', free: 0, full: true });
const links = { registration: null, participants: null, changes: null, sessions: null };
const none = { assign: null, move: null, remove: null };

function props(overrides: Partial<JadwalPendaftarProps> = {}): JadwalPendaftarProps {
    return {
        title: 'Jadwal Tes',
        description: 'Jadwal tes satu pendaftar.',
        breadcrumbs: [{ label: 'Tes Penempatan' }, { label: 'Jadwal Tes' }],
        applicant: {
            name: 'Budi Contoh',
            number: 'TEST-1-0001',
            className: 'Reguler',
            waveName: 'Gelombang 1',
            cancelled: false,
        },
        seat: null,
        canManage: false,
        choices: [choice(1), full],
        reason: { min: 5, max: 255 },
        history: [],
        actions: { ...none, assign: '/admin/pendaftar/5/tes/beri' },
        links,
        ...overrides,
    };
}

const placed: Partial<JadwalPendaftarProps> = {
    seat,
    actions: { assign: null, move: '/admin/pendaftar/5/tes/pindah', remove: '/admin/pendaftar/5/tes/keluarkan' },
};

async function show(overrides: Partial<JadwalPendaftarProps> = {}): Promise<void> {
    await renderPage(
        'Tes/JadwalPendaftar',
        JadwalPendaftar,
        { ...sharedProps({}), ...props(overrides) },
        '/admin/pendaftar/5/tes',
    );
}

async function openDialog(user: ReturnType<typeof userEvent.setup>, action: string): Promise<HTMLElement> {
    await user.click(screen.getByRole('button', { name: `${UI}.actions.${action}` }));

    return screen.findByRole('dialog');
}

describe('Tes/JadwalPendaftar', () => {
    afterEach(() => {
        vi.restoreAllMocks();
    });

    it('gives a first seat from the searchable list', async () => {
        const visit = vi.spyOn(router, 'visit').mockImplementation(() => undefined);
        const user = userEvent.setup();
        await show();

        expect(screen.getByText('TEST-1-0001')).toBeInTheDocument();
        expect(screen.getByText(`${UI}.seat.emptyTitle`)).toBeInTheDocument();
        expect(screen.getByText(`${UI}.history.emptyTitle`)).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: `${UI}.actions.move` })).not.toBeInTheDocument();

        const dialog = await openDialog(user, 'assign');
        const search = within(dialog).getByRole('searchbox', { name: `${UI}.picker.search` });
        await user.type(search, 'ruang 1');
        expect(within(dialog).getAllByRole('radio')).toHaveLength(1);
        await user.click(within(dialog).getByRole('radio'));
        await user.clear(search);
        await user.type(search, 'tidak ada');
        // The chosen session stays in the list.
        expect(within(dialog).getByRole('radio')).toBeChecked();
        await user.click(within(dialog).getByRole('button', { name: `${UI}.actions.assignSubmit` }));

        await waitFor(() => expect(visit).toHaveBeenCalled());
        const [url, options] = visit.mock.calls[0] ?? [];
        expect(url).toBe('/admin/pendaftar/5/tes/beri');
        expect(options).toMatchObject({ method: 'post', data: { session: 1, allow_full: false, reason: '' } });
    });

    it('closes full sessions to staff who do not manage the schedule', async () => {
        const user = userEvent.setup();
        await show();
        const dialog = await openDialog(user, 'assign');

        expect(within(dialog).getByRole('radio', { name: /Lab Komputer/ })).toBeDisabled();
        expect(within(dialog).getByRole('radio', { name: /Sesi 1/ })).toBeEnabled();
        expect(within(dialog).queryByRole('checkbox')).not.toBeInTheDocument();
    });

    it('shows the tick for a full session only to staff who manage the schedule', async () => {
        const visit = vi.spyOn(router, 'visit').mockImplementation(() => undefined);
        const user = userEvent.setup();
        await show({ ...placed, canManage: true });
        const dialog = await openDialog(user, 'move');

        expect(within(dialog).queryByRole('checkbox')).not.toBeInTheDocument();
        await user.click(within(dialog).getByRole('radio', { name: /Lab Komputer/ }));
        await user.click(within(dialog).getByRole('checkbox', { name: `${UI}.allowFull` }));
        // Another session takes the tick away again.
        await user.click(within(dialog).getByRole('radio', { name: /Sesi 1/ }));
        expect(within(dialog).queryByRole('checkbox')).not.toBeInTheDocument();
        await user.click(within(dialog).getByRole('radio', { name: /Lab Komputer/ }));
        expect(within(dialog).getByRole('checkbox')).not.toBeChecked();
        await user.click(within(dialog).getByRole('checkbox'));
        await user.type(within(dialog).getByLabelText(`${UI}.reason.label`), 'Sakit');
        await user.click(within(dialog).getByRole('button', { name: `${UI}.actions.moveSubmit` }));

        await waitFor(() => expect(visit).toHaveBeenCalled());
        const [url, options] = visit.mock.calls[0] ?? [];
        expect(url).toBe('/admin/pendaftar/5/tes/pindah');
        expect(options).toMatchObject({ method: 'post', data: { session: 2, allow_full: true, reason: 'Sakit' } });
    });

    it('shows the refusal at the session field and at the reason', async () => {
        vi.spyOn(router, 'visit').mockImplementation((_url, options) => {
            options?.onError?.({ session: 'Sesi ini sudah penuh.', reason: 'Tulis alasannya.' });
        });
        const user = userEvent.setup();
        await show(placed);
        const dialog = await openDialog(user, 'move');
        await user.click(within(dialog).getByRole('button', { name: `${UI}.actions.moveSubmit` }));

        await waitFor(() => expect(within(dialog).getAllByRole('alert')).toHaveLength(2));
        expect(within(dialog).getByRole('radiogroup')).toHaveAccessibleDescription('Sesi ini sudah penuh.');
        expect(within(dialog).getByLabelText(`${UI}.reason.label`)).toHaveAccessibleDescription(/Tulis alasannya\./);
    });

    it('asks for a reason, not for a session, to take the applicant out', async () => {
        const visit = vi.spyOn(router, 'visit').mockImplementation(() => undefined);
        const user = userEvent.setup();
        await show(placed);
        expect(screen.getByText('Rabu, 10 Maret 2027')).toBeInTheDocument();
        expect(screen.getByText('Lantai 2')).toBeInTheDocument();

        const dialog = await openDialog(user, 'remove');
        expect(within(dialog).queryByRole('radio')).not.toBeInTheDocument();
        await user.type(within(dialog).getByLabelText(`${UI}.reason.label`), 'Pindah sekolah');
        await user.click(within(dialog).getByRole('button', { name: `${UI}.actions.removeSubmit` }));

        await waitFor(() => expect(visit).toHaveBeenCalled());
        const [url, options] = visit.mock.calls[0] ?? [];
        expect(url).toBe('/admin/pendaftar/5/tes/keluarkan');
        expect(options).toMatchObject({ method: 'post', data: { reason: 'Pindah sekolah' } });
    });

    it('explains why a recorded attendance and a cancelled registration cannot change', async () => {
        const recorded = { ...seat, movable: false, status: 'present', statusLabel: 'Hadir' };
        await show({ seat: recorded, actions: none, choices: [] });
        expect(screen.getByText(`${UI}.notes.recorded`)).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: new RegExp(`${UI}.actions`) })).not.toBeInTheDocument();
    });

    it('shows a cancelled registration read-only', async () => {
        await show({ applicant: { ...props().applicant, cancelled: true }, actions: none, choices: [] });
        expect(screen.getByText(`${UI}.notes.cancelled`)).toBeInTheDocument();
        expect(screen.getByText(`${UI}.seat.emptyClosed`)).toBeInTheDocument();
        expect(screen.queryByText(new RegExp(`${UI}.picker.empty`))).not.toBeInTheDocument();
        expect(screen.queryByRole('button', { name: new RegExp(`${UI}.actions`) })).not.toBeInTheDocument();
    });

    it('says what to do when there is no session to choose', async () => {
        await show({ choices: [], canManage: true, links: { ...links, sessions: '/admin/tes/sesi' } });
        expect(screen.getByText(new RegExp(`${UI}.picker.emptyManage`))).toBeInTheDocument();
        expect(screen.getByRole('link', { name: `${UI}.picker.sessions` })).toHaveAttribute('href', '/admin/tes/sesi');
        expect(screen.queryByRole('button', { name: `${UI}.actions.assign` })).not.toBeInTheDocument();
    });

    it('lists the history and links only to pages it got', async () => {
        await show({
            ...placed,
            links: { ...links, changes: '/admin/tes/riwayat?q=TEST-1-0001' },
            history: [
                { id: 2, title: 'Dipindah', at: 'Rabu', by: 'Ibu Petugas', from: 'A', to: 'B', reason: 'Sakit' },
                { id: 1, title: 'Dijadwalkan otomatis', at: 'Selasa', by: null, from: null, to: 'A', reason: null },
            ],
        });
        const [moved, allocated] = [screen.getByTestId('change-2'), screen.getByTestId('change-1')];
        expect(within(moved).getByText(`${UI}.history.from`)).toBeInTheDocument();
        expect(within(moved).getByText(`${UI}.history.reason`)).toBeInTheDocument();
        expect(within(allocated).getByText(`${UI}.history.session`)).toBeInTheDocument();
        expect(within(allocated).queryByText(`${UI}.history.reason`)).not.toBeInTheDocument();
        expect(screen.getByRole('link', { name: `${UI}.links.changes` })).toHaveAttribute(
            'href',
            '/admin/tes/riwayat?q=TEST-1-0001',
        );
        expect(screen.queryByRole('link', { name: `${UI}.links.participants` })).not.toBeInTheDocument();
    });

    it('finds sessions by every typed word', () => {
        const list = [choice(1), choice(2, { date: 'Jumat, 12 Maret 2027' }), choice(3, { room: 'Aula' })];

        expect(matching(list, '', null)).toHaveLength(3);
        expect(matching(list, ' JUMAT ruang ', null).map((item) => item.id)).toEqual([2]);
        expect(matching(list, 'aula', 1).map((item) => item.id)).toEqual([1, 3]);
    });
});
