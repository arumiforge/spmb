import { act, render, screen } from '@testing-library/react';
import { toast } from 'sonner';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { showFlash } from './flash';
import { resetPage, setPage } from './test-inertia';
import { Toaster } from './Toaster';

vi.mock('@inertiajs/react', () => import('./test-inertia'));

function mockMatchMedia(matches: boolean) {
    window.matchMedia = vi.fn().mockImplementation((query: string) => ({
        matches,
        media: query,
        addEventListener: vi.fn(),
        removeEventListener: vi.fn(),
    }));
}

beforeEach(() => mockMatchMedia(true));
afterEach(() => {
    resetPage();
    vi.restoreAllMocks();
    document.documentElement.classList.remove('dark');
});

describe('showFlash', () => {
    it('maps each flash key to a toast type, once per flash object', () => {
        const success = vi.spyOn(toast, 'success');
        const error = vi.spyOn(toast, 'error');
        const warning = vi.spyOn(toast, 'warning');
        const info = vi.spyOn(toast, 'info');
        const flash = { message: 'Data tersimpan.', error: 'Belum berhasil.', warning: 'Periksa lagi.', info: 'Info.' };

        showFlash(flash);
        showFlash(flash);

        expect(success).toHaveBeenCalledTimes(1);
        expect(success).toHaveBeenCalledWith('Data tersimpan.');
        expect(error).toHaveBeenCalledWith('Belum berhasil.');
        expect(warning).toHaveBeenCalledWith('Periksa lagi.');
        expect(info).toHaveBeenCalledWith('Info.');
    });

    it('ignores empty and non-text values', () => {
        const success = vi.spyOn(toast, 'success');
        showFlash({ success: '', message: 42 as unknown as string });
        showFlash(undefined);

        expect(success).not.toHaveBeenCalled();
    });
});

describe('Toaster', () => {
    it('shows the page flash as a toast', async () => {
        setPage({ flash: { success: 'Pengguna berhasil ditambahkan.' } });
        render(<Toaster />);

        expect(await screen.findByText('Pengguna berhasil ditambahkan.')).toBeInTheDocument();
    });

    it('sits at the bottom end on desktop, mirrored in RTL, and follows the dark class', async () => {
        document.documentElement.classList.add('dark');
        setPage({ props: { dir: 'rtl' } });
        render(<Toaster />);
        act(() => {
            toast('Halo');
        });
        await screen.findByText('Halo');

        const list = document.querySelector('[data-sonner-toaster]');
        expect(list).toHaveAttribute('data-x-position', 'left');
        expect(list).toHaveAttribute('data-y-position', 'bottom');
        expect(list).toHaveAttribute('dir', 'rtl');
        expect(list).toHaveAttribute('data-sonner-theme', 'dark');
    });

    it('sits at the top centre on phones', async () => {
        mockMatchMedia(false);
        render(<Toaster />);
        act(() => {
            toast('Halo ponsel');
        });
        await screen.findByText('Halo ponsel');

        const list = document.querySelector('[data-sonner-toaster]');
        expect(list).toHaveAttribute('data-x-position', 'center');
        expect(list).toHaveAttribute('data-y-position', 'top');
    });
});
