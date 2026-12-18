import { screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { renderPage } from '@/test/inertia';

import { formatRupiah, plainAmount } from './format';
import Index from './Index';
import { sizeLabel } from './payment-form';
import type { InvoiceRow, LanggananProps } from './types';

// Translations are not loaded here: missing keys show as the key itself, which the tests look for.

const INVOICE: InvoiceRow = {
    id: 7,
    number: 'INV-0001',
    plan: 'Dasar',
    periodStartsOn: '2027-04-01',
    periodEndsOn: '2028-03-31',
    amount: '1200000.00',
    status: 'unpaid',
    statusLabel: 'Belum dibayar',
    issuedOn: '2026-12-19',
    dueOn: '2027-03-31',
    pdfUrl: '/langganan/tagihan/7/pdf',
};

function props(overrides: Partial<LanggananProps> = {}): LanggananProps & { title: string; description: string } {
    return {
        current: {
            status: 'active',
            statusLabel: 'Aktif',
            statusHint: 'Semua fitur bisa dipakai.',
            plan: 'Dasar',
            price: '1200000.00',
            period: 'yearly',
            endsOn: '2027-03-31',
        },
        openInvoice: INVOICE,
        invoices: [INVOICE],
        payments: [
            {
                id: 3,
                invoiceNumber: 'INV-0001',
                amount: '1200000.00',
                paidOn: '2026-12-01',
                method: 'transfer',
                reference: null,
                status: 'rejected',
                statusLabel: 'Ditolak',
                rejectionReason: 'Bukti tidak terbaca',
                receiptNumber: null,
                receiptUrl: null,
                extendedTo: null,
                sentAt: '2026-12-01T08:00:00+07:00',
            },
        ],
        hasPending: false,
        canOpenInvoice: false,
        canPay: true,
        form: {
            amount: '1200000.00',
            methods: [
                { value: 'transfer', label: 'Transfer bank' },
                { value: 'cash', label: 'Tunai' },
            ],
            proofMaxKb: 5120,
            proofTypes: ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'],
        },
        today: '2026-12-19',
        title: 'Langganan',
        description: 'Langganan sekolah',
        ...overrides,
    };
}

describe('Langganan/Index', () => {
    it('shows the plan, the open invoice, the form and a rejected payment with its reason', async () => {
        await renderPage('Langganan/Index', Index, { ...sharedProps(), ...props() }, '/langganan');

        expect(screen.getAllByText('INV-0001').length).toBeGreaterThan(0);
        expect(screen.getByLabelText(/BillingSekolah.page.pay.amount/)).toHaveValue('1200000');
        expect(screen.getByText(/BillingSekolah.page.payments.rejected/)).toBeInTheDocument();
        // The page's own props must not take over the shared `subscription` banner prop.
        expect(screen.queryByTestId('subscription-banner')).not.toBeInTheDocument();
    });

    it('hides the form while a payment waits', async () => {
        await renderPage(
            'Langganan/Index',
            Index,
            { ...sharedProps(), ...props({ hasPending: true, canPay: false }) },
            '/langganan',
        );

        expect(screen.getByText('BillingSekolah.page.pay.pending')).toBeInTheDocument();
        expect(screen.queryByLabelText(/BillingSekolah.page.pay.amount/)).not.toBeInTheDocument();
    });

    it('asks for a proof before sending', async () => {
        const user = userEvent.setup();
        await renderPage('Langganan/Index', Index, { ...sharedProps(), ...props() }, '/langganan');

        await user.click(screen.getByRole('button', { name: /BillingSekolah.page.pay.submit/ }));
        expect(await screen.findByText('BillingSekolah.validation.proof')).toBeInTheDocument();
    });

    it('formats amounts and sizes', () => {
        expect(formatRupiah('1200000.00')).toMatch(/1\.200\.000$/);
        expect(plainAmount('1200000.00')).toBe('1200000');
        expect(plainAmount('1500.50')).toBe('1500.5');
        expect(sizeLabel(5120)).toBe('5 MB');
        expect(sizeLabel(500)).toBe('500 KB');
    });
});
