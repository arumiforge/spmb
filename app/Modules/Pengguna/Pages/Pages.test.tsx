import { router } from '@inertiajs/react';
import { screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import type { TableResult } from '@/lib/table-query';
import '@/components/spmb/test-dom';
import { renderPage } from '@/test/inertia';

import Form from './Form';
import Index from './Index';
import Keamanan from './Keamanan';
import type { Account, AccountAbilities, FormProps, IndexProps, KeamananProps, RoleOption, UserRow } from './types';

// Translations are not loaded here: missing keys show as the key itself, which the tests look for.

const roleOptions: RoleOption[] = [
    { value: 'admin-sekolah', label: 'Admin Sekolah', description: 'Mengatur sekolah.', locked: false },
    { value: 'panitia', label: 'Panitia', description: 'Memeriksa pendaftaran.', locked: false },
];

function row(overrides: Partial<UserRow> = {}): UserRow {
    return {
        id: 2,
        name: 'Rina Lestari',
        username: 'rina',
        email: null,
        roles: ['Panitia'],
        active: true,
        twoFactor: false,
        interview: 'none',
        lastLoginAt: null,
        isSelf: false,
        canEdit: true,
        ...overrides,
    };
}

function table(rows: UserRow[]): TableResult<UserRow> {
    return {
        data: rows,
        meta: {
            page: 1,
            perPage: 25,
            total: rows.length,
            lastPage: 1,
            sort: 'name',
            q: '',
            filters: {},
            sortable: ['name', 'lastLoginAt'],
            defaultSort: 'name',
            perPageOptions: [25, 50, 100],
            defaultPerPage: 25,
        },
    };
}

const allowed = { allowed: true, reason: null };
const denied = (reason: string) => ({ allowed: false, reason });

function account(overrides: Partial<Account> = {}, abilities: Partial<AccountAbilities> = {}): Account {
    return {
        id: 5,
        name: 'Budi Santoso',
        username: 'budi',
        email: 'budi@contoh.sch.id',
        roles: ['panitia'],
        roleLabels: ['Panitia'],
        active: true,
        twoFactor: true,
        interview: 'view',
        lastLoginAt: '2026-12-01T08:00:00+07:00',
        isSelf: false,
        abilities: {
            update: allowed,
            roles: allowed,
            interview: allowed,
            deactivate: allowed,
            activate: denied('Akun ini sudah aktif.'),
            resetPassword: allowed,
            disableTwoFactor: allowed,
            ...abilities,
        },
        ...overrides,
    };
}

function formProps(overrides: Partial<FormProps> = {}): FormProps {
    return {
        account: null,
        roleOptions,
        canSetInterview: true,
        limitReached: false,
        limitMessage: null,
        breadcrumbs: [{ label: 'Pengguna', url: '/pengguna' }, { label: 'Tambah pengguna' }],
        ...overrides,
    };
}

function nth<T>(list: T[], index: number): T {
    const item = list[index];
    if (item === undefined) {
        throw new Error(`Nothing at ${index}.`);
    }

    return item;
}

/** URL and options of the first router.visit call. */
function firstVisit(visit: { mock: { calls: Parameters<typeof router.visit>[] } }) {
    const [url, options] = nth(visit.mock.calls, 0);

    return { url, options: options ?? {} };
}

afterEach(() => {
    vi.restoreAllMocks();
});

describe('Pengguna/Index', () => {
    const props = (overrides: Partial<IndexProps> = {}): IndexProps => ({
        users: table([
            row({ id: 1, name: 'Ani Wijaya', isSelf: true, twoFactor: true }),
            row(),
            row({ id: 3, name: 'Dewi', active: false, canEdit: false }),
        ]),
        roleOptions,
        canCreate: true,
        limitReached: false,
        canManageSecurity: true,
        breadcrumbs: [{ label: 'Pengguna' }],
        ...overrides,
    });

    it('lists accounts with roles, status, two-step verification and an edit link where allowed', async () => {
        await renderPage('Pengguna/Index', Index, { ...sharedProps(), title: 'Pengguna', ...props() }, '/pengguna');

        const table = screen.getByRole('table');
        const rows = within(table).getAllByRole('row');
        expect(rows).toHaveLength(4);
        expect(within(nth(rows, 1)).getByText('Ani Wijaya')).toBeInTheDocument();
        expect(within(nth(rows, 1)).getByText('Pengguna.you')).toBeInTheDocument();
        expect(within(nth(rows, 1)).getByText('Pengguna.status.twoFactorOn')).toBeInTheDocument();
        expect(within(nth(rows, 2)).getByRole('link', { name: 'Pengguna.list.editLabel' })).toHaveAttribute(
            'href',
            '/pengguna/2/ubah',
        );
        expect(within(nth(rows, 3)).getByText('Pengguna.status.inactive')).toBeInTheDocument();
        expect(within(nth(rows, 3)).queryByRole('link')).not.toBeInTheDocument();

        expect(screen.getByRole('link', { name: 'Pengguna.add' })).toHaveAttribute('href', '/pengguna/tambah');
        expect(screen.getByRole('link', { name: 'Pengguna.list.security' })).toHaveAttribute(
            'href',
            '/pengguna/keamanan',
        );
    });

    it('explains the plan limit and turns the add button off', async () => {
        await renderPage(
            'Pengguna/Index',
            Index,
            { ...sharedProps(), title: 'Pengguna', ...props({ limitReached: true, canManageSecurity: false }) },
            '/pengguna',
        );

        expect(screen.getByText('Pengguna.list.limitReached')).toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'Pengguna.add' })).toBeDisabled();
        expect(screen.queryByRole('link', { name: 'Pengguna.list.security' })).not.toBeInTheDocument();
    });
});

