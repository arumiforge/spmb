import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import LayananWhatsApp from './LayananWhatsApp';
import { normalisePhone } from './pengaturan/provider-schema';
import { texts } from './pengaturan/test-texts';
import type { LayananWhatsAppProps } from './pengaturan/types';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

type Props = Omit<LayananWhatsAppProps, keyof ReturnType<typeof sharedProps>>;

function show(overrides: Partial<Props> = {}) {
    const props: Props = {
        status: 'none',
        connected: false,
        device: '',
        tokenSaved: false,
        tokenHint: '',
        hasKey: true,
        values: { driver: '', token: '', device: '', batchSize: '30', pauseSeconds: '2', maxAttempts: '4' },
        limits: {
            batchSize: { min: 1, max: 200 },
            pauseSeconds: { min: 0, max: 60 },
            maxAttempts: { min: 1, max: 10 },
        },
        webhookUrl: null,
        testResult: null,
        links: {
            action: '/admin/pengaturan/layanan-whatsapp',
            removeToken: '/admin/pengaturan/layanan-whatsapp/hapus-token',
            rotate: '/admin/pengaturan/layanan-whatsapp/alamat-baru',
            test: '/admin/pengaturan/layanan-whatsapp/kirim-uji',
        },
        ...overrides,
    };
    setPage({ props: { ...sharedProps({ t: texts }), ...props } });
    render(<LayananWhatsApp />);
}

afterEach(() => {
    resetPage();
    vi.clearAllMocks();
});

describe('Pesan/LayananWhatsApp', () => {
    it('explains the fallback when no provider is connected', () => {
        show();
        expect(screen.getByTestId('provider-state')).toHaveTextContent('Belum tersambung.');
        expect(screen.getByTestId('provider-state')).toHaveTextContent('Panitia memakai tombol pesan siap kirim');
        expect(screen.getByText('Alamat dibuat saat pengaturan pertama kali disimpan.')).toBeInTheDocument();
        expect(screen.queryByLabelText(/Token perangkat Fonnte/)).not.toBeInTheDocument();
    });

    it('needs a token and a device number for Fonnte', async () => {
        show();
        await userEvent.click(screen.getByRole('radio', { name: /^Fonnte/ }));
        await userEvent.click(screen.getByRole('button', { name: /Simpan pengaturan/ }));

        expect(await screen.findByText('Isi token Fonnte.')).toBeInTheDocument();
        expect(screen.getByText('Isi nomor WhatsApp yang benar, misalnya 0812 3456 7890.')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();
    });

    it('keeps a saved token, shows only its hint and sends an empty driver as ""', async () => {
        show({
            status: 'fonnte',
            connected: true,
            device: '6281234567890',
            tokenSaved: true,
            tokenHint: 'abcd',
            values: {
                driver: 'fonnte',
                token: '',
                device: '081234567890',
                batchSize: '30',
                pauseSeconds: '2',
                maxAttempts: '4',
            },
            webhookUrl: 'https://spmb.test/pesan/webhook/fonnte/0123',
        });
        expect(screen.getByTestId('provider-state')).toHaveTextContent(
            'Tersambung ke Fonnte. Pesan dikirim otomatis dari nomor +6281234567890.',
        );
        expect(screen.getByText(/Token tersimpan \(berakhir dengan ••••abcd\)/)).toBeInTheDocument();
        expect(screen.getByDisplayValue('https://spmb.test/pesan/webhook/fonnte/0123')).toBeInTheDocument();

        await userEvent.click(screen.getByRole('button', { name: /Simpan pengaturan/ }));
        expect(router.visit).toHaveBeenCalledWith(
            '/admin/pengaturan/layanan-whatsapp',
            expect.objectContaining({
                data: expect.objectContaining({ driver: 'fonnte', token: '', device: '081234567890' }),
            }),
        );

        await userEvent.click(screen.getByRole('radio', { name: /^Tidak ada/ }));
        await userEvent.click(screen.getByRole('button', { name: /Simpan pengaturan/ }));
        expect(router.visit).toHaveBeenLastCalledWith(
            '/admin/pengaturan/layanan-whatsapp',
            expect.objectContaining({ data: expect.objectContaining({ driver: '' }) }),
        );
    });

    it('asks before a new webhook address and sends a test message', async () => {
        show({
            webhookUrl: 'https://spmb.test/pesan/webhook/fonnte/0123',
            testResult: { ok: true, text: 'Pesan uji terkirim.' },
        });
        await userEvent.click(screen.getByRole('button', { name: /Buat alamat baru/ }));
        const dialog = await screen.findByRole('alertdialog');
        await userEvent.click(within(dialog).getByRole('button', { name: 'Buat alamat baru' }));
        expect(router.post).toHaveBeenCalledWith(
            '/admin/pengaturan/layanan-whatsapp/alamat-baru',
            {},
            { preserveScroll: true },
        );

        await userEvent.type(screen.getByLabelText('Nomor WhatsApp tujuan'), '0812 3456 7890');
        await userEvent.click(screen.getByRole('button', { name: /Kirim pesan uji/ }));
        expect(router.post).toHaveBeenLastCalledWith(
            '/admin/pengaturan/layanan-whatsapp/kirim-uji',
            { phone: '0812 3456 7890' },
            expect.objectContaining({ preserveScroll: true }),
        );
        expect(screen.getByText('Pesan uji terkirim.')).toBeInTheDocument();
    });

    it('normalises numbers like WhatsAppLinks::normalise', () => {
        expect(normalisePhone('0812-3456-7890')).toBe('6281234567890');
        expect(normalisePhone('+62 812 3456 7890')).toBe('6281234567890');
        expect(normalisePhone('812345678')).toBe('62812345678');
        expect(normalisePhone('12345')).toBeNull();
    });
});
