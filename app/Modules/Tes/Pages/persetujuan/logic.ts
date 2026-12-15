import type { ScoreRow } from './types';

export type BulkAction = 'approve' | 'publish';

/** Whether "Setujui" or "Umumkan" may take the row (the server checks the same rule). */
export function isReady(row: ScoreRow, action: BulkAction): boolean {
    return action === 'approve' ? row.canApprove : row.canPublish;
}

/**
 * The rows an action takes: the chosen rows that are ready, or every ready row when nothing is chosen.
 */
export function bulkTargets(rows: ScoreRow[], selected: ReadonlySet<number>, action: BulkAction): ScoreRow[] {
    return rows.filter((row) => isReady(row, action) && (selected.size === 0 || selected.has(row.id)));
}

/** Rows whose name or number contains the text (letter case ignored). */
export function filterRows(rows: ScoreRow[], query: string): ScoreRow[] {
    const q = query.trim().toLocaleLowerCase('id');
    if (q === '') {
        return rows;
    }

    return rows.filter((row) => row.name.toLocaleLowerCase('id').includes(q) || row.number.toLowerCase().includes(q));
}
