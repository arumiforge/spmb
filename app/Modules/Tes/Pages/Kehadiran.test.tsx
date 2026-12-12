import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ComponentProps } from 'react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import Kehadiran from './Kehadiran';
import { sessionCard } from './kehadiran/test-fixtures';
import type { KehadiranProps } from './kehadiran/types';

vi.mock('@inertiajs/react', async () => ({
    ...(await import('@/components/spmb/test-inertia')),
    Link: (props: ComponentProps<'a'>) => <a {...props} />,
}));

const show = (
    sessions: Partial<KehadiranProps['sessions']> = {},
    extra: { errors?: Record<string, string>; flash?: Record<string, unknown> } = {},
) =>
    setPage({
        props: {
            today: { date: '2027-06-12', day: 'Sabtu, 12 Juni 2027' },
            sessions: { today: [], upcoming: [], past: [], ...sessions },
            links: { find: '/admin/tes/kehadiran/cari' },
            errors: extra.errors ?? {},
        },
        flash: extra.flash ?? {},
    });

beforeEach(() => router.post.mockReset());
afterEach(() => resetPage());

describe('Tes/Kehadiran', () => {
    it('shows today’s sessions as cards with counts and a link', () => {
        show({ today: [sessionCard()] });
        render(<Kehadiran />);

        const today = screen.getByRole('region', { name: 'TesKehadiran.today' });
        expect(within(today).getByText('Sabtu, 12 Juni 2027')).toBeInTheDocument();
        expect(within(today).getByText('07.30–09.30 WIB')).toBeInTheDocument();
        expect(within(today).getByRole('heading', { name: 'Sesi 1' })).toBeInTheDocument();
        expect(within(today).getByText('Ruang 1 · Gedung A')).toBeInTheDocument();
        expect(within(today).getByText('TesKehadiran.sessionNow')).toBeInTheDocument();
        expect(within(today).getByRole('link', { name: /TesKehadiran.openSession/ })).toHaveAttribute(
            'href',
            '/admin/tes/kehadiran/sesi/7',
        );
    });

    it('lists other days on two tabs', async () => {
        const user = userEvent.setup();
        show({
            upcoming: [
                {
                    date: '2027-06-19',
                    day: 'Sabtu, 19 Juni 2027',
                    sessions: [sessionCard({ id: 8, label: 'Sesi 2', state: 'later' })],
                },
            ],
            past: [
                {
                    date: '2027-06-05',
                    day: 'Sabtu, 5 Juni 2027',
                    sessions: [sessionCard({ id: 6, label: 'Sesi Lama', state: 'ended' })],
                },
            ],
        });
        render(<Kehadiran />);

        expect(screen.getByText('TesKehadiran.noToday')).toBeInTheDocument();
        expect(screen.getByRole('heading', { name: 'Sabtu, 19 Juni 2027' })).toBeInTheDocument();
        expect(screen.getByRole('heading', { name: 'Sesi 2' })).toBeInTheDocument();

        await user.click(screen.getByRole('tab', { name: 'TesKehadiran.past' }));
        expect(await screen.findByRole('heading', { name: 'Sesi Lama' })).toBeInTheDocument();
    });

    it('says when there are no sessions at all', () => {
        show();
        render(<Kehadiran />);

        expect(screen.getByText('TesKehadiran.noSessions')).toBeInTheDocument();
        expect(screen.queryByRole('tab')).not.toBeInTheDocument();
        // The search stays usable.
        expect(screen.getByLabelText('TesKehadiran.findLabel')).toBeInTheDocument();
    });

    it('sends the search and shows the server’s answer', async () => {
        const user = userEvent.setup();
        show({ today: [sessionCard()] }, { errors: { q: 'Tidak ada peserta tes yang cocok.' } });
        render(<Kehadiran />);

        await user.type(screen.getByLabelText('TesKehadiran.findLabel'), 'budi');
        await user.click(screen.getByRole('button', { name: /TesKehadiran.findButton/ }));

        expect(router.post).toHaveBeenCalledWith('/admin/tes/kehadiran/cari', { q: 'budi' }, expect.anything());
        expect(screen.getByText('Tidak ada peserta tes yang cocok.')).toBeInTheDocument();
        expect(screen.getByLabelText('TesKehadiran.findLabel')).toHaveAttribute('aria-invalid', 'true');
    });

    it('lists several matches with a link to each session', () => {
        show(
            {},
            {
                flash: {
                    found: [
                        {
                            id: 1,
                            number: 'PMB-2027-0001',
                            name: 'Budi Santoso',
                            session: 'Sabtu · Ruang 1',
                            url: '/admin/tes/kehadiran/sesi/7?peserta=1',
                        },
                        {
                            id: 2,
                            number: 'PMB-2027-0002',
                            name: 'Budi Utomo',
                            session: 'Sabtu · Ruang 2',
                            url: '/admin/tes/kehadiran/sesi/8?peserta=2',
                        },
                    ],
                },
            },
        );
        render(<Kehadiran />);

        expect(screen.getByText('TesKehadiran.findMany')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: /Budi Utomo/ })).toHaveAttribute(
            'href',
            '/admin/tes/kehadiran/sesi/8?peserta=2',
        );
    });
});
