import { render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import type { QueueRow } from './components/documents';
import { fotoDoc } from './components/test-fixtures';
import Periksa from './Periksa';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const row = (id: number, name: string, status: QueueRow['status'] = 'diunggah'): QueueRow => ({
    id,
    registration: { id: id + 100, number: `27110${id}`, name, url: `/admin/pendaftar/${id + 100}` },
    type: { id: 3, name: 'Pas Foto' },
    status,
    statusLabel: status === 'diunggah' ? 'Menunggu diperiksa' : 'Diterima',
    note: null,
    file: { ...fotoDoc.file!, url: `/admin/berkas/${id}/lihat` },
    review: `/admin/berkas/${id}/periksa`,
});

const meta = {
    page: 1,
    perPage: 25,
    total: 2,
    lastPage: 1,
    sort: 'dikirim',
    q: '',
    filters: {},
    sortable: ['dikirim', 'nama', 'nomor'],
    defaultSort: 'dikirim',
    perPageOptions: [10, 25],
    defaultPerPage: 25,
};

const show = (data: QueueRow[], filters: Record<string, string> = {}) =>
    setPage({
        props: {
            documents: { data, meta: { ...meta, total: data.length, filters } },
            filters: { types: [{ value: '3', label: 'Pas Foto' }], classes: [], waves: [] },
        },
    });

beforeEach(() => {
    router.visit.mockReset();
    router.get.mockReset();
});
afterEach(() => resetPage());

describe('Berkas/Periksa', () => {
    it('lists uploads with a link to the applicant and opens the review dialog', async () => {
        const user = userEvent.setup();
        show([row(1, 'Budi Santoso'), row(2, 'Citra Lestari')]);
        render(<Periksa />);

        const first = screen.getByRole('row', { name: /Budi Santoso/ });
        expect(within(first).getByRole('link', { name: 'Budi Santoso' })).toHaveAttribute(
            'href',
            '/admin/pendaftar/101',
        );
        expect(within(first).getByText('Menunggu diperiksa')).toBeInTheDocument();
        expect(within(first).getByText('foto-saya.jpg')).toBeInTheDocument();

        await user.click(within(first).getByRole('button', { name: /Berkas.actionReview/ }));
        const dialog = await screen.findByRole('dialog');
        expect(within(dialog).getByText('271101 · Budi Santoso')).toBeInTheDocument();
    });

    it('shows each upload as a card for phones with the review button', async () => {
        const user = userEvent.setup();
        show([row(1, 'Budi Santoso'), row(2, 'Citra Lestari', 'diterima')]);
        render(<Periksa />);

        const [card, done] = within(screen.getByRole('list', { name: 'Berkas.queueTable' })).getAllByRole('listitem');
        expect(within(card!).getByRole('link', { name: 'Budi Santoso' })).toHaveAttribute(
            'href',
            '/admin/pendaftar/101',
        );
        expect(within(card!).getByText('271101')).toBeInTheDocument();
        expect(within(card!).getByText('Pas Foto')).toBeInTheDocument();
        expect(within(card!).getByText('foto-saya.jpg · 240 KB')).toBeInTheDocument();
        expect(within(card!).getByText('5 Januari 2027, 08.15 WIB')).toBeInTheDocument();
        expect(within(card!).getByText('Menunggu diperiksa')).toBeInTheDocument();
        expect(within(done!).getByText('Diterima')).toBeInTheDocument();

        await user.click(within(card!).getByRole('button', { name: /Berkas.actionReview/ }));
        const dialog = await screen.findByRole('dialog');
        expect(within(dialog).getByText('271101 · Budi Santoso')).toBeInTheDocument();
    });

    it('opens the next waiting upload after a verdict', async () => {
        const user = userEvent.setup();
        show([row(1, 'Budi Santoso'), row(2, 'Citra Lestari')]);
        render(<Periksa />);

        await user.click(
            within(screen.getByRole('row', { name: /Budi Santoso/ })).getByRole('button', {
                name: /Berkas.actionReview/,
            }),
        );
        await user.click(await screen.findByRole('radio', { name: /Berkas.verdictAccept/ }));
        await user.click(screen.getByRole('button', { name: /Berkas.saveVerdict/ }));

        await waitFor(() => expect(router.visit).toHaveBeenCalled());
        const [url, options] = router.visit.mock.calls[0]!;
        expect(url).toBe('/admin/berkas/1/periksa');
        expect(options.preserveState).toBe(true);
        options.onSuccess();
        expect(await screen.findByText('271102 · Citra Lestari')).toBeInTheDocument();
    });

    it('closes the dialog after a verdict when "next" is off', async () => {
        const user = userEvent.setup();
        show([row(1, 'Budi Santoso'), row(2, 'Citra Lestari')]);
        render(<Periksa />);

        await user.click(screen.getByRole('checkbox', { name: 'Berkas.reviewNext' }));
        await user.click(
            within(screen.getByRole('row', { name: /Budi Santoso/ })).getByRole('button', {
                name: /Berkas.actionReview/,
            }),
        );
        await user.click(await screen.findByRole('radio', { name: /Berkas.verdictAccept/ }));
        await user.click(screen.getByRole('button', { name: /Berkas.saveVerdict/ }));
        await waitFor(() => expect(router.visit).toHaveBeenCalled());
        router.visit.mock.calls[0]![1].onSuccess();

        await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument());
    });

    it('says when nothing waits', () => {
        show([]);
        render(<Periksa />);

        expect(screen.getByText('Berkas.queueEmptyTitle')).toBeInTheDocument();
    });
});
