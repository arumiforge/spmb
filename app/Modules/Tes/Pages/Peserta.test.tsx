import { screen, within } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import '@/components/spmb/test-dom';
import { renderPage, sharedProps } from '@/test/inertia';

import Peserta from './Peserta';
import type { PesertaProps, SessionGroup } from './peserta/types';

const group: SessionGroup = {
    id: 7,
    day: 'Senin, 4 Januari 2027',
    startsAt: '08:00',
    endsAt: '10:00',
    label: 'Sesi A',
    room: 'Ruang Satu',
    location: 'Lantai 1',
    count: 2,
    participants: [
        {
            id: 11,
            name: 'Ani Contoh',
            number: 'TEST-1-0001',
            className: 'Kelas Pagi',
            waveName: 'Gelombang 1',
            seatNumber: 1,
            status: { value: 'pending', label: 'Belum tes' },
            urls: { detail: '/admin/pendaftar/11', schedule: '/admin/pendaftar/11/tes' },
        },
        {
            id: 12,
            name: 'Bima Contoh',
            number: 'TEST-1-0002',
            className: 'Kelas Siang',
            waveName: 'Gelombang 1',
            seatNumber: null,
            status: { value: 'present', label: 'Hadir' },
            urls: { detail: null, schedule: null },
        },
    ],
};

const base: PesertaProps = {
    title: 'Peserta Tes',
    description: 'Pendaftar yang sudah mendapat jadwal tes.',
    breadcrumbs: [{ label: 'Tes Penempatan' }, { label: 'Peserta Tes' }],
    hasYear: true,
    showsWaiting: false,
    filters: { search: '', session: '', date: '', room: '', wave: '', classType: '', status: '' },
    narrowed: false,
    groups: [group],
    waiting: [],
    pagination: { page: 1, lastPage: 1, total: 2, previous: null, next: null },
    options: {
        sessions: [{ value: '7', label: 'Senin, 4 Januari 2027 · 08:00–10:00 · Ruang Satu' }],
        dates: [{ value: '2027-01-04', label: 'Senin, 4 Januari 2027' }],
        rooms: [{ value: '1', label: 'Ruang Satu' }],
        waves: [{ value: '3', label: 'Gelombang 1' }],
        classes: [{ value: '5', label: 'Kelas Pagi' }],
        statuses: [{ value: 'pending', label: 'Belum tes' }],
    },
    urls: {
        index: '/admin/tes/peserta',
        seated: '/admin/tes/peserta',
        waiting: '/admin/tes/peserta?jadwal=belum',
        scheduling: '/admin/tes/penjadwalan',
    },
};

const render = (props: Partial<PesertaProps> = {}) =>
    renderPage('Tes/Peserta', Peserta, { ...sharedProps({}), ...base, ...props }, '/admin/tes/peserta');

describe('Peserta Tes', () => {
    it('heads the participants with their session', async () => {
        await render();

        const table = screen.getByRole('table');
        expect(within(table).getByText('Senin, 4 Januari 2027')).toBeInTheDocument();
        expect(within(table).getByText('08:00–10:00')).toBeInTheDocument();
        expect(within(table).getByText('Ruang Satu · Lantai 1')).toBeInTheDocument();
        expect(within(table).getByText('TesPeserta.list.sessionCount')).toBeInTheDocument();
        expect(within(table).getByText('Belum tes')).toBeInTheDocument();
        expect(within(table).getByText('Hadir')).toBeInTheDocument();
        // The phone section repeats the session with a card per participant.
        const phone = screen.getByRole('region', { name: 'Senin, 4 Januari 2027, 08:00–10:00' });
        expect(within(phone).getAllByRole('listitem')).toHaveLength(2);
        expect(within(phone).getByText('TesPeserta.list.noSeatNumber')).toBeInTheDocument();
    });

    it('links a row only where the reader may go', async () => {
        await render();

        const table = screen.getByRole('table');
        expect(within(table).getByRole('link', { name: 'Ani Contoh' })).toHaveAttribute('href', '/admin/pendaftar/11');
        expect(within(table).queryByRole('link', { name: 'Bima Contoh' })).not.toBeInTheDocument();
        const schedules = within(table).getAllByRole('link', { name: 'TesPeserta.list.openScheduleFor' });
        expect(schedules).toHaveLength(1);
        expect(schedules[0]).toHaveAttribute('href', '/admin/pendaftar/11/tes');
    });

    it('says when a page shows only part of a session', async () => {
        await render({
            groups: [{ ...group, count: 60 }],
            pagination: { page: 1, lastPage: 2, total: 60, previous: null, next: '/admin/tes/peserta?page=2' },
        });

        expect(screen.getAllByText('TesPeserta.list.sessionPart').length).toBeGreaterThan(0);
        expect(screen.getByRole('link', { name: 'TesPeserta.list.next' })).toHaveAttribute(
            'href',
            '/admin/tes/peserta?page=2',
        );
        expect(screen.queryByRole('link', { name: 'TesPeserta.list.previous' })).not.toBeInTheDocument();
    });

    it('lists applicants without a seat and leaves out the seat filters', async () => {
        const first = group.participants[0]!;
        await render({
            showsWaiting: true,
            groups: [],
            waiting: [
                { ...first, eligible: true },
                { ...first, id: 13, name: 'Citra Contoh', eligible: false },
            ],
        });

        expect(screen.getAllByText('TesPeserta.list.eligible').length).toBeGreaterThan(0);
        expect(screen.getAllByText('TesPeserta.list.notEligible').length).toBeGreaterThan(0);
        expect(screen.queryByText('TesPeserta.filter.session')).not.toBeInTheDocument();
        expect(screen.getByText('TesPeserta.filter.wave')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'TesPeserta.view.waiting' })).toHaveAttribute('aria-current', 'page');
        expect(screen.getByRole('link', { name: 'TesPeserta.list.toScheduling' })).toHaveAttribute(
            'href',
            '/admin/tes/penjadwalan',
        );
    });

    it('explains an empty list, a filter without a match and a missing school year', async () => {
        const first = await render({ groups: [] });
        expect(screen.getByText('TesPeserta.empty.seatedTitle')).toBeInTheDocument();
        first.unmount();

        const second = await render({ groups: [], narrowed: true });
        expect(screen.getByText('TesPeserta.empty.noMatchTitle')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'TesPeserta.filter.reset' })).toHaveAttribute(
            'href',
            '/admin/tes/peserta',
        );
        second.unmount();

        await render({ hasYear: false, options: null, pagination: null, groups: [] });
        expect(screen.getByRole('status')).toHaveTextContent('TesPeserta.noYear');
    });
});
