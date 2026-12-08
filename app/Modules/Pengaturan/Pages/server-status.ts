import type { StatusTone } from '@/components/spmb';

export type CheckStatus = 'ok' | 'warn' | 'bad' | 'info';

export interface ServerRow {
    label: string;
    value: string;
    status: CheckStatus | string;
    hint: string | null;
}

export interface ServerSection {
    key: string;
    rows: ServerRow[];
}

export const statusTones: Record<string, StatusTone> = {
    ok: 'success',
    warn: 'warning',
    bad: 'danger',
    info: 'neutral',
};

/** The worst status of a section (same order as ServerCheck::overall: bad, warn, else ok). */
export function worstStatus(rows: readonly ServerRow[]): 'ok' | 'warn' | 'bad' {
    if (rows.some((row) => row.status === 'bad')) {
        return 'bad';
    }

    return rows.some((row) => row.status === 'warn') ? 'warn' : 'ok';
}

/** Sections start open, except the long extension list while all of it is fine. */
export function startsOpen(section: ServerSection): boolean {
    return section.key !== 'extensions' || worstStatus(section.rows) !== 'ok';
}
