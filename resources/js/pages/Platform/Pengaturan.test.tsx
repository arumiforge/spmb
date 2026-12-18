import { router } from '@inertiajs/react';
import { screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { renderPage } from '@/test/inertia';

import Pengaturan from './Pengaturan';
import type { PlatformSettingField, PlatformSettingGroup } from './pengaturan-form';

const t = {
    PlatformPengaturan: {
        page: {
            save: 'Simpan',
            filled: 'Tersimpan',
            empty: 'Belum diisi',
            clear: 'Hapus nilai yang tersimpan',
            none: 'Tidak diisi',
            lockedEnv: 'Diatur oleh server lewat {0}.',
            lockedServer: 'Hanya bisa diatur di server lewat {0}.',
            secretPlaceholder: 'Isi untuk mengganti',
            secretHint: 'Nilai rahasia tidak pernah ditampilkan.',
        },
    },
};

function field(
    overrides: Partial<PlatformSettingField> & Pick<PlatformSettingField, 'name' | 'label'>,
): PlatformSettingField {
    return {
        key: `platform.x.${overrides.name}`,
        hint: null,
        type: 'string',
        choices: [],
        nullable: true,
        secret: false,
        locked: null,
        env: null,
        value: '',
        filled: false,
        ...overrides,
    };
}

const groups: PlatformSettingGroup[] = [
    {
        id: 'subscription',
        title: 'Langganan',
        description: 'Masa coba dan pengingat.',
        fields: [
            field({
                name: 'trial_days',
                label: 'Lama masa coba (hari)',
                type: 'integer',
                nullable: false,
                value: '30',
            }),
            field({
                name: 'reminder_days',
                label: 'Pengingat (hari)',
                type: 'integer_list',
                nullable: false,
                value: '30, 14, 7',
            }),
            field({
                name: 'hold_during_open_wave',
                label: 'Tunda penghentian',
                type: 'boolean',
                nullable: false,
                value: true,
            }),
        ],
    },
    {
        id: 'mail',
        title: 'Email',
        description: null,
        fields: [
            field({
                name: 'host',
                label: 'Server email',
                locked: 'env',
                env: 'MAIL_HOST',
                value: 'smtp.contoh.id',
                filled: true,
            }),
            field({ name: 'username', label: 'Nama pengguna email', value: 'admin' }),
            field({
                name: 'password',
                label: 'Kata sandi email',
                type: 'secret',
                secret: true,
                value: null,
                filled: true,
            }),
        ],
    },
    {
        id: 'backup',
        title: 'Cadangan',
        description: null,
        fields: [
            field({
                name: 'stanza',
                label: 'Stanza pgBackRest',
                locked: 'server',
                env: 'BACKUP_PGBACKREST_STANZA',
                value: null,
                filled: true,
            }),
        ],
    },
];

function lastVisit(visit: { mock: { calls: Parameters<typeof router.visit>[] } }) {
    const call = visit.mock.calls.at(-1);

    return { url: call?.[0], options: call?.[1] ?? {} };
}

async function render() {
    await renderPage(
        'Platform/Pengaturan',
        Pengaturan as never,
        { ...sharedProps({ t }), groups },
        '/pengaturan-platform',
    );
}

afterEach(() => {
    vi.restoreAllMocks();
});

describe('Platform/Pengaturan', () => {
    it('shows one form per group, secrets as status only and server keys read-only', async () => {
        await render();

        expect(screen.getByRole('heading', { name: 'Langganan' })).toBeInTheDocument();
        expect(screen.getByLabelText(/Lama masa coba/)).toHaveValue(30);
        expect(screen.getByLabelText(/Pengingat/)).toHaveValue('30, 14, 7');

        const mail = screen.getByRole('form', { name: 'Email' });
        expect(within(mail).getByText('smtp.contoh.id')).toBeInTheDocument();
        expect(within(mail).getByText('Diatur oleh server lewat MAIL_HOST.')).toBeInTheDocument();
        expect(within(mail).queryByLabelText(/Server email/)).not.toBeInTheDocument();
        expect(within(mail).getByText('Tersimpan')).toBeInTheDocument();
        expect(within(mail).getByLabelText(/Kata sandi email/)).toHaveValue('');

        // A group with only server keys has no form and no save button.
        expect(screen.queryByRole('form', { name: 'Cadangan' })).not.toBeInTheDocument();
        expect(screen.getByText('Hanya bisa diatur di server lewat BACKUP_PGBACKREST_STANZA.')).toBeInTheDocument();
        expect(screen.getAllByRole('button', { name: 'Simpan' })).toHaveLength(2);
    });

    it('sends the group values to its own address', async () => {
        const visit = vi.spyOn(router, 'visit').mockImplementation(() => undefined);
        const user = userEvent.setup();
        await render();

        const subscription = screen.getByRole('form', { name: 'Langganan' });
        const days = within(subscription).getByLabelText(/Lama masa coba/);
        await user.clear(days);
        await user.type(days, '45');
        await user.click(within(subscription).getByRole('button', { name: 'Simpan' }));

        await waitFor(() => expect(visit).toHaveBeenCalled());
        expect(lastVisit(visit)).toMatchObject({
            url: '/pengaturan-platform/subscription',
            options: {
                method: 'put',
                data: {
                    values: { trial_days: '45', reminder_days: '30, 14, 7', hold_during_open_wave: true },
                    clear: {},
                },
            },
        });
    });

    it('sends a secret only when typed, and clears it when asked', async () => {
        const visit = vi.spyOn(router, 'visit').mockImplementation(() => undefined);
        const user = userEvent.setup();
        await render();

        const mail = screen.getByRole('form', { name: 'Email' });
        await user.click(within(mail).getByRole('button', { name: 'Simpan' }));
        await waitFor(() => expect(visit).toHaveBeenCalledTimes(1));
        expect(lastVisit(visit).options).toMatchObject({ data: { values: { username: 'admin' }, clear: {} } });

        await user.type(within(mail).getByLabelText(/Kata sandi email/), 'sandi-baru');
        await user.click(within(mail).getByRole('button', { name: 'Simpan' }));
        await waitFor(() => expect(visit).toHaveBeenCalledTimes(2));
        expect(lastVisit(visit).options).toMatchObject({
            data: { values: { username: 'admin', password: 'sandi-baru' }, clear: {} },
        });

        await user.click(within(mail).getByRole('checkbox', { name: 'Hapus nilai yang tersimpan' }));
        await user.click(within(mail).getByRole('button', { name: 'Simpan' }));
        await waitFor(() => expect(visit).toHaveBeenCalledTimes(3));
        expect(lastVisit(visit).options).toMatchObject({
            data: { values: { username: 'admin' }, clear: { password: true } },
        });
        expect(lastVisit(visit).options).not.toMatchObject({ data: { values: { password: expect.anything() } } });
    });
});
