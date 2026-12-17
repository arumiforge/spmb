import type { PageProps } from '@/types';

import type { WorkspaceTabPayload } from './tab-types';

/**
 * Props of `DaftarUlang/Workspace` (Modules\DaftarUlang\Controllers\Workspace). Keep in step.
 * Dates come formatted from the server ("17 Desember 2026, 08.00 WIB").
 */

/** "When and who": a staff name may be missing (user removed). */
export interface Who {
    at: string;
    by: string | null;
}

/** A status badge of the header: group and code as in app/Language/id/Status.php. */
export interface AreaStatus {
    label: string;
    group: string;
    status: string;
}

export type ReregistrationStatus = 'belum' | 'dalam_proses' | 'sudah' | 'mengundurkan_diri' | 'batal';

export interface ReregistrationInfo {
    status: ReregistrationStatus;
    exceptionReason: string | null;
    started: Who | null;
    confirmed: Who | null;
    proofNumber: string | null;
    notes: string;
}

/** One row of the Berkas Asli tab: an active type of Daftar Berkas. */
export interface OriginalRow {
    typeId: number;
    name: string;
    required: boolean;
    /** Paper-only type (handed in at school, never uploaded). */
    paper: boolean;
    /** What the Berkas module knows (information only). */
    berkas: { status: string; received: Who | null };
    received: Who | null;
    returned: Who | null;
    note: string;
    /** A row exists (something was recorded): "Batalkan catatan" is offered. */
    recorded: boolean;
}

export interface WorkspaceLinks {
    lookup: string;
    detail: string | null;
    start: string | null;
    confirm: string | null;
    withdraw: string | null;
    cancel: string | null;
    reopen: string | null;
    notes: string | null;
    interviewException: string | null;
    proof: string | null;
    /** Base of the paper original actions: `${originals}/${typeId}/terima`; null = read only. */
    originals: string | null;
}

export interface WorkspaceProps {
    registration: {
        id: number;
        number: string;
        name: string;
        className: string;
        waveName: string;
        academicYear: string;
        placedClass: string | null;
    };
    eligible: boolean;
    /** Why the child cannot re-register (when not eligible). */
    notice: string | null;
    statuses: AreaStatus[];
    reregistration: ReregistrationInfo;
    blockers: string[];
    originals: OriginalRow[];
    tabs: WorkspaceTabPayload[];
    access: { approve: boolean };
    limits: { reasonMin: number; reasonMax: number; notesMax: number; noteMax: number };
    links: WorkspaceLinks;
}

export type WorkspacePageProps = PageProps<WorkspaceProps>;
