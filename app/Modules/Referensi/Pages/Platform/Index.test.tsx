import { router } from '@inertiajs/react';
import { fireEvent, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { renderPage, sharedProps } from '@/test/inertia';

import Index, { type ReferensiPlatformProps } from './Index';

/** The lines of lang/id/ReferensiPlatform.php the assertions read. */
const t = {
    ReferensiPlatform: {
        versions: {
            title: 'Versi data',
            imported: 'Diimpor {0}',
            datasets: { wilayah: 'Wilayah (provinsi sampai desa)', 'sekolah-sd-mi': 'Sekolah SD/MI' },
        },
        regions: { title: 'Jumlah wilayah' },
        schools: { title: 'Jumlah sekolah', inactive: 'Nonaktif' },
        search: {
            label: 'Kata kunci',
            submit: 'Cari',
            regions: 'Wilayah',
            schools: 'Sekolah',
            emptyTitle: 'Tidak ditemukan',
            code: 'Kode {0}',
            npsn: 'NPSN {0}',
            inactive: 'Nonaktif',
        },
        update: { title: 'Cara memperbarui data' },
    },
};

function props(overrides: Partial<ReferensiPlatformProps> = {}): Record<string, unknown> {
    return {
        ...sharedProps({ t }),
        title: 'Data referensi',
        versions: [
            { dataset: 'sekolah-sd-mi', version: '2026.1', importedAt: '2026-12-01T03:00:00+00:00' },
            { dataset: 'wilayah', version: '2026.1', importedAt: null },
        ],
        counts: {
            regions: [
                { level: '1', label: 'Provinsi', count: 38 },
                { level: '4', label: 'Desa/Kelurahan', count: 83762 },
            ],
            schools: [{ level: 'sd', label: 'SD', count: 1200 }],
            inactiveSchools: 7,
        },
        importCommand: 'php artisan referensi:import',
        minLength: 3,
        search: null,
        ...overrides,
    };
}

describe('Referensi/Platform/Index', () => {
    afterEach(() => vi.restoreAllMocks());

    it('shows the versions, the counts and how to update the data', async () => {
        await renderPage('Referensi/Platform/Index', Index, props(), '/referensi');

        expect(screen.getByRole('heading', { level: 1, name: 'Data referensi' })).toBeInTheDocument();
        expect(screen.getByText('Sekolah SD/MI')).toBeInTheDocument();
        expect(screen.getByText('Wilayah (provinsi sampai desa)')).toBeInTheDocument();
        expect(screen.getByText(/Diimpor 1 Desember 2026/)).toBeInTheDocument();
        expect(screen.getByText('83.762')).toBeInTheDocument();
        expect(screen.getByText('Nonaktif').nextSibling).toHaveTextContent('7');
        expect(screen.getByText('php artisan referensi:import')).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: /hapus|ubah|impor/i })).not.toBeInTheDocument();
    });

    it('searches with the typed text and keeps the rest of the page', async () => {
        const get = vi.spyOn(router, 'get').mockImplementation(() => undefined);
        await renderPage('Referensi/Platform/Index', Index, props(), '/referensi');

        fireEvent.change(screen.getByLabelText('Kata kunci'), { target: { value: '  berta ' } });
        fireEvent.click(screen.getByRole('button', { name: 'Cari' }));

        expect(get).toHaveBeenCalledWith(
            '/referensi',
            { q: 'berta' },
            expect.objectContaining({ only: ['search'], preserveState: true }),
        );
    });

    it('lists matching regions and schools', async () => {
        await renderPage(
            'Referensi/Platform/Index',
            Index,
            props({
                search: {
                    query: 'berta',
                    regions: [{ code: '33.04.01.2001', name: 'Berta', level: 4, path: 'Berta, Susukan' }],
                    schools: [
                        {
                            id: 1,
                            npsn: '99000001',
                            name: 'SD Negeri 1 Berta',
                            level: 'SD',
                            status: 'Negeri',
                            active: false,
                            village: 'Berta',
                            district: 'Susukan',
                            regency: null,
                            province: null,
                        },
                    ],
                },
            }),
            '/referensi?q=berta',
        );

        expect(screen.getByLabelText('Kata kunci')).toHaveValue('berta');
        const regions = screen.getByRole('region', { name: 'Wilayah' });
        expect(within(regions).getByText('Berta, Susukan')).toBeInTheDocument();
        expect(within(regions).getByText('Kode 33.04.01.2001')).toBeInTheDocument();

        const schools = screen.getByRole('region', { name: 'Sekolah' });
        expect(within(schools).getByText('SD Negeri 1 Berta')).toBeInTheDocument();
        expect(within(schools).getByText('NPSN 99000001')).toBeInTheDocument();
        expect(within(schools).getByText('Nonaktif')).toBeInTheDocument();
    });

    it('says so when nothing matches', async () => {
        await renderPage(
            'Referensi/Platform/Index',
            Index,
            props({ search: { query: 'zzz', regions: [], schools: [] } }),
            '/referensi?q=zzz',
        );

        expect(screen.getByText('Tidak ditemukan')).toBeInTheDocument();
    });
});
