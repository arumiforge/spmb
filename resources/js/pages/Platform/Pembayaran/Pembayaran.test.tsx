import { screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { renderPage } from '@/test/inertia';

import Index from './Index';
import Show from './Show';
import type { IndexProps, PaymentDetail, PaymentRow, ShowProps } from './types';

// Translations are not loaded here: missing keys show as the key itself, which the tests look for.

const ROW: PaymentRow = {
    id: 5,
    school: { slug: 'contoh', name: 'Sekolah Contoh' },
    invoiceNumber: 'INV-0001',
    source: 'school',
    method: 'transfer',
    methodLabel: 'Transfer bank',
    amount: '1200000.00',
    paidOn: '2026-12-01',
    reference: 'TRF-1',
    status: 'pending',
    statusLabel: 'Menunggu',
    createdAt: '2026-12-01T08:00:00+07:00',
};

const META = {
    page: 1,
    perPage: 25,
    total: 1,
    lastPage: 1,
    sort: '',
    q: '',
    filters: {},
    sortable: [],
    defaultSort: '',
    perPageOptions: [25, 50, 100],
    defaultPerPage: 25,
};

function indexProps(overrides: Partial<IndexProps> = {}): IndexProps & { title: string; description: string } {
    return {
        payments: { data: [ROW], meta: META },
        statuses: [
            { value: 'pending', label: 'Menunggu' },
            { value: 'confirmed', label: 'Diterima' },
        ],
        methods: [
            { value: 'transfer', label: 'Transfer bank' },
            { value: 'cash', label: 'Tunai' },
        ],
        schools: [{ slug: 'contoh', name: 'Sekolah Contoh', amount: '1200000.00', hasPending: true }],
        pendingCount: 1,
        title: 'Pembayaran',
        description: 'Pembayaran langganan',
        ...overrides,
    };
}

const DETAIL: PaymentDetail = {
    ...ROW,
    note: null,
    submittedBy: 'Bendahara',
    decidedBy: null,
    decidedAt: null,
    rejectionReason: null,
    receiptNumber: null,
    receiptUrl: null,
    extendedFrom: null,
    extendedTo: null,
    proofs: [{ id: 9, name: 'bukti.png', mimeType: 'image/png', sizeBytes: 2048, url: '/pembayaran/5/bukti/9' }],
};

function showProps(overrides: Partial<ShowProps> = {}): ShowProps & { title: string; description: string } {
    return {
        payment: DETAIL,
        invoice: null,
        schoolSubscription: {
            status: 'active',
            statusLabel: 'Aktif',
            plan: 'Dasar',
            endsOn: '2027-03-31',
            url: '/langganan/contoh',
        },
        extendsTo: '2028-03-31',
        canDecide: true,
        title: 'Pembayaran Sekolah Contoh',
        description: 'Rincian',
        ...overrides,
    };
}

describe('Platform/Pembayaran', () => {
    it('lists payments with the pending notice and opens the record dialog', async () => {
        const user = userEvent.setup();
        await renderPage('Platform/Pembayaran/Index', Index, { ...sharedProps(), ...indexProps() }, '/pembayaran');

        expect(screen.getByText('BillingPembayaran.pending')).toBeInTheDocument();
        expect(screen.getAllByText('Sekolah Contoh').length).toBeGreaterThan(0);

        await user.click(screen.getByRole('button', { name: /BillingPembayaran.record.open/ }));
        const dialog = await screen.findByRole('dialog');
        expect(within(dialog).getByLabelText(/BillingPembayaran.record.amount/)).toHaveValue('1200000');
    });

    it('shows the proof and asks for a reason before rejecting', async () => {
        const user = userEvent.setup();
        await renderPage('Platform/Pembayaran/Show', Show, { ...sharedProps(), ...showProps() }, '/pembayaran/5');

        expect(screen.queryByTestId('subscription-banner')).not.toBeInTheDocument();
        expect(screen.getByRole('img', { name: 'bukti.png' })).toHaveAttribute('src', '/pembayaran/5/bukti/9');
        expect(screen.getByRole('link', { name: /BillingPembayaran.show.download/ })).toHaveAttribute(
            'href',
            '/pembayaran/5/bukti/9?unduh=1',
        );

        await user.click(screen.getByRole('button', { name: /BillingPembayaran.actions.reject/ }));
        const dialog = await screen.findByRole('dialog');
        await user.click(within(dialog).getByRole('button', { name: /BillingPembayaran.actions.reject/ }));
        expect(await within(dialog).findByText('BillingPembayaran.validation.reasonRequired')).toBeInTheDocument();
    });

    it('hides the decision once the payment is decided', async () => {
        await renderPage(
            'Platform/Pembayaran/Show',
            Show,
            { ...sharedProps(), ...showProps({ canDecide: false, extendsTo: null }) },
            '/pembayaran/5',
        );

        expect(screen.queryByRole('button', { name: /BillingPembayaran.actions.confirm/ })).not.toBeInTheDocument();
    });
});
