import { router } from '@inertiajs/react';
import { screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { renderPage, sharedProps } from '@/test/inertia';

import { sessionCard } from './kehadiran/test-fixtures';
import type { KehadiranProps } from './kehadiran/types';
import Kehadiran from './Kehadiran';

const UI = 'TesKehadiran.ui';

const props = (overrides: Partial<KehadiranProps> = {}): KehadiranProps => ({
    title: 'Kehadiran Tes',
    description: 'Pilih sesi, lalu catat peserta yang datang.',
    breadcrumbs: [{ label: 'Tes' }, { label: 'Kehadiran Tes' }],
    today: 'Rabu, 10 Maret 2027',
    sessions: { today: [sessionCard()], upcoming: [], past: [] },
    actions: { find: '/admin/tes/kehadiran/cari' },
    links: { morePast: null },
    ...overrides,
});

const show = (overrides: Partial<KehadiranProps> = {}, extra = {}) =>
    renderPage('Tes/Kehadiran', Kehadiran, { ...sharedProps(), ...props(overrides), ...extra });

afterEach(() => vi.restoreAllMocks());

describe('Tes/Kehadiran', () => {
    it('shows the sessions of today with their state and a link to open them', async () => {
        await show();

        expect(screen.getByRole('link', { name: /openSession: Sesi 1/ })).toHaveAttribute(
            'href',
            '/admin/tes/kehadiran/sesi/7',
        );
        expect(screen.getByText(`${UI}.state.now`)).toBeInTheDocument();
    });

    it('groups other days and offers more past sessions', async () => {
        const user = userEvent.setup();
        await show({
            sessions: {
                today: [],
                upcoming: [sessionCard({ id: 8, date: '2027-03-11', day: 'Kamis, 11 Maret 2027', state: 'later' })],
                past: [
                    sessionCard({ id: 5, date: '2027-03-09', day: 'Selasa, 9 Maret 2027', state: 'ended' }),
                    sessionCard({ id: 4, date: '2027-03-09', day: 'Selasa, 9 Maret 2027', state: 'ended' }),
                ],
            },
            links: { morePast: '/admin/tes/kehadiran?lewat=48' },
        });

        expect(screen.getByText(`${UI}.noToday`)).toBeInTheDocument();
        expect(screen.getByRole('region', { name: 'Kamis, 11 Maret 2027' })).toBeInTheDocument();
        await user.click(screen.getByRole('tab', { name: `${UI}.past` }));
        const day = screen.getByRole('region', { name: 'Selasa, 9 Maret 2027' });
        expect(within(day).getAllByRole('link')).toHaveLength(2);
        expect(screen.getByRole('link', { name: `${UI}.morePast` })).toHaveAttribute(
            'href',
            '/admin/tes/kehadiran?lewat=48',
        );
    });

    it('says so when there are no sessions at all', async () => {
        await show({ sessions: { today: [], upcoming: [], past: [] } });

        expect(screen.getByText(`${UI}.noSessions`)).toBeInTheDocument();
    });

    it('posts the search, so it never sits in a URL', async () => {
        const user = userEvent.setup();
        const post = vi.spyOn(router, 'post').mockImplementation(() => {});
        await show();
        await user.type(screen.getByLabelText(`${UI}.findLabel`), 'budi{Enter}');

        expect(post).toHaveBeenCalledWith('/admin/tes/kehadiran/cari', { q: 'budi' }, expect.anything());
    });

    it('shows a refusal at the field', async () => {
        await show({}, { errors: { q: 'Tidak ada peserta tes yang cocok.' } });

        expect(screen.getByLabelText(`${UI}.findLabel`)).toHaveAccessibleDescription(
            'Tidak ada peserta tes yang cocok.',
        );
    });
});
