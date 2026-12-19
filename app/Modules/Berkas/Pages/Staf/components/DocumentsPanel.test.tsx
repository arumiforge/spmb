import { router } from '@inertiajs/react';
import { screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { renderPage } from '@/test/inertia';

import type { DocumentsPanelData, StaffDocument } from '../types';
import { DocumentsPanel } from './DocumentsPanel';

// Translations are not loaded here: missing keys show as the key itself, which the tests look for.

function doc(overrides: Partial<StaffDocument> = {}): StaffDocument {
    return {
        typeId: 1,
        code: 'kk',
        name: 'Kartu Keluarga',
        kind: 'upload',
        required: true,
        mayFollow: false,
        due: 'registration',
        status: 'diunggah',
        acceptedEarlier: false,
        file: {
            name: 'kk.pdf',
            size: 2048,
            mime: 'application/pdf',
            uploadedAt: '2027-01-10T03:00:00Z',
            uploadedBy: null,
            previewUrl: '/admin/berkas/versi/7?signature=x',
        },
        verifiedAt: null,
        verifiedBy: null,
        note: null,
        receivedAt: null,
        receivedBy: null,
        receiptNote: null,
        accept: { extensions: ['pdf', 'jpg'], maxSizeKb: 2048 },
        urls: {
            verify: '/admin/berkas/5/jenis/1/periksa',
            receive: null,
            replace: '/admin/berkas/5/jenis/1/ganti',
        },
        ...overrides,
    };
}

const paper = (overrides: Partial<StaffDocument> = {}): StaffDocument =>
    doc({
        typeId: 2,
        code: 'skl',
        name: 'Surat Keterangan Lulus',
        kind: 'paper',
        status: 'belum',
        file: null,
        urls: { verify: null, receive: '/admin/berkas/5/jenis/2/terima', replace: null },
        ...overrides,
    });

function panel(overrides: Partial<DocumentsPanelData> = {}): DocumentsPanelData {
    return {
        registrationId: 5,
        cancelled: false,
        documents: [doc(), paper()],
        permissions: { verify: true, view: true },
        receiptUrl: null,
        ...overrides,
    };
}

async function show(data: DocumentsPanelData) {
    const Page = () => <DocumentsPanel {...data} />;
    await renderPage('Berkas/Staf/Antrean', Page, { ...sharedProps() }, '/admin/berkas');
}

function row(code: string): HTMLElement {
    const item = document.querySelector<HTMLElement>(`li[data-document="${code}"]`);
    if (!item) {
        throw new Error(`No row for ${code}.`);
    }

    return item;
}

afterEach(() => {
    vi.restoreAllMocks();
});

describe('DocumentsPanel', () => {
    it('lists every document with its actions', async () => {
        await show(panel({ receiptUrl: '/admin/berkas/5/tanda-terima' }));

        const kk = row('kk');
        expect(within(kk).getByText('Kartu Keluarga')).toBeInTheDocument();
        expect(within(kk).getByRole('link', { name: /BerkasStaf\.panel\.view/ })).toHaveAttribute(
            'href',
            '/admin/berkas/versi/7?signature=x',
        );
        expect(within(kk).getByRole('button', { name: 'BerkasStaf.panel.review' })).toBeInTheDocument();
        expect(within(kk).getByRole('button', { name: 'BerkasStaf.panel.replace' })).toBeInTheDocument();
        expect(within(kk).queryByRole('button', { name: 'BerkasStaf.panel.receive' })).not.toBeInTheDocument();

        const skl = row('skl');
        expect(within(skl).getByRole('button', { name: 'BerkasStaf.panel.receive' })).toBeInTheDocument();
        expect(within(skl).queryByRole('button', { name: 'BerkasStaf.panel.review' })).not.toBeInTheDocument();

        expect(screen.getByRole('link', { name: /BerkasStaf\.panel\.receipt/ })).toHaveAttribute(
            'href',
            '/admin/berkas/5/tanda-terima',
        );
    });

    it('records a paper document received with an optional note', async () => {
        const visit = vi.spyOn(router, 'visit').mockImplementation(() => undefined);
        const user = userEvent.setup();
        await show(panel());

        await user.click(within(row('skl')).getByRole('button', { name: 'BerkasStaf.panel.receive' }));
        const dialog = await screen.findByRole('dialog');
        await user.type(within(dialog).getByLabelText('BerkasStaf.receive.note'), 'Asli, sudah dicek');
        await user.click(within(dialog).getByRole('button', { name: 'BerkasStaf.receive.save' }));

        await waitFor(() => expect(visit).toHaveBeenCalled());
        const [url, options] = visit.mock.calls[0] ?? [];
        expect(url).toBe('/admin/berkas/5/jenis/2/terima');
        expect(options).toMatchObject({ method: 'post', data: { receipt_note: 'Asli, sudah dicek' } });
    });

    it('sends the verdict and the reason from the review dialog', async () => {
        const visit = vi.spyOn(router, 'visit').mockImplementation(() => undefined);
        const user = userEvent.setup();
        await show(panel());

        await user.click(within(row('kk')).getByRole('button', { name: 'BerkasStaf.panel.review' }));
        const dialog = await screen.findByRole('dialog');
        expect(within(dialog).getByRole('radio', { name: 'BerkasStaf.review.accept' })).toBeInTheDocument();
        await user.click(within(dialog).getByRole('radio', { name: 'BerkasStaf.review.fix' }));
        await user.type(within(dialog).getByLabelText('BerkasStaf.review.note'), 'Foto buram');
        await user.click(within(dialog).getByRole('button', { name: 'BerkasStaf.review.save' }));

        await waitFor(() => expect(visit).toHaveBeenCalled());
        const [url, options] = visit.mock.calls[0] ?? [];
        expect(url).toBe('/admin/berkas/5/jenis/1/periksa');
        expect(options).toMatchObject({ method: 'post', data: { verdict: 'perlu_diperbaiki', note: 'Foto buram' } });
    });

    it('shows a received paper document without the receive button', async () => {
        await show(
            panel({
                documents: [
                    paper({
                        status: 'diterima',
                        receivedAt: '2027-01-11T03:00:00Z',
                        receivedBy: 'Rina',
                        urls: { verify: null, receive: null, replace: null },
                    }),
                ],
            }),
        );

        const skl = row('skl');
        expect(within(skl).queryByRole('button', { name: 'BerkasStaf.panel.receive' })).not.toBeInTheDocument();
    });

    it('hides every action when the links are missing', async () => {
        await show(
            panel({
                permissions: { verify: false, view: true },
                documents: [
                    doc({ urls: { verify: null, receive: null, replace: null } }),
                    paper({ urls: { verify: null, receive: null, replace: null } }),
                ],
            }),
        );

        expect(screen.queryByRole('button', { name: 'BerkasStaf.panel.review' })).not.toBeInTheDocument();
        expect(screen.queryByRole('button', { name: 'BerkasStaf.panel.receive' })).not.toBeInTheDocument();
        expect(screen.queryByRole('button', { name: 'BerkasStaf.panel.replace' })).not.toBeInTheDocument();
        expect(screen.queryByRole('link', { name: /BerkasStaf\.panel\.receipt/ })).not.toBeInTheDocument();
    });
});
