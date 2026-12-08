import { render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import Form from './Form';
import Index from './Index';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    Pengguna: {
        fullName: 'Nama lengkap',
        save: 'Simpan Data',
        roles: 'Peran',
        add: 'Tambah Pengguna',
        edit: 'Ubah',
        active: 'Aktif',
        inactive: 'Nonaktif',
        rolesRequired: 'Pilih minimal satu peran.',
        roleLocked: 'Hanya Super Admin yang bisa memberi peran ini.',
        interviewEdit: 'Melihat dan mengisi',
        interviewNone: 'Tidak bisa membuka',
        deactivate: 'Nonaktifkan Akun',
        deactivateConfirmTitle: 'Nonaktifkan akun {0}?',
        tempTitle: 'Kata sandi sementara',
    },
};

const links = {
    save: '/admin/pengguna/5/ubah',
    back: '/admin/pengguna',
    deactivate: '/admin/pengguna/5/nonaktifkan',
    activate: '/admin/pengguna/5/aktifkan',
    resetPassword: '/admin/pengguna/5/atur-ulang-kata-sandi',
    resetTwoFactor: '/admin/pengguna/5/matikan-dua-langkah',
};

const roleOptions = [
    { key: 'admin', title: 'Admin Sekolah', description: 'Mengatur sekolah', locked: false },
    { key: 'panitia', title: 'Panitia', description: 'Membantu', locked: false },
    { key: 'petugas_tes', title: 'Petugas Tes', description: 'Nilai', locked: false },
];

// The shared Inertia double has no replaceProp (used to wipe the shown-once password from history).
const replaceProp = vi.fn();
Object.assign(router, { replaceProp });

beforeEach(() => {
    replaceProp.mockReset();
    router.visit.mockReset();
    router.post.mockReset();
});
afterEach(() => resetPage());

describe('Pengguna/Index', () => {
    it('shows roles as badges, the add button and the edit link', () => {
        setPage({
            props: {
                ...sharedProps({ t }),
                users: {
                    data: [
                        {
                            id: 5,
                            name: 'Siti Aminah',
                            username: 'siti',
                            email: 'siti@contoh.sch.id',
                            roles: [
                                { key: 'panitia', title: 'Panitia' },
                                { key: 'bendahara', title: 'Bendahara' },
                            ],
                            active: true,
                            twoFactor: false,
                            lastActive: null,
                            self: false,
                            editUrl: '/admin/pengguna/5/ubah',
                        },
                    ],
                    meta: {
                        page: 1,
                        perPage: 25,
                        total: 1,
                        lastPage: 1,
                        sort: 'nama',
                        q: '',
                        filters: {},
                        sortable: ['nama', 'terakhir'],
                        defaultSort: 'nama',
                        perPageOptions: [10, 25],
                        defaultPerPage: 25,
                    },
                },
                roles: [{ value: 'panitia', label: 'Panitia' }],
                canCreate: true,
                canEdit: true,
                createUrl: '/admin/pengguna/tambah',
            },
        });
        render(<Index />);

        const row = screen.getByRole('row', { name: /Siti Aminah/ });
        expect(within(row).getByText('Panitia')).toBeInTheDocument();
        expect(within(row).getByText('Bendahara')).toBeInTheDocument();
        expect(within(row).getByText('Aktif')).toBeInTheDocument();
        expect(within(row).getByRole('link', { name: 'Ubah Siti Aminah' })).toHaveAttribute(
            'href',
            '/admin/pengguna/5/ubah',
        );
        expect(screen.getByRole('link', { name: 'Tambah Pengguna' })).toHaveAttribute('href', '/admin/pengguna/tambah');
    });
});

describe('Pengguna/Form', () => {
    const user = {
        id: 5,
        name: 'Budi',
        fullName: 'Budi',
        username: 'budi',
        email: 'budi@contoh.sch.id',
        active: true,
        twoFactor: false,
        self: false,
    };

    it('sends several roles and the interview access', async () => {
        const u = userEvent.setup();
        setPage({
            props: {
                ...sharedProps({ t }),
                user,
                roleOptions,
                selected: ['panitia'],
                interview: '',
                tempPassword: null,
                links,
            },
        });
        render(<Form />);

        await u.click(screen.getByRole('checkbox', { name: /Petugas Tes/ }));
        await u.click(screen.getByRole('radio', { name: /Melihat dan mengisi/ }));
        await u.click(screen.getByRole('button', { name: 'Simpan Data' }));

        await waitFor(() => expect(router.visit).toHaveBeenCalledTimes(1));
        expect(router.visit.mock.calls[0]![1]).toMatchObject({
            forceFormData: true,
            data: { username: 'budi', roles: ['panitia', 'petugas_tes'], wawancara: 'edit' },
        });
    });

    it('asks for at least one role', async () => {
        const u = userEvent.setup();
        setPage({
            props: {
                ...sharedProps({ t }),
                user,
                roleOptions,
                selected: ['panitia'],
                interview: '',
                tempPassword: null,
                links,
            },
        });
        render(<Form />);

        await u.click(screen.getByRole('checkbox', { name: /Panitia/ }));
        await u.click(screen.getByRole('button', { name: 'Simpan Data' }));

        expect(await screen.findByText('Pilih minimal satu peran.')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();
    });

    it('confirms before deactivating and shows the temporary password once', async () => {
        const u = userEvent.setup();
        setPage({
            props: {
                ...sharedProps({ t }),
                user,
                roleOptions,
                selected: ['panitia'],
                interview: 'view',
                tempPassword: 'Kp7w-Tq3x-Mz9d',
                links,
            },
        });
        render(<Form />);

        expect(screen.getByText('Kp7w-Tq3x-Mz9d')).toBeInTheDocument();
        expect(replaceProp).toHaveBeenCalledWith('tempPassword', null);

        await u.click(screen.getByRole('button', { name: 'Nonaktifkan Akun' }));
        const dialog = await screen.findByRole('alertdialog', { name: 'Nonaktifkan akun Budi?' });
        expect(router.post).not.toHaveBeenCalled();
        await u.click(within(dialog).getByRole('button', { name: 'Nonaktifkan Akun' }));
        expect(router.post).toHaveBeenCalledWith(
            '/admin/pengguna/5/nonaktifkan',
            {},
            expect.objectContaining({ preserveScroll: true }),
        );
    });

    it('locks the roles and the interview access on the own account and hides the account actions', () => {
        setPage({
            props: {
                ...sharedProps({ t }),
                user: { ...user, self: true },
                roleOptions,
                selected: ['admin'],
                interview: '',
                tempPassword: null,
                links,
            },
        });
        render(<Form />);

        expect(screen.getByRole('checkbox', { name: /Admin Sekolah/ })).toBeDisabled();
        expect(screen.getByRole('radio', { name: /Tidak bisa membuka/ })).toBeDisabled();
        expect(screen.queryByRole('button', { name: 'Nonaktifkan Akun' })).not.toBeInTheDocument();
    });
});
