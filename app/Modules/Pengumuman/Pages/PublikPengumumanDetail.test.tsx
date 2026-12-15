import { render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';

import PublikPengumumanDetail from './PublikPengumumanDetail';
import { publicDetailProps } from './pengumuman/test-fixtures';

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown>, flash: {} as Record<string, unknown> }));

vi.mock('@inertiajs/react', () => ({ usePage: () => page, router: { on: vi.fn(() => () => {}) }, Head: () => null }));

describe('Pengumuman/PublikPengumumanDetail', () => {
    it('shows one announcement with its date and safe HTML body', () => {
        page.props = publicDetailProps() as unknown as Record<string, unknown>;
        render(<PublikPengumumanDetail />);

        expect(screen.getAllByRole('heading', { level: 1 })).toHaveLength(1);
        expect(screen.getByRole('heading', { level: 1, name: 'Jadwal tes gelombang 1' })).toBeInTheDocument();
        expect(screen.getByText('08.00').tagName).toBe('STRONG');
        expect(screen.getByText('Diterbitkan 2 Januari 2027')).toHaveAttribute('dateTime', '2027-01-02');
        expect(screen.getByRole('navigation', { name: 'Breadcrumb' })).toHaveTextContent('Pengumuman');
        expect(screen.queryByTestId('result-hint')).not.toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Semua pengumuman' })).toHaveAttribute('href', '/pengumuman');
    });

    it('points a result announcement to Cek Status', () => {
        page.props = publicDetailProps({ kind: 'result', title: 'Hasil seleksi gelombang 1' }) as unknown as Record<
            string,
            unknown
        >;
        render(<PublikPengumumanDetail />);

        expect(screen.getByTestId('result-hint')).toHaveTextContent('Cek Status');
        expect(screen.getByRole('link', { name: 'Buka Cek Status' })).toHaveAttribute('href', '/cek-status');
    });
});
