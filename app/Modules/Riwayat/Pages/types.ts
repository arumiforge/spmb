import type { TableResult } from '@/lib/table-query';

export interface FilterOption {
    value: string;
    label: string;
}

export interface ChangeEntry {
    id: number;
    at: string;
    actor: string;
    event: string;
    eventLabel: string;
    kind: string;
    subject: string | null;
}

export interface ChangeRow extends ChangeEntry {
    summary: string;
}

/** The value of one side; `hidden` values never leave the server (D-261). */
export interface ShownValue {
    lines: string[];
    hidden: boolean;
}

export interface FieldChange {
    label: string;
    before: ShownValue | null;
    after: ShownValue | null;
}

export interface OpenedEntry extends ChangeEntry {
    changes: FieldChange[];
    leftOut: boolean;
    registrationUrl: string | null;
}

export interface ChangesProps {
    entries: TableResult<ChangeRow>;
    options: { staff: FilterOption[]; events: FilterOption[]; kinds: FilterOption[] };
    opened: OpenedEntry | null;
}

export interface HistoryRow {
    id: number;
    at: string;
    number: string;
    name: string;
    deleted: boolean;
    url: string | null;
    area: string;
    from: string | null;
    to: string | null;
    reason: string | null;
    actor: string;
}

export interface HistoryProps {
    entries: TableResult<HistoryRow>;
    options: { staff: FilterOption[]; areas: FilterOption[] };
}
