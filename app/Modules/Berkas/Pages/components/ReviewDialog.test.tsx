import { render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import type { ReviewTarget } from './documents';
import { ReviewDialog } from './ReviewDialog';
import { fotoDoc } from './test-fixtures';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const target: ReviewTarget = {
    id: 11,
    title: 'Surat Keterangan Aktif',
    applicant: '2711001 · Ahmad Fauzi',
    file: { ...fotoDoc.file!, name: 'surat.pdf', mime: 'application/pdf', isImage: false, isPdf: true },
    status: 'diunggah',
    note: null,
    action: '/admin/berkas/11/periksa',
};

beforeEach(() => {
    router.visit.mockReset();
    setPage({});
});
afterEach(() => resetPage());

describe('ReviewDialog', () => {
    it('shows a PDF in a frame with a link to open it', () => {
        render(<ReviewDialog target={target} onClose={() => {}} />);

        const dialog = screen.getByRole('dialog');
        expect(within(dialog).getByTitle('surat.pdf')).toHaveAttribute('src', '/admin/berkas/11/lihat');
        expect(within(dialog).getByRole('link', { name: /Berkas.openNewTab/ })).toHaveAttribute(
            'href',
            '/admin/berkas/11/lihat',
        );
        expect(within(dialog).getByText('2711001 · Ahmad Fauzi')).toBeInTheDocument();
    });

    it('asks for a note before asking to fix, then sends the verdict', async () => {
        const user = userEvent.setup();
        const onDone = vi.fn();
        render(<ReviewDialog target={target} onClose={() => {}} onDone={onDone} />);

        await user.click(screen.getByRole('radio', { name: /Berkas.verdictFix/ }));
        await user.click(screen.getByRole('button', { name: /Berkas.saveVerdict/ }));
        expect(await screen.findByText('Berkas.errNoteRequired')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();

        await user.type(screen.getByRole('textbox', { name: /Berkas.noteLabel/ }), ' Foto buram ');
        await user.click(screen.getByRole('button', { name: /Berkas.saveVerdict/ }));

        await waitFor(() => expect(router.visit).toHaveBeenCalled());
        const [url, options] = router.visit.mock.calls[0]!;
        expect(url).toBe('/admin/berkas/11/periksa');
        expect(options.data).toEqual({ status: 'perlu_diperbaiki', note: 'Foto buram' });
        options.onSuccess();
        expect(onDone).toHaveBeenCalled();
    });

    it('accepts without a note and starts from the earlier verdict', async () => {
        const user = userEvent.setup();
        render(<ReviewDialog target={{ ...target, status: 'ditolak', note: 'Salah berkas' }} onClose={() => {}} />);

        expect(screen.getByRole('radio', { name: /Berkas.verdictReject/ })).toBeChecked();
        expect(screen.getByRole('textbox', { name: /Berkas.noteLabel/ })).toHaveValue('Salah berkas');
        await user.click(screen.getByRole('radio', { name: /Berkas.verdictAccept/ }));
        await user.clear(screen.getByRole('textbox', { name: /Berkas.noteLabel/ }));
        await user.click(screen.getByRole('button', { name: /Berkas.saveVerdict/ }));

        await waitFor(() => expect(router.visit).toHaveBeenCalled());
        expect(router.visit.mock.calls[0]![1].data).toEqual({ status: 'diterima', note: '' });
    });

    it('renders nothing without a target', () => {
        render(<ReviewDialog target={null} onClose={() => {}} />);

        expect(screen.queryByRole('dialog')).not.toBeInTheDocument();
    });
});
