import { render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import Sekolah from './Sekolah';
import { listUrl } from './sekolah/list-url';
import { schoolPost, schoolSchema, schoolValues } from './sekolah/school-schema';
import type { SchoolRow } from './sekolah/types';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    Referensi: {
        colName: 'Nama sekolah',
        active: 'Aktif',
        inactive: 'Nonaktif',
        add: 'Tambah Sekolah',
        addTitle: 'Tambah sekolah asal',
        editTitle: 'Ubah sekolah asal',
        import: 'Impor',
        others: 'Sekolah Lain',
        othersWaiting: '{0} menunggu',
        npsnLabel: 'NPSN {0}',
        noNpsn: 'Tanpa NPSN',
        save: 'Simpan',
        deactivate: 'Nonaktifkan',
        activate: 'Aktifkan',
        deactivateAsk: 'Nonaktifkan {0}?',
        cancel: 'Batal',
        usedBy: 'Dipilih {0} pendaftar',
        npsnFormat: 'NPSN berisi 8 angka.',
        field: { name: 'Nama sekolah', npsn: 'NPSN', district: 'Kecamatan' },
        ownership: { negeri: 'Negeri', swasta: 'Swasta' },
    },
};

const school: SchoolRow = {
    id: 4,
    npsn: '20319001',
    name: 'SD NEGERI 1 JATI KULON',
    level: 'SD',
    ownership: 'negeri',
    province: 'Jawa Tengah',
    regency: 'Kab. Kudus',
    district: 'Jati',
    village: '',
    address: '',
    place: 'Kec. Jati, Kab. Kudus',
    source: 'bundled',
    active: true,
    usedBy: 2,
    links: { edit: '/admin/referensi/sekolah/4/ubah', toggle: '/admin/referensi/sekolah/4/nonaktifkan' },
};

const meta = {
    page: 1,
    perPage: 25,
    total: 1,
    lastPage: 1,
    sort: 'nama',
    q: '',
    filters: {},
    sortable: ['nama', 'npsn'],
    defaultSort: 'nama',
    perPageOptions: [25, 50],
    defaultPerPage: 25,
};

function show(props: Record<string, unknown> = {}, url = '/admin/referensi/sekolah') {
    setPage({
        url,
        props: {
            ...sharedProps({ t }),
            schools: { data: [school], meta },
            editing: null,
            options: { levels: ['SD', 'MI', 'SDLB', 'SLB'], provinces: ['Jawa Tengah'], regencies: [] },
            defaults: { province: 'Jawa Tengah' },
            unmapped: 3,
            links: {
                index: '/admin/referensi/sekolah',
                create: '/admin/referensi/sekolah/tambah',
                import: '/admin/referensi/sekolah/impor',
                others: '/admin/referensi/sekolah-lain',
                address: '/admin/referensi/alamat',
                regionSearch: null,
            },
            ...props,
        },
    });
    render(<Sekolah />);
}

// The shared mock has no router.replace (client-side visit); this page needs it.
const replace = vi.fn();
Object.assign(router, { replace });

beforeEach(() => {
    replace.mockReset();
    router.visit.mockReset();
    router.post.mockReset();
});
afterEach(() => resetPage());

