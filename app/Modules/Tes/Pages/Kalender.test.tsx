import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ComponentProps } from 'react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import type { CalendarDay, Holiday } from './jadwal/types';
import Kalender from './Kalender';

vi.mock('@inertiajs/react', async () => ({
    ...(await import('@/components/spmb/test-inertia')),
    Link: ({ preserveScroll: _keep, ...props }: ComponentProps<'a'> & { preserveScroll?: boolean }) => <a {...props} />,
}));

const t = {
    TesJadwal: {
        weekdaysShort: { 0: 'Sen', 1: 'Sel', 2: 'Rab', 3: 'Kam', 4: 'Jum', 5: 'Sab', 6: 'Min' },
        calendarSessions: '{0} sesi',
        calendarSeats: '{0}/{1} kursi',
        calendarDaySummary: '{0} sesi, {1} dari {2} kursi terisi',
        calendarOpenSessions: 'Lihat di daftar sesi',
        calendarAddSession: 'Tambah sesi',
        calendarNoSessions: 'Tidak ada sesi tes di bulan ini.',
        calendarDayEmpty: 'Belum ada sesi tes di tanggal ini.',
        holidayAdd: 'Tambah Hari Libur',
        holidayAddTitle: 'Tambah Hari Libur',
        holidayMark: 'Jadikan hari libur',
        holidayDelete: 'Hapus hari libur',
        holidayDeleteConfirm: 'Hapus hari libur {0}?',
        holidaysEmpty: 'Belum ada hari libur mulai bulan ini.',
        holidayNote: 'Keterangan',
        holidayNoteRequired: 'Tulis nama hari libur, misalnya Idul Adha.',
        holidayDate: 'Tanggal',
        holidayDateTo: 'Sampai tanggal',
        genToBeforeFrom: 'Tanggal akhir harus sama dengan atau setelah tanggal awal.',
        seatsLeft: '{0}/{1} kursi · sisa {2}',
        seatsFull: '{0}/{1} kursi · penuh',
        delete: 'Hapus',
        calendarPrev: 'Bulan sebelumnya',
        calendarToday: 'Bulan ini',
    },
};

const day: CalendarDay = {
    date: '2027-06-12',
    day: 'Sabtu, 12 Juni 2027',
    sessions: [
        { id: 5, time: '07.30–09.30 WIB', label: 'Sesi 1', room: 'Ruang Mawar', filled: 10, quota: 10, active: true },
        { id: 6, time: '10.00–12.00 WIB', label: 'Sesi 2', room: 'Ruang Mawar', filled: 2, quota: 10, active: false },
    ],
    filled: 12,
    quota: 20,
};

const holiday: Holiday = {
    id: 3,
    date: '2027-06-17',
    day: 'Kamis, 17 Juni 2027',
    note: 'Idul Adha',
    delete: '/admin/tes/kalender/libur/3/hapus',
};

function show(overrides: Record<string, unknown> = {}) {
    setPage({
        props: {
            ...sharedProps({ t }),
            month: '2027-06',
            monthLabel: 'Juni 2027',
            prev: '2027-05',
            next: '2027-07',
            thisMonth: '2026-12',
            today: '2027-06-01',
            days: [day],
            holidays: [holiday],
            upcoming: [holiday],
            summary: { days: 1, sessions: 2, filled: 12, quota: 20 },
            limits: { rangeMax: 60, noteMax: 100 },
            links: {
                calendar: '/admin/tes/kalender',
                addHoliday: '/admin/tes/kalender/libur',
                sessions: '/admin/tes/sesi',
                addSession: '/admin/tes/sesi/tambah',
                generator: '/admin/tes/sesi/buat-banyak',
            },
            ...overrides,
        },
    });
    render(<Kalender />);
}

const cell = (date: string) => document.querySelector(`[data-date="${date}"]`) as HTMLElement;

afterEach(() => {
    resetPage();
    vi.clearAllMocks();
});

