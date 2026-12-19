/**
 * Props of the applicant's status page (`Pendaftaran/CekStatus/Data`, StatusPage) and corrections page
 * (`Pendaftaran/CekStatus/Ubah`, CorrectionController), D-246.
 */
import type { FieldType } from '../../components/types';

export interface StatusRegistration {
    number: string;
    name: string;
    class: string | null;
    wave: string | null;
    year: string | null;
    status: string;
    statusLabel: string;
    cancelled: boolean;
}

export interface DocumentRowProps {
    id: string;
    name: string;
    description: string | null;
    kind: string;
    status: string;
    statusLabel: string;
    /** The committee's note, only while the document was sent back. */
    note: string | null;
    again: boolean;
    canUpload: boolean;
    extensions: string[];
    maxSizeKb: number;
    formats: string | null;
    tooBig: string | null;
    uploadUrl: string | null;
}

export interface ProgressArea {
    key: 'progress';
    title: string;
    status: { value: string; label: string };
    documents: { value: string; label: string };
    verified: boolean;
    cancelled: boolean;
    message: string;
}

export interface DocumentsArea {
    key: 'documents';
    title: string;
    empty: string;
    rows: DocumentRowProps[];
}

export interface PlaceholderArea {
    key: 'announcements';
    title: string;
    empty: string;
}

/** The applicant's test seat (StatusSchedule, D-062); texts already in the page's language. */
export interface ScheduleSeat {
    /** `Y-m-d`. */
    date: string | null;
    /** "Senin, 6 Juli 2027". */
    dateLabel: string | null;
    /** "08.00–10.00". */
    time: string | null;
    room: string | null;
    location: string | null;
    status: string | null;
    statusLabel: string | null;
    instructions: string | null;
}

export interface ScheduleArea {
    key: 'schedule';
    title: string;
    /** "Belum dijadwalkan": shown while there is no seat, or the school does not show schedules. */
    empty: string;
    seat: ScheduleSeat | null;
}

export interface CardArea {
    key: 'card';
    title: string;
    available: boolean;
    url: string | null;
    reason: string | null;
    download: string;
}

export type StatusArea = ProgressArea | DocumentsArea | ScheduleArea | PlaceholderArea | CardArea;

export interface SummaryRow {
    key: string;
    label: string;
    value: string;
}

export interface StatusPageProps {
    title: string;
    locale: string;
    registration: StatusRegistration;
    areas: StatusArea[];
    summary: SummaryRow[];
    /** The new private link, shown once right after it was made. */
    newLink: string | null;
    actions: { edit: string | null; newLink: string | null; signOut: string | null };
}

export interface CorrectionField {
    key: string;
    type: FieldType;
    label: string;
    help: string | null;
    required: boolean;
    choices: Array<{ value: string; label: string }>;
    max: number | null;
    digits: number | null;
    value: string | null;
}

export interface CorrectionPageProps {
    title: string;
    number: string;
    locale: string;
    fields: CorrectionField[];
    actions: { save: string; back: string };
}
