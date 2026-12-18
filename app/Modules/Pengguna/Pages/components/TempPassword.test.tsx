import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { resetPage } from '@/components/spmb/test-inertia';

import { temporaryPasswordFrom } from '../temporary-password';
import { TempPassword } from './TempPassword';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

afterEach(() => resetPage());

describe('TempPassword', () => {
    it('shows the password once, copies it and closes', async () => {
        const user = userEvent.setup();
        const writeText = vi.spyOn(navigator.clipboard, 'writeText');
        render(<TempPassword value={{ name: 'Rina', password: 'kuda-biru-42' }} />);

        expect(screen.getByRole('status')).toHaveTextContent('kuda-biru-42');
        await user.click(screen.getByRole('button', { name: 'Pengguna.temporaryPassword.copy' }));
        expect(writeText).toHaveBeenCalledWith('kuda-biru-42');
        expect(screen.getByRole('button', { name: 'Pengguna.temporaryPassword.copied' })).toBeInTheDocument();

        await user.click(screen.getByRole('button', { name: 'Pengguna.temporaryPassword.done' }));
        expect(screen.queryByText('kuda-biru-42')).not.toBeInTheDocument();
    });

    it('reads only a well-formed flash', () => {
        expect(temporaryPasswordFrom({ temporaryPassword: { name: 'Rina', password: 'x' } })).toEqual({
            name: 'Rina',
            password: 'x',
        });
        expect(temporaryPasswordFrom({ temporaryPassword: { name: 'Rina' } })).toBeNull();
        expect(temporaryPasswordFrom({ success: 'Tersimpan' })).toBeNull();
        expect(temporaryPasswordFrom(null)).toBeNull();
    });
});
