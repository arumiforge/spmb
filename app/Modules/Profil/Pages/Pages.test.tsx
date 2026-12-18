import { router } from '@inertiajs/react';
import { screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import * as passkey from '@/lib/passkey';
import { renderPage } from '@/test/inertia';

import Index from './Index';
import type { ProfilProps } from './types';

// Translations are not loaded here: missing keys show as the key itself, which the tests look for.

function props(overrides: Partial<ProfilProps> = {}): ProfilProps {
    return {
        title: 'Profil Saya',
        description: 'Data akun Anda.',
        breadcrumbs: [{ label: 'Profil Saya' }],
        canChangeSecurity: true,
        twoFactor: { enabled: false, required: false, recoveryLeft: 0 },
        passkeys: [],
        actions: {
            update: '/profil',
            password: '/profil/kata-sandi',
            twoFactorSetup: '/atur-verifikasi',
            recoveryCodes: '/profil/verifikasi/kode-cadangan',
            twoFactorDisable: '/profil/verifikasi',
            passkeyOptions: '/profil/passkey/opsi',
            passkeyStore: '/profil/passkey',
            passkeyDestroy: '/profil/passkey',
        },
        ...overrides,
    };
}

async function render(overrides: Partial<ProfilProps> = {}, shared = sharedProps()) {
    await renderPage('Profil/Index', Index, { ...shared, ...props(overrides) }, '/profil');
}

afterEach(() => {
    vi.restoreAllMocks();
});

describe('Profil/Index', () => {
    it('shows the account data and saves the name', async () => {
        const visit = vi.spyOn(router, 'visit').mockImplementation(() => undefined);
        await render();

        expect(screen.getByText('ani')).toBeInTheDocument();
        expect(screen.getByText('ani@contoh.test')).toBeInTheDocument();
        expect(screen.getByText('Panitia')).toBeInTheDocument();
        expect(screen.getByText('Profil.loginHintStaff')).toBeInTheDocument();

        const name = screen.getByLabelText('Profil.name');
        await userEvent.clear(name);
        await userEvent.type(name, 'Ani W.');
        await userEvent.click(screen.getByRole('button', { name: 'Profil.saveName' }));

        expect(visit).toHaveBeenCalledWith(
            '/profil',
            expect.objectContaining({ method: 'put', data: { name: 'Ani W.' } }),
        );
    });

    it('shows the platform hint and an empty email for a Platform Admin', async () => {
        await render(
            {},
            sharedProps({
                auth: {
                    user: {
                        id: 9,
                        name: 'Raka',
                        username: 'raka',
                        email: null,
                        isSupport: false,
                        isPlatform: true,
                        roles: [],
                    },
                },
            }),
        );

        expect(screen.getByText('Profil.loginHintPlatform')).toBeInTheDocument();
        expect(screen.getByText('Profil.empty')).toBeInTheDocument();
    });

    it('changes the password with the current one', async () => {
        const visit = vi.spyOn(router, 'visit').mockImplementation(() => undefined);
        await render();

        await userEvent.type(screen.getByLabelText('Profil.currentPassword'), 'lama-sekali');
        await userEvent.type(screen.getByLabelText('Profil.newPassword'), 'baru-sekali');
        await userEvent.type(screen.getByLabelText('Profil.confirmPassword'), 'baru-sekali');
        await userEvent.click(screen.getByRole('button', { name: 'Profil.savePassword' }));

        expect(visit).toHaveBeenCalledWith(
            '/profil/kata-sandi',
            expect.objectContaining({
                method: 'put',
                data: {
                    current_password: 'lama-sekali',
                    password: 'baru-sekali',
                    password_confirmation: 'baru-sekali',
                },
            }),
        );
        expect(document.getElementById('kata-sandi')).not.toBeNull();
    });

    it('links to the set-up page when two-step verification is off', async () => {
        await render();

        expect(screen.getByText('Profil.twoFactorOff')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Profil.twoFactorEnable' })).toHaveAttribute(
            'href',
            '/atur-verifikasi',
        );
    });

    it('asks for the password before new recovery codes and before turning it off', async () => {
        const visit = vi.spyOn(router, 'visit').mockImplementation(() => undefined);
        await render({ twoFactor: { enabled: true, required: false, recoveryLeft: 6 } });

        expect(screen.getByText('Profil.twoFactorOn')).toBeInTheDocument();
        expect(screen.getByText('Profil.recoveryLeft')).toBeInTheDocument();

        await userEvent.click(screen.getByRole('button', { name: 'Profil.recoveryButton' }));
        let dialog = await screen.findByRole('dialog');
        await userEvent.type(within(dialog).getByLabelText('Profil.confirmPasswordLabel'), 'password');
        await userEvent.click(within(dialog).getByRole('button', { name: 'Profil.recoveryButton' }));
        expect(visit).toHaveBeenLastCalledWith(
            '/profil/verifikasi/kode-cadangan',
            expect.objectContaining({ method: 'post', data: { password: 'password' } }),
        );

        await userEvent.click(within(dialog).getByRole('button', { name: 'Profil.cancel' }));
        await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument());

        await userEvent.click(screen.getByRole('button', { name: 'Profil.disableTitle' }));
        dialog = await screen.findByRole('dialog');
        await userEvent.type(within(dialog).getByLabelText('Profil.confirmPasswordLabel'), 'password');
        await userEvent.click(within(dialog).getByRole('button', { name: 'Profil.disableButton' }));
        expect(visit).toHaveBeenLastCalledWith(
            '/profil/verifikasi',
            expect.objectContaining({ method: 'delete', data: { password: 'password' } }),
        );
    });

    it('offers no way to turn off a required two-step verification', async () => {
        await render({ twoFactor: { enabled: true, required: true, recoveryLeft: 8 } });

        expect(screen.getByText('Profil.twoFactorRequired')).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: 'Profil.disableTitle' })).not.toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'Profil.recoveryButton' })).toBeInTheDocument();
    });

    it('lists passkeys and removes one after confirming', async () => {
        const destroy = vi.spyOn(router, 'delete').mockImplementation(() => undefined);
        await render({
            passkeys: [
                { id: 4, name: 'Laptop kantor', createdAt: '2026-12-01T03:00:00Z', lastUsedAt: null },
                { id: 5, name: 'Ponsel', createdAt: '2026-12-02T03:00:00Z', lastUsedAt: '2026-12-10T03:00:00Z' },
            ],
        });

        expect(screen.getByText('Laptop kantor')).toBeInTheDocument();
        expect(screen.getByText(/Profil\.passkeyNeverUsed/)).toBeInTheDocument();
        expect(screen.getByText(/Profil\.passkeyLastUsed/)).toBeInTheDocument();

        await userEvent.click(screen.getAllByRole('button', { name: 'Profil.passkeyRemoveLabel' })[0]!);
        const dialog = await screen.findByRole('alertdialog');
        await userEvent.click(within(dialog).getByRole('button', { name: 'Profil.passkeyRemove' }));

        await waitFor(() =>
            expect(destroy).toHaveBeenCalledWith(
                '/profil/passkey/4',
                expect.objectContaining({ preserveScroll: true }),
            ),
        );
    });

    it('adds a passkey and reloads the list', async () => {
        const register = vi
            .spyOn(passkey, 'registerPasskey')
            .mockResolvedValue({ id: 7, name: 'Laptop', message: 'Passkey sudah ditambahkan.' });
        const reload = vi.spyOn(router, 'reload').mockImplementation(() => undefined);
        await render();

        expect(screen.getByText('Profil.passkeyEmpty')).toBeInTheDocument();
        await userEvent.type(screen.getByLabelText('Profil.passkeyName'), 'Laptop');
        await userEvent.click(screen.getByRole('button', { name: 'Profil.passkeyAdd' }));

        await waitFor(() => expect(reload).toHaveBeenCalledWith({ only: ['passkeys'] }));
        expect(register).toHaveBeenCalledWith({ options: '/profil/passkey/opsi', store: '/profil/passkey' }, 'Laptop');
    });

    it('explains why a passkey was not added', async () => {
        const register = vi
            .spyOn(passkey, 'registerPasskey')
            .mockRejectedValueOnce(new passkey.PasskeyError('cancelled'))
            .mockRejectedValueOnce(new passkey.PasskeyError('unsupported'))
            .mockRejectedValueOnce(new passkey.PasskeyError('refused', 'Langkah passkey sudah kedaluwarsa.'))
            .mockRejectedValueOnce(new Error('network'));
        await render();

        await userEvent.type(screen.getByLabelText('Profil.passkeyName'), 'Laptop');
        const add = screen.getByRole('button', { name: 'Profil.passkeyAdd' });

        for (const message of [
            'Profil.passkeyCancelled',
            'Profil.passkeyUnsupported',
            'Langkah passkey sudah kedaluwarsa.',
            'Profil.passkeyFailed',
        ]) {
            await userEvent.click(add);
            expect(await screen.findByText(message)).toBeInTheDocument();
        }
        expect(register).toHaveBeenCalledTimes(4);
    });

    it('shows a support user the account data only', async () => {
        await render(
            { canChangeSecurity: false },
            sharedProps({
                auth: {
                    user: {
                        id: 3,
                        name: 'Tim Dukungan',
                        username: null,
                        email: null,
                        isSupport: true,
                        isPlatform: false,
                        roles: ['Admin Sekolah'],
                    },
                },
            }),
        );

        expect(screen.getByText('Profil.supportNotice')).toBeInTheDocument();
        const account = document.querySelector<HTMLElement>('[data-slot="profil-account"]')!;
        expect(within(account).getByText('Tim Dukungan')).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: 'Profil.saveName' })).not.toBeInTheDocument();
        expect(screen.queryByText('Profil.passwordTitle')).not.toBeInTheDocument();
        expect(screen.queryByText('Profil.twoFactorTitle')).not.toBeInTheDocument();
        expect(screen.queryByText('Profil.passkeyTitle')).not.toBeInTheDocument();
    });
});
