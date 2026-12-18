import { act, render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { useState } from 'react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { ConfirmDialog } from './ConfirmDialog';
import { resetPage } from './test-inertia';
import { useConfirm } from './useConfirm';

vi.mock('@inertiajs/react', () => import('./test-inertia'));

afterEach(() => resetPage());

describe('ConfirmDialog', () => {
    it('opens from the trigger and runs the action', async () => {
        const user = userEvent.setup();
        const onConfirm = vi.fn();
        render(
            <ConfirmDialog
                title="Hapus jadwal tes Hari ke-2?"
                description="Peserta di jadwal ini akan menjadi belum terjadwal."
                confirmLabel="Hapus jadwal"
                tone="destructive"
                onConfirm={onConfirm}
                trigger={<button type="button">Hapus</button>}
            />,
        );

        await user.click(screen.getByRole('button', { name: 'Hapus' }));
        const dialog = screen.getByRole('alertdialog', { name: 'Hapus jadwal tes Hari ke-2?' });
        expect(dialog).toHaveTextContent('Peserta di jadwal ini akan menjadi belum terjadwal.');
        expect(screen.getByRole('button', { name: 'Hapus jadwal' })).toHaveAttribute('data-variant', 'destructive');

        await user.click(screen.getByRole('button', { name: 'Hapus jadwal' }));
        expect(onConfirm).toHaveBeenCalledTimes(1);
        await waitFor(() => expect(screen.queryByRole('alertdialog')).not.toBeInTheDocument());
    });

    it('shows a pending state for an async action and closes when it resolves', async () => {
        const user = userEvent.setup();
        let finish: () => void = () => {};
        const onConfirm = () =>
            new Promise<void>((resolve) => {
                finish = resolve;
            });
        render(<ConfirmDialog onConfirm={onConfirm} trigger={<button type="button">Buka</button>} />);

        await user.click(screen.getByRole('button', { name: 'Buka' }));
        await user.click(screen.getByRole('button', { name: 'Ya, lanjutkan' }));

        expect(screen.getByRole('button', { name: 'Ya, lanjutkan' })).toBeDisabled();
        expect(screen.getByRole('button', { name: 'Batal' })).toBeDisabled();

        await act(async () => finish());
        await waitFor(() => expect(screen.queryByRole('alertdialog')).not.toBeInTheDocument());
    });

    it('stays open with a friendly message when the action fails', async () => {
        const user = userEvent.setup();
        render(
            <ConfirmDialog
                onConfirm={() => Promise.reject(new Error('x'))}
                trigger={<button type="button">Buka</button>}
            />,
        );

        await user.click(screen.getByRole('button', { name: 'Buka' }));
        await user.click(screen.getByRole('button', { name: 'Ya, lanjutkan' }));

        expect(await screen.findByRole('alert')).toHaveTextContent('Belum berhasil');
        expect(screen.getByRole('alertdialog')).toBeInTheDocument();
    });
});

describe('useConfirm', () => {
    function Harness() {
        const { confirm, dialog } = useConfirm();
        const [answer, setAnswer] = useState('');

        return (
            <>
                <button
                    type="button"
                    onClick={async () => setAnswer(String(await confirm({ title: 'Keluarkan pengguna?' })))}
                >
                    Tanya
                </button>
                <output>{answer}</output>
                {dialog}
            </>
        );
    }

    it('resolves true on confirm and false on cancel', async () => {
        const user = userEvent.setup();
        render(<Harness />);

        await user.click(screen.getByRole('button', { name: 'Tanya' }));
        await user.click(screen.getByRole('button', { name: 'Ya, lanjutkan' }));
        await waitFor(() => expect(screen.getByRole('status')).toHaveTextContent('true'));

        await user.click(screen.getByRole('button', { name: 'Tanya' }));
        await user.click(screen.getByRole('button', { name: 'Batal' }));
        await waitFor(() => expect(screen.getByRole('status')).toHaveTextContent('false'));
    });
});
