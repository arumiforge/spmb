export type SubscriptionStatus = 'trial' | 'active' | 'grace' | 'read_only' | 'suspended' | 'archived';
export type InvoiceStatus = 'unpaid' | 'paid' | 'cancelled';
export type PaymentStatus = 'pending' | 'confirmed' | 'rejected';

export interface CurrentSubscription {
    status: SubscriptionStatus;
    statusLabel: string;
    statusHint: string;
    plan: string | null;
    price: string | null;
    period: string | null;
    endsOn: string;
}

export interface InvoiceRow {
    id: number;
    number: string;
    plan: string;
    periodStartsOn: string;
    periodEndsOn: string;
    amount: string;
    status: InvoiceStatus;
    statusLabel: string;
    issuedOn: string;
    dueOn: string;
    pdfUrl: string;
}

export interface PaymentRow {
    id: number;
    invoiceNumber: string | null;
    amount: string;
    paidOn: string;
    method: string;
    reference: string | null;
    status: PaymentStatus;
    statusLabel: string;
    rejectionReason: string | null;
    receiptNumber: string | null;
    receiptUrl: string | null;
    extendedTo: string | null;
    sentAt: string | null;
}

export interface Option {
    value: string;
    label: string;
}

export interface LanggananProps {
    current: CurrentSubscription | null;
    openInvoice: InvoiceRow | null;
    invoices: InvoiceRow[];
    payments: PaymentRow[];
    hasPending: boolean;
    canOpenInvoice: boolean;
    canPay: boolean;
    form: { amount: string; methods: Option[]; proofMaxKb: number; proofTypes: string[] };
    today: string;
}
