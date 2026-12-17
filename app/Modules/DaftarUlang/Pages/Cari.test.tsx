import { act, render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ComponentProps } from 'react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import Cari from './Cari';
import { cariProps, inProgressRow } from './workspace/test-fixtures';

vi.mock('@inertiajs/react', async () => ({
    ...(await import('@/components/spmb/test-inertia')),
    Link: (props: ComponentProps<'a'>) => <a {...props} />,
}));

const camera = vi.hoisted(() => ({ onDecode: null as null | ((result: { data: string }) => void) }));

vi.mock('qr-scanner', () => ({
    default: class {
        static hasCamera = async () => true;
        constructor(_video: HTMLVideoElement, onDecode: (result: { data: string }) => void) {
            camera.onDecode = onDecode;
        }
        start = async () => {};
        stop = () => {};
        destroy = () => {};
    },
}));

const show = (overrides = {}) => setPage({ url: '/admin/daftar-ulang', props: cariProps(overrides) as never });

beforeEach(() => {
    router.post.mockReset();
    camera.onDecode = null;
});
afterEach(() => {
    resetPage();
    Object.defineProperty(navigator, 'mediaDevices', { configurable: true, value: undefined });
});

describe('DaftarUlang/Cari', () => {
    it('sends the typed number and asks for one when empty', async () => {
        const user = userEvent.setup();
        show();
        render(<Cari />);

        await user.click(screen.getByRole('button', { name: 'Cari' }));
        expect(screen.getByRole('alert')).toHaveTextContent('Ketik nomor pendaftaran atau pindai kartu dulu.');
        expect(router.post).not.toHaveBeenCalled();

        await user.type(screen.getByLabelText('Nomor pendaftaran atau kode kartu'), ' 2711007 {enter}');
        expect(router.post).toHaveBeenCalledWith('/admin/daftar-ulang/cari', { kode: '2711007' }, expect.anything());
    });

    it('shows why a child cannot re-register', () => {
        show({ errors: { kode: 'Ahmad Fauzi (2711007) belum bisa daftar ulang. Hasil seleksi: Cadangan.' } });
        render(<Cari />);

        expect(screen.getByRole('alert')).toHaveTextContent('Hasil seleksi: Cadangan.');
        expect(screen.getByLabelText('Nomor pendaftaran atau kode kartu')).toHaveAttribute('aria-invalid', 'true');
    });

    it('sends a code read by the camera', async () => {
        Object.defineProperty(navigator, 'mediaDevices', { configurable: true, value: { getUserMedia: vi.fn() } });
        const user = userEvent.setup();
        show();
        render(<Cari />);

        await user.click(await screen.findByRole('button', { name: /Nyalakan kamera/ }));
        await screen.findByRole('button', { name: /Matikan kamera/ });
        act(() => camera.onDecode?.({ data: 'https://sekolah.test/kartu/abcdefghijklmnopqrstuvwxyz' }));

        expect(router.post).toHaveBeenCalledWith(
            '/admin/daftar-ulang/cari',
            { kode: 'https://sekolah.test/kartu/abcdefghijklmnopqrstuvwxyz' },
            expect.anything(),
        );
    });

    it('lists re-registrations in progress to resume', () => {
        show({
            inProgress: [inProgressRow(), inProgressRow({ id: 8, name: 'Budi Santoso', url: '/admin/daftar-ulang/8' })],
        });
        render(<Cari />);

        expect(screen.getByRole('link', { name: 'Lanjutkan daftar ulang Budi Santoso' })).toHaveAttribute(
            'href',
            '/admin/daftar-ulang/8',
        );
        expect(screen.getAllByText('Dimulai 1 Maret 2027, 08.00 WIB')).toHaveLength(2);
    });

    it('says when nothing is in progress', () => {
        show({ inProgress: [] });
        render(<Cari />);

        expect(screen.getByText('Tidak ada yang sedang diproses')).toBeInTheDocument();
    });
});
