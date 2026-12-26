import { router } from '@inertiajs/react';
import { screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import type { TFunction } from '@/lib/i18n';
import { renderPage } from '@/test/inertia';

import { connectionDefaults, connectionPayload, connectionSchema, needsKey } from './connection-form';
import Index from './Index';
import { testResultFrom } from './test-flash';
import type { AiConnectionRow, AiProviderOption, KoneksiAiProps } from './types';

// Translations are not loaded here: missing keys show as the key itself, which the tests look for.

const PROVIDERS: AiProviderOption[] = [
    { value: 'anthropic', label: 'Satu Layanan', needsBaseUrl: false },
    { value: 'compatible', label: 'Layanan lain', needsBaseUrl: true },
];

/** Texts as their keys. */
const keys = Object.assign((key: string) => key, { has: () => false, or: (key: string) => key }) as TFunction;

function row(overrides: Partial<AiConnectionRow> = {}): AiConnectionRow {
    const id = overrides.id ?? 1;

    return {
        id,
        name: 'Utama',
        provider: 'anthropic',
        providerLabel: 'Satu Layanan',
        baseUrl: null,
        model: 'model-uji',
        timeoutSeconds: 15,
        maxTokens: 500,
        temperature: 0.3,
        active: true,
        keyStored: true,
        restedUntil: null,
        lastUsedAt: null,
        lastErrorAt: null,
        lastError: null,
        actions: {
            update: `/koneksi-ai/${id}`,
            destroy: `/koneksi-ai/${id}`,
            test: `/koneksi-ai/${id}/tes`,
        },
        ...overrides,
    };
}

function render(overrides: Partial<KoneksiAiProps> = {}) {
    const props: KoneksiAiProps = {
        title: 'Koneksi AI',
        description: '',
        enabled: true,
        connections: [row(), row({ id: 2, name: 'Cadangan' })],
        providers: PROVIDERS,
        restMinutes: 5,
        actions: {
            store: '/koneksi-ai',
            reorder: '/koneksi-ai/urutan',
            settings: '/pengaturan-platform#pengaturan-ai',
        },
        ...overrides,
    };

    return renderPage(
        'Platform/KoneksiAi/Index',
        Index,
        { ...sharedProps(), ...props, breadcrumbs: [] },
        '/koneksi-ai',
    );
}

afterEach(() => vi.restoreAllMocks());

describe('Platform/KoneksiAi', () => {
    it('lists the connections with their state and links to the platform switch', async () => {
        await render({
            connections: [
                row({
                    restedUntil: '2027-01-05T03:00:00Z',
                    lastError: 'Saldo habis',
                    lastErrorAt: '2027-01-05T02:55:00Z',
                }),
                row({ id: 2, name: 'Cadangan', active: false, keyStored: false, baseUrl: 'https://ai.contoh.com/v1' }),
            ],
        });

        const list = screen.getByRole('list', { name: 'PlatformAi.list.label' });
        const [first, second] = within(list).getAllByRole('listitem');
        expect(within(first!).getByText(/PlatformAi.list.resting/)).toBeInTheDocument();
        expect(within(first!).getByText('Saldo habis')).toBeInTheDocument();
        expect(within(first!).getByText('PlatformAi.list.keyStored')).toBeInTheDocument();
        expect(within(second!).getByText('PlatformAi.list.keyMissing')).toBeInTheDocument();
        expect(within(second!).getByText('https://ai.contoh.com/v1')).toBeInTheDocument();
        expect(within(second!).getByRole('switch')).not.toBeChecked();
        expect(screen.getByText('PlatformAi.status.on')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'PlatformAi.status.settings' })).toHaveAttribute(
            'href',
            '/pengaturan-platform#pengaturan-ai',
        );
    });

    it('says when AI is off, when nothing is active, and when the list is empty', async () => {
        const off = await render({ enabled: false });
        expect(screen.getByText('PlatformAi.status.off')).toBeInTheDocument();
        off.unmount();

        const none = await render({ connections: [row({ active: false })] });
        expect(screen.getByText('PlatformAi.status.noneActive')).toBeInTheDocument();
        none.unmount();

        await render({ connections: [] });
        expect(screen.getByText('PlatformAi.list.emptyTitle')).toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'PlatformAi.add' })).toBeInTheDocument();
    });

    it('sends only what changes: the switch, the full order, a test', async () => {
        const put = vi.spyOn(router, 'put').mockImplementation(() => undefined);
        const post = vi.spyOn(router, 'post').mockImplementation(() => undefined);
        await render();

        await userEvent.click(screen.getAllByRole('switch')[0]!);
        expect(put).toHaveBeenLastCalledWith('/koneksi-ai/1', { is_active: false }, expect.anything());

        await userEvent.click(screen.getByRole('button', { name: 'Pindah ke bawah: Utama' }));
        expect(put).toHaveBeenLastCalledWith('/koneksi-ai/urutan', { ids: [2, 1] }, expect.anything());

        await userEvent.click(screen.getAllByRole('button', { name: /PlatformAi.test.label/ })[1]!);
        expect(post).toHaveBeenLastCalledWith('/koneksi-ai/1/tes', {}, expect.anything());
        expect(screen.getByRole('button', { name: 'PlatformAi.test.running' })).toBeInTheDocument();
    });

    it('opens the form with an empty key field and a word that one is saved', async () => {
        await render();
        await userEvent.click(screen.getAllByRole('button', { name: /PlatformAi.list.editLabel/ })[0]!);

        const panel = screen.getByRole('dialog');
        const key = within(panel).getByLabelText(/PlatformAi.form.key/);
        expect(key).toHaveValue('');
        expect(key).toHaveAttribute('type', 'password');
        expect(within(panel).getByText('PlatformAi.form.keyKeep')).toBeInTheDocument();
        expect(within(panel).queryByLabelText(/PlatformAi.form.baseUrl/)).not.toBeInTheDocument();
    });

    it('asks for the key again when the service or the address changes', () => {
        const saved = row({ provider: 'compatible', baseUrl: 'https://ai.contoh.com/v1' });

        expect(needsKey(PROVIDERS, null, { provider: 'anthropic', base_url: '' })).toBe(true);
        expect(needsKey(PROVIDERS, saved, { provider: 'compatible', base_url: 'https://ai.contoh.com/v1/' })).toBe(
            false,
        );
        expect(needsKey(PROVIDERS, saved, { provider: 'compatible', base_url: 'https://ai.lain.com/v1' })).toBe(true);
        expect(needsKey(PROVIDERS, saved, { provider: 'anthropic', base_url: '' })).toBe(true);

        const schema = connectionSchema(keys, PROVIDERS, saved);
        const result = schema.safeParse({ ...connectionDefaults(saved), base_url: 'https://ai.lain.com/v1' });
        expect(result.error?.issues.map((issue) => [issue.path[0], issue.message])).toEqual([
            ['api_key', 'PlatformAi.validation.keyNeeded'],
        ]);
    });

    it('leaves an empty key out and sends numbers as numbers', () => {
        const values = connectionDefaults(row());
        expect(values.temperature).toBe('0,3');
        expect(connectionPayload(values, PROVIDERS)).toEqual({
            name: 'Utama',
            provider: 'anthropic',
            base_url: null,
            model: 'model-uji',
            timeout_seconds: 15,
            max_tokens: 500,
            temperature: 0.3,
            is_active: true,
        });
        expect(connectionPayload({ ...values, api_key: 'kunci-baru' }, PROVIDERS)).toHaveProperty(
            'api_key',
            'kunci-baru',
        );
    });

    it('reads the test result from the flash only in its own shape', () => {
        const aiTest = { id: 1, ok: true, message: 'Berhasil', detail: null };
        expect(testResultFrom({ aiTest })).toEqual(aiTest);
        expect(testResultFrom({ aiTest: { id: '1' } })).toBeNull();
        expect(testResultFrom({})).toBeNull();
        expect(testResultFrom(null)).toBeNull();
    });
});
