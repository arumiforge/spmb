import type { StatusTone } from '@/components/spmb';

import type { InvoiceStatus, PaymentStatus, SubscriptionStatus } from './types';

/** "1200000.00" → "Rp 1.200.000" (Indonesian rupiah, no cents shown when there are none). */
export function formatRupiah(amount: string | null): string {
    const value = Number(amount ?? 0);

    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
        maximumFractionDigits: Number.isInteger(value) ? 0 : 2,
    }).format(value);
}

/** "1200000.00" → "1200000" for an amount field. */
export function plainAmount(amount: string): string {
    return amount.replace(/\.0+$/, '').replace(/(\.\d*?)0+$/, '$1');
}

export const subscriptionTone: Record<SubscriptionStatus, StatusTone> = {
    trial: 'info',
    active: 'success',
    grace: 'warning',
    read_only: 'warning',
    suspended: 'danger',
    archived: 'neutral',
};

export const invoiceTone: Record<InvoiceStatus, StatusTone> = {
    unpaid: 'warning',
    paid: 'success',
    cancelled: 'neutral',
};

export const paymentTone: Record<PaymentStatus, StatusTone> = {
    pending: 'info',
    confirmed: 'success',
    rejected: 'danger',
};
