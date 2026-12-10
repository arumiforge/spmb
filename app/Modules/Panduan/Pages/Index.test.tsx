import { render, screen, within } from '@testing-library/react';
import { renderToString } from 'react-dom/server';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';

import Index from './Index';
import { indexProps } from './panduan/test-fixtures';

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown>, flash: {} as Record<string, unknown> }));

vi.mock('@inertiajs/react', () => ({ usePage: () => page, router: { on: vi.fn(() => () => {}) }, Head: () => null }));

describe('Panduan/Index', () => {
    beforeEach(() => {
        page.props = indexProps() as unknown as Record<string, unknown>;
    });

    it('lists the public guides as cards', () => {
        render(<Index />);

        expect(screen.getByRole('heading', { level: 1, name: 'Panduan Penggunaan' })).toBeInTheDocument();
        expect(screen.getByText('Pilih panduan yang Anda perlukan.')).toBeInTheDocument();
        expect(screen.getByRole('navigation', { name: 'Breadcrumb' })).toHaveTextContent('Beranda');

        const list = screen.getByTestId('guide-list');
        expect(within(list).getAllByRole('listitem')).toHaveLength(2);
        const first = within(list).getByRole('link', { name: /Calon Murid dan Orang Tua/ });
        expect(first).toHaveAttribute('href', '/panduan/calon-murid');
        expect(first).toHaveTextContent('Baca panduan');
        expect(within(first).getByRole('heading', { level: 2 })).toHaveTextContent('Calon Murid dan Orang Tua');
        expect(within(list).getByRole('link', { name: /Wali Murid/ })).toHaveAttribute('href', '/panduan/wali');
    });

    it('renders on the server, also right to left', () => {
        page.props = { ...indexProps(), locale: 'ar', dir: 'rtl' } as unknown as Record<string, unknown>;

        const html = renderToString(<Index />);

        expect(html).toContain('href="/panduan/calon-murid"');
        // The arrow of "Baca panduan" turns around on Arabic pages.
        expect(html).toContain('rtl:-scale-x-100');
    });
});
