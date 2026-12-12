import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import type { RoomRow } from './jadwal/types';
import Ruang from './Ruang';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    TesJadwal: {
        roomAdd: 'Tambah Ruang',
        roomAddTitle: 'Tambah Ruang Tes',
        roomEditTitle: 'Ubah Ruang Tes',
        roomEmptyTitle: 'Belum ada ruang tes',
        roomName: 'Nama ruang',
        roomCapacity: 'Kapasitas (kursi)',
        roomCapacityLabel: '{0} kursi',
        roomCapacityError: 'Kapasitas harus angka 1 sampai {0}.',
        roomNameTaken: 'Nama ruang ini sudah dipakai. Gunakan nama lain.',
        roomDeleteConfirm: 'Hapus ruang {0}?',
        actionsFor: 'Pilihan untuk {0}',
        edit: 'Ubah',
        delete: 'Hapus',
        deactivate: 'Nonaktifkan',
        activate: 'Aktifkan',
        save: 'Simpan',
        active: 'Aktif',
        inactive: 'Tidak aktif',
    },
};

const room = (overrides: Partial<RoomRow> = {}): RoomRow => ({
    id: 1,
    name: 'Ruang Mawar',
    capacity: 24,
    location: 'Gedung B',
    sortOrder: 1,
    active: true,
    sessions: 3,
    links: { update: '/admin/tes/ruang/1/ubah', toggle: '/admin/tes/ruang/1/nonaktifkan', delete: null },
    ...overrides,
});

function show(rooms: RoomRow[], editing: number | 'new' | null = null) {
    setPage({
        props: {
            ...sharedProps({ t }),
            rooms,
            editing,
            limits: { capacityMax: 999, nameMax: 60, locationMax: 100, orderMax: 9999 },
            links: { index: '/admin/tes/ruang', create: '/admin/tes/ruang/tambah', sessions: '/admin/tes/sesi' },
        },
    });
    render(<Ruang />);
}

afterEach(() => {
    resetPage();
    vi.clearAllMocks();
});

describe('Ruang page', () => {
    it('shows the empty state with an add button', async () => {
        show([]);
        expect(screen.getByText('Belum ada ruang tes')).toBeInTheDocument();

        await userEvent.click(screen.getAllByRole('button', { name: 'Tambah Ruang' })[1]!);
        expect(screen.getByRole('dialog', { name: 'Tambah Ruang Tes' })).toBeInTheDocument();
    });

    it('lists rooms with capacity, sessions and state', () => {
        show([room(), room({ id: 2, name: 'Aula', capacity: 40, location: '', active: false, sessions: 0 })]);
        const table = screen.getAllByRole('table')[0]!;

        expect(within(table).getByText('Ruang Mawar')).toBeInTheDocument();
        expect(within(table).getByText('Gedung B')).toBeInTheDocument();
        expect(within(table).getByText('24 kursi')).toBeInTheDocument();
        expect(within(table).getByText('Tidak aktif')).toBeInTheDocument();
    });

    it('offers delete only for a room without sessions', async () => {
        show([
            room(),
            room({
                id: 2,
                name: 'Aula',
                sessions: 0,
                links: { update: '/u/2', toggle: '/t/2', delete: '/admin/tes/ruang/2/hapus' },
            }),
        ]);

        await userEvent.click(screen.getAllByRole('button', { name: 'Pilihan untuk Ruang Mawar' })[0]!);
        expect(screen.queryByRole('menuitem', { name: 'Hapus' })).not.toBeInTheDocument();
        await userEvent.click(screen.getByRole('menuitem', { name: 'Nonaktifkan' }));
        expect(router.post).toHaveBeenCalledWith('/admin/tes/ruang/1/nonaktifkan', {}, { preserveScroll: true });

        await userEvent.click(screen.getAllByRole('button', { name: 'Pilihan untuk Aula' })[0]!);
        await userEvent.click(screen.getByRole('menuitem', { name: 'Hapus' }));
        const confirm = await screen.findByRole('alertdialog');
        expect(within(confirm).getAllByText('Hapus ruang Aula?')[0]).toBeInTheDocument();
        await userEvent.click(within(confirm).getByRole('button', { name: 'Hapus' }));
        expect(router.post).toHaveBeenCalledWith('/admin/tes/ruang/2/hapus', {}, { preserveScroll: true });
    });

    it('opens the edit dialog from the address and checks the form', async () => {
        show([room(), room({ id: 2, name: 'Aula' })], 1);
        const dialog = screen.getByRole('dialog');

        const name = within(dialog).getByRole('textbox', { name: /Nama ruang/ });
        expect(name).toHaveValue('Ruang Mawar');
        await userEvent.clear(name);
        await userEvent.type(name, 'aula');
        const capacity = within(dialog).getByRole('textbox', { name: /Kapasitas/ });
        await userEvent.clear(capacity);
        await userEvent.type(capacity, '1000');
        await userEvent.click(within(dialog).getByRole('button', { name: /Simpan/ }));

        expect(await within(dialog).findByText('Nama ruang ini sudah dipakai. Gunakan nama lain.')).toBeInTheDocument();
        expect(within(dialog).getByText('Kapasitas harus angka 1 sampai 999.')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();
    });

    it('sends a new room', async () => {
        show([room()], 'new');
        const dialog = screen.getByRole('dialog', { name: 'Tambah Ruang Tes' });

        await userEvent.type(within(dialog).getByRole('textbox', { name: /Nama ruang/ }), 'Lab Komputer');
        await userEvent.type(within(dialog).getByRole('textbox', { name: /Kapasitas/ }), '30');
        await userEvent.click(within(dialog).getByRole('button', { name: /Simpan/ }));

        expect(router.visit).toHaveBeenCalledWith(
            '/admin/tes/ruang/tambah',
            expect.objectContaining({
                method: 'post',
                data: { name: 'Lab Komputer', capacity: '30', location: '', sort_order: '2', is_active: true },
            }),
        );
    });
});