describe('Pengguna/Form', () => {
    it('checks a new account in the browser before sending it', async () => {
        const visit = vi.spyOn(router, 'visit').mockImplementation(() => undefined);
        const user = userEvent.setup();
        await renderPage('Pengguna/Form', Form, { ...sharedProps(), ...formProps() }, '/pengguna/tambah');

        expect(screen.getByRole('group', { name: 'Pengguna.fields.roles' })).toBeInTheDocument();
        expect(screen.queryByLabelText('Super Admin')).not.toBeInTheDocument();
        expect(screen.getByRole('radiogroup', { name: 'Pengguna.fields.interview' })).toBeInTheDocument();
        expect(screen.queryByText('Pengguna.actions.title')).not.toBeInTheDocument();

        await user.click(screen.getByRole('button', { name: 'Pengguna.form.create' }));
        expect(await screen.findByText('Pengguna.validation.nameRequired')).toBeInTheDocument();
        expect(screen.getByText('Pengguna.validation.usernameRequired')).toBeInTheDocument();
        expect(screen.getByText('Pengguna.validation.rolesRequired')).toBeInTheDocument();
        expect(visit).not.toHaveBeenCalled();

        await user.type(screen.getByLabelText(/Pengguna\.fields\.name/), 'Rina Lestari');
        await user.type(screen.getByLabelText(/Pengguna\.fields\.username/), 'rina');
        await user.click(screen.getByLabelText(/Panitia/));
        await user.click(screen.getByRole('radio', { name: /^Pengguna\.interview\.view\s*Pengguna/ }));
        await user.click(screen.getByRole('button', { name: 'Pengguna.form.create' }));

        await waitFor(() => expect(visit).toHaveBeenCalled());
        expect(firstVisit(visit).url).toBe('/pengguna');
        expect(firstVisit(visit).options).toMatchObject({
            method: 'post',
            data: { name: 'Rina Lestari', username: 'rina', email: null, roles: ['panitia'], interview: 'view' },
        });
    });

    it('stops at the plan limit', async () => {
        await renderPage(
            'Pengguna/Form',
            Form,
            { ...sharedProps(), ...formProps({ limitReached: true, limitMessage: 'Batas akun sudah tercapai.' }) },
            '/pengguna/tambah',
        );

        expect(screen.getByText('Batas akun sudah tercapai.')).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: 'Pengguna.form.create' })).not.toBeInTheDocument();
        expect(screen.getByLabelText(/Pengguna\.fields\.name/)).toBeDisabled();
    });

    it('locks roles and interview access on one’s own account and explains why', async () => {
        const own = account(
            { isSelf: true, twoFactor: false },
            {
                roles: denied('Anda tidak bisa mengubah peran akun Anda sendiri.'),
                interview: denied('Anda tidak bisa mengubah akses wawancara akun Anda sendiri.'),
                deactivate: denied('Anda tidak bisa menonaktifkan akun Anda sendiri.'),
                resetPassword: denied('Atur kata sandi di halaman Akun saya.'),
                disableTwoFactor: denied('Atur kata sandi di halaman Akun saya.'),
            },
        );
        await renderPage(
            'Pengguna/Form',
            Form,
            { ...sharedProps(), ...formProps({ account: own, canSetInterview: false }) },
            '/pengguna/5/ubah',
        );

        expect(screen.getByText('Anda tidak bisa mengubah peran akun Anda sendiri.')).toBeInTheDocument();
        expect(screen.getByLabelText(/Panitia/)).toBeDisabled();
        expect(screen.getByText('Pengguna.interview.ownAccount')).toBeInTheDocument();
        expect(screen.getByRole('radio', { name: /^Pengguna\.interview\.view\s*Pengguna/ })).toBeDisabled();
        expect(screen.queryByRole('button', { name: 'Pengguna.actions.deactivate' })).not.toBeInTheDocument();
        expect(screen.getByText('Anda tidak bisa menonaktifkan akun Anda sendiri.')).toBeInTheDocument();
        expect(screen.getAllByText('Atur kata sandi di halaman Akun saya.')).toHaveLength(1);
    });

    it('shows a locked Super Admin role and leaves roles out when they may not change', async () => {
        const visit = vi.spyOn(router, 'visit').mockImplementation(() => undefined);
        const user = userEvent.setup();
        await renderPage(
            'Pengguna/Form',
            Form,
            {
                ...sharedProps(),
                ...formProps({
                    account: account({ roles: ['super-admin'] }, { roles: denied('Hanya Kelola Super Admin.') }),
                    roleOptions: [{ value: 'super-admin', label: 'Super Admin', locked: true }, ...roleOptions],
                    canSetInterview: false,
                }),
            },
            '/pengguna/5/ubah',
        );

        expect(screen.getByLabelText(/Super Admin/)).toBeChecked();
        expect(screen.getByLabelText(/Super Admin/)).toBeDisabled();
        expect(screen.getByText('Pengguna.hints.superAdminLocked')).toBeInTheDocument();
        expect(screen.queryByRole('radiogroup')).not.toBeInTheDocument();

        await user.click(screen.getByRole('button', { name: 'Pengguna.form.save' }));
        await waitFor(() => expect(visit).toHaveBeenCalled());
        expect(firstVisit(visit).url).toBe('/pengguna/5');
        expect(firstVisit(visit).options.method).toBe('put');
        expect(firstVisit(visit).options.data).toEqual({
            name: 'Budi Santoso',
            username: 'budi',
            email: 'budi@contoh.sch.id',
        });
    });

    it('asks before deactivating another account', async () => {
        const visit = vi.spyOn(router, 'visit').mockImplementation(() => undefined);
        const user = userEvent.setup();
        await renderPage(
            'Pengguna/Form',
            Form,
            { ...sharedProps(), ...formProps({ account: account() }) },
            '/pengguna/5/ubah',
        );

        expect(screen.getByRole('button', { name: 'Pengguna.actions.resetPassword' })).toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'Pengguna.actions.disableTwoFactor' })).toBeInTheDocument();

        await user.click(screen.getByRole('button', { name: 'Pengguna.actions.deactivate' }));
        const dialog = await screen.findByRole('alertdialog');
        expect(within(dialog).getByText('Pengguna.actions.deactivateTitle')).toBeInTheDocument();
        await user.click(within(dialog).getByRole('button', { name: 'Pengguna.actions.deactivate' }));

        await waitFor(() => expect(visit).toHaveBeenCalled());
        expect(firstVisit(visit).url).toBe('/pengguna/5/nonaktifkan');
        expect(firstVisit(visit).options.method).toBe('post');
    });
});

