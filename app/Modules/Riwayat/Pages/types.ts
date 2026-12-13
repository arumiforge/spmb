import type { StatusTone } from '@/components/spmb';
import type { TableResult } from '@/lib/table-query';
import type { SharedProps } from '@/types';

/** Event of an entry: code, readable label and badge tone (AuditPresenter). */
export interface AuditEvent {
    code: string;
    label: string;
    tone: StatusTone;
}

/** One row of Riwayat/Index (Modules\Riwayat\Controllers\Riwayat::index()). */
export interface AuditRow {
    id: number;
    time: string;
    who: string;
    event: AuditEvent;
    subject: string;
    summary: string;
    url: string;
}

export interface Option {
    value: string;
    label: string;
}

export interface RiwayatIndexProps extends SharedProps {
    entries: TableResult<AuditRow>;
    options: { users: Option[]; events: Option[]; subjects: Option[] };
    range: { dari: string; sampai: string };
    dateInvalid: boolean;
    /** Set while the list shows one record only (`?id=`): its name and the address without it. */
    subject: { label: string; clearUrl: string } | null;
    links: { index: string };
}

/** One changed field: readable label and the old and new value as text (null when not stored). */
export interface AuditChange {
    field: string;
    label: string;
    old: string | null;
    new: string | null;
}

export interface RiwayatDetailProps extends SharedProps {
    entry: {
        id: number;
        time: string;
        who: string;
        event: AuditEvent;
        subject: string;
        ip: string;
        device: string;
        page: string;
    };
    changes: AuditChange[];
    links: { index: string; subjectHistory: string | null; openSubject: string | null };
}