describe('Referensi/Sekolah', () => {
    it('lists schools with level, NPSN, place and state, and links to the other pages', () => {
        show();

        const row = screen.getByRole('row', { name: /SD NEGERI 1 JATI KULON/ });
        expect(within(row).getByText('SD · Negeri · NPSN 20319001')).toBeInTheDocument();
        expect(within(row).getByText('Kec. Jati, Kab. Kudus')).toBeInTheDocument();
        expect(within(row).getByText('Aktif')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: /Sekolah Lain/ })).toHaveTextContent('3 menunggu');
        expect(screen.getByRole('link', { name: /Impor/ })).toHaveAttribute('href', '/admin/referensi/sekolah/impor');
    });

    it('edits a school in a dialog and posts to its address', async () => {
        const u = userEvent.setup();
        show();

        await u.click(screen.getByRole('button', { name: 'SD NEGERI 1 JATI KULON' }));
        const dialog = await screen.findByRole('dialog');
        expect(within(dialog).getByText('Ubah sekolah asal')).toBeInTheDocument();
        expect(within(dialog).getByText(/Dipilih 2 pendaftar/)).toBeInTheDocument();

        const district = within(dialog).getByLabelText(/Kecamatan/);
        await u.clear(district);
        await u.type(district, 'Kota Kudus');
        await u.click(within(dialog).getByRole('button', { name: 'Simpan' }));

        await waitFor(() => expect(router.visit).toHaveBeenCalledTimes(1));
        expect(router.visit.mock.calls[0]![0]).toBe('/admin/referensi/sekolah/4/ubah');
        expect(router.visit.mock.calls[0]![1]).toMatchObject({
            method: 'post',
            data: { name: 'SD NEGERI 1 JATI KULON', district: 'Kota Kudus', ownership: 'negeri', npsn: '20319001' },
        });
    });

    it('opens the add dialog from /tambah and checks the NPSN first', async () => {
        const u = userEvent.setup();
        show({ editing: 'new' });

        const dialog = await screen.findByRole('dialog');
        expect(within(dialog).getByText('Tambah sekolah asal')).toBeInTheDocument();
        await u.type(within(dialog).getByLabelText(/Nama sekolah/), 'SD Baru');
        await u.type(within(dialog).getByLabelText(/NPSN/), '123');
        await u.click(within(dialog).getByRole('button', { name: 'Simpan' }));

        expect(await within(dialog).findByText('NPSN berisi 8 angka.')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();
    });

    it('returns the address to the list when the dialog opened at /tambah closes', async () => {
        const u = userEvent.setup();
        show({ editing: 'new' }, '/admin/referensi/sekolah/tambah?q=jati&page=2');

        const dialog = await screen.findByRole('dialog');
        await u.click(within(dialog).getByRole('button', { name: 'Batal' }));

        await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument());
        expect(replace).toHaveBeenCalledTimes(1);
        const visit = replace.mock.calls[0]![0] as {
            url: string;
            props: (p: object) => object;
            preserveState: boolean;
        };
        expect(visit.url).toBe('/admin/referensi/sekolah?q=jati&page=2');
        expect(visit.preserveState).toBe(true);
        expect(visit.props({ editing: 'new', title: 'x' })).toEqual({ editing: null, title: 'x' });
    });

    it('leaves the address alone when the dialog closes on the list itself', async () => {
        const u = userEvent.setup();
        show();

        await u.click(screen.getByRole('button', { name: /Tambah Sekolah/ }));
        await u.click(within(await screen.findByRole('dialog')).getByRole('button', { name: 'Batal' }));

        await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument());
        expect(replace).not.toHaveBeenCalled();
    });

    it('builds the list address from edit addresses and absolute list links', () => {
        expect(listUrl('/admin/referensi/sekolah/12/ubah', 'http://spmb.test/admin/referensi/sekolah')).toBe(
            '/admin/referensi/sekolah',
        );
        expect(listUrl('/admin/referensi/sekolah?status=aktif', '/admin/referensi/sekolah')).toBeNull();
    });

    it('asks before deactivating a school', async () => {
        const u = userEvent.setup();
        show({ editing: school });

        const dialog = await screen.findByRole('dialog');
        await u.click(within(dialog).getByRole('button', { name: 'Nonaktifkan' }));
        const ask = await screen.findByRole('alertdialog');
        expect(within(ask).getByText('Nonaktifkan SD NEGERI 1 JATI KULON?')).toBeInTheDocument();
        await u.click(within(ask).getByRole('button', { name: 'Nonaktifkan' }));

        await waitFor(() =>
            expect(router.post).toHaveBeenCalledWith('/admin/referensi/sekolah/4/nonaktifkan', {}, expect.anything()),
        );
    });
});

describe('school-schema', () => {
    it('sends an unknown ownership as empty and strips spaces from the NPSN', () => {
        const values = schoolSchema((key) => key, ['SD', 'MI']).parse({
            ...schoolValues(null, 'Jawa Tengah'),
            name: ' SD Baru ',
            npsn: '2031 9001',
        });

        expect(schoolPost(values)).toMatchObject({
            name: 'SD Baru',
            npsn: '20319001',
            ownership: '',
            province: 'Jawa Tengah',
        });
    });
});
