import { act, render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import type { TableMeta, TableResult } from '@/lib/table-query';

import type { DataTableColumn } from './data-table-features';
import { DataTable } from './DataTable';
import './test-dom';
import { resetPage, router, setPage } from './test-inertia';

vi.mock('@inertiajs/react', () => import('./test-inertia'));

interface Row {
    id: number;
    nama: string;
    email: string;
}

const columns: DataTableColumn<Row>[] = [
    { accessorKey: 'nama', header: 'Nama' },
    { accessorKey: 'email', header: 'Email' },
    { id: 'aksi', header: 'Aksi', cell: ({ row }) => <button type="button">Ubah {row.original.nama}</button> },
];

const meta = (overrides: Partial<TableMeta> = {}): TableMeta => ({
    page: 1,
    perPage: 25,
    total: 60,
    lastPage: 3,
    sort: '-dibuat',
    q: '',
    filters: {},
    sortable: ['nama', 'dibuat'],
    defaultSort: '-dibuat',
    perPageOptions: [10, 25, 50, 100],
    defaultPerPage: 25,
    ...overrides,
});

const rows: Row[] = [
    { id: 1, nama: 'Siti Aminah', email: 'siti@contoh.com' },
    { id: 2, nama: 'Budi Santoso', email: 'budi@contoh.com' },
];

const result = (data: Row[] = rows, overrides: Partial<TableMeta> = {}): TableResult<Row> => ({
    data,
    meta: meta(overrides),
});

const lastUrl = () => (router.get.mock.calls.at(-1) as unknown as [string])[0];

beforeEach(() => {
    router.get.mockReset();
    setPage({ url: '/admin/pengguna?tab=semua' });
});
afterEach(() => resetPage());

describe('DataTable', () => {
    it('shows one card per row on phones when a card layout is given', () => {
        render(
            <DataTable
                columns={columns}
                result={result()}
                prop="pengguna"
                caption="Daftar pengguna"
                card={(row) => <p>Kartu {row.nama}</p>}
            />,
        );

        const cards = screen.getByRole('list', { name: 'Daftar pengguna' });
        expect(cards).toHaveClass('md:hidden');
        expect(within(cards).getAllByRole('listitem')).toHaveLength(2);
        expect(within(cards).getByText('Kartu Budi Santoso')).toBeInTheDocument();
        expect(screen.getByRole('table', { name: 'Daftar pengguna' }).parentElement?.parentElement).toHaveClass(
            'hidden',
            'md:block',
        );
    });

    it('shows each row as a card of "label: value" lines with the actions at the bottom by default', () => {
        render(<DataTable columns={columns} result={result()} prop="pengguna" caption="Daftar pengguna" />);

        const cards = screen.getByRole('list', { name: 'Daftar pengguna' });
        expect(cards).toHaveClass('md:hidden');
        expect(screen.getByRole('table', { name: 'Daftar pengguna' }).parentElement?.parentElement).toHaveClass(
            'hidden',
            'md:block',
        );

        const [first] = within(cards).getAllByRole('listitem');
        const terms = within(first!)
            .getAllByRole('term')
            .map((term) => term.textContent);
        expect(terms).toEqual(['Nama', 'Email']);
        expect(
            within(first!)
                .getAllByRole('definition')
                .map((value) => value.textContent),
        ).toEqual(['Siti Aminah', 'siti@contoh.com']);

        const actions = first!.querySelector('[data-slot="data-table-card-actions"]') as HTMLElement;
        expect(within(actions).getByRole('button', { name: 'Ubah Siti Aminah' })).toBeInTheDocument();
        expect(first!.lastElementChild?.lastElementChild).toBe(actions);
    });

    it('puts title columns on top, renames labels and leaves hidden columns out of the card', () => {
        const tuned: DataTableColumn<Row>[] = [
            { accessorKey: 'nama', header: 'Nama', meta: { card: 'title' } },
            { accessorKey: 'email', header: () => <span>Surel</span>, meta: { cardLabel: 'Alamat surel' } },
            { id: 'nomor', header: 'Nomor', cell: ({ row }) => row.original.id, meta: { card: 'hidden' } },
        ];
        render(<DataTable columns={tuned} result={result()} prop="pengguna" caption="Daftar pengguna" />);

        const [first] = within(screen.getByRole('list', { name: 'Daftar pengguna' })).getAllByRole('listitem');
        expect(first!.firstElementChild?.firstElementChild).toHaveTextContent('Siti Aminah');
        expect(
            within(first!)
                .getAllByRole('term')
                .map((term) => term.textContent),
        ).toEqual(['Alamat surel']);
        expect(within(first!).queryByText('Nomor')).not.toBeInTheDocument();
    });

    it('keeps the table on every width with card={false} or without rows', () => {
        const { rerender } = render(
            <DataTable columns={columns} result={result()} prop="pengguna" caption="Daftar" card={false} />,
        );
        expect(screen.queryByRole('list', { name: 'Daftar' })).not.toBeInTheDocument();
        expect(screen.getByRole('table', { name: 'Daftar' }).parentElement?.parentElement).not.toHaveClass('hidden');

        rerender(<DataTable columns={columns} result={result([])} prop="pengguna" caption="Daftar" card={() => 'x'} />);
        expect(screen.queryByRole('list', { name: 'Daftar' })).not.toBeInTheDocument();
    });

    it('renders rows, the range and sort state', () => {
        render(<DataTable columns={columns} result={result()} prop="pengguna" caption="Daftar pengguna" />);

        const table = screen.getByRole('table', { name: 'Daftar pengguna' });
        expect(within(table).getByText('Siti Aminah')).toBeInTheDocument();
        expect(within(table).getByRole('button', { name: 'Ubah Budi Santoso' })).toBeInTheDocument();
        expect(screen.getByText('1–25 dari 60')).toBeInTheDocument();
        expect(screen.getByRole('columnheader', { name: /Nama/ })).toHaveAttribute('aria-sort', 'none');
        expect(screen.getByRole('columnheader', { name: 'Email' })).not.toHaveAttribute('aria-sort');
    });

    it('sorts through the server with a partial reload', async () => {
        const user = userEvent.setup();
        render(<DataTable columns={columns} result={result()} prop="pengguna" />);

        await user.click(screen.getByRole('button', { name: /Nama/ }));

        expect(router.get).toHaveBeenCalledTimes(1);
        const [url, data, options] = router.get.mock.calls[0] as unknown as [string, object, Record<string, unknown>];
        expect(url).toBe('/admin/pengguna?tab=semua&sort=nama');
        expect(data).toEqual({});
        expect(options).toMatchObject({ preserveState: true, preserveScroll: true, replace: true, only: ['pengguna'] });
    });

    it('shows the descending state of the current sort and flips it', async () => {
        const user = userEvent.setup();
        render(<DataTable columns={columns} result={result(rows, { sort: 'nama' })} prop="pengguna" />);

        expect(screen.getByRole('columnheader', { name: /Nama/ })).toHaveAttribute('aria-sort', 'ascending');
        await user.click(screen.getByRole('button', { name: /Nama/ }));
        expect(lastUrl()).toBe('/admin/pengguna?tab=semua&sort=-nama');
    });

    it('searches after a short pause, from page 1', async () => {
        const user = userEvent.setup();
        render(<DataTable columns={columns} result={result(rows, { page: 2 })} prop="pengguna" />);

        await user.type(screen.getByRole('searchbox', { name: 'Cari data' }), 'siti');

        expect(router.get).not.toHaveBeenCalled();
        await waitFor(() => expect(router.get).toHaveBeenCalledTimes(1), { timeout: 1500 });
        expect(lastUrl()).toBe('/admin/pengguna?tab=semua&q=siti');
    });

    it('moves between pages with real links', async () => {
        const user = userEvent.setup();
        render(<DataTable columns={columns} result={result()} prop="pengguna" />);

        const nav = screen.getByRole('navigation', { name: 'Pindah halaman' });
        const next = within(nav).getByRole('link', { name: 'Berikutnya' });
        expect(next).toHaveAttribute('href', '/admin/pengguna?tab=semua&page=2');
        expect(within(nav).getByRole('link', { name: 'Halaman 1' })).toHaveAttribute('aria-current', 'page');

        await user.click(within(nav).getByRole('link', { name: 'Halaman 3' }));
        expect(lastUrl()).toBe('/admin/pengguna?tab=semua&page=3');
    });

    it('filters and changes the page size', async () => {
        const user = userEvent.setup();
        render(
            <DataTable
                columns={columns}
                result={result()}
                prop="pengguna"
                filters={[
                    {
                        key: 'status',
                        label: 'Status',
                        options: [
                            { value: 'aktif', label: 'Aktif' },
                            { value: 'nonaktif', label: 'Nonaktif' },
                        ],
                    },
                ]}
            />,
        );

        await user.click(screen.getByRole('combobox', { name: 'Status' }));
        await user.click(await screen.findByRole('option', { name: 'Aktif' }));
        expect(lastUrl()).toBe('/admin/pengguna?tab=semua&filter%5Bstatus%5D=aktif');

        await user.click(screen.getByRole('combobox', { name: 'Baris per halaman' }));
        await user.click(await screen.findByRole('option', { name: '50' }));
        expect(lastUrl()).toBe('/admin/pengguna?tab=semua&per_page=50');
    });

    it('shows the empty slot when there is no data at all', () => {
        render(
            <DataTable
                columns={columns}
                result={result([], { total: 0, lastPage: 1 })}
                prop="pengguna"
                empty={<p>Belum ada pengguna.</p>}
            />,
        );

        expect(screen.getByText('Belum ada pengguna.')).toBeInTheDocument();
        expect(screen.getByText('0–0 dari 0')).toBeInTheDocument();
        expect(screen.queryByRole('navigation')).not.toBeInTheDocument();
    });

    it('offers to clear the search when nothing matches', async () => {
        const user = userEvent.setup();
        setPage({ url: '/admin/pengguna?q=zzz&filter%5Bstatus%5D=aktif' });
        render(
            <DataTable
                columns={columns}
                result={result([], { total: 0, lastPage: 1, q: 'zzz', filters: { status: 'aktif' } })}
                prop="pengguna"
            />,
        );

        expect(screen.getByText('Tidak ada yang cocok')).toBeInTheDocument();
        await user.click(screen.getAllByRole('button', { name: 'Hapus filter' })[0] as HTMLElement);
        expect(lastUrl()).toBe('/admin/pengguna');
    });

    it('shows a loading state while the visit runs', async () => {
        const user = userEvent.setup();
        let finish: () => void = () => {};
        router.get.mockImplementation(((_url: string, _data: object, options: Record<string, () => void>) => {
            options.onStart?.();
            finish = () => options.onFinish?.();
        }) as never);
        const { container } = render(<DataTable columns={columns} result={result()} prop="pengguna" />);

        await user.click(screen.getByRole('button', { name: /Nama/ }));
        expect(screen.getByRole('status')).toHaveTextContent('Memuat data…');
        expect(container.querySelector('[aria-busy="true"]')).not.toBeNull();

        act(() => finish());
        expect(screen.queryByRole('status')).not.toBeInTheDocument();
    });
});
