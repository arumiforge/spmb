import type { TableResult } from '@/lib/table-query';
import type { PageProps } from '@/types';

/**
 * Props of Riwayat Pesan and one send-out, built by Modules\Pesan\Controllers\RiwayatPesan (overhaul stage 14,
 * D-158). Keep in step with batchRow() and messageRow().
 */

export type MessageStatus = 'queued' | 'sending' | 'sent' | 'delivered' | 'read' | 'failed';

export interface Option {
    value: string;
    label: string;
}

export interface BatchRow {
    id: number;
    title: string;
    template: string;
    kind: 'manual' | 'event';
    kindLabel: string;
    by: string;
    createdAt: string;
    scheduledAt: string | null;
    total: number;
    skipped: number;
    messages: number;
    counts: Record<MessageStatus, number>;
    url: string;
}

export interface MessageRow {
    id: number;
    name: string;
    number: string;
    /** Masked: only the last four digits show. */
    phone: string;
    template: string;
    status: MessageStatus;
    statusLabel: string;
    attempts: number;
    error: string | null;
    createdAt: string;
    scheduledAt: string | null;
    nextAttemptAt: string | null;
    sentAt: string | null;
    deliveredAt: string | null;
    readAt: string | null;
    /** Only for a failed message the user may send again. */
    retryUrl: string | null;
    batchUrl: string | null;
    registrationUrl: string | null;
}

export type RiwayatPesanProps = PageProps<{
    batches: TableResult<BatchRow>;
    kinds: Option[];
    links: { send: string };
}>;

export type RiwayatPesanDetailProps = PageProps<{
    batch: BatchRow & { failed: number; waiting: number };
    messages: TableResult<MessageRow>;
    statuses: Option[];
    provider: { connected: boolean };
    links: { back: string; retryAll: string | null; cancel: string | null };
}>;
