import type { AnnouncementOption, ResultCounts, ResultRow, Scope } from './types';

/**
 * Pure helpers of Hasil Seleksi (overhaul stage 13), kept apart from the components so Vitest can check them
 * without a browser.
 */

/** Approved and published results are locked: they change only after "Buka lagi". */
export function isLocked(row: ResultRow): boolean {
    return row.result !== null && row.result.status !== 'draft';
}

/** The same counts the server sends for a filter, worked out for picked rows. */
export function countRows(rows: ResultRow[]): ResultCounts {
    const counts: ResultCounts = {
        total: rows.length,
        none: 0,
        draft: 0,
        approved: 0,
        published: 0,
        attachable: 0,
        draftOnVisible: 0,
    };

    for (const row of rows) {
        const result = row.result;
        if (result === null) {
            counts.none++;
            continue;
        }
        counts[result.status]++;
        const onVisible = result.announcement?.visible === true;
        if (result.status === 'approved' && !onVisible) {
            counts.attachable++;
        }
        if (result.status === 'draft' && onVisible) {
            counts.draftOnVisible++;
        }
    }

    return counts;
}

export function scopeCounts(scope: Scope): ResultCounts {
    return scope.kind === 'selected' ? countRows(scope.rows) : scope.counts;
}

/** How many rows a decision would write (no result yet, or a draft) and how many it skips (locked). */
export function decideCounts(scope: Scope): { saved: number; locked: number } {
    const counts = scopeCounts(scope);

    return { saved: counts.none + counts.draft, locked: counts.approved + counts.published };
}

/** The query string of the list's address ("filter[kelas]=1&q=budi"), without the "?". */
export function listQuery(url: string): string {
    const index = url.indexOf('?');

    return index === -1 ? '' : url.slice(index + 1);
}

/** What an action posts to say which rows it works on, plus the list's query to come back to. */
export function scopePayload(scope: Scope, url: string): Record<string, unknown> {
    const query = listQuery(url);

    return scope.kind === 'selected'
        ? { registration_ids: scope.rows.map((row) => row.id), query }
        : { semua: 1, query };
}

/**
 * The class the decide dialog starts with: the class already placed in, else the class chosen at registration
 * for one child, else "each child's chosen class" (`pilihan`) for several.
 */
export function initialClass(rows: ResultRow[]): string {
    if (rows.length === 1 && rows[0]) {
        const row = rows[0];

        return String(row.result?.placedClassId ?? row.classTypeId);
    }

    return 'pilihan';
}

/** When an attached result shows up for parents, as a message key and its value. */
export function attachTiming(announcement: AnnouncementOption): { key: string; value?: string } {
    if (announcement.visible) {
        return { key: 'HasilSeleksi.attachVisible' };
    }
    if (announcement.status !== 'draft' && announcement.publishAt) {
        return { key: 'HasilSeleksi.attachScheduled', value: announcement.publishAt };
    }

    return { key: 'HasilSeleksi.attachDraftAnnouncement' };
}
