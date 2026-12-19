import { screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import '@/components/spmb/test-dom';
import { renderPage, sharedProps } from '@/test/inertia';

import Kalender, { type KalenderProps } from './Kalender';

const props: KalenderProps = {
    title: 'Kalender Tes',
    description: 'Hari-hari tes dan hari libur.',
    breadcrumbs: [{ label: 'Tes Penempatan' }, { label: 'Kalender Tes' }],
    month: '2027-03',
    today: '2027-03-01',
    days: [
        {
            date: '2027-03-10',
            sessions: [
                {
                    id: 1,
                    startsAt: '08:00',
                    endsAt: '10:00',
                    label: 'Sesi Pagi',
                    room: 'Lab Komputer',
                    filled: 5,
                    quota: 20,
                    isActive: true,
                },
                {
                    id: 2,
                    startsAt: '10:30',
                    endsAt: '12:00',
                    label: null,
                    room: 'Aula',
                    filled: 0,
                    quota: 40,
                    isActive: false,
                },
            ],
            filled: 5,
            quota: 60,
        },
    ],
    holidays: [{ id: 7, date: '2027-03-20', note: 'Hari Raya Nyepi', destroyUrl: '/admin/tes/kalender/libur/7' }],
    limits: { rangeMax: 60, noteMax: 100 },
    urls: {
        previous: '/admin/tes/kalender?bulan=2027-02',
        next: '/admin/tes/kalender?bulan=2027-04',
        thisMonth: '/admin/tes/kalender',
        store: '/admin/tes/kalender/libur',
        sessions: '/admin/tes/sesi',
    },
};

describe('Tes/Kalender', () => {
    it('shows the month, its sessions and the holidays', async () => {
        await renderPage('Tes/Kalender', Kalender, { ...sharedProps({}), ...props }, '/admin/tes/kalender');

        expect(screen.getAllByText(/Maret 2027/).length).toBeGreaterThan(0);
        expect(screen.getByText('Sesi Pagi')).toBeInTheDocument();
        expect(screen.getAllByText('Aula').length).toBeGreaterThan(0);
        expect(screen.getAllByText('Hari Raya Nyepi').length).toBeGreaterThan(0);
        expect(screen.getByText('TesJadwal.calendar.inactive')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: /TesJadwal\.calendar\.previous/ })).toHaveAttribute(
            'href',
            '/admin/tes/kalender?bulan=2027-02',
        );
        expect(screen.getByRole('button', { name: /TesJadwal\.calendar\.holidayAdd/ })).toBeInTheDocument();
    });

    it('says when the month has no sessions', async () => {
        await renderPage(
            'Tes/Kalender',
            Kalender,
            { ...sharedProps({}), ...props, days: [], holidays: [] },
            '/admin/tes/kalender',
        );

        expect(screen.getAllByText('TesJadwal.calendar.noSessions').length).toBeGreaterThan(0);
        expect(screen.getByText('TesJadwal.calendar.holidaysEmpty')).toBeInTheDocument();
    });
});
