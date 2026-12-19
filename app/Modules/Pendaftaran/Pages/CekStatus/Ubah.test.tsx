import { router } from '@inertiajs/react';
import { screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { publicTranslations } from '@/components/public/fixtures';
import { renderPage, sharedProps } from '@/test/inertia';
import type { SharedProps } from '@/types';

import Ubah from './Ubah';

const field = (
    key: string,
    type: string,
    label: string,
    value: string | null,
    extra: Record<string, unknown> = {},
) => ({
    key,
    type,
    label,
    help: null,
    required: false,
    custom: false,
    choices: [],
    max: null,
    digits: null,
    value,
    ...extra,
});

const props = {
    title: 'Perbaiki data',
    number: 'PMB-2027-0001',
    locale: 'id',
    fields: [
        field('address', 'long_text', 'Alamat', 'Jalan Mawar 1', { required: true }),
        field('village', 'region', 'Desa/kelurahan', 'Desa Lama'),
        field('contact_phone', 'phone', 'Nomor WhatsApp utama', '081234567890', { required: true }),
        field('contact_phone_owner', 'choice', 'Nomor WhatsApp ini milik', 'mother', {
            choices: [
                { value: 'father', label: 'Ayah' },
                { value: 'mother', label: 'Ibu' },
            ],
        }),
    ],
    actions: { save: '/cek-status/ubah', back: '/cek-status/data' },
};

function show(locale: SharedProps['locale'] = 'id', overrides: Record<string, unknown> = {}) {
    const url = locale === 'id' ? '/cek-status/ubah' : `/${locale}/cek-status/ubah`;

    return renderPage(
        'Pendaftaran/CekStatus/Ubah',
        Ubah,
        { ...sharedProps({ locale, t: publicTranslations }), ...props, ...overrides },
        url,
    );
}

describe('Pendaftaran/CekStatus/Ubah', () => {
    beforeEach(() => {
        document.documentElement.removeAttribute('dir');
    });

    afterEach(() => {
        vi.restoreAllMocks();
    });

    it('shows the address and contact fields with their values', async () => {
        await show();

        expect(screen.getByTestId('cek-status-ubah-address')).toHaveValue('Jalan Mawar 1');
        expect(screen.getByLabelText('Desa/kelurahan', { exact: false })).toHaveValue('Desa Lama');
        expect(screen.getByText('Tulis nama wilayah dengan lengkap.')).toBeInTheDocument();
        expect(screen.getByRole('radio', { name: 'Ibu' })).toBeChecked();
    });

    it('saves the changed values with the page language', async () => {
        const visit = vi.spyOn(router, 'visit').mockImplementation(() => undefined);
        await show();

        const address = screen.getByTestId('cek-status-ubah-address');
        await userEvent.clear(address);
        await userEvent.type(address, 'Jalan Melati 7');
        await userEvent.click(screen.getByRole('radio', { name: 'Ayah' }));
        await userEvent.click(screen.getByTestId('cek-status-ubah-save'));

        expect(visit).toHaveBeenCalledWith(
            '/cek-status/ubah',
            expect.objectContaining({
                method: 'put',
                data: {
                    address: 'Jalan Melati 7',
                    village: 'Desa Lama',
                    contact_phone: '081234567890',
                    contact_phone_owner: 'father',
                    locale: 'id',
                },
            }),
        );
    });

    it('shows the errors sent by the server next to the fields', async () => {
        await show('id', { errors: { contact_phone: 'Nomor WhatsApp utama belum benar.' } });

        expect(screen.getByRole('alert')).toHaveTextContent('Nomor WhatsApp utama belum benar.');
        expect(screen.getByTestId('cek-status-ubah-contact_phone')).toHaveAttribute('aria-invalid', 'true');
    });

    it('reads right to left in Arabic', async () => {
        await show('ar', { locale: 'ar' });

        expect(document.documentElement).toHaveAttribute('dir', 'rtl');
    });
});
