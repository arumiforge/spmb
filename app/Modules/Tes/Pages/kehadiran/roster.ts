import type { AttendanceStatus, RosterRow } from './types';

/** Status filter of the roster: everyone, or one group ("pending" covers "Dijadwalkan ulang" too). */
export type RosterFilter = 'all' | 'pending' | 'present' | 'absent' | 'finished';

export const ROSTER_FILTERS: RosterFilter[] = ['all', 'pending', 'present', 'absent', 'finished'];

/** The filter group of a status. */
export function statusGroup(status: AttendanceStatus): Exclude<RosterFilter, 'all'> {
    return status === 'rescheduled' ? 'pending' : status;
}

/** Whether the participant has not been recorded yet ("Belum tes" or "Dijadwalkan ulang"). */
export function isWaiting(status: AttendanceStatus | null): boolean {
    return status === 'pending' || status === 'rescheduled';
}

const normalise = (value: string) => value.toLocaleLowerCase('id').replace(/\s+/g, ' ').trim();
const compact = (value: string) => value.toLocaleLowerCase('id').replace(/[\s-]+/g, '');

/**
 * Rows matching the search and the status filter. The search matches the name in any letter case, the seat
 * number, or the registration number with or without spaces and dashes: anywhere in it from 4 characters on,
 * otherwise its last digits (all numbers of a year share the start).
 */
export function filterRoster(rows: RosterRow[], query: string, filter: RosterFilter): RosterRow[] {
    const needle = normalise(query);
    const needleCompact = compact(query);

    return rows.filter((row) => {
        if (filter !== 'all' && statusGroup(row.status) !== filter) {
            return false;
        }
        if (needle === '') {
            return true;
        }

        return (
            normalise(row.name).includes(needle) ||
            (needleCompact !== '' &&
                (needleCompact.length >= 4
                    ? compact(row.number).includes(needleCompact)
                    : compact(row.number).endsWith(needleCompact))) ||
            (row.seat !== null && String(row.seat) === needle)
        );
    });
}
