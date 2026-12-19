import type { TableResult } from '@/lib/table-query';

/** A choice of a filter select: `{value, label}`. */
export interface Choice {
    value: string;
    label: string;
}

/** One row of Data Pendaftar (RegistrationTable::row). Never NIK, KK or interview data (D-126). */
export interface RegistrationRow {
    id: number;
    number: string;
    name: string;
    wave: string;
    classType: string;
    originSchool: string | null;
    registeredAt: string;
    status: Choice;
    documents: Choice;
    possibleDuplicate: boolean;
    url: string;
}

export interface RegistrationOptions {
    years: Choice[];
    waves: Choice[];
    classes: Choice[];
    statuses: Choice[];
    documents: Choice[];
}

export interface IndexProps {
    registrations: TableResult<RegistrationRow>;
    options: RegistrationOptions;
    canExport: boolean;
    exportUrl: string;
}
