import { screen, within } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import { renderPage } from '@/test/inertia';

import Dasbor from './Dasbor';

describe('Demo/Dasbor', () => {
    it('renders the admin shell with breadcrumbs, cards, a table and an empty state', async () => {
        await renderPage('Demo/Dasbor', Dasbor, { ...sharedProps() }, '/demo/dasbor');

        expect(screen.getByRole('heading', { level: 1, name: 'Dasbor' })).toBeInTheDocument();
        expect(screen.getByRole('navigation', { name: 'Lokasi halaman' })).toHaveTextContent('Dasbor');
        expect(screen.getByText('Pendaftar')).toBeInTheDocument();
        expect(screen.getByText('128')).toBeInTheDocument();

        const table = screen.getByRole('table');
        expect(within(table).getByText('Ahmad Fauzi')).toBeInTheDocument();
        expect(within(table).getAllByRole('row')).toHaveLength(5);

        expect(screen.getByText('Belum ada pengumuman')).toBeInTheDocument();
    });
});
