import { router } from '@inertiajs/react';
import { screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { renderPage } from '@/test/inertia';

import type { FormFieldProps } from '../../../components/types';
import Detail from '../Detail';
import type { DetailProps } from './types';

// Translations are not loaded here: missing keys show as the key itself, which the tests look for.

function field(overrides: Partial<FormFieldProps> = {}): FormFieldProps {
    return {
        key: 'full_name',
        type: 'text',
        label: 'Nama lengkap',
        help: null,
        required: true,
        custom: false,
        choices: [],
        visible_if: null,
        max: 100,
        digits: null,
        ...overrides,
    };
}

function props(overrides: Partial<DetailProps> = {}): DetailProps {
    return {
        title: 'Budi Santoso',
        registration: {
            id: 7,
            number: 'REG-001',
            status: 'registered',
            status_label: 'Terdaftar',
            cancelled: false,
            wave: 'Gelombang 1',
            class_type: 'Reguler',
            academic_year: '2027/2028',
            channel: 'Online',
            method: 'Reguler',
            registered_at: '3 Januari 2027',
            possible_duplicate: false,
        },
        sections: [
            {
                key: 'student',
                label: 'Data murid',
                items: [
                    { key: 'full_name', label: 'Nama lengkap', value: 'Budi Santoso' },
                    { key: 'nickname', label: 'Nama panggilan', value: null },
                ],
            },
        ],
        form: {
            steps: [
                {
                    key: 'student',
                    label: 'Data murid',
                    sections: [{ key: 'student', label: 'Data murid', fields: [field()] }],
                },
            ],
        },
        values: { full_name: 'Budi Santoso' },
        placement: {
            class_type_id: 1,
            wave_id: 1,
            classes: [{ id: 1, name: 'Reguler' }],
            waves: [
                { id: 1, name: 'Gelombang 1', full: false },
                { id: 2, name: 'Gelombang 2', full: true },
            ],
        },
        history: [
            {
                id: 3,
                area: 'class',
                title: 'Kelas',
                from: 'Reguler',
                to: 'Unggulan',
                reason: 'Permintaan orang tua',
                by: 'Rina',
                at: '4 Januari 2027 10.00',
            },
        ],
        duplicates: { matches: [], registrations: [] },
        abilities: { edit: true, delete: true },
        actions: {
            list: '/admin/pendaftar',
            update: '/admin/pendaftar/7',
            placement: '/admin/pendaftar/7/kelas-gelombang',
            cancel: '/admin/pendaftar/7/batal',
            restore: '/admin/pendaftar/7/pulihkan',
            destroy: '/admin/pendaftar/7',
        },
        links: { testSchedule: null, cardPrint: null, cardRenew: null },
        documents: null,
        ...overrides,
    };
}

function documents(): NonNullable<DetailProps['documents']> {
    return {
        registrationId: 7,
        cancelled: false,
        documents: [
            {
                typeId: 2,
                code: 'akta',
                name: 'Akta kelahiran',
                kind: 'paper',
                required: true,
                mayFollow: false,
                due: 'registration',
                status: 'belum',
                acceptedEarlier: false,
                file: null,
                verifiedAt: null,
                verifiedBy: null,
                note: null,
                receivedAt: null,
                receivedBy: null,
                receiptNote: null,
                accept: { extensions: [], maxSizeKb: 2048 },
                urls: { verify: null, receive: '/admin/berkas/7/jenis/2/terima', replace: null },
            },
        ],
        permissions: { verify: true, view: true },
        receiptUrl: null,
    };
}

function render(overrides: Partial<DetailProps> = {}, url = '/admin/pendaftar/7') {
    return renderPage(
        'Pendaftaran/Staf/Pendaftar/Detail',
        Detail,
        {
            ...sharedProps(),
            breadcrumbs: [{ label: 'Data Pendaftar', url: '/admin/pendaftar' }, { label: 'Budi Santoso' }],
            ...props(overrides),
        },
        url,
    );
}

function firstVisit(visit: { mock: { calls: Parameters<typeof router.visit>[] } }) {
    const call = visit.mock.calls[0];

    if (!call) {
        throw new Error('router.visit was not called.');
    }

    return { url: String(call[0]), options: call[1] ?? {} };
}

afterEach(() => {
    vi.restoreAllMocks();
});

describe('Pendaftaran/Staf/Pendaftar/Detail', () => {
    it('shows the name, the summary and the data, with tabs for Berkas and Riwayat', async () => {
        vi.spyOn(router, 'replace').mockImplementation(() => undefined);
        const user = userEvent.setup();
        await render();

        expect(screen.getByRole('heading', { level: 1, name: 'Budi Santoso' })).toBeInTheDocument();
        expect(screen.getByText('REG-001')).toBeInTheDocument();
        const tabs = screen.getByRole('tablist', { name: 'PendaftaranStafDetail.ui.tabs.label' });
        expect(within(tabs).getAllByRole('tab')).toHaveLength(3);
        expect(screen.getByText('Nama panggilan')).toBeInTheDocument();
        expect(screen.getByText('PendaftaranStafDetail.ui.data.empty')).toBeInTheDocument();

        await user.click(screen.getByRole('tab', { name: 'PendaftaranStafDetail.ui.tabs.documents' }));
        expect(await screen.findByText('PendaftaranStafDetail.ui.documents.emptyTitle')).toBeInTheDocument();

        await user.click(screen.getByRole('tab', { name: /PendaftaranStafDetail.ui.tabs.history/ }));
        const row = await screen.findByTestId('history-3');
        expect(row).toHaveTextContent('PendaftaranStafDetail.ui.history.change');
        expect(screen.getByText('Kelas')).toBeInTheDocument();
    });

    it('labels the note of a Berkas history row as a note, not a reason', async () => {
        vi.spyOn(router, 'replace').mockImplementation(() => undefined);
        const user = userEvent.setup();
        await render({
            history: [
                {
                    id: 4,
                    area: 'berkas',
                    title: 'Berkas Akta',
                    from: 'Belum ada',
                    to: 'Diterima',
                    reason: 'Fotokopi 2 lembar',
                    by: 'Rina',
                    at: '4 Januari 2027 10.00',
                },
            ],
        });

        await user.click(screen.getByRole('tab', { name: /PendaftaranStafDetail.ui.tabs.history/ }));
        const row = await screen.findByTestId('history-4');
        expect(row).toHaveTextContent('PendaftaranStafDetail.ui.history.note');
        expect(row).not.toHaveTextContent('PendaftaranStafDetail.ui.history.reason');
    });

    it('shows the documents panel in the Berkas tab and keeps the tab in the address', async () => {
        const replace = vi.spyOn(router, 'replace').mockImplementation(() => undefined);
        const user = userEvent.setup();
        const { container } = await render({ documents: documents() });

        await user.click(screen.getByRole('tab', { name: 'PendaftaranStafDetail.ui.tabs.documents' }));
        await waitFor(() => expect(container.querySelector('li[data-document="akta"]')).not.toBeNull());
        expect(screen.queryByText('PendaftaranStafDetail.ui.documents.emptyTitle')).not.toBeInTheDocument();
        expect(replace).toHaveBeenLastCalledWith(expect.objectContaining({ url: '/admin/pendaftar/7?tab=berkas' }));

        await user.click(screen.getByRole('tab', { name: 'PendaftaranStafDetail.ui.tabs.data' }));
        expect(replace).toHaveBeenLastCalledWith(expect.objectContaining({ url: '/admin/pendaftar/7' }));
    });

    it('opens the tab named in the address', async () => {
        const { container } = await render({ documents: documents() }, '/admin/pendaftar/7?tab=berkas');

        expect(screen.getByRole('tab', { name: 'PendaftaranStafDetail.ui.tabs.documents' })).toHaveAttribute(
            'aria-selected',
            'true',
        );
        expect(container.querySelector('li[data-document="akta"]')).not.toBeNull();
    });

    it('shows a quiet note with links when the registration may be a duplicate', async () => {
        await render({
            registration: { ...props().registration, possible_duplicate: true },
            duplicates: {
                matches: ['nik'],
                registrations: [{ id: 9, number: 'REG-009', name: 'Budi S.', url: '/admin/pendaftar/9' }],
            },
        });

        const note = screen.getByTestId('duplicate-note');
        expect(within(note).getByRole('link', { name: 'Budi S.' })).toHaveAttribute('href', '/admin/pendaftar/9');
    });

    it('offers no changes to staff who may only look', async () => {
        await render({ abilities: { edit: false, delete: false }, form: null, values: null, placement: null });

        expect(screen.queryByTestId('detail-actions')).not.toBeInTheDocument();
        expect(screen.queryByRole('button', { name: /PendaftaranStafDetail.ui.actions/ })).not.toBeInTheDocument();
    });

    it('links to the test schedule only when the server sends the link', async () => {
        await render();

        expect(screen.queryByTestId('detail-test-schedule')).not.toBeInTheDocument();
    });

    it('shows the test schedule link, also to staff who may not change anything', async () => {
        await render({
            abilities: { edit: false, delete: false },
            form: null,
            values: null,
            placement: null,
            links: { testSchedule: '/admin/pendaftar/7/tes', cardPrint: null, cardRenew: null },
        });

        const link = screen.getByRole('link', { name: 'PendaftaranStafDetail.ui.actions.testSchedule' });
        expect(link).toHaveAttribute('href', '/admin/pendaftar/7/tes');
        expect(screen.queryByRole('button', { name: /PendaftaranStafDetail.ui.actions/ })).not.toBeInTheDocument();
    });

    it('offers no card without the card links', async () => {
        await render();

        expect(screen.queryByTestId('detail-card-print')).not.toBeInTheDocument();
        expect(
            screen.queryByRole('button', { name: 'PendaftaranStafDetail.ui.actions.cardRenew' }),
        ).not.toBeInTheDocument();
    });

    it('prints the card with a plain link and replaces it only after a question', async () => {
        const visit = vi.spyOn(router, 'visit').mockImplementation(() => undefined);
        const user = userEvent.setup();
        await render({
            abilities: { edit: false, delete: false },
            form: null,
            values: null,
            placement: null,
            links: {
                testSchedule: null,
                cardPrint: '/pendaftar/7/kartu',
                cardRenew: '/pendaftar/7/kartu/baru',
            },
        });

        expect(screen.getByRole('link', { name: 'PendaftaranStafDetail.ui.actions.cardPrint' })).toHaveAttribute(
            'href',
            '/pendaftar/7/kartu',
        );

        await user.click(screen.getByRole('button', { name: 'PendaftaranStafDetail.ui.actions.cardRenew' }));
        const dialog = await screen.findByRole('alertdialog');
        expect(visit).not.toHaveBeenCalled();
        await user.click(within(dialog).getByRole('button', { name: 'PendaftaranStafDetail.ui.cardRenew.confirm' }));

        await waitFor(() => expect(visit).toHaveBeenCalledTimes(1));
        expect(firstVisit(visit).url).toContain('/pendaftar/7/kartu/baru');
        expect(firstVisit(visit).options).toMatchObject({ method: 'post' });
    });

    it('asks for a reason before cancelling', async () => {
        const visit = vi.spyOn(router, 'visit').mockImplementation(() => undefined);
        const user = userEvent.setup();
        await render();

        await user.click(screen.getByRole('button', { name: 'PendaftaranStafDetail.ui.actions.cancel' }));
        const dialog = await screen.findByRole('dialog');
        await user.type(
            within(dialog).getByLabelText('PendaftaranStafDetail.ui.reason.label'),
            'Orang tua membatalkan',
        );
        await user.click(within(dialog).getByRole('button', { name: 'PendaftaranStafDetail.ui.cancel.confirm' }));

        await waitFor(() => expect(visit).toHaveBeenCalled());
        expect(firstVisit(visit).url).toContain('/admin/pendaftar/7/batal');
        expect(firstVisit(visit).options).toMatchObject({ method: 'post', data: { reason: 'Orang tua membatalkan' } });
    });

    it('edits the data with the form fields and sends the answers with a reason', async () => {
        const visit = vi.spyOn(router, 'visit').mockImplementation(() => undefined);
        const user = userEvent.setup();
        await render();

        await user.click(screen.getByRole('button', { name: 'PendaftaranStafDetail.ui.actions.edit' }));
        const input = screen.getByTestId('daftar-field-full_name');
        await user.clear(input);
        await user.type(input, 'Budi Santosa');
        await user.click(screen.getByRole('button', { name: 'PendaftaranStafDetail.ui.edit.save' }));

        const dialog = await screen.findByRole('dialog');
        await user.type(within(dialog).getByLabelText('PendaftaranStafDetail.ui.reason.label'), 'Salah ketik nama');
        await user.click(within(dialog).getByRole('button', { name: 'PendaftaranStafDetail.ui.edit.save' }));

        await waitFor(() => expect(visit).toHaveBeenCalled());
        expect(firstVisit(visit).url).toContain('/admin/pendaftar/7');
        expect(firstVisit(visit).options).toMatchObject({
            method: 'put',
            data: { reason: 'Salah ketik nama', answers: { full_name: 'Budi Santosa' } },
        });
    });
});
