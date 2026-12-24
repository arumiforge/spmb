import { screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import '@/components/spmb/test-dom';
import { renderPage, sharedProps } from '@/test/inertia';

import Sesi, { type SesiProps } from './Sesi';

const base: SesiProps = {
    title: 'Sesi Tes',
    description: 'Setiap sesi adalah satu ruang pada satu tanggal dan jam.',
    breadcrumbs: [{ label: 'Tes Penempatan' }, { label: 'Sesi Tes' }],
    hasYear: true,
    filters: { from: '2027-03-01', to: '', room: '', wave: '', status: '' },
    sessions: [],
    pagination: { page: 1, lastPage: 1, total: 0, previous: null, next: null },
    rooms: [{ id: 1, name: 'Lab Komputer', capacity: 20, isActive: true }],
    waves: [{ id: 3, name: 'Gelombang 1' }],
    limits: { quotaMax: 999, labelMax: 60, notesMax: 500 },
    urls: { index: '/admin/tes/sesi', store: '/admin/tes/sesi', rooms: '/admin/tes/ruang' },
};

describe('Tes/Sesi', () => {
    it('lists sessions with their seats', async () => {
        await renderPage(
            'Tes/Sesi',
            Sesi,
            {
                ...sharedProps({}),
                ...base,
                sessions: [
                    {
                        id: 9,
                        name: 'Sesi 1',
                        date: '2027-03-10',
                        startsAt: '08:00',
                        endsAt: '10:00',
                        roomId: 1,
                        roomName: 'Lab Komputer',
                        quota: 20,
                        filled: 20,
                        free: 0,
                        waveId: 3,
                        waveName: 'Gelombang 1',
                        label: 'Sesi 1',
                        notes: null,
                        isActive: false,
                        isPast: false,
                        urls: {
                            update: '/admin/tes/sesi/9',
                            status: '/admin/tes/sesi/9/status',
                            destroy: '/admin/tes/sesi/9',
                        },
                    },
                ],
            },
            '/admin/tes/sesi',
        );

        expect(screen.getAllByText('Sesi 1').length).toBeGreaterThan(0);
        expect(screen.getAllByText('08:00–10:00').length).toBeGreaterThan(0);
        expect(screen.getAllByText('TesJadwal.sessions.seatsFull').length).toBeGreaterThan(0);
        expect(screen.getAllByText('TesJadwal.sessions.closed').length).toBeGreaterThan(0);
        expect(screen.getByRole('button', { name: /TesJadwal\.sessions\.add/ })).toBeInTheDocument();
    });

    it('asks for a room before the first session', async () => {
        await renderPage('Tes/Sesi', Sesi, { ...sharedProps({}), ...base, rooms: [] }, '/admin/tes/sesi');

        expect(screen.getByText(/TesJadwal\.sessions\.noRooms/)).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'TesJadwal.rooms.title' })).toHaveAttribute('href', '/admin/tes/ruang');
        expect(screen.queryByRole('button', { name: /TesJadwal\.sessions\.add/ })).not.toBeInTheDocument();
    });

    it('says when there is no current academic year', async () => {
        await renderPage(
            'Tes/Sesi',
            Sesi,
            { ...sharedProps({}), ...base, hasYear: false, pagination: null },
            '/admin/tes/sesi',
        );

        expect(screen.getByText('TesJadwal.sessions.noYear')).toBeInTheDocument();
    });
});
