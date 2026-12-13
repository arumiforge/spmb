import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import Petakan from './Petakan';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    Referensi: {
        mapSearch: 'Cari sekolah',
        mapSubmit: 'Petakan ke Sekolah Ini',
        mapCandidates: '{0} sekolah ditemukan',
        mapNoCandidate: 'Belum ada sekolah yang cocok.',
        mapChosen: 'Dipilih: {0}',
        othersCount: '{0} pendaftar',
        mapAddSubmit: 'Tambah dan Petakan',
        field: { name: 'Nama sekolah' },
    },
};

const fetchMock = vi.fn();

function show() {
    setPage({
        url: '/admin/referensi/sekolah-lain/petakan?nama=SDN+1+Jati+Kulon',
        props: {
            ...sharedProps({ t }),
            typed: { name: 'SDN 1 Jati Kulon', count: 2 },
            q: 'SDN 1 Jati Kulon',
            candidates: [
                {
                    id: 4,
                    npsn: '20319001',
                    name: 'SD NEGERI 1 JATI KULON',
                    level: 'SD',
                    label: 'SD NEGERI 1 JATI KULON — Kec. Jati, Kab. Kudus',
                },
            ],
            levels: ['SD', 'MI', 'SDLB', 'SLB'],
            newSchool: { name: 'SD Negeri 1 Jati Kulon', level: 'SD', province: 'Jawa Tengah' },
            links: {
                assign: '/admin/referensi/sekolah-lain/petakan',
                add: '/admin/referensi/sekolah-lain/tambah',
                search: '/sekolah-asal/cari',
                back: '/admin/referensi/sekolah-lain',
                regionSearch: null,
            },
        },
    });
    render(<Petakan />);
}

beforeEach(() => {
    router.post.mockReset();
    router.visit.mockReset();
    fetchMock.mockReset();
    vi.stubGlobal('fetch', fetchMock);
});
afterEach(() => {
    vi.unstubAllGlobals();
    resetPage();
});

describe('Referensi/Petakan', () => {
    it('maps the typed name to the chosen suggestion', async () => {
        const u = userEvent.setup();
        show();

        expect(screen.getByText('1 sekolah ditemukan')).toBeInTheDocument();
        expect(fetchMock).not.toHaveBeenCalled();
        const submit = screen.getByRole('button', { name: /Petakan ke Sekolah Ini/ });
        expect(submit).toBeDisabled();

        await u.click(screen.getByRole('radio', { name: /SD NEGERI 1 JATI KULON/ }));
        expect(screen.getByText(/Dipilih: SD NEGERI 1 JATI KULON/)).toBeInTheDocument();
        await u.click(submit);

        expect(router.post).toHaveBeenCalledWith(
            '/admin/referensi/sekolah-lain/petakan',
            { nama: 'SDN 1 Jati Kulon', school_id: 4 },
            expect.anything(),
        );
    });

    it('searches other schools once the text changes', async () => {
        const u = userEvent.setup();
        fetchMock.mockResolvedValue(
            new Response(
                JSON.stringify([
                    { id: 9, npsn: null, name: 'MI NU BANAT', level: 'MI', label: 'MI NU BANAT — Kec. Kota' },
                ]),
                {
                    status: 200,
                    headers: { 'Content-Type': 'application/json' },
                },
            ),
        );
        show();

        const search = screen.getByLabelText('Cari sekolah');
        await u.clear(search);
        await u.type(search, 'banat');

        await waitFor(() => expect(screen.getByRole('radio', { name: /MI NU BANAT/ })).toBeInTheDocument());
        expect(String(fetchMock.mock.calls.at(-1)?.[0])).toBe('/sekolah-asal/cari?q=banat');
    });

    it('adds a new school with the typed name sent along', async () => {
        const u = userEvent.setup();
        show();

        expect(screen.getByLabelText(/Nama sekolah/)).toHaveValue('SD Negeri 1 Jati Kulon');
        await u.click(screen.getByRole('button', { name: /Tambah dan Petakan/ }));

        await waitFor(() => expect(router.visit).toHaveBeenCalledTimes(1));
        expect(router.visit.mock.calls[0]![0]).toBe('/admin/referensi/sekolah-lain/tambah');
        expect(router.visit.mock.calls[0]![1]).toMatchObject({
            data: { nama: 'SDN 1 Jati Kulon', name: 'SD Negeri 1 Jati Kulon', level: 'SD', province: 'Jawa Tengah' },
        });
    });
});
