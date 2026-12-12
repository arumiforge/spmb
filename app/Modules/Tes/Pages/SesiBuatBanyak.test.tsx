import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import type { GeneratorPreview, GeneratorValues } from './jadwal/types';
import SesiBuatBanyak from './SesiBuatBanyak';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    TesJadwal: {
        genPreview: 'Lihat Pratinjau',
        genCreate: 'Buat {0} Sesi',
        genCreateConfirm: 'Buat {0} sesi tes sekarang?',
        genEstimate: 'Sekitar {0} sesi',
        genStale: 'Isian sudah berubah sejak pratinjau dibuat.',
        genNothingTitle: 'Tidak ada sesi baru',
        genSkippedHolidays: 'Hari libur yang dilewati',
        genSkippedOverlaps: 'Jam yang dilewati',
        genOverlapLine: '{0} · {1} · {2} (sudah ada {3})',
        genAddSlot: 'Tambah jam sesi',
        genRemoveSlotN: 'Hapus jam sesi {0}',
        genSlotN: 'Sesi {0}',
        genNoWeekday: 'Pilih minimal satu hari.',
        genNoRoomsTitle: 'Belum ada ruang tes',
        genDayTotals: '{0} sesi · {1} kursi',
        genStatSessions: 'Sesi baru',
        weekdayNames: { 1: 'Senin', 2: 'Selasa', 3: 'Rabu', 4: 'Kamis', 5: 'Jumat', 6: 'Sabtu', 7: 'Minggu' },
        roomOption: '{0} ({1} kursi)',
        filterWaveNone: 'Untuk semua gelombang',
    },
};

const values: GeneratorValues = {
    date_from: '2027-06-07',
    date_to: '2027-06-13',
    weekdays: ['6'],
    slots: [{ start: '07:30', end: '09:30' }],
    rooms: ['1'],
    wave_id: '',
    label: 'Sesi {n}',
};

const preview: GeneratorPreview = {
    count: 1,
    seats: 40,
    days: [
        {
            date: '2027-06-12',
            day: 'Sabtu, 12 Juni 2027',
            sessions: 1,
            seats: 40,
            rows: [{ time: '07.30–09.30 WIB', room: 'Aula', label: 'Sesi 1', quota: 40 }],
        },
    ],
    skippedHolidays: [{ date: '2027-06-05', day: 'Sabtu, 5 Juni 2027', note: 'Rapat guru' }],
    skippedOverlaps: [
        {
            date: '2027-06-12',
            day: 'Sabtu, 12 Juni 2027',
            time: '07.30–09.30 WIB',
            room: 'Lab',
            conflict: 'Lama 07.30–09.30 WIB',
        },
    ],
    input: {
        date_from: '2027-06-07',
        date_to: '2027-06-13',
        weekdays: [6],
        slots: [{ start: '07:30', end: '09:30' }],
        rooms: [1],
        wave_id: null,
        label: 'Sesi {n}',
    },
};

function show(overrides: Record<string, unknown> = {}) {
    setPage({
        props: {
            ...sharedProps({ t }),
            values,
            preview: null,
            rooms: [
                { id: 1, name: 'Aula', capacity: 40 },
                { id: 2, name: 'Lab', capacity: 24 },
            ],
            waves: [{ value: '3', label: 'Gelombang 1' }],
            limits: { maxSlots: 2, maxDays: 366, maxSessions: 1000, duration: 120 },
            links: {
                preview: '/admin/tes/sesi/buat-banyak/pratinjau',
                create: '/admin/tes/sesi/buat-banyak',
                sessions: '/admin/tes/sesi',
                rooms: '/admin/tes/ruang',
                calendar: '/admin/tes/kalender',
            },
            ...overrides,
        },
    });
    render(<SesiBuatBanyak />);
}

afterEach(() => {
    resetPage();
    vi.clearAllMocks();
});

describe('SesiBuatBanyak page', () => {
    it('estimates the sessions and sends the choice for a preview', async () => {
        show();
        expect(screen.getByText('Sekitar 1 sesi')).toBeInTheDocument();

        await userEvent.click(screen.getByRole('checkbox', { name: 'Lab (24 kursi)' }));
        expect(screen.getByText('Sekitar 2 sesi')).toBeInTheDocument();

        await userEvent.click(screen.getByRole('button', { name: /Lihat Pratinjau/ }));
        expect(router.visit).toHaveBeenCalledWith(
            '/admin/tes/sesi/buat-banyak/pratinjau',
            expect.objectContaining({
                method: 'post',
                data: {
                    date_from: '2027-06-07',
                    date_to: '2027-06-13',
                    weekdays: ['6'],
                    slots: [{ start: '07:30', end: '09:30' }],
                    rooms: ['1', '2'],
                    wave_id: '',
                    label: 'Sesi {n}',
                },
            }),
        );
    });

    it('adds time slots up to the limit and checks the choice', async () => {
        show();
        const add = screen.getByRole('button', { name: /Tambah jam sesi/ });
        await userEvent.click(add);
        expect(add).toBeDisabled();
        expect(screen.getAllByLabelText(/Mulai|TesJadwal.genSlotStart/)).toHaveLength(2);

        await userEvent.click(screen.getByRole('checkbox', { name: 'Sabtu' }));
        await userEvent.click(screen.getByRole('button', { name: /Lihat Pratinjau/ }));
        expect(await screen.findByText('Pilih minimal satu hari.')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();
    });

    it('shows the preview with skipped days and creates exactly what was previewed', async () => {
        show({ preview });

        const card = screen.getByRole('region', { name: 'TesJadwal.genPreviewTitle' });
        expect(within(card).getByText('Sabtu, 5 Juni 2027')).toBeInTheDocument();
        expect(within(card).getByText(/Rapat guru/)).toBeInTheDocument();
        expect(
            within(card).getByText('Sabtu, 12 Juni 2027 · 07.30–09.30 WIB · Lab (sudah ada Lama 07.30–09.30 WIB)'),
        ).toBeInTheDocument();

        await userEvent.click(within(card).getByRole('button', { name: /Buat 1 Sesi/ }));
        const confirm = await screen.findByRole('alertdialog');
        await userEvent.click(within(confirm).getByRole('button', { name: 'Buat 1 Sesi' }));
        expect(router.post).toHaveBeenCalledWith(
            '/admin/tes/sesi/buat-banyak',
            { ...preview.input, wave_id: '' },
            expect.any(Object),
        );
    });

    it('turns "Buat" off when the form changed after the preview', async () => {
        show({ preview });
        await userEvent.click(screen.getByRole('checkbox', { name: 'Minggu' }));

        expect(screen.getByText('Isian sudah berubah sejak pratinjau dibuat.')).toBeInTheDocument();
        expect(screen.getByRole('button', { name: /Buat 1 Sesi/ })).toBeDisabled();
    });

    it('says nothing would be made', () => {
        show({ preview: { ...preview, count: 0, seats: 0, days: [] } });
        expect(screen.getByText('Tidak ada sesi baru')).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: /Buat 0 Sesi/ })).not.toBeInTheDocument();
    });

    it('asks for a room first when there is none', () => {
        show({ rooms: [] });
        expect(screen.getByText('Belum ada ruang tes')).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: /Lihat Pratinjau/ })).not.toBeInTheDocument();
    });
});
