import { act, render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { QrScanner } from './QrScanner';

const lib = vi.hoisted(() => ({
    hasCamera: vi.fn(async () => true),
    start: vi.fn(async () => {}),
    stop: vi.fn(),
    destroy: vi.fn(),
    onDecode: null as null | ((result: { data: string }) => void),
}));

vi.mock('qr-scanner', () => ({
    default: class {
        static hasCamera = lib.hasCamera;
        constructor(_video: HTMLVideoElement, onDecode: (result: { data: string }) => void) {
            lib.onDecode = onDecode;
        }
        start = lib.start;
        stop = lib.stop;
        destroy = lib.destroy;
    },
}));

const text = {
    start: 'Nyalakan Kamera',
    stop: 'Matikan Kamera',
    starting: 'Menyalakan…',
    unavailable: 'Kamera tidak bisa dipakai.',
    denied: 'Kamera belum diizinkan.',
    video: 'Gambar dari kamera',
};

const withCamera = (available: boolean) =>
    Object.defineProperty(navigator, 'mediaDevices', {
        configurable: true,
        value: available ? { getUserMedia: vi.fn() } : undefined,
    });

beforeEach(() => {
    lib.hasCamera.mockResolvedValue(true);
    lib.start.mockReset().mockResolvedValue(undefined);
    lib.stop.mockReset();
    lib.destroy.mockReset();
    lib.onDecode = null;
    withCamera(true);
});
afterEach(() => withCamera(false));

describe('QrScanner', () => {
    it('says so when the device has no camera access', async () => {
        withCamera(false);
        render(<QrScanner onResult={vi.fn()} text={text} />);

        expect(await screen.findByRole('status')).toHaveTextContent('Kamera tidak bisa dipakai.');
        expect(screen.queryByRole('button', { name: /Nyalakan Kamera/ })).not.toBeInTheDocument();
    });

    it('says so when no camera is found', async () => {
        lib.hasCamera.mockResolvedValue(false);
        render(<QrScanner onResult={vi.fn()} text={text} />);

        expect(await screen.findByRole('status')).toHaveTextContent('Kamera tidak bisa dipakai.');
    });

    it('starts the camera, reports codes once and stops', async () => {
        const user = userEvent.setup();
        const onResult = vi.fn();
        render(<QrScanner onResult={onResult} text={text} />);

        await user.click(await screen.findByRole('button', { name: /Nyalakan Kamera/ }));
        expect(await screen.findByRole('button', { name: /Matikan Kamera/ })).toBeInTheDocument();
        expect(lib.start).toHaveBeenCalled();

        act(() => {
            lib.onDecode?.({ data: 'https://sekolah.test/kartu/abc' });
            lib.onDecode?.({ data: 'https://sekolah.test/kartu/abc' });
            lib.onDecode?.({ data: 'PMB-2027-0002' });
        });
        expect(onResult.mock.calls).toEqual([['https://sekolah.test/kartu/abc'], ['PMB-2027-0002']]);

        await user.click(screen.getByRole('button', { name: /Matikan Kamera/ }));
        expect(lib.stop).toHaveBeenCalled();
        expect(lib.destroy).toHaveBeenCalled();
        expect(screen.getByRole('button', { name: /Nyalakan Kamera/ })).toBeInTheDocument();
    });

    it('ignores codes while paused', async () => {
        const user = userEvent.setup();
        const onResult = vi.fn();
        render(<QrScanner onResult={onResult} text={text} paused />);

        await user.click(await screen.findByRole('button', { name: /Nyalakan Kamera/ }));
        await screen.findByRole('button', { name: /Matikan Kamera/ });
        act(() => lib.onDecode?.({ data: 'PMB-2027-0002' }));

        expect(onResult).not.toHaveBeenCalled();
    });

    it('explains a refused camera and offers to try again', async () => {
        const user = userEvent.setup();
        lib.start.mockRejectedValue(new Error('NotAllowedError: Permission denied'));
        render(<QrScanner onResult={vi.fn()} text={text} />);

        await user.click(await screen.findByRole('button', { name: /Nyalakan Kamera/ }));

        await waitFor(() => expect(screen.getByRole('status')).toHaveTextContent('Kamera belum diizinkan.'));
        expect(screen.getByRole('button', { name: /Nyalakan Kamera/ })).toBeInTheDocument();
    });
});
