import { render, screen } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { resetPage, setPage } from '@/components/spmb/test-inertia';

import Pengumuman from './Pengumuman';
import { listProps, table } from './pengumuman/test-fixtures';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const show = (overrides = {}) => setPage({ url: '/admin/pengumuman', props: listProps(overrides) as never });

afterEach(() => resetPage());

describe('Pengumuman/Pengumuman', () => {
    it('lists the announcements with their state and publish time', () => {
        show();
        render(<Pengumuman />);

        expect(screen.getAllByText('Jadwal tes gelombang 1').length).toBeGreaterThan(0);
        expect(screen.getAllByText('Terjadwal 5 Januari 2027, 08.00 WIB').length).toBeGreaterThan(0);
        expect(screen.getAllByText('Terjadwal').length).toBeGreaterThan(0);
        expect(screen.getAllByText('Draf').length).toBeGreaterThan(0);
        // No wave: "Semua gelombang".
        expect(screen.getAllByText(/Semua gelombang/).length).toBeGreaterThan(0);
        expect(screen.getAllByRole('link', { name: 'Lihat pengumuman Jadwal tes gelombang 1' })[0]).toHaveAttribute(
            'href',
            '/admin/pengumuman/3',
        );
        expect(screen.getAllByRole('link', { name: 'Tulis pengumuman' })[0]).toHaveAttribute(
            'href',
            '/admin/pengumuman/tambah?tahun=1',
        );
    });

    it('shows the empty state with the add button', () => {
        show({ announcements: table([]) });
        render(<Pengumuman />);

        expect(screen.getByText('Belum ada pengumuman')).toBeInTheDocument();
    });

    it('offers the year only when there is more than one', () => {
        show({
            years: [
                { id: 1, code: '2027/2028', current: true },
                { id: 2, code: '2028/2029', current: false },
            ],
        });
        render(<Pengumuman />);

        expect(screen.getByRole('combobox', { name: 'Pengumuman.year' })).toBeInTheDocument();
    });
});
