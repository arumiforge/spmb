import { render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import Daftar, { type CardRow } from './Daftar';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const active: CardRow = {
    id: 7,
    number: '2711007',
    name: 'Ahmad Fauzi',
    className: 'Kelas Reguler',
    wave: 'Gelombang 1',
    cancelled: false,
    statusLabel: 'Terdaftar',
    card: { since: '6 Januari 2027', lastSeen: null },
    links: { detail: '/admin/pendaftar/7', print: '/admin/pendaftar/7/kartu', renew: '/admin/pendaftar/7/kartu/baru' },
};
const cancelled: CardRow = {
    ...active,
    id: 8,
    number: '2711008',
    name: 'Budi Santoso',
    cancelled: true,
    card: null,
    links: { detail: null, print: null, renew: null },
};

const meta = {
    page: 1,
    perPage: 25,
    total: 2,
    lastPage: 1,
    sort: 'nomor',
    q: '',
    filters: {},
    sortable: ['nomor', 'nama', 'kartu', 'dipindai'],
    defaultSort: 'nomor',
    perPageOptions: [10, 25],
    defaultPerPage: 25,
};

const show = (data: CardRow[], codeMatch: string | null = null) =>
    setPage({
        props: {
            cards: { data, meta: { ...meta, total: data.length } },
            codeMatch,
            filters: { classes: [], waves: [] },
        },
    });

beforeEach(() => router.post.mockReset());
afterEach(() => resetPage());

describe('Kartu/Daftar', () => {
    it('lists cards with print and renew for active ones only', () => {
        show([active, cancelled]);
        render(<Daftar />);

        const row = screen.getByRole('row', { name: /Ahmad Fauzi/ });
        expect(within(row).getByText('Kartu.cardActive')).toBeInTheDocument();
        expect(within(row).getByRole('link', { name: 'Kartu.printFor' })).toHaveAttribute('target', '_blank');
        expect(within(row).getByRole('link', { name: 'Ahmad Fauzi' })).toHaveAttribute('href', '/admin/pendaftar/7');

        const other = screen.getByRole('row', { name: /Budi Santoso/ });
        expect(within(other).getByText('Kartu.cancelledBadge')).toBeInTheDocument();
        expect(within(other).getByText('Kartu.cardNone')).toBeInTheDocument();
        expect(within(other).queryByRole('link')).not.toBeInTheDocument();
        expect(within(other).queryByRole('button')).not.toBeInTheDocument();
    });

    it('asks before making a new card', async () => {
        const user = userEvent.setup();
        show([active]);
        render(<Daftar />);

        await user.click(screen.getByRole('button', { name: 'Kartu.renewFor' }));
        const dialog = await screen.findByRole('alertdialog');
        expect(within(dialog).getByText('Kartu.renewConfirmText')).toBeInTheDocument();
        await user.click(within(dialog).getByRole('button', { name: 'Kartu.renew' }));

        await waitFor(() => expect(router.post).toHaveBeenCalled());
        expect(router.post.mock.calls[0]![0]).toBe('/admin/pendaftar/7/kartu/baru');
    });

    it('explains whose card a pasted code is', () => {
        show([active], 'revoked');
        render(<Daftar />);

        expect(screen.getByRole('status')).toHaveTextContent('Kartu.codeRevoked');
    });
});
