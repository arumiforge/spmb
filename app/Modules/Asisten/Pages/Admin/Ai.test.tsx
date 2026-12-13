import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ComponentProps } from 'react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import Ai from './Ai';
import type { Editing, ProviderRow } from './types';

vi.mock('@inertiajs/react', async () => ({
    ...(await import('@/components/spmb/test-inertia')),
    Link: (props: ComponentProps<'a'>) => <a {...props} />,
}));

const t = {
    Asisten: {
        noEncryptionKey: 'Kunci enkripsi aplikasi belum diisi.',
        aiWidgetOff: 'Tanya Asisten belum tampil di website.',
        adminTitle: 'Tanya Asisten',
        providerAdd: 'Tambah koneksi',
        providerAddTitle: 'Tambah koneksi AI',
        providerEditTitle: 'Ubah koneksi AI',
        providerBadgeOn: 'Aktif',
        providerBadgeOff: 'Mati',
        providerBadgeResting: 'Istirahat sampai {0}',
        providerTest: 'Tes koneksi',
        providerTurnOff: 'Matikan',
        providerTurnOn: 'Nyalakan',
        providerSave: 'Simpan koneksi',
        keySaved: 'API key tersimpan',
        fieldName: 'Nama koneksi',
        fieldBaseUrl: 'Alamat dasar (base URL)',
        fieldModel: 'Model',
        fieldApiKey: 'API key',
        fieldApiKeyHelpKeep: 'API key sudah tersimpan.',
        apiKeyRequired: 'API key wajib diisi.',
        baseUrlHttps: 'Alamat dasar harus diawali https://.',
        fieldDailyVisitorLimit: 'Jawaban AI per pengunjung per hari',
        numberBetween: 'Isi angka {0} sampai {1}.',
        save: 'Simpan',
        actionsFor: 'Pilihan untuk {0}',
        edit: 'Ubah',
        delete: 'Hapus',
    },
    App: { cancel: 'Batal' },
};

const provider = (id: number, name: string, overrides: Partial<ProviderRow> = {}): ProviderRow => ({
    id,
    name,
    baseUrl: 'https://api.example.test/v1',
    model: 'gpt-mini',
    active: true,
    state: 'on',
    restingTo: null,
    meta: 'batas waktu 20 detik',
    lastUsed: null,
    lastError: null,
    keySaved: true,
    values: {
        name,
        base_url: 'https://api.example.test/v1',
        model: 'gpt-mini',
        api_key: '',
        timeout_seconds: '20',
        max_tokens: '400',
        temperature: '0.30',
        is_active: true,
    },
    links: {
        update: `/admin/asisten/ai/koneksi/${id}/ubah`,
        toggle: `/admin/asisten/ai/koneksi/${id}/aktifkan`,
        test: `/admin/asisten/ai/koneksi/${id}/tes`,
        delete: `/admin/asisten/ai/koneksi/${id}/hapus`,
    },
    ...overrides,
});

const providers = [provider(1, 'Utama'), provider(2, 'Cadangan', { state: 'resting', restingTo: '1 Des 09.00' })];

function show(options: { editing?: Editing; hasKey?: boolean; widgetOn?: boolean } = {}) {
    setPage({
        props: {
            ...sharedProps({ t }),
            values: {
                aiEnabled: true,
                dailyVisitorLimit: '10',
                dailySiteLimit: '300',
                perMinuteLimit: '5',
                maxLength: '300',
                extraInstructions: '',
            },
            limits: {
                dailyVisitorLimit: { min: 0, max: 1000 },
                dailySiteLimit: { min: 0, max: 100000 },
                perMinuteLimit: { min: 1, max: 60 },
                maxLength: { min: 50, max: 1000 },
            },
            providers,
            editing: options.editing ?? null,
            usedToday: 12,
            widgetOn: options.widgetOn ?? true,
            hasKey: options.hasKey ?? true,
            how: ['API key disimpan terenkripsi.'],
            newValues: {
                name: '',
                base_url: 'https://',
                model: '',
                api_key: '',
                timeout_seconds: '20',
                max_tokens: '400',
                temperature: '0.30',
                is_active: true,
            },
            links: {
                action: '/admin/asisten/ai',
                create: '/admin/asisten/ai/koneksi/tambah',
                order: '/admin/asisten/ai/koneksi/urutkan',
                widget: '/admin/asisten',
            },
        },
    });
    render(<Ai />);
}

afterEach(() => {
    resetPage();
    vi.clearAllMocks();
});

describe('Asisten Ai page', () => {
    it('warns about a missing encryption key and a hidden widget', () => {
        show({ hasKey: false, widgetOn: false });
        expect(screen.getByText('Kunci enkripsi aplikasi belum diisi.')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Tanya Asisten' })).toHaveAttribute('href', '/admin/asisten');
    });

    it('lists the connections with their state and only says the key is saved', () => {
        show();
        expect(screen.getByText('Istirahat sampai 1 Des 09.00')).toBeInTheDocument();
        expect(screen.getAllByText(/API key tersimpan/)).toHaveLength(2);
    });

    it('saves a new order and runs the test from the menu', async () => {
        show();
        await userEvent.click(screen.getByRole('button', { name: 'Pindah ke bawah: Utama' }));
        expect(router.post).toHaveBeenCalledWith(
            '/admin/asisten/ai/koneksi/urutkan',
            { ids: ['2', '1'] },
            { preserveScroll: true, preserveState: true },
        );

        await userEvent.click(screen.getByRole('button', { name: 'Pilihan untuk Utama' }));
        await userEvent.click(screen.getByRole('menuitem', { name: 'Tes koneksi' }));
        expect(router.post).toHaveBeenCalledWith('/admin/asisten/ai/koneksi/1/tes', {}, { preserveScroll: true });
    });

    it('checks the limits before saving the settings', async () => {
        show();
        const limit = screen.getByRole('textbox', { name: /Jawaban AI per pengunjung/ });
        await userEvent.clear(limit);
        await userEvent.type(limit, '5000');
        await userEvent.click(screen.getByRole('button', { name: /^Simpan$/ }));
        expect(await screen.findByText('Isi angka 0 sampai 1000.')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();
    });

    it('needs a key and an https address for a new connection', async () => {
        show({ editing: 'new' });
        const dialog = screen.getByRole('dialog', { name: 'Tambah koneksi AI' });

        await userEvent.type(within(dialog).getByRole('textbox', { name: /Nama koneksi/ }), 'Utama');
        const base = within(dialog).getByRole('textbox', { name: /Alamat dasar/ });
        await userEvent.clear(base);
        await userEvent.type(base, 'http://api.example.test/v1');
        await userEvent.type(within(dialog).getByRole('textbox', { name: /^Model/ }), 'gpt-mini');
        await userEvent.click(within(dialog).getByRole('button', { name: /Simpan koneksi/ }));

        expect(await within(dialog).findByText('API key wajib diisi.')).toBeInTheDocument();
        expect(within(dialog).getByText('Alamat dasar harus diawali https://.')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();
    });

    it('keeps the saved key when the field stays empty', async () => {
        show({ editing: 2 });
        const dialog = screen.getByRole('dialog', { name: 'Ubah koneksi AI' });
        expect(within(dialog).getByText('API key sudah tersimpan.')).toBeInTheDocument();

        await userEvent.click(within(dialog).getByRole('button', { name: /Simpan koneksi/ }));
        expect(router.visit).toHaveBeenCalledWith(
            '/admin/asisten/ai/koneksi/2/ubah',
            expect.objectContaining({ data: expect.objectContaining({ name: 'Cadangan', api_key: '' }) }),
        );
    });
});
