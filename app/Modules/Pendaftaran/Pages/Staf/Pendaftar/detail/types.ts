import type { FormFieldProps } from '../../../components/types';
import type { DocumentsPanelData } from '@modules/Berkas/Pages/Staf/types';

/** Props of `Pendaftaran/Staf/Pendaftar/Detail` (RegistrationPresenter, D-251). */
export interface RegistrationSummary {
    id: number;
    number: string;
    status: 'registered' | 'verified' | 'cancelled';
    status_label: string;
    cancelled: boolean;
    wave: string | null;
    class_type: string | null;
    academic_year: string | null;
    channel: string;
    method: string;
    registered_at: string | null;
    possible_duplicate: boolean;
}

export interface DataItem {
    key: string;
    label: string;
    value: string | null;
}

export interface DataSection {
    key: string;
    label: string;
    items: DataItem[];
}

export interface EditSection {
    key: string;
    label: string;
    fields: FormFieldProps[];
}

export interface EditStep {
    key: string;
    label: string;
    sections: EditSection[];
}

export interface Placement {
    class_type_id: number;
    wave_id: number;
    classes: Array<{ id: number; name: string }>;
    waves: Array<{ id: number; name: string; full: boolean }>;
}

export interface HistoryRow {
    id: number;
    area: string;
    title: string;
    from: string | null;
    to: string | null;
    reason: string | null;
    by: string | null;
    at: string | null;
}

export interface Duplicates {
    matches: string[];
    registrations: Array<{ id: number; number: string; name: string; url: string }>;
}

export interface DetailUrls {
    list: string;
    update: string;
    placement: string;
    cancel: string;
    restore: string;
    destroy: string;
}

export interface DetailProps {
    title: string;
    registration: RegistrationSummary;
    sections: DataSection[];
    form: { steps: EditStep[] } | null;
    values: Record<string, unknown> | null;
    placement: Placement | null;
    history: HistoryRow[];
    duplicates: Duplicates;
    abilities: { edit: boolean; delete: boolean };
    actions: DetailUrls;
    links: {
        /** The test module's page of the applicant's seat, or null (page not there, module off, or not allowed). */
        testSchedule: string | null;
        /** Prints the test card (a PDF) and replaces it by a new one; null when the staff member may not. */
        cardPrint: string | null;
        cardRenew: string | null;
    };
    /** The Berkas tab: the Berkas module's documents panel, or null while that module is off (empty state). */
    documents: DocumentsPanelData | null;
}
