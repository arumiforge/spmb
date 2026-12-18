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
import { temporaryPasswordFrom } from './temporary-password';
import type { AdminAbilities, AdminAccount, AdminRow, FormProps, IndexProps } from './types';

// Translations are not loaded here: missing keys show as the key itself, which the tests look for.

function row(overrides: Partial<AdminRow> = {}): AdminRow {
    return {
        id: 2,
        name: 'Rina Lestari',
        email: 'rina@contoh.id',
        active: true,
        twoFactor: true,
        passkeys: 0,
        lastLoginAt: null,
        isSelf: false,
        ...overrides,
    };
}

function table(rows: AdminRow[]): TableResult<AdminRow> {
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

function account(overrides: Partial<AdminAccount> = {}, abilities: Partial<AdminAbilities> = {}): AdminAccount {
    return {
        ...row({ id: 5, name: 'Budi Santoso', email: 'budi@contoh.id', passkeys: 1 }),
        abilities: {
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
        breadcrumbs: [{ label: 'Admin platform', url: '/admin-platform' }, { label: 'Tambah admin' }],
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

describe('Platform/AdminPlatform/Index', () => {
    const props: IndexProps = {
        admins: table([
            row({ id: 1, name: 'Ani Wijaya', isSelf: true, passkeys: 2, lastLoginAt: '2026-12-01T08:00:00+07:00' }),
            row({ twoFactor: false }),
            row({ id: 3, name: 'Dewi', active: false }),
        ]),
        breadcrumbs: [{ label: 'Admin platform' }],
    };

    it('lists admins with status, two-step verification, passkeys and a manage link', async () => {
        await renderPage(
            'Platform/AdminPlatform/Index',
            Index,
            { ...sharedProps(), title: 'Admin platform', ...props },
            '/admin-platform',
        );

        const rows = within(screen.getByRole('table')).getAllByRole('row');
        expect(rows).toHaveLength(4);
        expect(within(nth(rows, 1)).getByText('Ani Wijaya')).toBeInTheDocument();
        expect(within(nth(rows, 1)).getByText('AdminPlatform.you')).toBeInTheDocument();
        expect(within(nth(rows, 1)).getByText('AdminPlatform.list.passkeyCount')).toBeInTheDocument();
        expect(within(nth(rows, 1)).getByText('AdminPlatform.status.twoFactorOn')).toBeInTheDocument();
        expect(within(nth(rows, 2)).getByText('AdminPlatform.status.twoFactorOff')).toBeInTheDocument();
        expect(within(nth(rows, 2)).getByText('AdminPlatform.list.noPasskeys')).toBeInTheDocument();
        expect(within(nth(rows, 2)).getByText('AdminPlatform.list.neverLoggedIn')).toBeInTheDocument();
        expect(within(nth(rows, 2)).getByRole('link', { name: 'AdminPlatform.list.editLabel' })).toHaveAttribute(
            'href',
            '/admin-platform/2/ubah',
        );
        expect(within(nth(rows, 3)).getByText('AdminPlatform.status.inactive')).toBeInTheDocument();

        expect(screen.getByRole('link', { name: 'AdminPlatform.add' })).toHaveAttribute(
            'href',
            '/admin-platform/tambah',
        );
    });
});

describe('Platform/AdminPlatform/Form', () => {
    it('checks a new admin in the browser before sending it', async () => {
        const visit = vi.spyOn(router, 'visit').mockImplementation(() => undefined);
        const user = userEvent.setup();
        await renderPage(
            'Platform/AdminPlatform/Form',
            Form,
            { ...sharedProps(), ...formProps() },
            '/admin-platform/tambah',
        );

        expect(screen.queryByText('AdminPlatform.actions.title')).not.toBeInTheDocument();

        await user.click(screen.getByRole('button', { name: 'AdminPlatform.form.create' }));
        expect(await screen.findByText('AdminPlatform.validation.nameRequired')).toBeInTheDocument();
        expect(screen.getByText('AdminPlatform.validation.emailRequired')).toBeInTheDocument();
        expect(visit).not.toHaveBeenCalled();

        await user.type(screen.getByLabelText(/AdminPlatform\.fields\.name/), ' Rina Lestari ');
        await user.type(screen.getByLabelText(/AdminPlatform\.fields\.email/), 'Rina@Contoh.ID');
        await user.click(screen.getByRole('button', { name: 'AdminPlatform.form.create' }));

        await waitFor(() => expect(visit).toHaveBeenCalled());
        expect(firstVisit(visit).url).toBe('/admin-platform');
        expect(firstVisit(visit).options).toMatchObject({
            method: 'post',
            data: { name: 'Rina Lestari', email: 'rina@contoh.id' },
        });
    });

    it('saves changes with PUT and asks before deactivating another admin', async () => {
        const visit = vi.spyOn(router, 'visit').mockImplementation(() => undefined);
        const user = userEvent.setup();
        await renderPage(
            'Platform/AdminPlatform/Form',
            Form,
            { ...sharedProps(), ...formProps({ account: account() }) },
            '/admin-platform/5/ubah',
        );

        expect(screen.getByRole('button', { name: 'AdminPlatform.actions.resetPassword' })).toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'AdminPlatform.actions.disableTwoFactor' })).toBeInTheDocument();

        await user.click(screen.getByRole('button', { name: 'AdminPlatform.actions.deactivate' }));
        const dialog = await screen.findByRole('alertdialog');
        expect(within(dialog).getByText('AdminPlatform.actions.deactivateTitle')).toBeInTheDocument();
        await user.click(within(dialog).getByRole('button', { name: 'AdminPlatform.actions.deactivate' }));

        await waitFor(() => expect(visit).toHaveBeenCalled());
        expect(firstVisit(visit).url).toBe('/admin-platform/5/nonaktifkan');
        expect(firstVisit(visit).options.method).toBe('post');

        visit.mockClear();
        await user.click(screen.getByRole('button', { name: 'AdminPlatform.form.save' }));
        await waitFor(() => expect(visit).toHaveBeenCalled());
        expect(firstVisit(visit).url).toBe('/admin-platform/5');
        expect(firstVisit(visit).options).toMatchObject({
            method: 'put',
            data: { name: 'Budi Santoso', email: 'budi@contoh.id' },
        });
    });

    it('explains why one’s own account cannot be changed here', async () => {
        const own = account(
            { isSelf: true },
            {
                deactivate: denied('Anda tidak bisa menonaktifkan akun Anda sendiri.'),
                resetPassword: denied('Atur keamanan akun Anda di halaman Akun saya.'),
                disableTwoFactor: denied('Atur keamanan akun Anda di halaman Akun saya.'),
            },
        );
        await renderPage(
            'Platform/AdminPlatform/Form',
            Form,
            { ...sharedProps(), ...formProps({ account: own }) },
            '/admin-platform/5/ubah',
        );

        expect(screen.queryByRole('button', { name: 'AdminPlatform.actions.deactivate' })).not.toBeInTheDocument();
        expect(screen.queryByRole('button', { name: 'AdminPlatform.actions.resetPassword' })).not.toBeInTheDocument();
        expect(screen.getByText('Anda tidak bisa menonaktifkan akun Anda sendiri.')).toBeInTheDocument();
        expect(screen.getAllByText('Atur keamanan akun Anda di halaman Akun saya.')).toHaveLength(1);
    });
});

describe('temporaryPasswordFrom', () => {
    it('reads the one-time flash and ignores anything else', () => {
        expect(temporaryPasswordFrom({ temporaryPassword: { name: 'Budi', password: 'Sementara-1234ab' } })).toEqual({
            name: 'Budi',
            password: 'Sementara-1234ab',
        });
        expect(temporaryPasswordFrom({})).toBeNull();
        expect(temporaryPasswordFrom({ temporaryPassword: 'x' })).toBeNull();
    });
});