describe('Kalender page', () => {
    it('draws the month with test days, holidays and today', () => {
        show();

        expect(screen.getByRole('heading', { name: 'Juni 2027' })).toBeInTheDocument();
        expect(document.querySelectorAll('[data-date]')).toHaveLength(30);
        expect(within(cell('2027-06-12')).getByText('2 sesi')).toBeInTheDocument();
        expect(within(cell('2027-06-12')).getByText('12/20 kursi')).toBeInTheDocument();
        expect(cell('2027-06-17')).toHaveAttribute('data-holiday', 'true');
        expect(within(cell('2027-06-17')).getByText('Idul Adha')).toBeInTheDocument();
        expect(cell('2027-06-01')).toHaveAttribute('data-today', 'true');
        expect(screen.getByRole('link', { name: 'Bulan sebelumnya' })).toHaveAttribute(
            'href',
            '/admin/tes/kalender?bulan=2027-05',
        );
        expect(screen.getByRole('link', { name: 'Bulan ini' })).toHaveAttribute(
            'href',
            '/admin/tes/kalender?bulan=2026-12',
        );
    });

    it('lists the sessions of a clicked day with a link to the filtered list', async () => {
        show();
        await userEvent.click(cell('2027-06-12'));

        const dialog = screen.getByRole('dialog', { name: 'Sabtu, 12 Juni 2027' });
        expect(within(dialog).getByText('10/10 kursi · penuh')).toBeInTheDocument();
        expect(within(dialog).getByText('2/10 kursi · sisa 8')).toBeInTheDocument();
        expect(within(dialog).getByRole('link', { name: /Lihat di daftar sesi/ })).toHaveAttribute(
            'href',
            '/admin/tes/sesi?filter%5Btanggal%5D=2027-06-12',
        );
        expect(within(dialog).getByRole('link', { name: /Tambah sesi/ })).toHaveAttribute(
            'href',
            '/admin/tes/sesi/tambah?tanggal=2027-06-12',
        );
        expect(within(dialog).queryByRole('button', { name: /Jadikan hari libur/ })).not.toBeInTheDocument();
    });

    it('deletes a holiday after a confirmation', async () => {
        show();
        await userEvent.click(cell('2027-06-17'));
        const dialog = screen.getByRole('dialog', { name: 'Kamis, 17 Juni 2027' });
        expect(within(dialog).queryByRole('link', { name: /Tambah sesi/ })).not.toBeInTheDocument();

        await userEvent.click(within(dialog).getByRole('button', { name: /Hapus hari libur/ }));
        const confirm = await screen.findByRole('alertdialog');
        await userEvent.click(within(confirm).getByRole('button', { name: 'Hapus' }));
        expect(router.post).toHaveBeenCalledWith('/admin/tes/kalender/libur/3/hapus', {}, { preserveScroll: true });
    });

    it('marks an empty day as a holiday with a checked form', async () => {
        show();
        await userEvent.click(cell('2027-06-20'));
        await userEvent.click(screen.getByRole('button', { name: /Jadikan hari libur/ }));

        const form = screen.getByRole('dialog', { name: 'Tambah Hari Libur' });
        expect(within(form).getByLabelText(/^Tanggal/)).toHaveValue('2027-06-20');
        await userEvent.type(within(form).getByLabelText(/Sampai tanggal/), '2027-06-19');
        await userEvent.click(within(form).getByRole('button', { name: /Tambah Hari Libur/ }));
        expect(await within(form).findByText('Tulis nama hari libur, misalnya Idul Adha.')).toBeInTheDocument();
        expect(
            within(form).getByText('Tanggal akhir harus sama dengan atau setelah tanggal awal.'),
        ).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();

        await userEvent.clear(within(form).getByLabelText(/Sampai tanggal/));
        await userEvent.type(within(form).getByRole('textbox', { name: /Keterangan/ }), 'Rapat guru');
        await userEvent.click(within(form).getByRole('button', { name: /Tambah Hari Libur/ }));
        expect(router.visit).toHaveBeenCalledWith(
            '/admin/tes/kalender/libur',
            expect.objectContaining({ data: { date: '2027-06-20', date_to: '', note: 'Rapat guru' } }),
        );
    });

    it('shows the empty states of a month without sessions or holidays', () => {
        show({ days: [], holidays: [], upcoming: [], summary: { days: 0, sessions: 0, filled: 0, quota: 0 } });

        expect(screen.getByText('Tidak ada sesi tes di bulan ini.')).toBeInTheDocument();
        expect(screen.getByText('Belum ada hari libur mulai bulan ini.')).toBeInTheDocument();
    });
});