describe('Pengguna/Keamanan', () => {
    const props: KeamananProps = {
        roles: [{ value: 'super-admin', label: 'Super Admin', locked: true }, ...roleOptions],
        required: ['admin-sekolah'],
        breadcrumbs: [{ label: 'Keamanan' }],
    };

    it('keeps Super Admin on, sends the chosen roles and links to support access', async () => {
        const visit = vi.spyOn(router, 'visit').mockImplementation(() => undefined);
        const user = userEvent.setup();
        await renderPage('Pengguna/Keamanan', Keamanan, { ...sharedProps(), ...props }, '/pengguna/keamanan');

        expect(screen.getByLabelText(/Super Admin/)).toBeChecked();
        expect(screen.getByLabelText(/Super Admin/)).toBeDisabled();
        expect(screen.getByLabelText(/Admin Sekolah/)).toBeChecked();
        expect(screen.getByRole('link', { name: 'Pengguna.security.supportOpen' })).toHaveAttribute(
            'href',
            '/pengguna/keamanan/akses-dukungan',
        );

        await user.click(screen.getByLabelText(/Panitia/));
        await user.click(screen.getByRole('button', { name: 'Pengguna.security.save' }));

        await waitFor(() => expect(visit).toHaveBeenCalled());
        expect(firstVisit(visit).url).toBe('/pengguna/keamanan');
        expect(firstVisit(visit).options).toMatchObject({
            method: 'put',
            data: { required: ['super-admin', 'admin-sekolah', 'panitia'] },
        });
    });
});
