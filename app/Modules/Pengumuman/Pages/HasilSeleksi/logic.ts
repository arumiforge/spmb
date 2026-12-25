import type { TableMeta } from '@/lib/table-query';

import type { ResultCounts, ResultRow } from './types';

/**
 * Who the bulk buttons work on: ticked rows (kept across pages, so people can be gathered from several), or everyone
 * the search and filters match. The choice belongs to those filters: another filter starts again.
 */
export interface Selection {
    key: string;
    all: boolean;
    rows: ResultRow[];
}

export const filterKey = (meta: Pick<TableMeta, 'q' | 'filters'>): string =>
    JSON.stringify([meta.q, Object.entries(meta.filters).toSorted(([a], [b]) => a.localeCompare(b))]);

export const nothing = (key: string): Selection => ({ key, all: false, rows: [] });

/** The selection while its filters are still the current ones. */
export const current = (selection: Selection, key: string): Selection =>
    selection.key === key ? selection : nothing(key);

/** Ticks or clears rows. Clearing one while everyone is chosen goes back to the other rows of this page. */
export function toggle(selection: Selection, rows: ResultRow[], checked: boolean, page: ResultRow[] = rows): Selection {
    const ids = new Set(rows.map((row) => row.id));
    const others = (selection.all ? page : selection.rows).filter((row) => !ids.has(row.id));

    return selection.all && checked
        ? selection
        : { ...selection, all: false, rows: checked ? [...others, ...rows] : others };
}

export const isChosen = (selection: Selection, row: ResultRow): boolean =>
    selection.all || selection.rows.some((chosen) => chosen.id === row.id);

/** The same numbers the server counts for the filter, for ticked rows. */
export function countRows(rows: ResultRow[]): ResultCounts {
    const counts: ResultCounts = {
        total: rows.length,
        none: 0,
        draft: 0,
        approved: 0,
        published: 0,
        attachable: 0,
        draftVisible: 0,
    };

    for (const { result } of rows) {
        counts[result?.status ?? 'none']++;
        if (result?.attachable) counts.attachable++;
        if (result?.status === 'draft' && result.announcement?.visible) counts.draftVisible++;
    }

    return counts;
}

export const chosenCounts = (selection: Selection, filtered: ResultCounts): ResultCounts =>
    selection.all ? filtered : countRows(selection.rows);

/** What the server gets: the ids, or "everyone in this filter" (it reads the filter from the address). */
export const target = (selection: Selection): { all: true } | { ids: number[] } =>
    selection.all ? { all: true } : { ids: selection.rows.map((row) => row.id) };

/** The action with the filters of the list, so "all" means the same people and the list comes back as it was. */
export function withQuery(action: string, page: string): string {
    const query = page.split('#')[0]?.split('?')[1] ?? '';

    return query === '' ? action : `${action}?${query}`;
}
