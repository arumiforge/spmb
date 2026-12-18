import type { TableResult } from '@/lib/table-query';

import type { InvoiceStatus, Option, PaymentStatus, SubscriptionStatus } from '../../Langganan/types';

export type PaymentSource = 'school' | 'platform';

export interface PaymentRow {
    id: number;
    school: { slug: string; name: string };
    invoiceNumber: string | null;
    source: PaymentSource;
    method: string;
    methodLabel: string;
    amount: string;
    paidOn: string;
    reference: string | null;
    status: PaymentStatus;
    statusLabel: string;
    createdAt: string | null;
}

export interface PayableSchool {
    slug: string;
    name: string;
    amount: string | null;
    hasPending: boolean;
}

export interface IndexProps {
    payments: TableResult<PaymentRow>;
    statuses: Option[];
    methods: Option[];
    schools: PayableSchool[];
    pendingCount: number;
}

export interface ProofRow {
    id: number;
    name: string;
    mimeType: string;
    sizeBytes: number;
    url: string;
}

export interface PaymentDetail extends PaymentRow {
    note: string | null;
    submittedBy: string | null;
    decidedBy: string | null;
    decidedAt: string | null;
    rejectionReason: string | null;
    receiptNumber: string | null;
    receiptUrl: string | null;
    extendedFrom: string | null;
    extendedTo: string | null;
    proofs: ProofRow[];
}

export interface ShowProps {
    payment: PaymentDetail;
    invoice: {
        id: number;
        number: string;
        plan: string;
        amount: string;
        periodStartsOn: string;
        periodEndsOn: string;
        status: InvoiceStatus;
        statusLabel: string;
        pdfUrl: string;
    } | null;
    schoolSubscription: {
        status: SubscriptionStatus;
        statusLabel: string;
        plan: string | null;
        endsOn: string;
        url: string;
    };
    extendsTo: string | null;
    canDecide: boolean;
}
