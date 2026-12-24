import type { StatusTone } from '@/components/spmb/status';

import type { Crumb } from '../jadwal';

/** One test session as the log shows it; without a day when the session is gone for good. */
export interface ChangeSession {
    day: string | null;
    time: string | null;
    room: string | null;
    deleted: boolean;
}

export interface ChangeRow {
    id: number;
    day: string;
    time: string;
    applicant: { name: string; number: string; deleted: boolean; url: string | null };
    /** `allocated`, `assigned`, `moved` or `removed`. */
    kind: string;
    kindLabel: string;
    /** Null when the applicant had no seat before. */
    from: ChangeSession | null;
    /** Null when the applicant has no seat after it. */
    to: ChangeSession | null;
    reason: string | null;
    /** The staff member, or null when the system did it. */
    by: string | null;
}

export interface RiwayatFilters {
    q: string;
    kind: string;
    from: string;
    to: string;
}

export interface RiwayatJadwalProps {
    title: string;
    description: string;
    breadcrumbs: Crumb[];
    filters: RiwayatFilters;
    changes: ChangeRow[];
    pagination: { page: number; lastPage: number; total: number; previous: string | null; next: string | null };
    kinds: { value: string; label: string }[];
    urls: { index: string };
}

const TONES: Record<string, StatusTone> = {
    allocated: 'info',
    assigned: 'info',
    moved: 'warning',
    removed: 'danger',
};

export function kindTone(kind: string): StatusTone {
    return TONES[kind] ?? 'neutral';
}
