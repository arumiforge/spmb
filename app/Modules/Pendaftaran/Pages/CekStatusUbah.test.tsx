import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';

import CekStatusUbah from './CekStatusUbah';
import { ubahProps } from './cek-status/test-fixtures';

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown>, flash: {} }));
const router = vi.hoisted(() => ({ post: vi.fn(), on: vi.fn(() => () => {}) }));

vi.mock('@inertiajs/react', () => ({ usePage: () => page, router, Head: () => null }));

describe('CekStatusUbah page', () => {
    beforeEach(() => {
        page.props = ubahProps() as unknown as Record<string, unknown>;
        router.post.mockClear();
    });

    it('groups the fields and posts the changed values', async () => {
        const user = userEvent.setup();
        render(<CekStatusUbah />);

        expect(screen.getByText('Alamat', { selector: 'legend' })).toBeInTheDocument();
        expect(screen.getByText('Kontak', { selector: 'legend' })).toBeInTheDocument();
        expect(screen.getByTestId('cek-status-ubah-address')).toHaveValue('Jl. Melati 1');

        await user.type(screen.getByTestId('cek-status-ubah-phone'), '0811');
        await user.click(screen.getByTestId('cek-status-ubah-save'));

        expect(router.post).toHaveBeenCalledWith(
            '/cek-status/ubah',
            expect.objectContaining({ address: 'Jl. Melati 1', phone: '0811', contact_phone: '081234567890' }),
            expect.objectContaining({ forceFormData: true }),
        );
    });

    it('shows the server message next to the field', () => {
        page.props = ubahProps({ errors: { contact_phone: 'Nomor HP belum benar.' } }) as unknown as Record<
            string,
            unknown
        >;
        render(<CekStatusUbah />);

        expect(screen.getByText('Nomor HP belum benar.')).toBeInTheDocument();
        expect(screen.getByTestId('cek-status-ubah-contact_phone')).toHaveAttribute('aria-invalid', 'true');
    });
});
