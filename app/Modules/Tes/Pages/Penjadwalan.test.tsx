import { screen, within } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import '@/components/spmb/test-dom';
import { renderPage, sharedProps } from '@/test/inertia';

import Penjadwalan, { type PenjadwalanProps } from './Penjadwalan';

function props(overrides: Partial<PenjadwalanProps> = {}): PenjadwalanProps {
    return {
        title: 'Penjadwalan Otomatis',
        description: 'Tempatkan pendaftar ke sesi tes.',
        breadcrumbs: [{ label: 'Sesi Tes', url: '/admin/tes/sesi' }, { label: 'Penjadwalan Otomatis' }],
        hasYear: true,
        waves: [
            { id: 1, name: 'Gelombang 1' },
            { id: 2, name: 'Gelombang 2' },
        ],
        filters: { gelombang: null, mulai: '2027-01-04' },
        preview: null,
        rules: { statuses: ['Terdaftar', 'Terverifikasi'], completeDocuments: false },
        lastRun: null,
        sessionsUrl: '/admin/tes/sesi',
        generatorUrl: '/admin/tes/sesi/buat-banyak',
        indexUrl: '/admin/tes/penjadwalan',
        runUrl: '/admin/tes/penjadwalan',
        ...overrides,
    };
}

async function show(overrides: Partial<PenjadwalanProps> = {}): Promise<void> {
    await renderPage(
        'Tes/Penjadwalan',
        Penjadwalan,
        { ...sharedProps({}), ...props(overrides) },
        '/admin/tes/penjadwalan',
    );
}

describe('Tes/Penjadwalan', () => {
    it('asks for the wave and the start date before showing a result', async () => {
        await show();

        expect(document.getElementById('gelombang')).toBeInTheDocument();
        expect(document.getElementById('mulai')).toHaveValue('2027-01-04');
        expect(screen.getByRole('button', { name: /Lihat Hasilnya/ })).toBeInTheDocument();
        expect(document.getElementById('hasil')).not.toBeInTheDocument();
    });

    it('shows the counts per wave and the run button', async () => {
        await show({
            preview: {
                waves: [
                    { id: 1, name: 'Gelombang 1', eligible: 3, placed: 2, left_over: 1, free_seats: 0 },
                    { id: 2, name: 'Gelombang 2', eligible: 1, placed: 1, left_over: 0, free_seats: 4 },
                ],
                placed: 3,
                leftOver: 1,
            },
        });

        const result = document.getElementById('hasil') as HTMLElement;

        expect(within(result).getByText('Gelombang 1')).toBeInTheDocument();
        expect(within(result).getByText('Gelombang 2')).toBeInTheDocument();
        expect(within(result).getByRole('button', { name: /Jadwalkan Sekarang/ })).toBeEnabled();
    });
});
