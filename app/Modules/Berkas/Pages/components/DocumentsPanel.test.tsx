import { render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import { nextTarget, reviewTarget, rowTarget, today, type QueueRow } from './documents';
import { DocumentsPanel } from './DocumentsPanel';
import { aktaDoc, fotoDoc, kkDoc } from './test-fixtures';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const registration = { number: '2711001', name: 'Ahmad Fauzi' };

beforeEach(() => {
    router.visit.mockReset();
    setPage({});
});
afterEach(() => resetPage());

describe('DocumentsPanel', () => {
    it('shows an empty state without document types', () => {
        render(<DocumentsPanel documents={[]} registration={registration} />);

        expect(screen.getByText('Berkas.panelEmptyTitle')).toBeInTheDocument();
    });

    it('groups uploads and paper documents with their status and actions', () => {
        render(<DocumentsPanel documents={[kkDoc, fotoDoc, aktaDoc]} registration={registration} />);

        const uploads = within(screen.getByRole('region', { name: 'Berkas.groupUpload' }));
        const foto = uploads.getAllByRole('listitem');
        expect(foto).toHaveLength(1);
        expect(within(foto[0]!).getByText('Pas Foto')).toBeInTheDocument();
        expect(within(foto[0]!).getByText('Menunggu diperiksa')).toBeInTheDocument();
        expect(within(foto[0]!).getByText('Berkas.dueAtRegistration')).toBeInTheDocument();
        expect(within(foto[0]!).getByText('foto-saya.jpg · 240 KB')).toBeInTheDocument();
        expect(within(foto[0]!).getByRole('button', { name: /Berkas.actionView/ })).toBeInTheDocument();
        expect(within(foto[0]!).getByRole('button', { name: /Berkas.actionReview/ })).toBeInTheDocument();
        expect(within(foto[0]!).getByRole('button', { name: /Berkas.actionUpload/ })).toBeInTheDocument();
        expect(within(foto[0]!).queryByRole('button', { name: /Berkas.actionReceive/ })).not.toBeInTheDocument();

        const paper = within(screen.getByRole('region', { name: 'Berkas.groupPaper' })).getAllByRole('listitem');
        expect(paper).toHaveLength(2);
        expect(within(paper[0]!).getByText('Berkas.dueAtReregistration')).toBeInTheDocument();
        expect(within(paper[0]!).getByRole('button', { name: /Berkas.actionReceive/ })).toBeInTheDocument();
        expect(within(paper[1]!).queryAllByRole('button')).toHaveLength(0);
    });

    it('shows the committee note and the never-asked-again notice', () => {
        render(
            <DocumentsPanel
                documents={[
                    { ...fotoDoc, status: 'perlu_diperbaiki', statusLabel: 'Perlu diperbaiki', note: 'Foto buram' },
                    { ...kkDoc, acceptedBefore: true, status: 'diterima', links: { ...kkDoc.links, receive: null } },
                ]}
                registration={registration}
            />,
        );

        expect(screen.getByText('Foto buram')).toBeInTheDocument();
        expect(screen.getByText('Berkas.acceptedBefore')).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: /Berkas.actionReceive/ })).not.toBeInTheDocument();
    });

    it('opens the viewer with the image', async () => {
        const user = userEvent.setup();
        render(<DocumentsPanel documents={[fotoDoc]} registration={registration} />);

        await user.click(screen.getByRole('button', { name: /Berkas.actionView/ }));

        const dialog = await screen.findByRole('dialog');
        expect(within(dialog).getByRole('img')).toHaveAttribute('src', '/admin/berkas/11/lihat');
        expect(within(dialog).getByRole('link', { name: /Berkas.openNewTab/ })).toHaveAttribute('target', '_blank');
    });

    it('records a paper receipt with today as the default date', async () => {
        const user = userEvent.setup();
        render(<DocumentsPanel documents={[kkDoc]} registration={registration} />);

        await user.click(screen.getByRole('button', { name: /Berkas.actionReceive/ }));
        const dialog = await screen.findByRole('dialog');
        await user.type(within(dialog).getByRole('textbox'), 'Fotokopi');
        await user.click(within(dialog).getByRole('button', { name: /Berkas.saveReceipt/ }));

        await waitFor(() => expect(router.visit).toHaveBeenCalled());
        const [url, options] = router.visit.mock.calls[0]!;
        expect(url).toBe('/admin/pendaftar/7/berkas/1/terima');
        expect(options.method).toBe('post');
        expect(options.data).toEqual({ received_at: today(), note: 'Fotokopi' });
    });

    it('needs a file before a staff upload', async () => {
        const user = userEvent.setup();
        render(<DocumentsPanel documents={[fotoDoc]} registration={registration} />);

        await user.click(screen.getByRole('button', { name: /Berkas.actionUpload/ }));
        const dialog = await screen.findByRole('dialog');
        await user.click(within(dialog).getByRole('button', { name: /Berkas.uploadSubmit/ }));

        expect(await within(dialog).findByText('Berkas.errNoFile')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();
    });

    it('sends the chosen file to the upload address', async () => {
        const user = userEvent.setup();
        const { container } = render(<DocumentsPanel documents={[fotoDoc]} registration={registration} />);

        await user.click(screen.getByRole('button', { name: /Berkas.actionUpload/ }));
        const dialog = await screen.findByRole('dialog');
        const file = new File(['foto'], 'foto.jpg', { type: 'image/jpeg' });
        const input = dialog.querySelector<HTMLInputElement>('input[type="file"]') ?? container.querySelector('input');
        await user.upload(input!, file);
        await user.click(within(dialog).getByRole('button', { name: /Berkas.uploadSubmit/ }));

        await waitFor(() => expect(router.visit).toHaveBeenCalled());
        const [url, options] = router.visit.mock.calls[0]!;
        expect(url).toBe('/admin/pendaftar/7/berkas/3/unggah');
        expect(options.data).toEqual({ berkas: file });
    });
});

describe('document helpers', () => {
    it('formats today as YYYY-MM-DD', () => {
        expect(today(new Date(2027, 0, 5))).toBe('2027-01-05');
    });

    it('builds review targets only for checkable uploads', () => {
        expect(reviewTarget(fotoDoc, 'X')).toMatchObject({
            id: 11,
            action: '/admin/berkas/11/periksa',
            applicant: 'X',
        });
        expect(reviewTarget(kkDoc, 'X')).toBeNull();
    });

    it('picks the next waiting upload', () => {
        const row = (id: number, status: QueueRow['status'], review: string | null = `/r/${id}`): QueueRow => ({
            id,
            registration: { id, number: `N${id}`, name: `Nama ${id}`, url: `/p/${id}` },
            type: { id: 3, name: 'Pas Foto' },
            status,
            statusLabel: status,
            note: null,
            file: fotoDoc.file,
            review,
        });
        const rows = [row(1, 'diunggah'), row(2, 'diterima'), row(3, 'diunggah', null), row(4, 'diunggah')];

        expect(nextTarget(rows, 1)?.id).toBe(4);
        expect(nextTarget(rows, 4)?.id).toBe(1);
        expect(nextTarget([row(1, 'diunggah')], 1)).toBeNull();
        expect(rowTarget(row(5, 'ditolak'))?.applicant).toBe('N5 · Nama 5');
    });
});
