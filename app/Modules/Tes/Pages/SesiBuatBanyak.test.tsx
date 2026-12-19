import { fireEvent, screen, within } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import '@/components/spmb/test-dom';
import { renderPage, sharedProps } from '@/test/inertia';

import SesiBuatBanyak, { type GeneratorValues, type SesiBuatBanyakProps } from './SesiBuatBanyak';

const defaults: GeneratorValues = {
    date_from: '2027-01-04',
    date_to: '2027-01-05',
    weekdays: [1, 2],
    slots: [{ start: '08:00', end: '10:00' }],
    rooms: [1],
    wave_id: null,
    label: 'Sesi',
};

function props(overrides: Partial<SesiBuatBanyakProps> = {}): SesiBuatBanyakProps {
    return {
        title: 'Buat Banyak Sesi',
        description: 'Buat sesi tes sekaligus.',
        breadcrumbs: [{ label: 'Sesi Tes', url: '/admin/tes/sesi' }, { label: 'Buat Banyak Sesi' }],
        hasYear: true,
        rooms: [
            { id: 1, name: 'Ruang A', capacity: 20 },
            { id: 2, name: 'Ruang B', capacity: 30 },
        ],
        waves: [{ id: 5, name: 'Gelombang 1' }],
        defaults,
        preview: null,
        limits: { days: 60, slots: 8, sessions: 1000 },
        defaultPrefix: 'Sesi',
        sessionsUrl: '/admin/tes/sesi',
        previewUrl: '/admin/tes/sesi/buat-banyak/pratinjau',
        storeUrl: '/admin/tes/sesi/buat-banyak',
        ...overrides,
    };
}

async function show(overrides: Partial<SesiBuatBanyakProps> = {}): Promise<void> {
    await renderPage(
        'Tes/SesiBuatBanyak',
        SesiBuatBanyak,
        { ...sharedProps({}), ...props(overrides) },
        '/admin/tes/sesi/buat-banyak',
    );
}

describe('Tes/SesiBuatBanyak', () => {
    it('shows the date range, days, time slots and rooms with their seats', async () => {
        await show();

        expect(screen.getByDisplayValue('2027-01-04')).toHaveAttribute('id', 'date_from');
        expect(document.getElementById('weekdays-1')).toBeInTheDocument();
        expect(document.getElementById('weekdays-7')).toBeInTheDocument();
        expect(document.getElementById('slot-0-start')).toHaveValue('08:00');
        expect(screen.getByText('Ruang A (20 kursi)')).toBeInTheDocument();
        expect(screen.getByText('Ruang B (30 kursi)')).toBeInTheDocument();
        expect(screen.getByRole('button', { name: /Lihat Pratinjau/ })).toBeInTheDocument();
        expect(document.getElementById('pratinjau')).not.toBeInTheDocument();
    });

    it('adds another time slot', async () => {
        await show();

        fireEvent.click(screen.getByRole('button', { name: /Tambah jam sesi/ }));

        expect(document.getElementById('slot-1-start')).toBeInTheDocument();
        expect(document.getElementById('slot-1-end')).toBeInTheDocument();
    });

    it('lists the sessions it will make and the skipped ones with the reason', async () => {
        await show({
            preview: {
                sessions: [
                    {
                        date: '2027-01-04',
                        day: 'Senin, 4 Januari 2027',
                        starts_at: '08:00',
                        ends_at: '10:00',
                        time: '08.00–10.00',
                        room_id: 1,
                        room: 'Ruang A',
                        quota: 20,
                        label: 'Sesi 1',
                    },
                    {
                        date: '2027-01-05',
                        day: 'Selasa, 5 Januari 2027',
                        starts_at: '08:00',
                        ends_at: '10:00',
                        time: '08.00–10.00',
                        room_id: 1,
                        room: 'Ruang A',
                        quota: 20,
                        label: 'Sesi 1',
                    },
                ],
                skipped: [
                    {
                        date: '2027-01-06',
                        day: 'Rabu, 6 Januari 2027',
                        time: null,
                        room: null,
                        reason: 'Hari libur tes: Rapat guru',
                    },
                ],
                count: 2,
                seats: 40,
            },
        });

        const section = document.getElementById('pratinjau') as HTMLElement;

        expect(within(section).getByText('Senin, 4 Januari 2027')).toBeInTheDocument();
        expect(within(section).getByText('Hari libur tes: Rapat guru')).toBeInTheDocument();
        expect(within(section).getByRole('button', { name: /Buat 2 Sesi/ })).toBeEnabled();
    });
});
