import { render, screen, within } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';

import PublikPengumuman from './PublikPengumuman';
import { publicListProps } from './pengumuman/test-fixtures';

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown>, flash: {} as Record<string, unknown> }));

vi.mock('@inertiajs/react', () => ({ usePage: () => page, router: { on: vi.fn(() => () => {}) }, Head: () => null }));

describe('Pengumuman/PublikPengumuman', () => {
    beforeEach(() => {
        page.props = publicListProps() as unknown as Record<string, unknown>;
    });

    it('lists the announcements with date, excerpt and a link, one h1', () => {
        render(<PublikPengumuman />);

        expect(screen.getAllByRole('heading', { level: 1 })).toHaveLength(1);
        expect(screen.getByRole('heading', { level: 1, name: 'Pengumuman' })).toBeInTheDocument();
        expect(screen.getByText('Tahun Ajaran 2027/2028')).toBeInTheDocument();

        const list = screen.getByTestId('announcements');
        const items = within(list).getAllByRole('article');
        expect(items).toHaveLength(2);
        expect(within(items[0]!).getByRole('heading', { level: 2 })).toHaveTextContent('Hasil seleksi gelombang 1');
        expect(within(items[0]!).getByText('Hasil seleksi')).toBeInTheDocument();
        expect(within(items[1]!).getByText('Diterbitkan 2 Januari 2027')).toHaveAttribute('dateTime', '2027-01-02');
        expect(
            within(items[1]!).getByRole('link', { name: 'Baca selengkapnya: Jadwal tes gelombang 1' }),
        ).toHaveAttribute('href', '/pengumuman/jadwal-tes');
    });

    it('pages with plain links', () => {
        render(<PublikPengumuman />);

        const nav = screen.getByRole('navigation', { name: 'Halaman pengumuman' });
        expect(within(nav).getByRole('link', { name: /Sebelumnya/ })).toHaveAttribute('href', '/pengumuman');
        expect(within(nav).getByRole('link', { name: /Berikutnya/ })).toHaveAttribute('href', '/pengumuman?halaman=3');
        expect(within(nav).getByText('Halaman 2 dari 3')).toBeInTheDocument();
    });

    it('shows an empty state without pages', () => {
        page.props = publicListProps({
            announcements: [],
            pagination: { page: 1, lastPage: 1, total: 0, previous: null, next: null },
        }) as unknown as Record<string, unknown>;
        render(<PublikPengumuman />);

        expect(screen.getByTestId('announcements-empty')).toHaveTextContent('Belum ada pengumuman');
        expect(screen.queryByRole('navigation', { name: 'Halaman pengumuman' })).not.toBeInTheDocument();
    });
});
