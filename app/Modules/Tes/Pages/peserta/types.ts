import type { Crumb } from '../jadwal';

export interface Applicant {
    id: number;
    name: string;
    number: string;
    className: string;
    waveName: string;
    /** `detail` only for staff who may read applicant data; `schedule` is the applicant's test schedule page. */
    urls: { detail: string | null; schedule: string | null };
}

export interface Participant extends Applicant {
    seatNumber: number | null;
    status: { value: string; label: string };
}

export interface WaitingApplicant extends Applicant {
    /** Automatic scheduling would take this applicant now. */
    eligible: boolean;
}

/** The participants of one session on this page; `count` is the session's total under the same filters. */
export interface SessionGroup {
    id: number;
    day: string;
    startsAt: string;
    endsAt: string;
    label: string | null;
    room: string;
    location: string | null;
    count: number;
    participants: Participant[];
}

export interface Option {
    value: string;
    label: string;
}

export interface PesertaFilters {
    search: string;
    session: string;
    date: string;
    room: string;
    wave: string;
    classType: string;
    status: string;
}

export interface PesertaOptions {
    sessions: Option[];
    dates: Option[];
    rooms: Option[];
    waves: Option[];
    classes: Option[];
    statuses: Option[];
}

export interface Pagination {
    page: number;
    lastPage: number;
    total: number;
    previous: string | null;
    next: string | null;
}

export interface PesertaProps {
    title: string;
    description: string;
    breadcrumbs: Crumb[];
    hasYear: boolean;
    /** Whether the list shows applicants without a seat instead of the participants. */
    showsWaiting: boolean;
    filters: PesertaFilters;
    narrowed: boolean;
    groups: SessionGroup[];
    waiting: WaitingApplicant[];
    pagination: Pagination | null;
    options: PesertaOptions | null;
    urls: { index: string; seated: string; waiting: string; scheduling: string | null };
}
