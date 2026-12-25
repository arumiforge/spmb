import type { ScoreRow, ScoreStatus, ScoreValue } from './types';

/** The values "Setujui" takes from this applicant. */
export const draftsOf = (row: ScoreRow): ScoreValue[] => row.values.filter((value) => value.status === 'draft');

/** Ids of every value "Umumkan nilai" takes: approved and not announced yet. */
export const approvedOf = (rows: ScoreRow[]): number[] =>
    rows.flatMap((row) => row.values.filter((value) => value.status === 'approved').map((value) => value.id));

/** The values "Buka lagi" may take. */
export const openable = (row: ScoreRow): ScoreValue[] => row.values.filter((value) => value.status !== 'draft');

export function countStatuses(rows: ScoreRow[]): Record<ScoreStatus, number> {
    const counts = { draft: 0, approved: 0, published: 0 };
    for (const row of rows) for (const value of row.values) counts[value.status]++;

    return counts;
}

/** Rows whose name or registration number contains the text (letter case ignored). */
export function filterRows(rows: ScoreRow[], query: string): ScoreRow[] {
    const text = query.trim().toLocaleLowerCase('id');

    return text === ''
        ? rows
        : rows.filter((row) => `${row.name}\n${row.number}`.toLocaleLowerCase('id').includes(text));
}
